<?php
/**
 * PIPELINE STEP 6 — Staff accepts and advances orders. This is the
 * "accept order" half of the pipeline that checkout.php's "place
 * order" step (4) hands off to. It's also the staff landing page
 * after login, so a small low-stock table sits right at the top —
 * whoever logs in sees what needs reordering before even opening
 * the order queue below.
 *
 * The order lifecycle in this demo is deliberately short:
 *     placed -> accepted -> delivered
 *     placed -> cancelled   accepted -> cancelled
 * Each button below is only allowed to move an order from one exact
 * status to the next one — never further, never backward — so
 * staff can't accidentally skip a step. Cancelling also gives the
 * stock back, in its own transaction, so a cancelled order never
 * leaves inventory looking sold when it never actually left the shop.
 */
require 'db.php';
require 'functions.php';
require_role('staff');

$lowStockThreshold = 15;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'accept') {
        // Only an order that is still 'placed' can become 'accepted'.
        db_run(
            "UPDATE orders SET status = 'accepted' WHERE id = ? AND status = 'placed'",
            'i',
            [$orderId]
        );
    } elseif ($action === 'deliver') {
        // Only an order that is 'accepted' can become 'delivered'.
        db_run(
            "UPDATE orders SET status = 'delivered' WHERE id = ? AND status = 'accepted'",
            'i',
            [$orderId]
        );
    } elseif ($action === 'cancel') {
        // Cancelling is allowed from either 'placed' or 'accepted'.
        // The UPDATE's WHERE clause tells us, via affected_rows,
        // whether the order really was in one of those states — so
        // stock is only ever returned for an order that genuinely
        // got cancelled just now, never for one that was already
        // delivered or cancelled before this click.
        mysqli_begin_transaction($conn);

        $stmt = db_run(
            "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status IN ('placed', 'accepted')",
            'i',
            [$orderId]
        );
        $wasCancelled = mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);

        if ($wasCancelled) {
            $items = db_select('SELECT product_id, qty FROM order_items WHERE order_id = ?', 'i', [$orderId]);
            foreach ($items as $item) {
                db_run(
                    'UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?',
                    'ii',
                    [$item['qty'], $item['product_id']]
                );
            }

            // If this was a scheduled order, drop its demand record
            // too — it's no longer anything to plan for. A normal
            // "now" order has no scheduled_demand rows, so this is a
            // no-op for it.
            db_run('DELETE FROM scheduled_demand WHERE order_id = ?', 'i', [$orderId]);
        }

        mysqli_commit($conn);
    }
    redirect('staff_orders.php');
}

// Simple table, no admin page of its own: any product at or below
// the threshold shows up here so staff see it without hunting for it.
$lowStock = db_select(
    'SELECT name, stock_qty FROM products WHERE stock_qty <= ? ORDER BY stock_qty',
    'i',
    [$lowStockThreshold]
);

// Only orders that still need a staff decision — delivered and
// cancelled orders move to admin_orders.php's full history instead.
$orders = db_select(
    "SELECT o.id, o.status, o.total, o.created_at, o.scheduled_for, u.name, u.phone
     FROM orders o JOIN users u ON u.id = o.user_id
     WHERE o.status IN ('placed', 'accepted')
     ORDER BY o.created_at"
);

require 'header.php';
?>
<h1 class="h3 mb-3">Orders to action</h1>

<h2 class="h5">Low stock</h2>
<?php if (!$lowStock): ?>
    <p>Every product has more than <?= (int) $lowStockThreshold ?> in stock.</p>
<?php else: ?>
<table class="table table-striped table-sm align-middle">
    <tr><th>Product</th><th>Stock left</th></tr>
    <?php foreach ($lowStock as $p): ?>
    <tr>
        <td><?= h($p['name']) ?></td>
        <td class="error"><?= (int) $p['stock_qty'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<h2 class="h5 mt-4">Waiting on staff</h2>
<?php if (!$orders): ?>
    <p>Nothing waiting right now.</p>
<?php else: ?>
<table class="table table-striped table-hover align-middle">
    <tr><th>Order #</th><th>Customer</th><th>Placed</th><th>When</th><th>Status</th><th>Total</th><th></th></tr>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td><?= (int) $o['id'] ?></td>
        <td><?= h($o['name']) ?> (<?= h($o['phone']) ?>)</td>
        <td><?= h($o['created_at']) ?></td>
        <td><?= $o['scheduled_for'] ? h($o['scheduled_for']) : 'Now' ?></td>
        <td><?= h(ucfirst($o['status'])) ?></td>
        <td>Rs <?= h(number_format((float) $o['total'], 2)) ?></td>
        <td>
            <form method="post" action="staff_orders.php" class="d-flex gap-2">
                <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                <?php if ($o['status'] === 'placed'): ?>
                    <button type="submit" name="action" value="accept" class="btn btn-primary btn-sm">Accept</button>
                <?php else: ?>
                    <button type="submit" name="action" value="deliver" class="btn btn-primary btn-sm">Mark delivered</button>
                <?php endif; ?>
                <button type="submit" name="action" value="cancel" class="btn btn-outline-danger btn-sm">Cancel</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require 'footer.php'; ?>
