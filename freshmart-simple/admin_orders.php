<?php
/**
 * Staff tool: read-only history of EVERY order, any status, newest
 * first. staff_orders.php (step 6) only shows the ones still
 * waiting on a decision; this page is the full record for
 * oversight once orders are delivered or cancelled.
 */
require 'db.php';
require 'functions.php';
require_role('staff');

$orders = db_select(
    "SELECT o.id, o.status, o.total, o.created_at, o.scheduled_for, u.name, u.phone
     FROM orders o JOIN users u ON u.id = o.user_id
     ORDER BY o.id DESC"
);

require 'header.php';
?>
<h1 class="h3 mb-3">All orders</h1>
<table class="table table-striped align-middle">
    <tr><th>Order #</th><th>Customer</th><th>Placed</th><th>When</th><th>Status</th><th>Total</th></tr>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td><?= (int) $o['id'] ?></td>
        <td><?= h($o['name']) ?> (<?= h($o['phone']) ?>)</td>
        <td><?= h($o['created_at']) ?></td>
        <td><?= $o['scheduled_for'] ? h($o['scheduled_for']) : 'Now' ?></td>
        <td><?= h(ucfirst($o['status'])) ?></td>
        <td>Rs <?= h(number_format((float) $o['total'], 2)) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php require 'footer.php'; ?>
