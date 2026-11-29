<?php
// Cashier: fee rules, API on/off switch (to test Requirement 4), and recent activity.
require __DIR__ . '/../lib/bootstrap.php';

$root = '../';
$user = require_cashier($root);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'fees') {
        $fields = ['tuition_per_unit' => 'Tuition per unit', 'laboratory_fee' => 'Laboratory fee', 'miscellaneous_fee' => 'Miscellaneous fee'];
        foreach ($fields as $key => $label) {
            $v = $_POST[$key] ?? '';
            if (!is_numeric($v) || (float)$v < 0 || (float)$v > 100000) {
                flash('error', $label . ' must be a number from 0 to 100,000.');
                redirect('settings.php');
            }
        }
        foreach ($fields as $key => $label) {
            save_setting($key, number_format((float)$_POST[$key], 2, '.', ''));
        }
        audit('Updated fee rules', sprintf('tuition %s/unit, lab %s, misc %s', $_POST['tuition_per_unit'], $_POST['laboratory_fee'], $_POST['miscellaneous_fee']), $user);
        flash('success', 'Fee rules saved. They apply to new assessments only.');
    } elseif ($action === 'api') {
        $online = ($_POST['online'] ?? '') === '1';
        save_setting('api_online', $online ? '1' : '0');
        audit($online ? 'API turned on' : 'API turned off', null, $user);
        flash('success', $online ? 'API is online. The portal can send enrollments again.' : 'API is offline. The portal will show Pending + Retry for new enrollments.');
    }
    redirect('settings.php');
}

$rules = fee_rules();
$online = api_online();
$log = db_all('SELECT actor, action, details, created_at FROM audit_log ORDER BY id DESC LIMIT 15');

$pageTitle = 'Settings';
$active = 'settings';
require __DIR__ . '/../partials/header.php';
?>
<main class="page page-wide">
  <h1>Settings</h1>
  <div class="grid-pay" style="grid-template-columns:1fr 1fr">
    <div class="card">
      <h2>Fee rules</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="fees">
        <div class="field"><label for="t">Tuition per unit (₱)</label>
          <input class="input" id="t" name="tuition_per_unit" type="number" step="0.01" min="0" value="<?= e(number_format($rules['tuition_per_unit'], 2, '.', '')) ?>"></div>
        <div class="field"><label for="l">Laboratory fee (₱) · charged once if any subject has a lab</label>
          <input class="input" id="l" name="laboratory_fee" type="number" step="0.01" min="0" value="<?= e(number_format($rules['laboratory_fee'], 2, '.', '')) ?>"></div>
        <div class="field"><label for="m">Miscellaneous fees (₱)</label>
          <input class="input" id="m" name="miscellaneous_fee" type="number" step="0.01" min="0" value="<?= e(number_format($rules['miscellaneous_fee'], 2, '.', '')) ?>"></div>
        <button class="btn btn-primary">Save fee rules</button>
      </form>
    </div>

    <div class="card">
      <h2>API connection</h2>
      <p style="margin:0 0 12px">Status: <?= $online ? '<span class="chip chip-success">● Online</span>' : '<span class="chip chip-danger">✕ Offline</span>' ?></p>
      <p class="muted small">Turn the API off to simulate the Cashiering System being down. The portal still saves new enrollments and shows students a Pending status with Retry.</p>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="api">
        <input type="hidden" name="online" value="<?= $online ? '0' : '1' ?>">
        <button class="btn <?= $online ? 'btn-outline' : 'btn-primary' ?>"><?= $online ? 'Simulate outage (turn API off)' : 'Bring API back online' ?></button>
      </form>
    </div>
  </div>

  <div class="card" style="margin-top:12px">
    <h2>Recent activity</h2>
    <table class="table">
      <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th></tr></thead>
      <tbody>
      <?php foreach ($log as $l): ?>
        <tr><td class="small"><?= e(date('M j, g:i A', strtotime($l['created_at']))) ?></td><td><?= e($l['actor']) ?></td><td><?= e($l['action']) ?></td><td class="small muted"><?= e($l['details']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$log): ?><tr><td colspan="4" class="muted">No activity yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
