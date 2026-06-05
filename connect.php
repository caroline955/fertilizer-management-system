<?php
// ======================================================
// PVCFC DMS - CENTRAL DATABASE CONNECTION
// Database dùng cho project hiện tại: dms_fertilizer
// Tất cả trang dùng chung file này qua require_once 'connect.php'
// ======================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'dms_fertilizer');

$pdo = null;
$dbError = null;
$GLOBALS['ACTIVE_DB_NAME'] = DB_NAME;
$GLOBALS['ACTIVE_DB_SCORE'] = 0;
$GLOBALS['DMS_QUERY_ERRORS'] = [];

try {
    $pdo = new PDO(
        'mysql:host=' . DB_SERVER . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USERNAME,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec('SET NAMES utf8mb4');
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $pdo = null;
}

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('money_vnd')) {
    function money_vnd($value): string
    {
        return '₫' . number_format((float)($value ?? 0), 0, ',', '.');
    }
}

if (!function_exists('dms_log_query_error')) {
    function dms_log_query_error(string $sql, Throwable $e): void
    {
        $GLOBALS['DMS_QUERY_ERRORS'][] = [
            'sql' => $sql,
            'error' => $e->getMessage(),
        ];
    }
}

if (!function_exists('safe_all')) {
    function safe_all(string $sql, array $params = []): array
    {
        global $pdo;
        if (!$pdo) return [];
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            dms_log_query_error($sql, $e);
            return [];
        }
    }
}

if (!function_exists('safe_one')) {
    function safe_one(string $sql, array $params = [], $default = null)
    {
        global $pdo;
        if (!$pdo) return $default;
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();
            if (!$row) return $default;
            return array_values($row)[0] ?? $default;
        } catch (Throwable $e) {
            dms_log_query_error($sql, $e);
            return $default;
        }
    }
}

if (!function_exists('safe_exec')) {
    function safe_exec(string $sql, array $params = []): bool
    {
        global $pdo;
        if (!$pdo) return false;
        try {
            $stmt = $pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (Throwable $e) {
            dms_log_query_error($sql, $e);
            return false;
        }
    }
}

if (!function_exists('table_exists')) {
    function table_exists(string $table): bool
    {
        global $pdo;
        if (!$pdo) return false;
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db AND table_name = :table');
            $stmt->execute([':db' => DB_NAME, ':table' => $table]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('column_exists')) {
    function column_exists(string $table, string $column): bool
    {
        global $pdo;
        if (!$pdo) return false;
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = :db AND table_name = :table AND column_name = :column');
            $stmt->execute([':db' => DB_NAME, ':table' => $table, ':column' => $column]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('table_count')) {
    function table_count(string $table): int
    {
        global $pdo;
        if (!$pdo || !table_exists($table)) return 0;
        try {
            return (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('first_existing_value')) {
    function first_existing_value(array $row, array $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }
        return $default;
    }
}
?>
