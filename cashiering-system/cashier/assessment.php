<?php
// Cashier: one assessment — record the payment, see the OR, resend to the portal.
require __DIR__ . '/../lib/bootstrap.php';

$root = '../';
$user = require_cashier($root);
$id = (int)($_GET['id'] ?? 0);
$a = find_assessment($id);
if (!$a) {
    flash('error', 'Assessment not found.');
    redirect('index.php');
}

$error = null;
$form = ['amount' => '', 'method' => 'Cash', 'reference_no' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'pay') {
        $form = [
            'amount'       => trim((string)($_POST['amount'] ?? '')),
            'method'       => (string)($_POST['method'] ?? 'Cash'),
            'reference_no' => trim((string)($_POST['reference_no'] ?? '')),
        ];
        [$payment, $error] = record_payment($id, $form['amount'], $form['method'], $form['reference_no'], $user);
        if (!$error) {
            $msg = 'Payment recorded. OR number ' . $payment['or_number'] . '.';
            if ((float)$payment['change_due'] > 0) {
                $msg .= ' Change: ' . peso($payment['change_due']) . '.';
            }
            $fresh = find_assessment($id);
            if (!$fresh['portal_notified']) {
                $msg .= ' The portal could not be updated right away; it will pick up the payment on its next check.';
            }
            flash('success', $msg);
            redirect('assessment.php?id=' . $id);
        }
    } elseif ($action === 'notify') {
        $ok = notify_portal($id);
        audit('Resent payment to portal', $a['assessment_no'] . ($ok ? ' · ok' : ' · failed'), $user);
        flash($ok ? 'success' : 'error', $ok ? 'The Registration Portal was updated.' : 'Still cannot reach the Registration Portal. Try again later.');
        redirect('assessment.php?id=' . $id);
    }
}

$a = find_assessment($id);
$items = assessment_items($id);
$subjects = assessment_subjects($id);
$payment = assessment_payment($id);

