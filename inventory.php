<?php
require_once __DIR__ . '/connect.php';

if (!function_exists('h')) {
    function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('safe_all')) {
    function safe_all(string $sql, array $params = []): array {
        global $pdo;
        try { $stmt = $pdo->prepare($sql); $stmt->execute($params); return $stmt->fetchAll(PDO::FETCH_ASSOC); }
        catch (Throwable $e) { $GLOBALS['DMS_QUERY_ERRORS'][] = $e->getMessage(); return []; }
    }
}
if (!function_exists('safe_one')) {
    function safe_one(string $sql, array $params = [], $default = null) {
        global $pdo;
        try { $stmt = $pdo->prepare($sql); $stmt->execute($params); $row = $stmt->fetch(PDO::FETCH_NUM); return $row ? $row[0] : $default; }
        catch (Throwable $e) { $GLOBALS['DMS_QUERY_ERRORS'][] = $e->getMessage(); return $default; }
    }
}
if (!function_exists('column_exists')) {
    function column_exists(string $table, string $column): bool {
        global $pdo;
        try {
            $db = defined('DB_NAME') ? DB_NAME : (safe_one('SELECT DATABASE()', [], ''));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = :db AND table_name = :table AND column_name = :column");
            $stmt->execute([':db'=>$db, ':table'=>$table, ':column'=>$column]);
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
            $stmt->execute([':db'=>$db, ':table'=>$table]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) { return false; }
    }
}

$pageTitle = 'Inventory Performance';
$pageSubtitle = 'Track stock levels, warehouse filters and stock in/out transactions';
$GLOBALS['DMS_QUERY_ERRORS'] = [];

$search = trim($_GET['q'] ?? '');
$selectedWarehouse = (int)($_GET['warehouse_id'] ?? 0);
$status = trim($_GET['status'] ?? '');

$productCodeColumn = column_exists('Products', 'SKU') ? 'SKU' : (column_exists('Products', 'ERPProductCode') ? 'ERPProductCode' : 'ProductID');
$productUnitColumn = column_exists('Products', 'Unit') ? 'Unit' : null;
$warehouseNameColumn = column_exists('Warehouses', 'WarehouseName') ? 'WarehouseName' : (column_exists('Warehouses', 'Name') ? 'Name' : 'WarehouseID');
$itemIdColumn = column_exists('InventoryItems', 'ItemID') ? 'ItemID' : (column_exists('InventoryItems', 'InventoryID') ? 'InventoryID' : (column_exists('InventoryItems', 'InventoryItemID') ? 'InventoryItemID' : 'ProductID'));
$minStockExpr = column_exists('InventoryItems', 'MinStockLevel') ? 'ii.MinStockLevel' : (column_exists('Products', 'ReorderLevel') ? 'p.ReorderLevel' : '0');
$unitSelect = $productUnitColumn ? "p.`$productUnitColumn` AS Unit" : "'-' AS Unit";

$warehouses = table_exists('Warehouses') ? safe_all("SELECT WarehouseID, `$warehouseNameColumn` AS WarehouseName FROM Warehouses WHERE COALESCE(IsDeleted,0)=0 ORDER BY `$warehouseNameColumn`") : [];

$where = "WHERE COALESCE(ii.IsDeleted,0)=0 AND COALESCE(p.IsDeleted,0)=0";
$params = [];
if ($selectedWarehouse > 0) { $where .= " AND ii.WarehouseID = :warehouse_id"; $params[':warehouse_id'] = $selectedWarehouse; }
if ($search !== '') { $where .= " AND (p.ProductName LIKE :kw OR p.`$productCodeColumn` LIKE :kw)"; $params[':kw'] = '%' . $search . '%'; }

$inventoryItems = [];
if (table_exists('InventoryItems') && table_exists('Products') && table_exists('Warehouses')) {
    $sql = "
        SELECT
            ii.`$itemIdColumn` AS ItemID,
            p.ProductID,
            p.ProductName,
            p.`$productCodeColumn` AS ProductCode,
            $unitSelect,
            w.WarehouseID,
            w.`$warehouseNameColumn` AS WarehouseName,
            COALESCE(ii.Quantity,0) AS Quantity,
            COALESCE($minStockExpr,0) AS MinStockLevel,
            COALESCE(ii.UpdatedAt, p.UpdatedAt) AS UpdatedAt
        FROM InventoryItems ii
        JOIN Products p ON p.ProductID = ii.ProductID
        JOIN Warehouses w ON w.WarehouseID = ii.WarehouseID
        $where
    ";

    if ($status === 'low') {
        $sql .= " HAVING Quantity > 0 AND Quantity <= MinStockLevel ";
    } elseif ($status === 'out') {
        $sql .= " HAVING Quantity = 0 ";
    }

    $sql .= " ORDER BY w.`$warehouseNameColumn`, p.ProductName LIMIT 300";
    $inventoryItems = safe_all($sql, $params);
}

// Fallback: nếu InventoryItems chưa có dòng, vẫn hiển thị Products để biết sản phẩm đã có trong catalog.
if (empty($inventoryItems) && table_exists('Products')) {
    $whereProducts = "WHERE COALESCE(IsDeleted,0)=0";
    $productParams = [];
    if ($search !== '') {
        $whereProducts .= " AND (ProductName LIKE :kw OR `$productCodeColumn` LIKE :kw)";
        $productParams[':kw'] = '%' . $search . '%';
    }
    $inventoryItems = safe_all("
        SELECT
            ProductID AS ItemID,
            ProductID,
            ProductName,
            `$productCodeColumn` AS ProductCode,
            " . ($productUnitColumn ? "`$productUnitColumn`" : "'-'") . " AS Unit,
            0 AS WarehouseID,
            'Not assigned' AS WarehouseName,
            0 AS Quantity,
            0 AS MinStockLevel,
            UpdatedAt
        FROM Products
        $whereProducts
        ORDER BY ProductName
        LIMIT 200
    ", $productParams);
}

$totalSkus = count($inventoryItems);
$lowStockCount = 0;
$outStockCount = 0;
foreach ($inventoryItems as $item) {
    if ((int)$item['Quantity'] === 0) $outStockCount++;
    elseif ((int)$item['MinStockLevel'] > 0 && (int)$item['Quantity'] <= (int)$item['MinStockLevel']) $lowStockCount++;
}
$totalWarehouses = table_exists('Warehouses') ? safe_one("SELECT COUNT(*) FROM Warehouses WHERE COALESCE(IsDeleted,0)=0", [], 0) : 0;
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
            <div class="kpi-grid four mb-4">
                <div class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-cubes-stacked"></i></div><div class="kpi-label">Total SKUs</div><div class="kpi-value"><?= number_format($totalSkus) ?></div><div class="kpi-note">Current filtered inventory</div></div>
                <a class="kpi-card" href="inventory.php?status=low"><div class="kpi-icon"><i class="fa-solid fa-bell"></i></div><div class="kpi-label">Products Requiring Alerts</div><div class="kpi-value"><?= number_format($lowStockCount) ?></div><div class="kpi-note">Quantity below minimum level</div></a>
                <a class="kpi-card" href="inventory.php?status=out"><div class="kpi-icon"><i class="fa-solid fa-circle-xmark"></i></div><div class="kpi-label">Out of Stock</div><div class="kpi-value"><?= number_format($outStockCount) ?></div><div class="kpi-note">Need immediate replenishment</div></a>
                <div class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-warehouse"></i></div><div class="kpi-label">Warehouses</div><div class="kpi-value"><?= number_format((int)$totalWarehouses) ?></div><div class="kpi-note">Active warehouse locations</div></div>
            </div>

            <form class="toolbar" method="GET" action="inventory.php">
                <input class="input-dms" name="q" value="<?= h($search) ?>" placeholder="Search product, SKU">
                <select class="input-dms" name="warehouse_id">
                    <option value="0">Selected Warehouse: All</option>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int)$w['WarehouseID'] ?>" <?= $selectedWarehouse === (int)$w['WarehouseID'] ? 'selected' : '' ?>><?= h($w['WarehouseName']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="input-dms" name="status">
                    <option value="" <?= $status === '' ? 'selected' : '' ?>>All status</option>
                    <option value="low" <?= $status === 'low' ? 'selected' : '' ?>>Low stock</option>
                    <option value="out" <?= $status === 'out' ? 'selected' : '' ?>>Out of stock</option>
                </select>
                <button class="btn-dms" type="submit"><i class="fa-solid fa-search"></i> Search</button>
                <a class="btn-dms btn-primary-dms" href="products.php"><i class="fa-solid fa-seedling"></i> Products</a>
            </form>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <div class="alert-card warning mb-3"><strong>SQL debug:</strong> <?= h(implode(' | ', $GLOBALS['DMS_QUERY_ERRORS'])) ?></div>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-header"><h3 class="panel-title">Inventory Performance</h3><span class="pill">Live Inventory</span></div>
                <div class="table-wrap">
                    <table class="table-dms">
                        <thead>
                            <tr><th>Product</th><th>SKU</th><th>Unit</th><th>Warehouse</th><th>Current Stock</th><th>Min. Stock Level</th><th>Unit Alert</th><th>Updated</th></tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($inventoryItems)): ?>
                            <?php foreach ($inventoryItems as $item):
                                $qty = (int)$item['Quantity'];
                                $min = (int)$item['MinStockLevel'];
                                if ($qty === 0) { $badge = '<span class="badge-dms badge-danger">Out of stock</span>'; }
                                elseif ($min > 0 && $qty <= $min) { $badge = '<span class="badge-dms badge-warning">Low stock</span>'; }
                                else { $badge = '<span class="badge-dms badge-success">Available</span>'; }
                            ?>
                                <tr>
                                    <td><strong><?= h($item['ProductName']) ?></strong></td>
                                    <td><?= h($item['ProductCode']) ?></td>
                                    <td><?= h($item['Unit']) ?></td>
                                    <td><?= h($item['WarehouseName']) ?></td>
                                    <td><strong><?= number_format($qty) ?></strong></td>
                                    <td><?= number_format($min) ?></td>
                                    <td><?= $badge ?></td>
                                    <td><?= h($item['UpdatedAt']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="empty-state">Không có dữ liệu tồn kho phù hợp.</td></tr>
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
