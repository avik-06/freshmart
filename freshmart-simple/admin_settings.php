<?php
/**
 * Staff tool: edit the store's opening hours for each day of the
 * week. checkout.php reads these same seven settings rows to decide
 * whether to let a customer place an order right now.
 */
require 'db.php';
require 'functions.php';
require_role('staff');

$days = [
    'mon' => 'Monday',
    'tue' => 'Tuesday',
    'wed' => 'Wednesday',
    'thu' => 'Thursday',
    'fri' => 'Friday',
    'sat' => 'Saturday',
    'sun' => 'Sunday',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($days as $key => $label) {
        $value = trim($_POST[$key] ?? '') ?: 'closed';
        db_run(
            'UPDATE settings SET `value` = ? WHERE `key` = ?',
            'ss',
            [$value, "store.hours.$key"]
        );
    }
    redirect('admin_settings.php');
}

$rows = db_select("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'store.hours.%'");
$hours = [];
foreach ($rows as $row) {
    $hours[str_replace('store.hours.', '', $row['key'])] = $row['value'];
}

require 'header.php';
?>
<h1 class="h3 mb-3">Store hours</h1>
<p>Each day is either <code>closed</code> or a range like <code>07:00-22:00</code>. Customers can only place an order while today's range covers the current time.</p>
<form method="post" action="admin_settings.php" class="col-sm-6">
    <?php foreach ($days as $key => $label): ?>
        <div class="mb-3">
            <label class="form-label"><?= h($label) ?></label>
            <input type="text" name="<?= h($key) ?>" class="form-control" value="<?= h($hours[$key] ?? 'closed') ?>">
        </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary">Save hours</button>
</form>
<?php require 'footer.php'; ?>
