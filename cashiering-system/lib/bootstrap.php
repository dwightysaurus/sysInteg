<?php
/**
 * Loaded by every Cashiering System page and API endpoint.
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

$GLOBALS['config'] = require __DIR__ . '/../config.php';

// Friendly page instead of a raw "Fatal error" (API endpoints answer JSON on their own).
set_exception_handler(function (Throwable $e) {
    error_log('[app] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $msg = $e instanceof PDOException
        ? '<strong>Cannot connect to the database.</strong><br>Start MySQL in XAMPP, import <code>database/registration_portal.sql</code> and <code>database/cashiering_system.sql</code> in phpMyAdmin, then refresh this page.'
        : '<strong>Something went wrong.</strong><br>Please refresh the page and try again.';
    echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
       . '<div style="font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:16px 18px;'
       . 'border:1px solid #f3b9b3;background:#fde4e1;color:#b3261e;border-radius:8px;line-height:1.5">'
       . $msg . '</div>';
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('ECD_CASHIER');   // different cookie from the portal
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/assessments.php';

function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function e(?string $text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function peso($amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

/** Flash message shown once on the next page. */
function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
