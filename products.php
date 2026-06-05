<?php
require_once __DIR__ . '/connect.php';
$pageTitle = 'Products';
$pageSubtitle = 'Product catalog and base price management - connected directly from MySQL';

function dms_first_col(string $table, array $columns): ?string {
    foreach ($columns as $col) {
        if (function_exists('column_exists') && column_exists($table, $col)) return $col;
    }
    return null;
}

function dms_bt(?string $identifier): string {
    return '`' . str_replace('`', '``', (string)$identifier) . '`';
}

$q = trim($_GET['q'] ?? '');
$params = [];
$products = [];
$productCount = table_exists('Products') ? table_count('Products') : 0;
$productQueryNote = '';

if (table_exists('Products')) {
    $pIdCol = dms_first_col('Products', ['ProductID', 'ProductId', 'product_id', 'ID', 'Id', 'id']);
    $pNameCol = dms_first_col('Products', ['ProductName', 'Name', 'product_name', 'name']);
    $pCodeCol = dms_first_col('Products', ['ERPProductCode', 'ProductCode', 'SKU', 'Code', 'ERPCode', 'product_code']);
    $pPriceCol = dms_first_col('Products', ['BasePrice', 'Price', 'UnitPrice', 'SellingPrice', 'ListPrice']);
    $pCategoryIdCol = dms_first_col('Products', ['CategoryID', 'CategoryId', 'category_id']);
    $pCategoryTextCol = dms_first_col('Products', ['CategoryName', 'Category', 'ProductCategory']);
    $pDeletedCol = dms_first_col('Products', ['IsDeleted', 'Deleted', 'is_deleted']);

    if (!$pIdCol || !$pNameCol) {
        $productQueryNote = 'Products table exists but ProductID/ProductName column cannot be detected.';
    } else {
        $idExpr = 'p.' . dms_bt($pIdCol);
        $nameExpr = 'p.' . dms_bt($pNameCol);
        $codeExpr = $pCodeCol ? 'p.' . dms_bt($pCodeCol) : "''";
        $priceExpr = $pPriceCol ? 'p.' . dms_bt($pPriceCol) : '0';

        $joinCategory = '';
        $catExpr = "'General'";
        $categorySearchExprs = [];
        if ($pCategoryIdCol && table_exists('Categories')) {
            $cIdCol = dms_first_col('Categories', ['CategoryID', 'CategoryId', 'category_id', 'ID', 'Id', 'id']);
            $cNameCol = dms_first_col('Categories', ['CategoryName', 'Name', 'category_name', 'name']);
            $cDeletedCol = dms_first_col('Categories', ['IsDeleted', 'Deleted', 'is_deleted']);
            if ($cIdCol && $cNameCol) {
                $joinCategory = ' LEFT JOIN Categories c ON c.' . dms_bt($cIdCol) . ' = p.' . dms_bt($pCategoryIdCol);
                if ($cDeletedCol) $joinCategory .= ' AND COALESCE(c.' . dms_bt($cDeletedCol) . ',0)=0';
                $catExpr = 'COALESCE(c.' . dms_bt($cNameCol) . ", 'General')";
                $categorySearchExprs[] = 'c.' . dms_bt($cNameCol);
            }
        } elseif ($pCategoryTextCol) {
            $catExpr = 'COALESCE(p.' . dms_bt($pCategoryTextCol) . ", 'General')";
            $categorySearchExprs[] = 'p.' . dms_bt($pCategoryTextCol);
        }

        $joinSales = '';
        $soldExpr = '0';
        $revenueExpr = '0';
        if (table_exists('OrderDetails')) {
            $odProductIdCol = dms_first_col('OrderDetails', ['ProductID', 'ProductId', 'product_id']);
            $odQtyCol = dms_first_col('OrderDetails', ['Quantity', 'Qty', 'quantity']);
            $odPriceCol = dms_first_col('OrderDetails', ['UnitPrice', 'Price', 'SellingPrice', 'unit_price']);
            $odDeletedCol = dms_first_col('OrderDetails', ['IsDeleted', 'Deleted', 'is_deleted']);
            if ($odProductIdCol && $odQtyCol) {
                $joinSales = ' LEFT JOIN OrderDetails od ON od.' . dms_bt($odProductIdCol) . ' = ' . $idExpr;
                if ($odDeletedCol) $joinSales .= ' AND COALESCE(od.' . dms_bt($odDeletedCol) . ',0)=0';
                $soldExpr = 'COALESCE(SUM(od.' . dms_bt($odQtyCol) . '),0)';
                $linePriceExpr = $odPriceCol ? 'od.' . dms_bt($odPriceCol) : $priceExpr;
                $revenueExpr = 'COALESCE(SUM(od.' . dms_bt($odQtyCol) . ' * ' . $linePriceExpr . '),0)';
            }
        }

        $where = '1=1';
        if ($pDeletedCol) $where .= ' AND COALESCE(p.' . dms_bt($pDeletedCol) . ',0)=0';
        if ($q !== '') {
            $searchParts = [$nameExpr];
            if ($pCodeCol) $searchParts[] = $codeExpr;
            foreach ($categorySearchExprs as $expr) $searchParts[] = $expr;
            $where .= ' AND (' . implode(' LIKE :q OR ', $searchParts) . ' LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $products = safe_all("SELECT
                {$idExpr} AS ProductID,
                {$nameExpr} AS ProductName,
                {$codeExpr} AS ERPProductCode,
                {$priceExpr} AS BasePrice,
                {$catExpr} AS CategoryName,
                {$soldExpr} AS SoldQuantity,
                {$revenueExpr} AS SalesRevenue
            FROM Products p
            {$joinCategory}
            {$joinSales}
            WHERE {$where}
            GROUP BY {$idExpr}, {$nameExpr}, {$codeExpr}, {$priceExpr}, {$catExpr}
            ORDER BY {$nameExpr} ASC
            LIMIT 200", $params);
    }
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
            <section class="toolbar">
                <form class="filter-form" method="GET" action="products.php">
                    <input class="form-control-dms" name="q" value="<?= h($q) ?>" placeholder="Search product, ERP code, category..." style="min-width:360px;">
                    <button class="btn-dms btn-outline-dms" type="submit"><i class="fa-solid fa-search"></i> Search</button>
                    <?php if ($q !== ''): ?><a class="btn-dms btn-outline-dms" href="products.php">Clear</a><?php endif; ?>
                </form>
                <a class="btn-dms btn-outline-dms" href="inventory.php"><i class="fa-solid fa-boxes-stacked"></i> View Inventory</a>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <h3 class="panel-title">Products / Categories <span class="badge-dms badge-info"><?= number_format((float)$productCount) ?> rows in Products</span></h3>
                    <button class="btn-dms btn-primary-dms" type="button"><i class="fa-solid fa-plus"></i> Add Product</button>
                </div>
                <div class="table-wrap">
                    <table class="table-dms">
                        <thead><tr><th>Product</th><th>ERP Code</th><th>Category</th><th>Base Price</th><th>Sold Qty</th><th>Revenue</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if ($products): foreach ($products as $p): ?>
                            <tr>
                                <td><strong><?= h($p['ProductName']) ?></strong></td>
                                <td><?= h($p['ERPProductCode'] ?: '-') ?></td>
                                <td><?= h($p['CategoryName'] ?: 'General') ?></td>
                                <td><strong><?= money_vnd($p['BasePrice']) ?></strong></td>
                                <td><?= number_format((float)$p['SoldQuantity']) ?></td>
                                <td><?= money_vnd($p['SalesRevenue']) ?></td>
                                <td><span class="badge-dms badge-success">Active</span></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="7" class="empty-state">
                                Không có dữ liệu sản phẩm để hiển thị.
                                <?php if (!table_exists('Products')): ?> Bảng Products chưa tồn tại trong database.<?php endif; ?>
                                <?php if ($productCount === 0 && table_exists('Products')): ?> Bảng Products đang có 0 dòng, cần import INSERT data cho Products.<?php endif; ?>
                                <?= h($productQueryNote) ?>
                            </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if (!empty($GLOBALS['DMS_QUERY_ERRORS'])): ?>
                <section class="panel mt-4">
                    <div class="panel-header"><h3 class="panel-title">Query errors</h3><a class="badge-dms badge-warning text-decoration-none" href="db_check.php">Check DB structure</a></div>
                    <div class="panel-body notice-list">
                        <?php foreach (array_slice($GLOBALS['DMS_QUERY_ERRORS'], 0, 6) as $err): ?>
                            <div class="notice-item danger"><span class="notice-dot"></span><div><strong><?= h($err['error']) ?></strong><br><small class="text-muted"><?= h($err['sql']) ?></small></div></div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
