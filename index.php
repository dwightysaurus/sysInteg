<?php
// Login page for all roles. Redirects to the right page for the role (Requirement 5).
require __DIR__ . '/lib/bootstrap.php';

$root = '';
if ($u = current_user()) {
    header('Location: ' . home_for_role($u['role']));
    exit;
}
$pageTitle = 'Log in';
$showLogout = false;
require __DIR__ . '/partials/header.php';
?>
<main class="login-wrap">
  <form class="card login-card" id="login-form" novalidate>
    <div class="login-logo">EcD</div>
    <h1 class="center" style="margin-bottom:6px">Welcome !</h1>
    <p class="center muted small" style="margin:0 0 18px">Sign in with your university email</p>

    <div class="field">
      <label for="email">Email</label>
      <input class="input" id="email" name="email" type="email" placeholder="student@ecd.edu.ph" autocomplete="username" required>
      <div class="field-error hidden" id="email-error"></div>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input class="input" id="password" name="password" type="password" placeholder="password" autocomplete="current-password" required>
      <div class="field-error hidden" id="password-error"></div>
    </div>
    <button class="btn btn-primary btn-block" style="background:var(--login-btn);border-color:var(--login-btn);margin-top:6px" type="submit" id="login-btn">Log in</button>
  </form>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('login-form');
  const fields = ['email', 'password'];

  function clearError(name) {
    form[name].classList.remove('invalid');
    document.getElementById(name + '-error').classList.add('hidden');
  }
  // Show the message under the field that is wrong, and highlight only that field.
  function showError(name, message) {
    form[name].classList.add('invalid');
    const el = document.getElementById(name + '-error');
    el.textContent = '⚠ ' + message;
    el.classList.remove('hidden');
    form[name].focus();
  }
  fields.forEach((f) => form[f].addEventListener('input', () => clearError(f)));

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    fields.forEach(clearError);
    const btn = document.getElementById('login-btn');
    btn.disabled = true;
    try {
      const data = await Api.post('login.php', { email: form.email.value, password: form.password.value });
      window.location.href = data.redirect;
    } catch (e) {
      showError(fields.includes(e.field) ? e.field : 'password', e.message);
      if (e.code === 'WRONG_PASSWORD') form.password.select();
      btn.disabled = false;
    }
  });
});
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
