<?php
// POST {email, password}  ->  { user, redirect }
// Errors name the wrong field: { code, message, field: "email" | "password" }
require __DIR__ . '/../lib/bootstrap.php';

api(function () {
    require_method('POST');
    $in = input();
    // Throws a specific error for the email or password field
    $user = attempt_login((string)($in['email'] ?? ''), (string)($in['password'] ?? ''));
    audit('Logged in', $user['role'] . ' portal', $user);
    ok(['user' => $user, 'redirect' => home_for_role($user['role'])]);
});
