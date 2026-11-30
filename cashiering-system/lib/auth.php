<?php
/**
 * Cashier login (Requirement 5: only cashiers can open the Cashiering System).
 */
function current_user(): ?array
{
    return $_SESSION['cashier'] ?? null;
}

/**
 * Check the login form and log the cashier in.
 * Throws ApiError naming the wrong field ("email" or "password") with a specific message.
 */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if ($email === '') {
        throw new ApiError('EMAIL_REQUIRED', 'Enter your email.', 422, 'email');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new ApiError('EMAIL_INVALID', 'Enter a valid email address (e.g. cashier@ecd.edu.ph).', 422, 'email');
    }
    if ($password === '') {
        throw new ApiError('PASSWORD_REQUIRED', 'Enter your password.', 422, 'password');
    }

    $user = db_one(
        'SELECT id, email, password_hash, first_name, last_name, role, is_active FROM users WHERE email = ?',
        [$email]
    );
    if (!$user || $user['role'] !== 'cashier') {
        throw new ApiError('EMAIL_NOT_FOUND', 'No cashier account found with this email.', 401, 'email');
    }
    if (!$user['is_active']) {
        throw new ApiError('ACCOUNT_DISABLED', 'This account is disabled. Please contact the administrator.', 403, 'email');
    }
    if (!password_verify($password, $user['password_hash'])) {
        throw new ApiError('WRONG_PASSWORD', 'Incorrect password. Please try again.', 401, 'password');
    }
    unset($user['password_hash'], $user['is_active']);
    session_regenerate_id(true);
    $_SESSION['cashier'] = $user;
    return $user;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** For cashier pages: send to the login page if not logged in as a cashier. */
function require_cashier(string $root = '../'): array
{
    $user = current_user();
    if (!$user || $user['role'] !== 'cashier') {
        flash('error', 'Please log in with a cashier account.');
        redirect($root . 'index.php');
    }
    return $user;
}

/** CSRF protection for the cashier's forms. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid form token. Go back, refresh the page and try again.');
    }
}
