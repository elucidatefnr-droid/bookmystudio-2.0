<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#111111">
    <link rel="manifest" href="<?= APP_URL ?>/manifest.webmanifest">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/pwa.css?v=1">
    <script>(()=>{try{const m=localStorage.getItem('bms-theme-mode')||'system';const d=m==='dark'||(m==='system'&&matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.dataset.theme=d?'dark':'light';document.documentElement.dataset.themeMode=m;document.documentElement.setAttribute('data-bs-theme',d?'dark':'light');document.documentElement.style.colorScheme=d?'dark':'light'}catch(e){}})();</script>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/images/favicon.png?v=2">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/images/icon-192.png">
    <title><?= htmlspecialchars($pageTitle ?? 'Admin Panel') ?> — BookMyStudio</title>
    <meta name="description" content="BookMyStudio Admin Panel - Platform governance and management.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ananda&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css?v=20261028-equipment-included-1">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/dashboard.css?v=20261028-unlimited-photo-preview-1">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/brand-theme.css?v=20261028-admin-studios-contrast-1">
</head>
<body class="dashboard-body admin-dashboard">

<section class="dashboard-mobile-notice admin-mobile-notice" role="alert" aria-labelledby="dashboardMobileNoticeTitle">
    <div class="dashboard-mobile-notice-card">
        <span class="dashboard-mobile-notice-icon"><i class="bi bi-display"></i></span>
        <span class="dashboard-mobile-notice-label">ADMIN PORTAL</span>
        <h1 id="dashboardMobileNoticeTitle">Desktop view required</h1>
        <p>This portal works on desktop screens. Open it on a laptop or desktop to manage studios, bookings, and users.</p>
    </div>
</section>

<div class="dashboard-wrapper">
    <!-- Admin Sidebar -->
    <aside class="dashboard-sidebar admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?= APP_URL ?>/admin/dashboard" class="brand-link">
                <div class="brand-text">
                    <img class="dashboard-brand-logo" src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="Book My Studio">
                    <span class="brand-role">Admin Panel</span>
                </div>
            </a>
        </div>

        <div class="sidebar-user-card admin-user-card">
            <div class="user-avatar admin-avatar"><i class="bi bi-shield-fill-check"></i></div>
            <div class="user-info">
                <div class="user-name"><?= htmlspecialchars($currentUser['name'] ?? 'Admin') ?></div>
                <span class="user-badge admin-badge">Super Admin</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Overview</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= APP_URL ?>/admin/dashboard" class="sidebar-link <?= (($_SERVER['REQUEST_URI']??'')==='/admin/dashboard'||($_SERVER['REQUEST_URI']??'')==='/admin')?'active':'' ?>">
                        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/activity-logs" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/activity-logs')!==false?'active':'' ?>">
                        <i class="bi bi-clock-history"></i><span>Activity Logs</span>
                    </a>
                </li>
            </ul>

        <div class="nav-section-label mt-3">User Management</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= APP_URL ?>/admin/users" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/users')!==false?'active':'' ?>">
                        <i class="bi bi-people"></i><span>Users (Renters)</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/owners" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/owners')!==false?'active':'' ?>">
                        <i class="bi bi-person-badge"></i><span>Studio Owners</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Studio Management</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= APP_URL ?>/admin/studios" class="sidebar-link <?= (strpos($_SERVER['REQUEST_URI']??'','/admin/studios')!==false&&strpos($_SERVER['REQUEST_URI']??'','/admin/studios/create')===false&&strpos($_SERVER['REQUEST_URI']??'','/admin/studios/import')===false)?'active':'' ?>">
                        <i class="bi bi-building-gear"></i><span>All Studios</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/studios/create" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/studios/create')!==false?'active':'' ?>">
                        <i class="bi bi-plus-circle"></i><span>Create Studio</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/studios/import" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/studios/import')!==false?'active':'' ?>">
                        <i class="bi bi-file-earmark-spreadsheet"></i><span>Import Studios</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/studio-categories" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/studio-categories')!==false?'active':'' ?>">
                        <i class="bi bi-tags"></i><span>Studio Categories</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Finance &amp; Reports</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= APP_URL ?>/admin/bookings" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/bookings')!==false?'active':'' ?>">
                        <i class="bi bi-receipt"></i><span>Bookings</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/reports/export?type=revenue&amp;format=excel" class="sidebar-link">
                        <i class="bi bi-file-earmark-excel" style="color:#16a34a;"></i><span>Revenue Report</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/reports/export?type=studios&amp;format=excel" class="sidebar-link">
                        <i class="bi bi-file-earmark-spreadsheet" style="color:#4f46e5;"></i><span>Studios Report</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/reports/export?type=users&amp;format=excel" class="sidebar-link">
                        <i class="bi bi-file-earmark-person" style="color:#0284c7;"></i><span>Users Report</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Content &amp; Comms</div>
            <ul class="sidebar-menu">
                <li><a href="<?= APP_URL ?>/admin/blogs" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/blogs')!==false?'active':'' ?>"><i class="bi bi-journal-richtext"></i><span>Blog posts</span></a></li>
                <li>
                    <a href="<?= APP_URL ?>/admin/reviews" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/reviews')!==false?'active':'' ?>">
                        <i class="bi bi-star"></i><span>Review Moderation</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/cms" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/cms')!==false?'active':'' ?>">
                        <i class="bi bi-file-text"></i><span>CMS Pages</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/admin/notifications" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/notifications')!==false?'active':'' ?>">
                        <i class="bi bi-broadcast"></i><span>Broadcast Center</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Account</div>
            <ul class="sidebar-menu">
                <li><a href="<?= APP_URL ?>/admin/support" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/admin/support')!==false?'active':'' ?>"><i class="bi bi-question-circle"></i><span>Help &amp; Support</span></a></li>
                <li>
                    <a href="<?= APP_URL ?>/logout" class="sidebar-link sidebar-link-danger">
                        <i class="bi bi-box-arrow-right"></i><span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="dashboard-main" id="dashboardMain">
        <header class="dashboard-topbar">
            <button class="sidebar-toggle-btn" onclick="document.getElementById('adminSidebar').classList.toggle('sidebar-collapsed');document.getElementById('dashboardMain').classList.toggle('sidebar-collapsed');">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="topbar-title">
                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($pageTitle ?? 'Admin Panel') ?></h6>
            </div>
            <div class="topbar-actions">
                <button type="button" class="bms-theme-toggle" data-theme-toggle aria-label="Theme mode: system" title="Theme mode: system"><i class="bi bi-circle-half" aria-hidden="true"></i><span class="visually-hidden">Change color theme</span></button>
                <a href="<?= APP_URL ?>/admin/reports/export?type=revenue&format=excel" class="btn btn-sm btn-outline-custom me-2 d-none d-md-inline-flex">
                    <i class="bi bi-file-earmark-excel text-success me-1"></i> Revenue Report
                </a>
                <a href="<?= APP_URL ?>/logout" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-power"></i>
                </a>
            </div>
        </header>

        <?php if ($flashSuccess): ?><div data-bms-toast="success" hidden><?= $flashSuccess ?></div><?php endif; ?>
        <?php if ($flashError): ?><div data-bms-toast="error" hidden><?= $flashError ?></div><?php endif; ?>
        <?php if ($flashInfo): ?><div data-bms-toast="info" hidden><?= $flashInfo ?></div><?php endif; ?>

        <div class="dashboard-content">


