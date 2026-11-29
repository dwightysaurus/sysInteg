<?php
// Cashier: list of fee assessments received from the Registration Portal.
require __DIR__ . '/../lib/bootstrap.php';

$root = '../';
$user = require_cashier($root);

$filter = in_array($_GET['filter'] ?? '', ['all', 'unpaid', 'paid'], true) ? $_GET['filter'] : 'unpaid';
$q = trim((string)($_GET['q'] ?? ''));
$rows = list_assessments($filter, $q);

$stats = db_one(
    "SELECT SUM(a.status = 'unpaid') AS unpaid_count,
            COALESCE(SUM(CASE WHEN a.status = 'unpaid' THEN a.total END), 0) AS unpaid_total,
            SUM(DATE(p.paid_at) = CURDATE()) AS paid_today,
            COALESCE(SUM(CASE WHEN DATE(p.paid_at) = CURDATE() THEN p.amount_paid END), 0) AS collected_today,
            SUM(a.status = 'paid' AND a.portal_notified = 0) AS not_notified
       FROM assessments a LEFT JOIN payments p ON p.assessment_id = a.id"
);

$pageTitle = 'Assessments';
$active = 'assessments';
require __DIR__ . '/../partials/header.php';
$link = fn($f) => 'index.php?' . http_build_query(['filter' => $f, 'q' => $q]);
?>
<main class="page page-wide">
  <div class="row" style="margin-bottom:14px">
    <h1 style="margin:0">Fee assessments</h1>
    <span class="spacer"></span>
    <?php if (api_online()): ?>
      <span class="chip chip-success">● API online</span>
    <?php else: ?>
      <a class="chip chip-danger" href="settings.php" style="text-decoration:none">✕ API offline — portal can't reach us</a>
    <?php endif; ?>
  </div>

  <div class="stats">
    <div class="card stat"><div class="muted small">Waiting for payment</div><div class="value"><?= (int)$stats['unpaid_count'] ?></div><div class="small"><span class="chip">○ Unpaid</span></div></div>
    <div class="card stat"><div class="muted small">Total amount due</div><div class="value"><?= peso($stats['unpaid_total']) ?></div><div class="small muted">from unpaid assessments</div></div>
    <div class="card stat"><div class="muted small">Paid today</div><div class="value"><?= (int)$stats['paid_today'] ?></div><div class="small"><span class="chip chip-success">● Paid</span></div></div>
    <div class="card stat"><div class="muted small">Collected today</div><div class="value"><?= peso($stats['collected_today']) ?></div><div class="small muted"><?= date('M j, Y') ?></div></div>
  </div>

  <?php if ((int)$stats['not_notified'] > 0): ?>
    <div class="alert">⚠ <?= (int)$stats['not_notified'] ?> paid assessment(s) have not reached the Registration Portal yet. Open them and click <strong>Resend to portal</strong>.</div>
  <?php endif; ?>

  <div class="card">
    <form class="row" method="get" style="margin-bottom:12px">
      <div class="filters">
        <a class="<?= $filter === 'unpaid' ? 'active' : '' ?>" href="<?= e($link('unpaid')) ?>">Unpaid</a>
        <a class="<?= $filter === 'paid' ? 'active' : '' ?>" href="<?= e($link('paid')) ?>">Paid</a>
        <a class="<?= $filter === 'all' ? 'active' : '' ?>" href="<?= e($link('all')) ?>">All</a>
      </div>
      <span class="spacer"></span>
      <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <input class="input" name="q" value="<?= e($q) ?>" placeholder="Search name, student no., reference or OR" style="max-width:320px">
      <button class="btn btn-outline">Search</button>
    </form>
    <table class="table">
      <thead><tr><th>Assessment</th><th>Student</th><th>Enrollment ref</th><th>Units</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="muted">
          <?= $q !== '' ? 'No assessments match your search.' : ($filter === 'unpaid' ? 'No unpaid assessments. New ones appear here when students submit their enrollment.' : 'No assessments yet.') ?>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['assessment_no']) ?></strong><div class="muted small"><?= e(date('M j, g:i A', strtotime($r['created_at']))) ?></div></td>
          <td><?= e($r['student_name']) ?><div class="muted small"><?= e($r['student_no']) ?> · <?= e($r['program']) ?></div></td>
          <td class="small"><?= e($r['enrollment_ref']) ?></td>
          <td><?= (int)$r['total_units'] ?></td>
          <td class="num"><?= peso($r['total']) ?></td>
          <td>
            <?php if ($r['status'] === 'paid'): ?>
              <span class="chip chip-success">● Paid</span><div class="muted small"><?= e($r['or_number']) ?></div>
            <?php else: ?>
              <span class="chip">○ Unpaid</span>
            <?php endif; ?>
          </td>
          <td class="num">
            <a class="btn btn-sm <?= $r['status'] === 'paid' ? 'btn-outline' : 'btn-primary' ?>" href="assessment.php?id=<?= (int)$r['id'] ?>">
              <?= $r['status'] === 'paid' ? 'View' : 'Record payment' ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
