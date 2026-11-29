<?php
/**
 * Database helpers (PDO + prepared statements only).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function setting(string $key, string $default = ''): string
{
    $row = db_one('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
    return $row ? $row['setting_value'] : $default;
}

function save_setting(string $key, string $value): void
{
    db_query(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}

function audit(string $action, ?string $details = null, ?array $user = null): void
{
    $user = $user ?? current_user();
    $actor = $user ? trim($user['first_name'] . ' ' . $user['last_name']) : 'portal-api';
    try {
        db_query(
            'INSERT INTO audit_log (user_id, actor, action, details) VALUES (?, ?, ?, ?)',
            [$user['id'] ?? null, $actor, $action, $details === null ? null : mb_substr($details, 0, 255)]
        );
    } catch (Throwable $e) {
        error_log('[cashiering] audit failed: ' . $e->getMessage());
    }
}
