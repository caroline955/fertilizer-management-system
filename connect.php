<?php
// PVCFC DMS - database connector + safe helper functions
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!defined('DB_SERVER')) define('DB_SERVER', 'localhost');
if (!defined('DB_USERNAME')) define('DB_USERNAME', 'root');
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', '');
if (!defined('DB_NAME')) define('DB_NAME', 'dms_fertilizer');

$pdo = null;
$GLOBALS['ACTIVE_DB_NAME'] = DB_NAME;
$GLOBALS['DMS_QUERY_ERRORS'] = $GLOBALS['DMS_QUERY_ERRORS'] ?? [];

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
    die('HỆ THỐNG DMS LỖI KẾT NỐI CSDL: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money_vnd($value): string {
    if ($value === null || $value === '') return '-';
    return '₫' . number_format((float)$value, 0, ',', '.');
}

function dms_log_query_error(string $sql, Throwable $e): void {
    $GLOBALS['DMS_QUERY_ERRORS'][] = [
        'sql' => $sql,
        'error' => $e->getMessage(),
    ];
}

function safe_all(string $sql, array $params = []): array {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        dms_log_query_error($sql, $e);
        return [];
    }
}

function safe_one(string $sql, array $params = [], $default = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_NUM);
        return $row ? $row[0] : $default;
    } catch (Throwable $e) {
        dms_log_query_error($sql, $e);
        return $default;
    }
}

function safe_exec(string $sql, array $params = []): bool {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch (Throwable $e) {
        dms_log_query_error($sql, $e);
        return false;
    }
}

function table_exists(string $table): bool {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db AND table_name = :table'
        );
        $stmt->execute([':db' => DB_NAME, ':table' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function column_exists(string $table, string $column): bool {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = :db AND table_name = :table AND column_name = :column'
        );
        $stmt->execute([':db' => DB_NAME, ':table' => $table, ':column' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function first_existing_column(string $table, array $candidates, ?string $fallback = null): ?string {
    foreach ($candidates as $column) {
        if (column_exists($table, $column)) return $column;
    }
    return $fallback;
}

function soft_delete_condition(string $aliasOrTable = ''): string {
    $table = $aliasOrTable;
    $alias = '';
    if (str_contains($aliasOrTable, ' ')) {
        [$table, $alias] = explode(' ', $aliasOrTable, 2);
    }
    $ref = $alias !== '' ? trim($alias) : trim($table);
    $realTable = trim($table);
    return column_exists($realTable, 'IsDeleted') ? "COALESCE($ref.IsDeleted,0)=0" : '1=1';
}

function table_count(string $table): int {
    if (!table_exists($table)) return 0;
    $where = column_exists($table, 'IsDeleted') ? ' WHERE COALESCE(IsDeleted,0)=0' : '';
    return (int)safe_one("SELECT COUNT(*) FROM `$table`$where", [], 0);
}

function product_price_expression(string $productAlias = 'p'): string {
    if (column_exists('Products', 'BasePrice')) return "COALESCE($productAlias.BasePrice,0)";
    if (column_exists('Products', 'Price')) return "COALESCE($productAlias.Price,0)";
    if (table_exists('ProductPrices') && column_exists('ProductPrices', 'UnitPrice')) {
        $ppDelete = column_exists('ProductPrices', 'IsDeleted') ? 'AND COALESCE(pp.IsDeleted,0)=0' : '';
        return "COALESCE((SELECT pp.UnitPrice FROM ProductPrices pp WHERE pp.ProductID = $productAlias.ProductID $ppDelete ORDER BY pp.CreatedAt DESC LIMIT 1),0)";
    }
    return '0';
}
?>
