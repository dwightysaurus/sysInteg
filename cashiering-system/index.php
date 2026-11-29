<?php
// Cashier login. Only accounts in the Cashiering System's own database can log in.
require __DIR__ . '/lib/bootstrap.php';

$root = '';
if (current_user()) {
    redirect('cashier/index.php');
}

$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $user = attempt_login($email, (string)($_POST['password'] ?? ''));
    if ($user) {
        audit('Logged in', 'cashier', $user);
        redirect('cashier/index.php');
    }
    $error = 'Invalid email or password. Please try again.';
}

$pageTitle = 'Log in';
require __DIR__ . '/partials/header.php';
?>
<main class="login-wrap">
  <form class="card login-card" method="post" novalidate>
    <div class="login-logo">EcD</div>
    <h1 class="center" style="margin-bottom:6px">Cashier login</h1>
    <p class="center muted small" style="margin:0 0 18px">Sign in with your cashier account</p>
    <div class="field">
      <label for="email">Email</label>
      <input class="input <?= $error ? 'invalid' : '' ?>" id="email" name="email" type="email" value="<?= e($email) ?>" placeholder="cashier@ecd.edu.ph" autocomplete="username" required>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input class="input <?= $error ? 'invalid' : '' ?>" id="password" name="password" type="password" placeholder="password" autocomplete="current-password" required>
      <?php if ($error): ?><div class="field-error">⚠ <?= e($error) ?></div><?php endif; ?>
    </div>
    <button class="btn btn-primary btn-block" style="background:var(--login-btn);border-color:var(--login-btn);margin-top:6px" type="submit">Log in</button>
  </form>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
