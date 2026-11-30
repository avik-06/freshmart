<?php
/**
 * Staff tool: read-only view of every scheduled order line, grouped
 * by delivery date, so staff can see what's been promised before
 * the day arrives. This is purely a visibility list — nothing here
 * limits how much can be scheduled against a given day; checkout.php
 * never checks this table before accepting a scheduled order.
 */
require 'db.php';
require 'functions.php';
require_role('staff');

$rows = db_select(
    'SELECT sd.for_date, p.name, sd.qty, o.id AS order_id, u.name AS customer_name
     FROM scheduled_demand sd
     JOIN products p ON p.id = sd.product_id
     JOIN orders o ON o.id = sd.order_id
     JOIN users u ON u.id = o.user_id
     ORDER BY sd.for_date, p.name'
);

require 'header.php';
?>
<h1 class="h3 mb-3">Scheduled demand</h1>
<?php if (!$rows): ?>
    <p>No orders have been scheduled for a future date yet.</p>
<?php else: ?>
<table class="table table-striped align-middle">
    <tr><th>Date</th><th>Product</th><th>Qty</th><th>Order #</th><th>Customer</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><?= h($r['for_date']) ?></td>
        <td><?= h($r['name']) ?></td>
        <td><?= (int) $r['qty'] ?></td>
        <td><a href="admin_orders.php"><?= (int) $r['order_id'] ?></a></td>
        <td><?= h($r['customer_name']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require 'footer.php'; ?>