$pageTitle = $a['assessment_no'];
$active = 'assessments';
require __DIR__ . '/../partials/header.php';
?>
<main class="page page-wide">
  <p style="margin:0 0 8px"><a href="index.php" class="small">← Back to assessments</a></p>
  <div class="row" style="margin-bottom:14px">
    <h1 style="margin:0"><?= e($a['assessment_no']) ?></h1>
    <?= $a['status'] === 'paid' ? '<span class="chip chip-success">● Paid</span>' : '<span class="chip">○ Unpaid</span>' ?>
  </div>
  <?php if ($error): ?><div class="alert alert-danger">⚠ <?= e($error) ?></div><?php endif; ?>

  <div class="grid-pay">
    <div>
      <div class="card" style="margin-bottom:12px">
        <div class="kv" style="grid-template-columns:130px 1fr">
          <div class="muted">Student</div><div><strong><?= e($a['student_name']) ?></strong></div>
          <div class="muted">Student ID</div><div><?= e($a['student_no']) ?> · <?= e($a['program']) ?><?= $a['year_level'] ? ' ' . (int)$a['year_level'] : '' ?></div>
          <div class="muted">Term</div><div><?= e($a['term']) ?></div>
          <div class="muted">Enrollment ref</div><div><?= e($a['enrollment_ref']) ?></div>
          <div class="muted">Received</div><div><?= e(date('M j, Y g:i A', strtotime($a['created_at']))) ?></div>
        </div>
      </div>

      <div class="card" style="margin-bottom:12px">
        <h2>Fee assessment</h2>
        <table class="table">
          <thead><tr><th>Item</th><th class="num">Amount</th></tr></thead>
          <tbody>
          <?php foreach ($items as $i): ?>
            <tr><td><?= e($i['label']) ?></td><td class="num"><?= peso($i['amount']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td>Total amount</td><td class="num"><?= peso($a['total']) ?></td></tr></tfoot>
        </table>
      </div>

      <div class="card">
        <h2>Subjects</h2>
        <table class="table">
          <thead><tr><th>Code</th><th>Title</th><th>Schedule</th><th>Lab</th><th class="num">Units</th></tr></thead>
          <tbody>
          <?php foreach ($subjects as $s): ?>
            <tr><td><?= e($s['code']) ?></td><td><?= e($s['title']) ?></td><td><?= e($s['schedule']) ?></td><td><?= $s['has_lab'] ? 'Yes' : '—' ?></td><td class="num"><?= (int)$s['units'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td colspan="4">Total units</td><td class="num"><?= (int)$a['total_units'] ?></td></tr></tfoot>
        </table>
      </div>
    </div>

    <div class="card">
    <?php if (!$payment): ?>
      <div class="muted small">Amount due</div>
      <div class="amount-due"><?= peso($a['total']) ?></div>
      <form method="post" id="pay-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="pay">
        <div class="field">
          <label for="method">Payment method</label>
          <select class="input" id="method" name="method">
            <?php foreach (['Cash', 'GCash', 'Card'] as $m): ?>
              <option <?= $form['method'] === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="amount">Amount received (₱)</label>
          <input class="input <?= $error ? 'invalid' : '' ?>" id="amount" name="amount" type="number" step="0.01" inputmode="decimal"
                 value="<?= e($form['amount'] !== '' ? $form['amount'] : number_format((float)$a['total'], 2, '.', '')) ?>" required>
          <div class="small muted" id="change-line" style="margin-top:6px"></div>
        </div>
        <div class="field <?= $form['method'] === 'Cash' ? 'hidden' : '' ?>" id="ref-field">
          <label for="reference_no">Reference number</label>
          <input class="input" id="reference_no" name="reference_no" value="<?= e($form['reference_no']) ?>" placeholder="GCash / card reference">
        </div>
        <button class="btn btn-primary btn-block" type="button" id="pay-btn">Record payment</button>
      </form>
    <?php else: ?>
      <div class="center">
        <div class="big-check">✓</div>
        <h2 style="margin-bottom:4px">Paid</h2>
        <p class="muted small" style="margin-top:0"><?= e($payment['or_number']) ?></p>
      </div>
      <div class="kv" style="grid-template-columns:110px 1fr;margin-bottom:14px">
        <div class="muted">Amount paid</div><div><strong><?= peso($payment['amount_paid']) ?></strong></div>
        <div class="muted">Received</div><div><?= peso($payment['amount_tendered']) ?></div>
        <div class="muted">Change</div><div><?= peso($payment['change_due']) ?></div>
        <div class="muted">Method</div><div><?= e($payment['method']) ?><?= $payment['reference_no'] ? ' · ' . e($payment['reference_no']) : '' ?></div>
        <div class="muted">Cashier</div><div><?= e($payment['cashier_name']) ?></div>
        <div class="muted">Date</div><div><?= e(date('M j, Y g:i A', strtotime($payment['paid_at']))) ?></div>
        <div class="muted">Portal</div>
        <div><?= $a['portal_notified'] ? '<span class="chip chip-success">✓ Updated</span>' : '<span class="chip chip-pending">• Not yet updated</span>' ?></div>
      </div>
      <a class="btn btn-primary btn-block" href="receipt.php?id=<?= (int)$a['id'] ?>" target="_blank">Print official receipt</a>
      <?php if (!$a['portal_notified']): ?>
        <form method="post" style="margin-top:8px">
          <?= csrf_field() ?><input type="hidden" name="action" value="notify">
          <button class="btn btn-outline btn-block">Resend to portal</button>
        </form>
        <?php if ($a['portal_error']): ?><p class="muted small"><?= e($a['portal_error']) ?></p><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    </div>
  </div>
</main>

<?php if (!$payment): ?>
<div class="overlay hidden" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
  <div class="modal">
    <h2 id="confirm-title">Record this payment?</h2>
    <p style="margin:0" id="confirm-text"></p>
    <div class="modal-actions">
      <button class="btn btn-outline" id="confirm-cancel" type="button">Cancel</button>
      <button class="btn btn-primary" id="confirm-ok" type="button">Record payment</button>
    </div>
  </div>
</div>
<script>
(() => {
  const total = <?= json_encode((float)$a['total']) ?>;
  const studentName = <?= json_encode($a['student_name'], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const peso = (n) => '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const amount = document.getElementById('amount');
  const method = document.getElementById('method');
  const refField = document.getElementById('ref-field');
  const changeLine = document.getElementById('change-line');
  const modal = document.getElementById('confirm-modal');

  const maxChange = <?= json_encode((float)config('max_change', 1000)) ?>;

  // Returns an error message, or '' if the amount looks right.
  // The server checks everything again; this only stops mistakes early.
  function problem() {
    const v = parseFloat(amount.value);
    if (!(v > 0)) return 'Amount must be greater than zero.';
    if (v < total) return 'Short by ' + peso(total - v) + '.';
    if (method.value === 'Cash' && v - total >= maxChange) return 'Amount is too high (change would be ' + peso(v - total) + '). Check the amount.';
    if (method.value !== 'Cash' && Math.abs(v - total) > 0.009) return method.value + ' payments must be the exact total (' + peso(total) + ').';
    return '';
  }

  function update() {
    refField.classList.toggle('hidden', method.value === 'Cash');
    const err = problem();
    const v = parseFloat(amount.value);
    changeLine.textContent = err || 'Change: ' + peso(v - total);
    changeLine.style.color = err ? 'var(--danger)' : '';
    amount.classList.toggle('invalid', !!err);
  }
  amount.addEventListener('input', update);
  method.addEventListener('change', update);
  update();

  document.getElementById('pay-btn').addEventListener('click', () => {
    if (problem()) { update(); amount.focus(); return; }
    document.getElementById('confirm-text').textContent =
      `${method.value} payment of ${peso(parseFloat(amount.value))} for ${studentName}. You can't undo this.`;
    modal.classList.remove('hidden');
  });
  document.getElementById('confirm-cancel').addEventListener('click', () => modal.classList.add('hidden'));
  document.getElementById('confirm-ok').addEventListener('click', () => document.getElementById('pay-form').submit());
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
