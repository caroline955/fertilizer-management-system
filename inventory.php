<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Inventory Performance';
$pageSubtitle = 'Track stock levels, low-stock alerts and stock in/out transactions from MySQL';

if (!function_exists('dms_first_col')) {
    function dms_first_col(string $table, array $columns): ?string {
        foreach ($columns as $col) {
            if (function_exists('column_exists') && column_exists($table, $col)) return $col;
        }
        return null;
    }
}
if (!function_exists('dms_bt')) {
    function dms_bt(?string $identifier): string {
        return '`' . str_replace('`', '``', (string)$identifier) . '`';
    }
}
if (!function_exists('dms_stock_badge')) {
    function dms_stock_badge($status): string {
        if ($status === 'In Stock') return 'badge-success';
        if ($status === 'Low Stock') return 'badge-warning';
        return 'badge-danger';
    }
}
if (!function_exists('dms_row_class')) {
    function dms_row_class($status): string {
        if ($status === 'Low Stock') return 'status-row-low';
        if ($status === 'Out of Stock') return 'status-row-out';
        return '';
    }
}

$selectedWarehouse = (int)($_GET['warehouse_id'] ?? 0);
$status = trim($_GET['status'] ?? 'all');
$q = trim($_GET['q'] ?? '');
$params = [];
$warehouses = [];
$inventory = [];
$recentTx = [];
$flowByReason = [];
$inventorySource = 'InventoryItems';
$setupMessage = '';

// Detect product columns once because inventory depends on Products.
$pIdCol = table_exists('Products') ? dms_first_col('Products', ['ProductID', 'ProductId', 'product_id', 'ID', 'Id', 'id']) : null;
$pNameCol = table_exists('Products') ? dms_first_col('Products', ['ProductName', 'Name', 'product_name', 'name']) : null;
$pCodeCol = table_exists('Products') ? dms_first_col('Products', ['ERPProductCode', 'ProductCode', 'SKU', 'Code', 'ERPCode', 'product_code']) : null;
$pDeletedCol = table_exists('Products') ? dms_first_col('Products', ['IsDeleted', 'Deleted', 'is_deleted']) : null;
$pReorderCol = table_exists('Products') ? dms_first_col('Products', ['ReorderLevel', 'MinStockLevel', 'MinStock', 'SafetyStock']) : null;
$pStockCol = table_exists('Products') ? dms_first_col('Products', ['StockQuantity', 'Quantity', 'CurrentStock', 'Stock']) : null;
$pCategoryIdCol = table_exists('Products') ? dms_first_col('Products', ['CategoryID', 'CategoryId', 'category_id']) : null;
$pCategoryTextCol = table_exists('Products') ? dms_first_col('Products', ['CategoryName', 'Category', 'ProductCategory']) : null;

$categoryJoin = '';
$categoryExpr = "'General'";
if ($pCategoryIdCol && table_exists('Categories')) {
    $cIdCol = dms_first_col('Categories', ['CategoryID', 'CategoryId', 'category_id', 'ID', 'Id', 'id']);
    $cNameCol = dms_first_col('Categories', ['CategoryName', 'Name', 'category_name', 'name']);
    $cDeletedCol = dms_first_col('Categories', ['IsDeleted', 'Deleted', 'is_deleted']);
    if ($cIdCol && $cNameCol) {
        $categoryJoin = ' LEFT JOIN Categories cat ON cat.' . dms_bt($cIdCol) . ' = p.' . dms_bt($pCategoryIdCol);
        if ($cDeletedCol) $categoryJoin .= ' AND COALESCE(cat.' . dms_bt($cDeletedCol) . ',0)=0';
        $categoryExpr = 'COALESCE(cat.' . dms_bt($cNameCol) . ", 'General')";
    }
} elseif ($pCategoryTextCol) {
    $categoryExpr = 'COALESCE(p.' . dms_bt($pCategoryTextCol) . ", 'General')";
}

