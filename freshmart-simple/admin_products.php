<?php
/**
 * Staff tool: add a new product, or edit an existing one's name /
 * price / stock. One form does both jobs — if the URL has
 * ?edit=ID it is pre-filled with that product's current values and
 * the POST does an UPDATE; otherwise the POST does an INSERT.
 * Without this page, products could only be changed directly in
 * the database — this is the "main feature" that lets staff keep
 * the shop (step 2) stocked.
 */
require 'db.php';
require 'functions.php';
require_role('staff');

$editing = null;
if (isset($_GET['edit'])) {
    $editing = db_select_one('SELECT * FROM products WHERE id = ?', 'i', [(int) $_GET['edit']]);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $stock = (int) ($_POST['stock_qty'] ?? 0);
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($name === '' || $price <= 0) {
        $error = 'Name and a positive price are required.';
    } elseif ($productId) {
        db_run(
            'UPDATE products SET name = ?, price = ?, stock_qty = ? WHERE id = ?',
            'sdii',
            [$name, $price, $stock, $productId]
        );
        redirect('admin_products.php');
    } else {
        db_run(
            'INSERT INTO products (name, price, stock_qty) VALUES (?, ?, ?)',
            'sdi',
            [$name, $price, $stock]
        );
        redirect('admin_products.php');
    }
}

$products = db_select('SELECT id, name, price, stock_qty FROM products ORDER BY name');

require 'header.php';
?>
<h1 class="h3 mb-3">Manage products</h1>
<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<h2 class="h5"><?= $editing ? 'Edit product' : 'Add product' ?></h2>
<form method="post" action="admin_products.php" class="col-sm-6">
    <input type="hidden" name="product_id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" value="<?= h($editing['name'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Price</label>
        <input type="number" step="0.01" min="0.01" name="price" class="form-control" value="<?= h($editing['price'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Stock</label>
        <input type="number" min="0" name="stock_qty" class="form-control" value="<?= h($editing['stock_qty'] ?? 0) ?>" required>
    </div>
    <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add product' ?></button>
    <?php if ($editing): ?> <a href="admin_products.php" class="btn btn-link">Cancel edit</a><?php endif; ?>
</form>

<h2 class="h5 mt-4">All products</h2>
<table class="table table-striped table-hover align-middle">
    <tr><th>Name</th><th>Price</th><th>Stock</th><th></th></tr>
    <?php foreach ($products as $p): ?>
    <tr>
        <td><?= h($p['name']) ?></td>
        <td>Rs <?= h(number_format((float) $p['price'], 2)) ?></td>
        <td><?= (int) $p['stock_qty'] ?></td>
        <td><a href="admin_products.php?edit=<?= (int) $p['id'] ?>">Edit</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php require 'footer.php'; ?>
