<?php
require_once __DIR__ . '/connect.php';

if (!function_exists('h')) {
    function h($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('money_vnd')) {
    function money_vnd($value): string {
        if ($value === null || $value === '') return '-';
        return '₫' . number_format((float)$value, 0, ',', '.');
    }
}
if (!function_exists('safe_all')) {
    function safe_all(string $sql, array $params = []): array {
        global $pdo;
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $GLOBALS['DMS_QUERY_ERRORS'][] = $e->getMessage();
            return [];
        }
    }
}
if (!function_exists('safe_one')) {
    function safe_one(string $sql, array $params = [], $default = null) {
        global $pdo;
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_NUM);
            return $row ? $row[0] : $default;
        } catch (Throwable $e) {
            $GLOBALS['DMS_QUERY_ERRORS'][] = $e->getMessage();
            return $default;
        }
    }
}
if (!function_exists('column_exists')) {
    function column_exists(string $table, string $column): bool {
        global $pdo;
        try {
            $db = defined('DB_NAME') ? DB_NAME : (safe_one('SELECT DATABASE()', [], ''));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = :db AND table_name = :table AND column_name = :column");
            $stmt->execute([':db' => $db, ':table' => $table, ':column' => $column]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) { return false; }
    }
}
if (!function_exists('table_exists')) {
    function table_exists(string $table): bool {
        global $pdo;
        try {
            $db = defined('DB_NAME') ? DB_NAME : (safe_one('SELECT DATABASE()', [], ''));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db AND table_name = :table");
            $stmt->execute([':db' => $db, ':table' => $table]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) { return false; }
    }
}

$pageTitle = 'Products';
$pageSubtitle = 'Product catalog and category management';
$GLOBALS['DMS_QUERY_ERRORS'] = [];

$search = trim($_GET['q'] ?? '');

// Schema thật của bạn: Products(ProductID, ProductName, SKU, CategoryID, Unit, IsDeleted...)
$codeColumn = column_exists('Products', 'SKU') ? 'SKU' : (column_exists('Products', 'ERPProductCode') ? 'ERPProductCode' : 'ProductID');
$unitColumn = column_exists('Products', 'Unit') ? 'Unit' : null;
$priceColumn = column_exists('Products', 'BasePrice') ? 'BasePrice' : (column_exists('Products', 'Price') ? 'Price' : null);

$priceSelect = $priceColumn ? "p.`$priceColumn` AS BasePrice" : "NULL AS BasePrice";
$unitSelect = $unitColumn ? "p.`$unitColumn` AS Unit" : "'-' AS Unit";

$where = "WHERE COALESCE(p.IsDeleted, 0) = 0";
$params = [];
if ($search !== '') {
    $where .= " AND (p.ProductName LIKE :kw OR p.`$codeColumn` LIKE :kw OR c.CategoryName LIKE :kw)";
    $params[':kw'] = '%' . $search . '%';
}

$products = safe_all(" 
    SELECT
        p.ProductID,
        p.ProductName,
        p.`$codeColumn` AS ProductCode,
        $unitSelect,
        $priceSelect,
        COALESCE(c.CategoryName, 'General') AS CategoryName
    FROM Products p
    LEFT JOIN Categories c
        ON c.CategoryID = p.CategoryID
        AND COALESCE(c.IsDeleted, 0) = 0
    $where
    ORDER BY p.ProductName ASC
    LIMIT 200
", $params);

$totalProducts = safe_one("SELECT COUNT(*) FROM Products WHERE COALESCE(IsDeleted, 0) = 0", [], 0);
$totalCategories = table_exists('Categories') ? safe_one("SELECT COUNT(*) FROM Categories WHERE COALESCE(IsDeleted, 0) = 0", [], 0) : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head><?php include __DIR__ . '/includes/head.php'; ?></head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-wrap">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="page-content">
            <div class="kpi-grid two mb-4">
                <a class="kpi-card" href="products.php">
                    <div class="kpi-icon"><i class="fa-solid fa-seedling"></i></div>
                    <div class="kpi-label">Products</div>
                    <div class="kpi-value"><?= number_format((int)$totalProducts) ?></div>
                    <div class="kpi-note">Read from Products table</div>
                </a>
                <a class="kpi-card" href="products.php">
                    <div class="kpi-icon"><i class="fa-solid fa-layer-group"></i></div>
                    <div class="kpi-label">Categories</div>
                    <div class="kpi-value"><?= number_format((int)$totalCategories) ?></div>
                    <div class="kpi-note">Read from Categories table</div>
                </a>
            </div>

            <form class="toolbar" method="GET" action="products.php">
                <input class="input-dms" name="q" value="<?= h($search) ?>" placeholder="Search product, SKU, category...">
                <button class="btn-dms" type="submit"><i class="fa-solid fa-search"></i> Search</button>
                <a class="btn-dms" href="inventory.php"><i class="fa-solid fa-boxes-stacked"></i> View Inventory</a>
            </form>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <div class="alert-card warning mb-3">
                    <strong>SQL debug:</strong> <?= h(implode(' | ', $GLOBALS['DMS_QUERY_ERRORS'])) ?>
                </div>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-header">
                    <h3 class="panel-title">Products / Categories</h3>
                    <a class="btn-dms btn-primary-dms" href="inventory.php"><i class="fa-solid fa-plus"></i> Manage Stock</a>
                </div>
                <div class="table-wrap">
                    <table class="table-dms">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Category</th>
                                <th>Unit</th>
                                <th>Base Price</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><strong><?= h($p['ProductName']) ?></strong></td>
                                    <td><?= h($p['ProductCode']) ?></td>
                                    <td><?= h($p['CategoryName']) ?></td>
                                    <td><?= h($p['Unit']) ?></td>
                                    <td><strong><?= $p['BasePrice'] === null ? '-' : money_vnd($p['BasePrice']) ?></strong></td>
                                    <td><span class="badge-dms badge-success">Active</span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    Không có dữ liệu sản phẩm. Kiểm tra bằng SQL: <code>SELECT COUNT(*) FROM Products;</code>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
