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
    <title><?= htmlspecialchars($pageTitle ?? 'Studio Owner Dashboard') ?> — BookMyStudio</title>
    <meta name="description" content="BookMyStudio Studio Owner Dashboard - Manage your studios, bookings, and revenue.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ananda&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css?v=20261028-equipment-included-1">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/dashboard.css?v=20261028-dashboard-layout-fix-2">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/brand-theme.css?v=20261028-mobile-detail-tabs-equal-1">
</head>
<body class="dashboard-body owner-dashboard">

<section class="dashboard-mobile-notice owner-mobile-notice" role="alert" aria-labelledby="dashboardMobileNoticeTitle">
    <div class="dashboard-mobile-notice-card">
        <span class="dashboard-mobile-notice-icon"><i class="bi bi-display"></i></span>
        <span class="dashboard-mobile-notice-label">STUDIO OWNER PORTAL</span>
        <h1 id="dashboardMobileNoticeTitle">Desktop view required</h1>
        <p>This portal works on desktop screens. Open it on a laptop or desktop to manage your studios and bookings.</p>
    </div>
</section>

<div class="dashboard-wrapper">
    <!-- Studio Owner Sidebar -->
    <aside class="dashboard-sidebar" id="ownerSidebar">
        <div class="sidebar-brand">
            <a href="<?= APP_URL ?>/" class="brand-link" aria-label="BookMyStudio home">
                <div class="brand-text">
                    <img class="dashboard-brand-logo" src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="Book My Studio">
                    <span class="brand-role">Studio Owner Portal</span>
                </div>
            </a>
        </div>

        <div class="sidebar-user-card">
            <div class="user-avatar"><i class="bi bi-person-fill"></i></div>
            <div class="user-info">
                <div class="user-name"><?= htmlspecialchars($currentUser['name'] ?? 'Studio Owner') ?></div>
                <span class="user-badge">Studio Owner</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Main Menu</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= APP_URL ?>/owner/dashboard" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/dashboard')!==false?'active':'' ?>">
                        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                    </a>
                </li>
                <li>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/owner/studios" class="sidebar-link <?= (strpos($_SERVER['REQUEST_URI']??'','/owner/studios')!==false&&strpos($_SERVER['REQUEST_URI']??'','/owner/studios/toggle')===false)?'active':'' ?>">
                        <i class="bi bi-building"></i><span>My Studios</span>
                    </a>
                </li>
                <li><a href="<?= APP_URL ?>/owner/studios/create" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/studios/create')!==false?'active':'' ?>"><i class="bi bi-plus-circle"></i><span>Create Studio</span></a></li>
                <li>
                    <a href="<?= APP_URL ?>/owner/bookings" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/bookings')!==false?'active':'' ?>">
                        <i class="bi bi-receipt"></i><span>Booking Requests</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/owner/calendar" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/calendar')!==false?'active':'' ?>">
                        <i class="bi bi-calendar3"></i><span>Calendar &amp; Slots</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Tools</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= APP_URL ?>/owner/coupons" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/coupons')!==false?'active':'' ?>">
                        <i class="bi bi-ticket-perforated"></i><span>Discount Coupons</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/owner/reviews" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/reviews')!==false?'active':'' ?>">
                        <i class="bi bi-star"></i><span>Reviews &amp; Replies</span>
                    </a>
                </li>
                <li>
                    <a href="<?= APP_URL ?>/owner/reports/export?format=excel" class="sidebar-link">
                        <i class="bi bi-file-earmark-excel" style="color:#16a34a;"></i><span>Export All Bookings</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Account</div>
            <ul class="sidebar-menu">
                <li><a href="<?= APP_URL ?>/owner/support" class="sidebar-link <?= strpos($_SERVER['REQUEST_URI']??'','/owner/support')!==false?'active':'' ?>"><i class="bi bi-question-circle"></i><span>Help &amp; Support</span></a></li>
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
        <header class="dashboard-topbar owner-topbar">
            <button class="sidebar-toggle-btn" type="button" aria-label="Toggle sidebar" onclick="document.getElementById('ownerSidebar').classList.toggle('sidebar-collapsed');document.getElementById('dashboardMain').classList.toggle('sidebar-collapsed');">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="topbar-title">
                <span class="owner-topbar-eyebrow">STUDIOHUB <i class="bi bi-chevron-right"></i> OWNER WORKSPACE</span>
                <h6 class="mb-0"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h6>
            </div>
            <div class="topbar-actions">
                <button type="button" class="bms-theme-toggle" data-theme-toggle aria-label="Theme mode: system" title="Theme mode: system"><i class="bi bi-circle-half" aria-hidden="true"></i><span class="visually-hidden">Change color theme</span></button>
                <a href="<?= APP_URL ?>/owner/reports/export?format=excel" class="btn btn-sm btn-outline-custom owner-topbar-export d-none d-md-inline-flex">
                    <i class="bi bi-file-earmark-spreadsheet"></i><span>Export</span>
                </a>
                <span class="owner-topbar-divider" aria-hidden="true"></span>
                <span class="owner-topbar-account" title="<?= htmlspecialchars($currentUser['name'] ?? 'Studio Owner', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="owner-topbar-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr(trim((string)($currentUser['name'] ?? 'O')), 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="owner-topbar-account-name"><?= htmlspecialchars($currentUser['name'] ?? 'Studio Owner', ENT_QUOTES, 'UTF-8') ?></span>
                </span>
                <a href="<?= APP_URL ?>/logout" class="owner-topbar-logout" aria-label="Log out" title="Log out">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </header>

        <?php if ($flashSuccess): ?><div data-bms-toast="success" hidden><?= $flashSuccess ?></div><?php endif; ?>
        <?php if ($flashError): ?><div data-bms-toast="error" hidden><?= $flashError ?></div><?php endif; ?>
        <?php if ($flashInfo): ?><div data-bms-toast="info" hidden><?= $flashInfo ?></div><?php endif; ?>

        <div class="dashboard-content">

