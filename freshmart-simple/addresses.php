<?php
/**
 * Address book — add, list, and set a default delivery address.
 * Reached two ways:
 *   - right after registering (register.php redirects here with
 *     ?first=1, which shows a "Skip for now" link to products.php)
 *   - any time via the "My Addresses" nav link, or from checkout.php
 *     when a customer picks "Delivery" but has no address saved yet.
 *
 * CLASH CHECK: before inserting, we look for an address with the
 * same line1 already saved under THIS account, and refuse to save
 * a second copy of it. (We don't check other accounts — two people
 * living at the same place is normal, e.g. housemates with separate
 * logins.)
 */
require 'db.php';
require 'functions.php';
require_login();

$userId = current_user()['id'];
$isFirstVisit = isset($_GET['first']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $label = trim($_POST['label'] ?? '');
    $line1 = trim($_POST['line1'] ?? '');
    $line2 = trim($_POST['line2'] ?? '');

    if ($label === '' || $line1 === '') {
        $error = 'Label and address line 1 are required.';
    } else {
        // The clash check itself: same account, same line1.
        $existing = db_select_one(
            'SELECT id FROM addresses WHERE user_id = ? AND line1 = ?',
            'is',
            [$userId, $line1]
        );
        if ($existing) {
            $error = 'You already have this address saved.';
        } else {
            // The first address on an account becomes the default
            // automatically; later ones need "Set default" below.
            $addressCount = (int) db_select_one(
                'SELECT COUNT(*) AS n FROM addresses WHERE user_id = ?',
                'i',
                [$userId]
            )['n'];
            $makeDefault = $addressCount === 0 ? 1 : 0;

            db_run(
                'INSERT INTO addresses (user_id, label, line1, line2, is_default) VALUES (?, ?, ?, ?, ?)',
                'isssi',
                [$userId, $label, $line1, $line2 !== '' ? $line2 : null, $makeDefault]
            );

            redirect($isFirstVisit ? 'products.php' : 'addresses.php');
        }
    }
}

if (isset($_GET['default'])) {
    // The WHERE here only ever touches THIS account's own rows, so
    // the id in the URL can't be used to change someone else's
    // default address.
    db_run(
        'UPDATE addresses SET is_default = (id = ?) WHERE user_id = ?',
        'ii',
        [(int) $_GET['default'], $userId]
    );
    redirect('addresses.php');
}

$addresses = db_select(
    'SELECT id, label, line1, line2, is_default FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id',
    'i',
    [$userId]
);

require 'header.php';
?>
<h1 class="h3 mb-3">Your addresses</h1>
<?php if ($isFirstVisit): ?>
    <p>Add a delivery address now, or <a href="products.php">skip for now</a> and add one later.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<?php if ($addresses): ?>
<table class="table table-striped align-middle">
    <tr><th>Label</th><th>Address</th><th></th></tr>
    <?php foreach ($addresses as $a): ?>
    <tr>
        <td><?= h($a['label']) ?><?= $a['is_default'] ? ' <strong>(default)</strong>' : '' ?></td>
        <td><?= h($a['line1']) ?><?= $a['line2'] ? ', ' . h($a['line2']) : '' ?></td>
        <td><?php if (!$a['is_default']): ?><a href="addresses.php?default=<?= (int) $a['id'] ?>">Set default</a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php else: ?>
    <p>No addresses saved yet.</p>
<?php endif; ?>

<h2 class="h5 mt-4">Add an address</h2>
<form method="post" action="addresses.php<?= $isFirstVisit ? '?first=1' : '' ?>" class="col-sm-6">
    <div class="mb-3">
        <label class="form-label">Label (e.g. Home, Work)</label>
        <input type="text" name="label" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Address line 1</label>
        <input type="text" name="line1" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Address line 2 (optional)</label>
        <input type="text" name="line2" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">Save address</button>
</form>
<?php require 'footer.php'; ?>
