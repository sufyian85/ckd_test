<?php
/**
 * Database connection (PDO / MySQL). No framework — plain PHP.
 */

function ckd_config(): array
{
    static $config = null;
    if ($config === null) {
        $path = __DIR__ . '/../config/config.php';
        if (!file_exists($path)) {
            // Fall back to the sample so the app still boots in a fresh checkout;
            // production deployments should copy config.sample.php -> config.php.
            $path = __DIR__ . '/../config/config.sample.php';
        }
        $config = require $path;
    }
    return $config;
}

function ckd_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = ckd_config()['db'];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['name'],
            $cfg['charset']
        );
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
