<?php
/**
 * Registration Portal configuration.
 *
 * Edit the values below for your machine. For personal overrides that should
 * not be committed to Git, create config.local.php that returns an array with
 * only the keys you want to change (it is merged on top of this file).
 */
$config = [
    'app_name'   => 'Student Registration Portal',
    'university' => 'Enchong Dee University',

    // MySQL (XAMPP defaults: user "root", empty password)
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'registration_portal',
        'user' => 'root',
        'pass' => '',
    ],

    // Connection to the University Cashiering System (see API.md).
    // If you move cashiering-system to its own folder or server, change these URLs.
    'cashiering' => [
        'base_url' => 'http://localhost/registration-portal/cashiering-system/api',
        'api_key'  => 'itec116-shared-secret',   // must match the Cashiering System
        'timeout'  => 5,                         // seconds before we treat it as "down"
    ],

    // Where users with the "cashier" role are sent after logging in.
    'cashier_app_url' => 'http://localhost/registration-portal/cashiering-system/',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;
