<?php
/**
 * PIPELINE STEP 4 — Place the order.
 *
 * GET  -> if the store is open, show the cart summary plus a
 *         delivery/pickup choice, a payment choice, and a "Place
 *         order" button. If the store is closed, show that instead
 *         and skip the form entirely.
 * POST -> validate the store's hours, the fulfilment choice, and
 *         (for delivery) the chosen address, then run the same
 *         stock-safe transaction as before:
 *   1. Re-read the cart from the database — never trust a hidden
 *      form field for prices or quantities.
 *   2. Start a transaction, so "the order was created" and "stock
 *      went down" either both happen or neither does.
 *   3. For each line, try to deduct stock with a CONDITIONAL
 *      update: UPDATE products SET stock_qty = stock_qty - ?
 *      WHERE id = ? AND stock_qty >= ?. 0 affected rows means
 *      someone else already took the remaining stock, so roll the
 *      whole order back instead of selling something we don't have.
 *   4. If every line's stock held, insert the order (with its
 *      fulfilment/address/payment choices) + its line items, empty
 *      the cart, and commit.
 *
 * Paying online is handled right here, with no separate payment
 * page: choosing "Pay online" writes a payments row and marks the
 * order paid in the very same transaction that places it.
 *
 * SCHEDULING (optional, opt-in): a customer can also choose to
 * schedule the order for a future date instead of "now". Choosing
 * "now" behaves exactly as before — nothing below changes for it.
 * Choosing a date does exactly what the "now" path does (stock is
 * deducted immediately, the same way, right now — not on the
 * scheduled day) PLUS one extra insert: a scheduled_demand row per
 * line, saved purely so staff can see what's been promised for a
 * future day (admin_demand.php). Nothing checks or limits how much
 * gets scheduled against a given day — it's a visibility list, not
 * a booking system. Accepting/delivering a scheduled order later on
 * staff_orders.php needs no special handling either, since its
 * stock was already deducted here, same as any other order.
 */
require 'db.php';
require 'functions.php';
require_login();

$userId = current_user()['id'];

$lines = db_select(
    'SELECT ci.product_id, ci.qty, p.name, p.price, p.stock_qty
     FROM cart_items ci JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?',
    'i',
    [$userId]
);

if (!$lines) {
    redirect('cart.php');
}

$total = 0;
foreach ($lines as $line) {
    $total += $line['price'] * $line['qty'];
}

// STORE HOURS GATE: look up today's hours from the settings table
// (e.g. "07:00-22:00", or "closed") and compare to the current
// time. A staff member edits these values on admin_settings.php.
$dayKeys = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];
$todayKey = $dayKeys[(int) date('N')];
$hoursRow = db_select_one('SELECT `value` FROM settings WHERE `key` = ?', 's', ["store.hours.$todayKey"]);
$hoursValue = $hoursRow['value'] ?? 'closed';

$storeOpen = false;
if ($hoursValue !== 'closed' && str_contains($hoursValue, '-')) {
    [$opensAt, $closesAt] = explode('-', $hoursValue, 2);
    $now = date('H:i');
    $storeOpen = $now >= $opensAt && $now < $closesAt;
}

$addresses = db_select(
    'SELECT id, label, line1, line2 FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id',
    'i',
    [$userId]
);

// Keep whatever was picked if the form is being re-shown after a
// validation error; otherwise start from a sensible default.
$fulfilment = $_POST['fulfilment'] ?? ($addresses ? 'delivery' : 'pickup');
$addressId = (int) ($_POST['address_id'] ?? 0);
$paymentMethod = $_POST['payment_method'] ?? 'cod';
$when = $_POST['when'] ?? 'now';
$scheduledFor = $_POST['scheduled_for'] ?? '';
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$storeOpen) {
        $error = "Sorry, the store is closed right now. Today's hours: $hoursValue.";
    } elseif (!in_array($fulfilment, ['delivery', 'pickup'], true)) {
        $error = 'Please choose delivery or pickup.';
    } elseif (!in_array($paymentMethod, ['cod', 'online'], true)) {
        $error = 'Please choose a payment method.';
    } elseif (!in_array($when, ['now', 'schedule'], true)) {
        $error = 'Please choose when you want this order.';
    }

    if ($error === '' && $fulfilment === 'delivery') {
        // The address id in the form can only ever resolve to one
        // of THIS customer's own saved addresses.
        $chosenAddress = db_select_one(
            'SELECT id FROM addresses WHERE id = ? AND user_id = ?',
            'ii',
            [$addressId, $userId]
        );
        if (!$chosenAddress) {
            $error = 'Please choose a valid delivery address.';
        }
    }

    // $scheduledForValue stays null for a "now" order — every line
    // below that checks it is a no-op for the normal, unscheduled case.
    $scheduledForValue = null;
    if ($error === '' && $when === 'schedule') {
        if ($scheduledFor === '' || $scheduledFor < $tomorrow) {
            $error = 'Please choose a valid future date to schedule this order.';
        } else {
            $scheduledForValue = $scheduledFor;
        }
    }

    if ($error === '') {
        mysqli_begin_transaction($conn);
        $shortProduct = null;

        foreach ($lines as $line) {
            $stmt = db_run(
                'UPDATE products SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?',
                'iii',
                [$line['qty'], $line['product_id'], $line['qty']]
            );
            $stockWasAvailable = mysqli_stmt_affected_rows($stmt) === 1;
            mysqli_stmt_close($stmt);

            if (!$stockWasAvailable) {
                $shortProduct = $line['name'];
                break; // stop trying more lines; we're rolling everything back anyway
            }
        }

        if ($shortProduct !== null) {
            mysqli_rollback($conn);
            $error = $shortProduct . ' no longer has enough stock. Please update your cart.';
        } else {
            $paymentStatus = $paymentMethod === 'online' ? 'paid' : 'pending';
            $orderAddressId = $fulfilment === 'delivery' ? $addressId : null;

            $stmt = db_run(
                "INSERT INTO orders (user_id, status, fulfilment, scheduled_for, address_id, payment_method, payment_status, total)
                 VALUES (?, 'placed', ?, ?, ?, ?, ?, ?)",
                'ississd',
                [$userId, $fulfilment, $scheduledForValue, $orderAddressId, $paymentMethod, $paymentStatus, $total]
            );
            $orderId = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            foreach ($lines as $line) {
                $stmt = db_run(
                    'INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)',
                    'iiid',
                    [$orderId, $line['product_id'], $line['qty'], $line['price']]
                );
                mysqli_stmt_close($stmt);
            }

            if ($scheduledForValue !== null) {
                foreach ($lines as $line) {
                    $stmt = db_run(
                        'INSERT INTO scheduled_demand (order_id, product_id, qty, for_date) VALUES (?, ?, ?, ?)',
                        'iiis',
                        [$orderId, $line['product_id'], $line['qty'], $scheduledForValue]
                    );
                    mysqli_stmt_close($stmt);
                }
            }

            if ($paymentMethod === 'online') {
                // Mock payment: no real gateway, just a row recording
                // that this order was paid for online, right away.
                $stmt = db_run(
                    "INSERT INTO payments (order_id, method, status, amount) VALUES (?, 'online', 'captured', ?)",
                    'id',
                    [$orderId, $total]
                );
                mysqli_stmt_close($stmt);
            }

            db_run('DELETE FROM cart_items WHERE user_id = ?', 'i', [$userId]);

            mysqli_commit($conn);

            // The order now exists with status 'placed' — this is the
            // handoff point to staff_orders.php, step 6.
            redirect('order_view.php?id=' . $orderId);
        }
    }
}

