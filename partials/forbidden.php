<?php
// Shown when a logged-in user opens another role's page (Requirement 5).
$pageTitle = 'Access denied';
$root = $rootPrefix;
require __DIR__ . '/header.php';
?>
<main class="page">
  <div class="card center" style="margin-top:32px">
    <h1>Access denied</h1>
    <p class="muted">This page is for <?= e($role) ?> accounts only. You are logged in as a <?= e($user['role']) ?>
      (<?= e($user['email']) ?>).</p>
    <p class="muted small">Only one account can be logged in per browser. Logging in on another tab replaces it.
      To use two accounts at the same time, open the second one in an incognito window or another browser.</p>
    <div class="row" style="justify-content:center">
      <a class="btn btn-primary" href="<?= e($home) ?>">Go to my <?= e($user['role']) ?> page</a>
      <a class="btn btn-outline" href="<?= e($rootPrefix) ?>api/logout.php">Log out</a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
