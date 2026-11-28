<?php

/** Shared PDO connection. All queries use prepared statements. */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'],
            $c['port'] ?? 3306,
            $c['name']
        );
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            error_log('DB connection failed: ' . $ex->getMessage());
            if (defined('IS_API')) {
                json_response(['ok' => false, 'error' => 'Database is unavailable. Please try again later.'], 503);
            }
            http_response_code(503);
            exit('Database connection failed. Check the settings in src/config.php.');
        }
    }
    return $pdo;
}
