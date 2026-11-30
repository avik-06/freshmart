<?php
/**
 * PIPELINE STEP 3 — The cart.
 * Cart lines live in the cart_items table keyed by (user_id,
 * product_id) — not in the PHP session — so a customer's cart is
 * still there if they log out and back in later.
 *
 * One file, three POST actions, told apart by a hidden "action"
 * field in each form:
 *   action=add    products.php's "Add to cart" button lands here
 *   action=update change a line's quantity
 *   action=remove delete a line
 * A plain GET (no action) just shows the current cart.
 */
require 'db.php';
require 'functions.php';
require_login();

$userId = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'add') {
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        // "Upsert": if this product is already in the cart, add to
        // its quantity instead of making a second row for it.
        db_run(
            'INSERT INTO cart_items (user_id, product_id, qty) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE qty = qty + ?',
            'iiii',
            [$userId, $productId, $qty, $qty]
        );
    } elseif ($action === 'update') {
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        db_run(
            'UPDATE cart_items SET qty = ? WHERE user_id = ? AND product_id = ?',
            'iii',
            [$qty, $userId, $productId]
        );
        redirect('cart.php');
    } elseif ($action === 'remove') {
        db_run(
            'DELETE FROM cart_items WHERE user_id = ? AND product_id = ?',
            'ii',
            [$userId, $productId]
        );
    }
    redirect('products.php');
}

// Join cart_items -> products so each line can show a current name,
// price and stock level (not whatever was true when it was added).
$lines = db_select(
    'SELECT ci.product_id, ci.qty, p.name, p.price, p.stock_qty
     FROM cart_items ci JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?',
    'i',
    [$userId]
);

$total = 0;
foreach ($lines as $line) {
    $total += $line['price'] * $line['qty'];
}

require 'header.php';
?>
<h1 class="h3 mb-3">Your cart</h1>
<?php if (!$lines): ?>
    <p>Your cart is empty. <a href="products.php">Go shopping</a>.</p>
<?php else: ?>
<table class="table table-striped table-hover align-middle">
    <tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr>
    <?php foreach ($lines as $line): ?>
    <tr>
        <td>
            <?= h($line['name']) ?>
            <?php if ($line['qty'] > $line['stock_qty']): ?>
                <span class="error">(only <?= (int) $line['stock_qty'] ?> in stock)</span>
            <?php endif; ?>
        </td>
        <td>Rs <?= h(number_format((float) $line['price'], 2)) ?></td>
        <td>
            <form method="post" action="cart.php" class="d-flex gap-2">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?= (int) $line['product_id'] ?>">
                <input type="number" name="qty" value="<?= (int) $line['qty'] ?>" min="1" class="form-control form-control-sm" style="width:70px">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Update</button>
            </form>
        </td>
        <td>Rs <?= h(number_format($line['price'] * $line['qty'], 2)) ?></td>
        <td>
            <form method="post" action="cart.php">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int) $line['product_id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<p><strong>Total: Rs <?= h(number_format($total, 2)) ?></strong></p>
<a href="checkout.php" class="btn btn-primary">Checkout</a>
<?php endif; ?>
<?php require 'footer.php'; ?>