// Warehouse dropdown supports both final schema and old/simple schema.
if (table_exists('Warehouses')) {
    $wIdCol = dms_first_col('Warehouses', ['WarehouseID', 'WarehouseId', 'warehouse_id', 'ID', 'Id', 'id']);
    $wNameCol = dms_first_col('Warehouses', ['WarehouseName', 'Name', 'warehouse_name', 'name']);
    $wDeletedCol = dms_first_col('Warehouses', ['IsDeleted', 'Deleted', 'is_deleted']);
    if ($wIdCol && $wNameCol) {
        $wWhere = $wDeletedCol ? 'WHERE COALESCE(' . dms_bt($wDeletedCol) . ',0)=0' : '';
        $warehouses = safe_all('SELECT ' . dms_bt($wIdCol) . ' AS WarehouseID, ' . dms_bt($wNameCol) . ' AS WarehouseName FROM Warehouses ' . $wWhere . ' ORDER BY ' . dms_bt($wNameCol));
    }
}

// Primary mode: InventoryItems + Products + Warehouses.
if (table_exists('InventoryItems') && table_exists('Products') && table_exists('Warehouses') && $pIdCol && $pNameCol) {
    $iiIdCol = dms_first_col('InventoryItems', ['ItemID', 'InventoryID', 'InventoryItemID', 'ItemId', 'id']);
    $iiProductIdCol = dms_first_col('InventoryItems', ['ProductID', 'ProductId', 'product_id']);
    $iiWarehouseIdCol = dms_first_col('InventoryItems', ['WarehouseID', 'WarehouseId', 'warehouse_id']);
    $iiQtyCol = dms_first_col('InventoryItems', ['Quantity', 'StockQuantity', 'CurrentStock', 'Qty']);
    $iiMinCol = dms_first_col('InventoryItems', ['MinStockLevel', 'ReorderLevel', 'MinStock', 'SafetyStock']);
    $iiDeletedCol = dms_first_col('InventoryItems', ['IsDeleted', 'Deleted', 'is_deleted']);
    $iiUpdatedCol = dms_first_col('InventoryItems', ['UpdatedAt', 'LastUpdated', 'LastUpdateDate', 'CreatedAt']);
    $wIdCol = dms_first_col('Warehouses', ['WarehouseID', 'WarehouseId', 'warehouse_id', 'ID', 'Id', 'id']);
    $wNameCol = dms_first_col('Warehouses', ['WarehouseName', 'Name', 'warehouse_name', 'name']);
    $wLocationIdCol = dms_first_col('Warehouses', ['LocationID', 'LocationId', 'location_id']);

    if ($iiIdCol && $iiProductIdCol && $iiWarehouseIdCol && $iiQtyCol && $wIdCol && $wNameCol) {
        $locationJoin = '';
        $locationExpr = "'Unknown location'";
        if ($wLocationIdCol && table_exists('Locations')) {
            $lIdCol = dms_first_col('Locations', ['LocationID', 'LocationId', 'location_id', 'ID', 'Id', 'id']);
            $lNameCol = dms_first_col('Locations', ['LocationName', 'Name', 'location_name', 'name', 'Address']);
            if ($lIdCol && $lNameCol) {
                $locationJoin = ' LEFT JOIN Locations l ON l.' . dms_bt($lIdCol) . ' = w.' . dms_bt($wLocationIdCol);
                $locationExpr = 'COALESCE(l.' . dms_bt($lNameCol) . ", 'Unknown location')";
            }
        }

        $qtyExpr = 'ii.' . dms_bt($iiQtyCol);
        $minExpr = $iiMinCol ? 'ii.' . dms_bt($iiMinCol) : ($pReorderCol ? 'p.' . dms_bt($pReorderCol) : '10');
        $updatedExpr = $iiUpdatedCol ? 'ii.' . dms_bt($iiUpdatedCol) : 'NOW()';
        $codeExpr = $pCodeCol ? 'p.' . dms_bt($pCodeCol) : "''";
        $where = '1=1';
        if ($iiDeletedCol) $where .= ' AND COALESCE(ii.' . dms_bt($iiDeletedCol) . ',0)=0';
        if ($pDeletedCol) $where .= ' AND COALESCE(p.' . dms_bt($pDeletedCol) . ',0)=0';
        if ($selectedWarehouse > 0) {
            $where .= ' AND ii.' . dms_bt($iiWarehouseIdCol) . ' = :warehouse';
            $params[':warehouse'] = $selectedWarehouse;
        }
        if ($status === 'low') {
            $where .= " AND {$qtyExpr} > 0 AND {$qtyExpr} <= {$minExpr}";
        } elseif ($status === 'out') {
            $where .= " AND {$qtyExpr} = 0";
        } elseif ($status === 'alert') {
            $where .= " AND ({$qtyExpr} = 0 OR {$qtyExpr} <= {$minExpr})";
        }
        if ($q !== '') {
            $where .= ' AND (p.' . dms_bt($pNameCol) . ' LIKE :q' . ($pCodeCol ? ' OR p.' . dms_bt($pCodeCol) . ' LIKE :q' : '') . ')';
            $params[':q'] = '%' . $q . '%';
        }

        $inventory = safe_all("SELECT
                ii." . dms_bt($iiIdCol) . " AS ItemID,
                p." . dms_bt($pIdCol) . " AS ProductID,
                p." . dms_bt($pNameCol) . " AS ProductName,
                {$codeExpr} AS ERPProductCode,
                {$categoryExpr} AS CategoryName,
                w." . dms_bt($wIdCol) . " AS WarehouseID,
                w." . dms_bt($wNameCol) . " AS WarehouseName,
                {$locationExpr} AS LocationName,
                {$qtyExpr} AS Quantity,
                {$minExpr} AS MinStockLevel,
                {$updatedExpr} AS UpdatedAt,
                CASE
                    WHEN {$qtyExpr} = 0 THEN 'Out of Stock'
                    WHEN {$qtyExpr} <= {$minExpr} THEN 'Low Stock'
                    ELSE 'In Stock'
                END AS StockStatus
            FROM InventoryItems ii
            JOIN Products p ON p." . dms_bt($pIdCol) . " = ii." . dms_bt($iiProductIdCol) . "
            JOIN Warehouses w ON w." . dms_bt($wIdCol) . " = ii." . dms_bt($iiWarehouseIdCol) . "
            {$categoryJoin}
            {$locationJoin}
            WHERE {$where}
            ORDER BY CASE WHEN {$qtyExpr}=0 THEN 0 WHEN {$qtyExpr}<={$minExpr} THEN 1 ELSE 2 END, w." . dms_bt($wNameCol) . ", p." . dms_bt($pNameCol) . "
            LIMIT 300", $params);
    }
}

// Fallback mode: old schema stores stock directly inside Products.
if (!$inventory && table_exists('Products') && $pIdCol && $pNameCol && $pStockCol) {
    $inventorySource = 'Products.StockQuantity fallback';
    $params = [];
    $qtyExpr = 'p.' . dms_bt($pStockCol);
    $minExpr = $pReorderCol ? 'p.' . dms_bt($pReorderCol) : '10';
    $codeExpr = $pCodeCol ? 'p.' . dms_bt($pCodeCol) : "''";
    $where = '1=1';
    if ($pDeletedCol) $where .= ' AND COALESCE(p.' . dms_bt($pDeletedCol) . ',0)=0';
    if ($status === 'low') {
        $where .= " AND {$qtyExpr} > 0 AND {$qtyExpr} <= {$minExpr}";
    } elseif ($status === 'out') {
        $where .= " AND {$qtyExpr} = 0";
    } elseif ($status === 'alert') {
        $where .= " AND ({$qtyExpr} = 0 OR {$qtyExpr} <= {$minExpr})";
    }
    if ($q !== '') {
        $where .= ' AND (p.' . dms_bt($pNameCol) . ' LIKE :q' . ($pCodeCol ? ' OR p.' . dms_bt($pCodeCol) . ' LIKE :q' : '') . ')';
        $params[':q'] = '%' . $q . '%';
    }
    $inventory = safe_all("SELECT
            p." . dms_bt($pIdCol) . " AS ItemID,
            p." . dms_bt($pIdCol) . " AS ProductID,
            p." . dms_bt($pNameCol) . " AS ProductName,
            {$codeExpr} AS ERPProductCode,
            {$categoryExpr} AS CategoryName,
            0 AS WarehouseID,
            'Main Warehouse' AS WarehouseName,
            'From Products table' AS LocationName,
            {$qtyExpr} AS Quantity,
            {$minExpr} AS MinStockLevel,
            NOW() AS UpdatedAt,
            CASE
                WHEN {$qtyExpr} = 0 THEN 'Out of Stock'
                WHEN {$qtyExpr} <= {$minExpr} THEN 'Low Stock'
                ELSE 'In Stock'
            END AS StockStatus
        FROM Products p
        {$categoryJoin}
        WHERE {$where}
        ORDER BY CASE WHEN {$qtyExpr}=0 THEN 0 WHEN {$qtyExpr}<={$minExpr} THEN 1 ELSE 2 END, p." . dms_bt($pNameCol) . "
        LIMIT 300", $params);
}

$totalSkus = count($inventory);
$lowStock = 0;
$outStock = 0;
$totalQty = 0;
foreach ($inventory as $item) {
    $totalQty += (float)($item['Quantity'] ?? 0);
    if (($item['StockStatus'] ?? '') === 'Out of Stock') $outStock++;
    if (($item['StockStatus'] ?? '') === 'Low Stock') $lowStock++;
}

// Transaction history, only if transaction tables exist with expected core columns.
if (table_exists('InventoryTransactions')) {
    $txIdCol = dms_first_col('InventoryTransactions', ['TransactionID', 'InventoryTransactionID', 'ID', 'Id', 'id']);
    $txItemCol = dms_first_col('InventoryTransactions', ['ItemID', 'InventoryID', 'InventoryItemID']);
    $txTypeCol = dms_first_col('InventoryTransactions', ['TransactionTypeID', 'TypeID']);
    $txQtyCol = dms_first_col('InventoryTransactions', ['QuantityChange', 'Quantity', 'QtyChange']);
    $txReasonCol = dms_first_col('InventoryTransactions', ['Reason', 'Note', 'Description']);
    $txCreatedCol = dms_first_col('InventoryTransactions', ['CreatedAt', 'TransactionDate', 'Date']);
    $iiIdForTx = table_exists('InventoryItems') ? dms_first_col('InventoryItems', ['ItemID', 'InventoryID', 'InventoryItemID', 'ItemId', 'id']) : null;
    $iiProductForTx = table_exists('InventoryItems') ? dms_first_col('InventoryItems', ['ProductID', 'ProductId', 'product_id']) : null;
    $iiWarehouseForTx = table_exists('InventoryItems') ? dms_first_col('InventoryItems', ['WarehouseID', 'WarehouseId', 'warehouse_id']) : null;
    $wIdColTx = table_exists('Warehouses') ? dms_first_col('Warehouses', ['WarehouseID', 'WarehouseId', 'warehouse_id', 'ID', 'Id', 'id']) : null;
    $wNameColTx = table_exists('Warehouses') ? dms_first_col('Warehouses', ['WarehouseName', 'Name', 'warehouse_name', 'name']) : null;
    if ($txItemCol && $txQtyCol && $iiIdForTx && $iiProductForTx && $iiWarehouseForTx && $pIdCol && $pNameCol && $wIdColTx && $wNameColTx) {
        $typeJoin = '';
        $typeExpr = "CASE WHEN it." . dms_bt($txQtyCol) . " >= 0 THEN 'IN' ELSE 'OUT' END";
        if ($txTypeCol && table_exists('InventoryTransactionTypes')) {
            $typeIdCol = dms_first_col('InventoryTransactionTypes', ['TransactionTypeID', 'TypeID', 'ID', 'Id', 'id']);
            $typeNameCol = dms_first_col('InventoryTransactionTypes', ['TypeName', 'Name', 'TransactionTypeName']);
            if ($typeIdCol && $typeNameCol) {
                $typeJoin = ' LEFT JOIN InventoryTransactionTypes itt ON itt.' . dms_bt($typeIdCol) . ' = it.' . dms_bt($txTypeCol);
                $typeExpr = 'COALESCE(itt.' . dms_bt($typeNameCol) . ", CASE WHEN it." . dms_bt($txQtyCol) . " >= 0 THEN 'IN' ELSE 'OUT' END)";
            }
        }
        $reasonExpr = $txReasonCol ? 'COALESCE(it.' . dms_bt($txReasonCol) . ", 'No reason')" : "'No reason'";
        $createdExpr = $txCreatedCol ? 'it.' . dms_bt($txCreatedCol) : 'NOW()';
        $flowByReason = safe_all("SELECT {$typeExpr} AS TransactionType, {$reasonExpr} AS Reason,
                SUM(CASE WHEN it." . dms_bt($txQtyCol) . " > 0 THEN it." . dms_bt($txQtyCol) . " ELSE 0 END) AS TotalIn,
                SUM(CASE WHEN it." . dms_bt($txQtyCol) . " < 0 THEN ABS(it." . dms_bt($txQtyCol) . ") ELSE 0 END) AS TotalOut,
                COUNT(*) AS TransactionCount
            FROM InventoryTransactions it
            {$typeJoin}
            GROUP BY TransactionType, Reason
            ORDER BY TransactionCount DESC
            LIMIT 10");
        $recentTx = safe_all("SELECT
                " . ($txIdCol ? 'it.' . dms_bt($txIdCol) : '0') . " AS TransactionID,
                {$createdExpr} AS CreatedAt,
                p." . dms_bt($pNameCol) . " AS ProductName,
                w." . dms_bt($wNameColTx) . " AS WarehouseName,
                {$typeExpr} AS TypeName,
                it." . dms_bt($txQtyCol) . " AS QuantityChange,
                {$reasonExpr} AS Reason
            FROM InventoryTransactions it
            JOIN InventoryItems ii ON ii." . dms_bt($iiIdForTx) . " = it." . dms_bt($txItemCol) . "
            JOIN Products p ON p." . dms_bt($pIdCol) . " = ii." . dms_bt($iiProductForTx) . "
            JOIN Warehouses w ON w." . dms_bt($wIdColTx) . " = ii." . dms_bt($iiWarehouseForTx) . "
            {$typeJoin}
            ORDER BY {$createdExpr} DESC
            LIMIT 12");
    }
}

if (!table_exists('Products')) {
    $setupMessage = 'Database chưa có bảng Products.';
} elseif (!table_exists('InventoryItems') && !$pStockCol) {
    $setupMessage = 'Không thấy bảng InventoryItems và cũng không thấy cột StockQuantity/Quantity trong Products.';
} elseif (!$inventory && table_count('Products') === 0) {
    $setupMessage = 'Bảng Products hiện có 0 dòng. Cần import dữ liệu sản phẩm trước.';
}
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
            <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success border-0 rounded-4 shadow-sm mb-4"><i class="fa-solid fa-circle-check me-2"></i>Inventory transaction completed.</div><?php endif; ?>
            <?php if ($setupMessage): ?><div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= h($setupMessage) ?> Mở <a href="db_check.php">db_check.php</a> để xem bảng nào đang có dữ liệu.</div><?php endif; ?>

            <section class="kpi-grid">
                <a class="kpi-card" href="inventory.php"><div class="kpi-icon"><i class="fa-solid fa-cubes"></i></div><div class="kpi-label">Total SKUs</div><div class="kpi-value"><?= number_format((float)$totalSkus) ?></div><div class="kpi-foot">Source: <?= h($inventorySource) ?></div></a>
                <a class="kpi-card" href="inventory.php?status=low"><div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="kpi-label">Low Stock</div><div class="kpi-value"><?= number_format((float)$lowStock) ?></div><div class="kpi-foot">Quantity below min level</div></a>
                <a class="kpi-card" href="inventory.php?status=out"><div class="kpi-icon"><i class="fa-solid fa-circle-xmark"></i></div><div class="kpi-label">Out of Stock</div><div class="kpi-value"><?= number_format((float)$outStock) ?></div><div class="kpi-foot">Need replenishment</div></a>
                <article class="kpi-card"><div class="kpi-icon"><i class="fa-solid fa-warehouse"></i></div><div class="kpi-label">Warehouses</div><div class="kpi-value"><?= number_format((float)count($warehouses)) ?></div><div class="kpi-foot">Active warehouse locations</div></article>
            </section>

            <section class="toolbar">
                <form class="filter-form" method="GET" action="inventory.php">
                    <input class="form-control-dms" name="q" value="<?= h($q) ?>" placeholder="Search product, ERP code" style="min-width:260px;">
                    <select class="form-select-dms" name="warehouse_id">
                        <option value="0">All Warehouses</option>
                        <?php foreach ($warehouses as $w): ?><option value="<?= h($w['WarehouseID']) ?>" <?= $selectedWarehouse===(int)$w['WarehouseID']?'selected':'' ?>><?= h($w['WarehouseName']) ?></option><?php endforeach; ?>
                    </select>
                    <select class="form-select-dms" name="status">
                        <option value="all" <?= $status==='all'?'selected':'' ?>>All Status</option>
                        <option value="alert" <?= $status==='alert'?'selected':'' ?>>Low + Out Stock</option>
                        <option value="low" <?= $status==='low'?'selected':'' ?>>Low Stock Only</option>
                        <option value="out" <?= $status==='out'?'selected':'' ?>>Out of Stock Only</option>
                    </select>
                    <button class="btn-dms btn-outline-dms" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
                    <?php if ($q !== '' || $selectedWarehouse > 0 || $status !== 'all'): ?><a class="btn-dms btn-outline-dms" href="inventory.php">Clear</a><?php endif; ?>
                </form>
                <div class="filter-form"><button class="btn-dms btn-primary-dms" data-bs-toggle="modal" data-bs-target="#stockModal" onclick="setTransactionType('IN')"><i class="fa-solid fa-arrow-down"></i> Stock In</button><button class="btn-dms btn-outline-dms" data-bs-toggle="modal" data-bs-target="#stockModal" onclick="setTransactionType('OUT')"><i class="fa-solid fa-arrow-up"></i> Stock Out</button></div>
            </section>

            <section class="panel">
                <div class="panel-header"><h3 class="panel-title">Inventory Performance <span class="badge-dms badge-info"><?= count($inventory) ?> rows</span></h3><a class="btn-dms btn-outline-dms" href="products.php">View Products</a></div>
                <div class="table-wrap"><table class="table-dms"><thead><tr><th>Product</th><th>Category</th><th>Warehouse</th><th>Location</th><th>Current Stock</th><th>Min. Stock Level</th><th>Status</th><th>Updated</th></tr></thead><tbody>
                    <?php if ($inventory): foreach ($inventory as $item): ?><tr class="<?= dms_row_class($item['StockStatus']) ?>"><td><a href="products.php?q=<?= urlencode($item['ProductName']) ?>"><strong><?= h($item['ProductName']) ?></strong></a><br><small class="text-muted"><?= h($item['ERPProductCode'] ?: '-') ?></small></td><td><?= h($item['CategoryName']) ?></td><td><?= h($item['WarehouseName']) ?></td><td><?= h($item['LocationName']) ?></td><td><strong><?= number_format((float)$item['Quantity']) ?></strong></td><td><?= number_format((float)$item['MinStockLevel']) ?></td><td><span class="badge-dms <?= dms_stock_badge($item['StockStatus']) ?>"><?= h($item['StockStatus']) ?></span></td><td><?= h($item['UpdatedAt'] ? date('d/m/Y H:i', strtotime($item['UpdatedAt'])) : '-') ?></td></tr><?php endforeach; else: ?><tr><td colspan="8" class="empty-state">Không có dữ liệu tồn kho phù hợp. Nếu Products cũng rỗng, cần import data sản phẩm/tồn kho trước.</td></tr><?php endif; ?>
                </tbody></table></div>
            </section>

            <section class="grid-2 mt-4" id="transaction-history">
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Stock In / Out by reason</h3></div><div class="table-wrap"><table class="table-dms"><thead><tr><th>Type</th><th>Reason</th><th>Total In</th><th>Total Out</th><th>Transactions</th></tr></thead><tbody><?php if ($flowByReason): foreach ($flowByReason as $r): ?><tr><td><span class="badge-dms <?= (float)$r['TotalOut']>0?'badge-warning':'badge-success' ?>"><?= h($r['TransactionType']) ?></span></td><td><?= h($r['Reason']) ?></td><td><?= number_format((float)$r['TotalIn']) ?></td><td><?= number_format((float)$r['TotalOut']) ?></td><td><?= number_format((float)$r['TransactionCount']) ?></td></tr><?php endforeach; else: ?><tr><td colspan="5" class="empty-state">Chưa có lịch sử nhập/xuất kho.</td></tr><?php endif; ?></tbody></table></div></div>
                <div class="panel"><div class="panel-header"><h3 class="panel-title">Transaction History</h3><span class="badge-dms badge-muted">Latest</span></div><div class="panel-body notice-list"><?php if ($recentTx): foreach ($recentTx as $tx): ?><div class="notice-item <?= (float)$tx['QuantityChange'] < 0 ? 'warning' : '' ?>"><span class="notice-dot"></span><div><strong><?= h($tx['ProductName']) ?> · <?= h($tx['WarehouseName']) ?></strong><br><small class="text-muted"><?= h($tx['TypeName']) ?> · Qty: <?= number_format((float)$tx['QuantityChange']) ?> · <?= h($tx['Reason']) ?> · <?= h($tx['CreatedAt'] ? date('d/m/Y H:i', strtotime($tx['CreatedAt'])) : '-') ?></small></div></div><?php endforeach; else: ?><div class="empty-state">No transaction history.</div><?php endif; ?></div></div>
            </section>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?><section class="panel mt-4"><div class="panel-header"><h3 class="panel-title">Query errors</h3><a class="badge-dms badge-warning text-decoration-none" href="db_check.php">Check DB</a></div><div class="panel-body notice-list"><?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 8) as $err): ?><div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div><?php endforeach; ?></div></section><?php endif; ?>
        </main>
    </div>
</div>

<div class="modal fade" id="stockModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="process_inventory.php" method="POST"><div class="modal-header"><h5 class="modal-title" id="stockModalTitle">Stock Transaction</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="transaction_type" id="modalTransactionType"><div class="mb-3"><label class="form-label">Inventory Item</label><select class="form-select-dms w-100" name="item_id" required><?php foreach ($inventory as $item): ?><option value="<?= h($item['ItemID']) ?>"><?= h($item['ProductName']) ?> — <?= h($item['WarehouseName']) ?> — Stock: <?= number_format((float)$item['Quantity']) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label class="form-label">Quantity Change</label><input class="form-control-dms w-100" type="number" name="quantity_change" min="1" value="1" required></div><div class="mb-3"><label class="form-label">Reason</label><input class="form-control-dms w-100" name="reason" placeholder="Nhập hàng từ nhà máy / xuất cho đơn hàng..."></div></div><div class="modal-footer"><button class="btn-dms btn-outline-dms" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn-dms btn-primary-dms" type="submit">Confirm</button></div></form></div></div></div>
<script>
function setTransactionType(type) {
  document.getElementById('modalTransactionType').value = type;
  document.getElementById('stockModalTitle').innerHTML = type === 'IN' ? '<i class="fa-solid fa-arrow-down text-success me-2"></i>Stock In' : '<i class="fa-solid fa-arrow-up text-warning me-2"></i>Stock Out';
}
</script>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