require 'header.php';
?>
<h1 class="h3 mb-3">Checkout</h1>

<?php if (!$storeOpen): ?>
    <p class="error">Sorry, the store is closed right now. Today's hours: <?= h($hoursValue) ?>.</p>
    <p><a href="cart.php">Back to cart</a></p>
<?php else: ?>

<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<table class="table table-striped align-middle">
    <tr><th>Product</th><th>Qty</th><th>Subtotal</th></tr>
    <?php foreach ($lines as $line): ?>
    <tr>
        <td><?= h($line['name']) ?></td>
        <td><?= (int) $line['qty'] ?></td>
        <td>Rs <?= h(number_format($line['price'] * $line['qty'], 2)) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<p><strong>Total: Rs <?= h(number_format($total, 2)) ?></strong></p>

<form method="post" action="checkout.php" class="col-sm-8">
    <h2 class="h5 mt-4">When?</h2>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="when" id="when_now" value="now" <?= $when === 'now' ? 'checked' : '' ?>>
        <label class="form-check-label" for="when_now">As soon as possible</label>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="when" id="when_schedule" value="schedule" <?= $when === 'schedule' ? 'checked' : '' ?>>
        <label class="form-check-label" for="when_schedule">Schedule for a later date</label>
    </div>
    <div class="mb-3">
        <label class="form-label">Delivery/pickup date (only used if "Schedule" is picked above)</label>
        <input type="date" name="scheduled_for" class="form-control" style="max-width:220px" min="<?= h($tomorrow) ?>" value="<?= h($scheduledFor) ?>">
    </div>

    <h2 class="h5 mt-4">Delivery or pickup?</h2>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="fulfilment" id="fulfilment_delivery" value="delivery" <?= $fulfilment === 'delivery' ? 'checked' : '' ?>>
        <label class="form-check-label" for="fulfilment_delivery">Delivery</label>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="fulfilment" id="fulfilment_pickup" value="pickup" <?= $fulfilment === 'pickup' ? 'checked' : '' ?>>
        <label class="form-check-label" for="fulfilment_pickup">Pickup (collect in store)</label>
    </div>

    <?php if ($addresses): ?>
        <div class="mb-3">
            <label class="form-label">Deliver to</label>
            <select name="address_id" class="form-select">
                <?php foreach ($addresses as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $addressId === (int) $a['id'] ? 'selected' : '' ?>>
                        <?= h($a['label']) ?> &mdash; <?= h($a['line1']) ?><?= $a['line2'] ? ', ' . h($a['line2']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php else: ?>
        <p>You have no saved addresses. <a href="addresses.php">Add one</a> to choose delivery, or pick pickup above.</p>
    <?php endif; ?>

    <h2 class="h5 mt-4">Payment</h2>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="payment_method" id="payment_cod" value="cod" <?= $paymentMethod === 'cod' ? 'checked' : '' ?>>
        <label class="form-check-label" for="payment_cod">Cash on delivery</label>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="radio" name="payment_method" id="payment_online" value="online" <?= $paymentMethod === 'online' ? 'checked' : '' ?>>
        <label class="form-check-label" for="payment_online">Pay online now</label>
    </div>

    <button type="submit" class="btn btn-primary">Place order</button>
</form>

<?php endif; ?>
<?php require 'footer.php'; ?>
