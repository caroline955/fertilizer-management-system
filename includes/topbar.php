<?php
$pageTitle = $pageTitle ?? 'PVCFC DMS';
$pageSubtitle = $pageSubtitle ?? 'Professional distribution management interface';
?>
<header class="topbar">
    <div>
        <h1 class="page-title"><?= h($pageTitle) ?></h1>
        <p class="page-kicker"><?= h($pageSubtitle) ?></p>
    </div>
    <div class="top-actions">
        <?php if (!empty($GLOBALS['ACTIVE_DB_NAME'])): ?>
            <a class="badge-dms badge-success text-decoration-none" href="db_check.php"><i class="fa-solid fa-database"></i><?= h($GLOBALS['ACTIVE_DB_NAME']) ?></a>
        <?php else: ?>
            <a class="badge-dms badge-danger text-decoration-none" href="db_check.php"><i class="fa-solid fa-triangle-exclamation"></i>DB not connected</a>
        <?php endif; ?>
        <a class="btn-dms btn-outline-dms" href="dashboard.php#system-alerts"><i class="fa-regular fa-bell"></i> Alerts</a>
        <div class="user-pill">
            <span class="avatar">A</span>
            <span class="d-none d-md-inline">Admin Cà Mau</span>
        </div>
    </div>
</header>
