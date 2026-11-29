<?php
/**
 * Shared header. Expects $pageTitle, $root ("" or "../"), optional $active ("assessments" | "settings").
 */
$user = current_user();
$active = $active ?? '';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · <?= e(config('app_name')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($root) ?>assets/css/app.css">
</head>
<body>
<header class="topbar">
  <div class="row" style="gap:28px">
    <div class="brand">
      <div class="brand-logo">ECD</div>
      <div>
        <div class="brand-title"><?= e(config('app_name')) ?></div>
        <div class="brand-sub"><?= e(config('university')) ?></div>
      </div>
    </div>
    <?php if ($user): ?>
    <nav class="topnav">
      <a href="<?= e($root) ?>cashier/index.php" class="<?= $active === 'assessments' ? 'active' : '' ?>">Assessments</a>
      <a href="<?= e($root) ?>cashier/settings.php" class="<?= $active === 'settings' ? 'active' : '' ?>">Settings</a>
    </nav>
    <?php endif; ?>
  </div>
  <?php if ($user): ?>
    <div class="row">
      <span class="small" style="opacity:.9"><?= e($user['first_name'] . ' ' . $user['last_name']) ?> · Cashier</span>
      <a class="btn-ghost-light" href="<?= e($root) ?>logout.php">Log out</a>
    </div>
  <?php endif; ?>
</header>
<?php if ($f = flash()): ?>
  <div class="page page-wide no-print" style="padding-bottom:0">
    <div class="alert <?= $f['type'] === 'error' ? 'alert-danger' : 'alert-success' ?>"><?= $f['type'] === 'error' ? '⚠ ' : '✓ ' ?><?= e($f['message']) ?></div>
  </div>
<?php endif; ?>
