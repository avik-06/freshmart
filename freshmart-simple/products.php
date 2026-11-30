<?php
/**
 * PIPELINE STEP 2 — Browse products (the shop / home page).
 * Anyone can look; "Add to cart" posts to cart.php, which itself
 * demands a logged-in customer (so a guest clicking it is sent to
 * login.php first, then can come straight back here).
 */
require 'db.php';
require 'functions.php';

$products = db_select('SELECT id, name, price, stock_qty FROM products ORDER BY name');

require 'header.php';
?>
<h1 class="h3 mb-3">Products</h1>
<div class="product-grid">
    <?php foreach ($products as $p): ?>
    <div class="product-box">
        <p class="product-name"><?= h($p['name']) ?></p>
        <p class="product-price">Rs <?= h(number_format((float) $p['price'], 2)) ?></p>
        <p class="product-stock"><?= $p['stock_qty'] > 0 ? (int) $p['stock_qty'] . ' left' : 'Out of stock' ?></p>
        <?php if ($p['stock_qty'] > 0): ?>
        <form method="post" action="cart.php" class="d-flex gap-2">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
            <input type="number" name="qty" value="1" min="1" max="<?= (int) $p['stock_qty'] ?>" class="form-control form-control-sm" style="width:70px">
            <button type="submit" class="btn btn-primary btn-sm">Add to cart</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>
