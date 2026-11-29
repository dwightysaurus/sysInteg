<?php
/**
 * Cashiering System configuration.
 * For personal overrides, create config.local.php returning only the keys to change.
 */
$config = [
    'app_name'   => 'Cashiering System',
    'university' => 'Enchong Dee University',

    // Its own MySQL database (separate from the Registration Portal)
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'cashiering_system',
        'user' => 'root',
        'pass' => '',
    ],

    // Shared secret with the Registration Portal (X-API-Key header, both directions)
    'api_key' => 'itec116-shared-secret',

    // Registration Portal endpoint we call after recording a payment
    'portal_callback_url' => 'http://localhost/registration-portal/api/cashiering-callback.php',
    'portal_timeout'      => 5,

    // Cash change must be less than this. ₱1,000 is the largest bill, so
    // change of ₱1,000 or more means the amount was typed wrong.
    'max_change' => 1000,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;
