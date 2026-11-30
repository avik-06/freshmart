<?php
/**
 * PIPELINE STEP 5a — Customer's order history (list only —
 * order_view.php shows one order's detail).
 * The WHERE user_id = ? below is what makes sure a customer only
 * ever sees their own orders, never anyone else's.
 */
require 'db.php';
require 'functions.php';
require_login();

$userId = current_user()['id'];

$orders = db_select(
    'SELECT id, status, total, created_at FROM orders WHERE user_id = ? ORDER BY id DESC',
    'i',
    [$userId]
);

require 'header.php';
?>
<h1 class="h3 mb-3">My orders</h1>
<?php if (!$orders): ?>
    <p>No orders yet. <a href="products.php">Start shopping</a>.</p>
<?php else: ?>
<table class="table table-striped table-hover align-middle">
    <tr><th>Order #</th><th>Placed</th><th>Status</th><th>Total</th><th></th></tr>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td><?= (int) $o['id'] ?></td>
        <td><?= h($o['created_at']) ?></td>
        <td><?= h(ucfirst($o['status'])) ?></td>
        <td>Rs <?= h(number_format((float) $o['total'], 2)) ?></td>
        <td><a href="order_view.php?id=<?= (int) $o['id'] ?>">View</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require 'footer.php'; ?>
