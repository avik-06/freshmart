<?php
/**
 * PIPELINE STEP 5b — One order's detail + live status, for the
 * customer who placed it.
 *
 * SECURITY NOTE: the id in the URL (?id=123) is just a lookup key
 * a user can type or guess. The real access control is the
 * "AND user_id = ?" below — it makes it impossible to view another
 * customer's order just by changing the number in the URL.
 *
 * SELF-CANCEL: a customer can cancel their own order here, but only
 * while it's still 'placed' — once staff have accepted it, only
 * staff can cancel it (staff_orders.php). Same WHERE-guard-plus-
 * affected_rows pattern as that file's cancel action, so stock is
 * only ever given back for an order that genuinely was cancelled
 * just now.
 */
require 'db.php';
require 'functions.php';
require_login();

$userId = current_user()['id'];
$orderId = (int) ($_GET['id'] ?? $_POST['order_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    mysqli_begin_transaction($conn);

    $stmt = db_run(
        "UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'placed'",
        'ii',
        [$orderId, $userId]
    );
    $wasCancelled = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);

    if ($wasCancelled) {
        $items = db_select('SELECT product_id, qty FROM order_items WHERE order_id = ?', 'i', [$orderId]);
        foreach ($items as $item) {
            db_run('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?', 'ii', [$item['qty'], $item['product_id']]);
        }

        // If this was a scheduled order, drop its demand record too —
        // it's no longer anything staff need to plan for. For a
        // normal "now" order there are no scheduled_demand rows, so
        // this is a no-op.
        db_run('DELETE FROM scheduled_demand WHERE order_id = ?', 'i', [$orderId]);
    }

    mysqli_commit($conn);
    redirect('order_view.php?id=' . $orderId);
}

$order = db_select_one(
    'SELECT id, status, total, created_at, scheduled_for FROM orders WHERE id = ? AND user_id = ?',
    'ii',
    [$orderId, $userId]
);

require 'header.php';

if (!$order) {
    http_response_code(404);
    echo '<h1 class="h3 mb-3">Order not found</h1><p><a href="orders.php">Back to my orders</a></p>';
    require 'footer.php';
    exit();
}

$items = db_select(
    'SELECT oi.qty, oi.price, p.name
     FROM order_items oi JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?',
    'i',
    [$orderId]
);
?>
<h1 class="h3 mb-3">Order #<?= (int) $order['id'] ?></h1>
<p>Placed: <?= h($order['created_at']) ?> &mdash; Status: <strong><?= h(ucfirst($order['status'])) ?></strong></p>
<?php if ($order['scheduled_for']): ?>
    <p>Scheduled for: <strong><?= h($order['scheduled_for']) ?></strong></p>
<?php endif; ?>
<table class="table table-striped align-middle">
    <tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
    <?php foreach ($items as $i): ?>
    <tr>
        <td><?= h($i['name']) ?></td>
        <td><?= (int) $i['qty'] ?></td>
        <td>Rs <?= h(number_format((float) $i['price'], 2)) ?></td>
        <td>Rs <?= h(number_format($i['price'] * $i['qty'], 2)) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<p><strong>Total: Rs <?= h(number_format((float) $order['total'], 2)) ?></strong></p>
<?php if ($order['status'] === 'placed'): ?>
<form method="post" action="order_view.php?id=<?= (int) $order['id'] ?>">
    <input type="hidden" name="action" value="cancel">
    <button type="submit" class="btn btn-outline-danger">Cancel order</button>
</form>
<?php endif; ?>
<p><a href="orders.php">Back to my orders</a></p>
<?php require 'footer.php'; ?>
