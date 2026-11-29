<?php
// Printable official receipt (simulated).
require __DIR__ . '/../lib/bootstrap.php';

$root = '../';
$user = require_cashier($root);
$id = (int)($_GET['id'] ?? 0);
$a = find_assessment($id);
$payment = $a ? assessment_payment($id) : null;
if (!$payment) {
    flash('error', 'No payment recorded for that assessment.');
    redirect('index.php');
}
$items = assessment_items($id);
$pageTitle = $payment['or_number'];
require __DIR__ . '/../partials/header.php';
?>
<main class="page">
  <div class="card receipt">
    <div class="center">
      <div class="login-logo">EcD</div>
      <h2 style="margin:4px 0 0"><?= e(config('university')) ?></h2>
      <p class="muted small" style="margin:2px 0 12px">Official Receipt · sample only, payment simulated</p>
      <div class="amount-due" style="font-size:20px"><?= e($payment['or_number']) ?></div>
    </div>
    <div class="line"><span class="muted">Date</span><span><?= e(date('M j, Y g:i A', strtotime($payment['paid_at']))) ?></span></div>
    <div class="line"><span class="muted">Received from</span><span><?= e($a['student_name']) ?> (<?= e($a['student_no']) ?>)</span></div>
    <div class="line"><span class="muted">Term</span><span><?= e($a['term']) ?></span></div>
    <div class="line"><span class="muted">Assessment</span><span><?= e($a['assessment_no']) ?></span></div>
    <?php foreach ($items as $i): ?>
      <div class="line"><span><?= e($i['label']) ?></span><span><?= peso($i['amount']) ?></span></div>
    <?php endforeach; ?>
    <div class="line"><strong>Total paid</strong><strong><?= peso($payment['amount_paid']) ?></strong></div>
    <div class="line"><span class="muted">Amount received</span><span><?= peso($payment['amount_tendered']) ?></span></div>
    <div class="line"><span class="muted">Change</span><span><?= peso($payment['change_due']) ?></span></div>
    <div class="line"><span class="muted">Method</span><span><?= e($payment['method']) ?><?= $payment['reference_no'] ? ' · ' . e($payment['reference_no']) : '' ?></span></div>
    <div class="line" style="border:0"><span class="muted">Cashier</span><span><?= e($payment['cashier_name']) ?></span></div>
    <div class="row row-end no-print" style="margin-top:14px">
      <button class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
