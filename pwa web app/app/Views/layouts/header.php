<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#111111">
    <link rel="manifest" href="<?= APP_URL ?>/manifest.webmanifest">
    <script>
      (()=>{try{const m=localStorage.getItem('bms-theme-mode')||'system';const d=m==='dark'||(m==='system'&&matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.dataset.theme=d?'dark':'light';document.documentElement.dataset.themeMode=m;document.documentElement.setAttribute('data-bs-theme',d?'dark':'light');document.documentElement.style.colorScheme=d?'dark':'light'}catch(e){}})();
    </script>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle ?? 'BookMyStudio - Book Premium Studios On-Demand') ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription ?? 'Find studios for rent near you with BookMyStudio. Book podcast, recording, photography, video and teaching studios by the hour across India.', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl ?? (rtrim(APP_URL, '/') . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/')), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="<?= htmlspecialchars($robots ?? 'index,follow', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="<?= htmlspecialchars($ogType ?? 'website', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle ?? 'BookMyStudio | Book Studios for Rent Near You', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDescription ?? 'Find and book creative studios by the hour on BookMyStudio.', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl ?? rtrim(APP_URL, '/'), ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>"><meta property="og:image:alt" content="<?= htmlspecialchars($ogImageAlt ?? $pageTitle ?? 'BookMyStudio', ENT_QUOTES, 'UTF-8') ?>"><meta name="twitter:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <?php if (!empty($articlePublishedAt)): ?><meta property="article:published_time" content="<?= htmlspecialchars($articlePublishedAt, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <?php if (!empty($articleModifiedAt)): ?><meta property="article:modified_time" content="<?= htmlspecialchars($articleModifiedAt, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle ?? 'BookMyStudio | Book Studios for Rent Near You', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDescription ?? 'Find and book creative studios by the hour on BookMyStudio.', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="alternate" type="application/rss+xml" title="BookMyStudio Blog" href="<?= APP_URL ?>/blogs/feed.xml">
    <?php if (!empty($schemaData)): ?><script type="application/ld+json"><?= json_encode($schemaData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script><?php endif; ?>
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/images/favicon.png?v=2">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/images/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= APP_URL ?>/images/icon-192.png">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/pwa.css?v=1">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css?v=20261027-owner-cta-polish-1">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/mobile.css?v=20261024-home-trust-compact-1">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/brand-theme.css?v=20261028-mobile-studio-card-polish-1">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/auth-pages.css?v=20261029-split-auth-6">
    <script src="<?= APP_URL ?>/js/mobile.js?v=20261028-toasts-1" defer></script>
    <script src="<?= APP_URL ?>/js/home-category-carousel.js?v=20261013-tablet-swipe-2" defer></script>
    <script src="<?= APP_URL ?>/js/nearby-studios.js?v=20261022-nearby-map-direct-1" defer></script>
    <script src="<?= APP_URL ?>/js/studio-address-geocode.js?v=20261021-map-pins" defer></script>
    <!-- Facebook Pixel Code -->
    <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
        (window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '1435754667887526');
        fbq('track', 'PageView');
    </script>
    <!-- End Facebook Pixel Code -->
</head>
<body>
    <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=1435754667887526&amp;ev=PageView&amp;noscript=1" alt=""></noscript>
    <?php $currentPublicPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'); $appBasePath = '/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/'); if ($appBasePath !== '/' && str_starts_with($currentPublicPath, $appBasePath . '/')) $currentPublicPath = substr($currentPublicPath, strlen($appBasePath)); $isHomePage = ($currentPublicPath === '/' || trim($currentPublicPath, '/') === ''); $isStudiosPage = str_starts_with($currentPublicPath, '/studios'); ?>
    <script>window.BMS_BASE_URL = <?= json_encode(rtrim(APP_URL, '/'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>

    <!-- Sticky Glassmorphism Navigation Bar -->
    <nav class="navbar navbar-expand-lg sticky-top navbar-glass py-2 <?= $isHomePage ? 'bms-home-nav' : '' ?>">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="<?= APP_URL ?>/" aria-label="BookMyStudio home">
                <img class="site-brand-logo" src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="Book My Studio">
            </a>

            <button class="navbar-toggler border-0 text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="navContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-2">
                    <?php if (!$currentUser || in_array($currentUser['role'] ?? '', ['user', 'owner'], true)): ?>
                        <li class="nav-item"><a class="nav-link px-3 fw-medium" href="<?= APP_URL ?>/page/how-it-works">How it Works</a></li>
                        <li class="nav-item"><a class="nav-link px-3 fw-medium" href="<?= APP_URL ?>/page/about">About Us</a></li>
                        <li class="nav-item"><a class="nav-link px-3 fw-medium" href="<?= APP_URL ?>/studios">Explore Studios</a></li>
                        <li class="nav-item"><a class="nav-link px-3 fw-medium" href="<?= APP_URL ?>/page/contact">Contact</a></li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <?php if ($currentUser): ?>
                        <?php $publicRoleLabels = ['user' => 'User', 'owner' => 'Studio Owner', 'admin' => 'Super Admin']; ?>
                        <div class="bms-public-user-label" aria-label="Signed in as <?= htmlspecialchars($currentUser['name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($publicRoleLabels[$currentUser['role']] ?? ucfirst((string)$currentUser['role']), ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (!empty($currentUser['profile_picture'])): ?>
                                <img class="bms-profile-avatar" src="<?= htmlspecialchars($currentUser['profile_picture'], ENT_QUOTES, 'UTF-8') ?>" alt="" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <span class="bms-profile-avatar bms-profile-initials" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr(trim((string)($currentUser['name'] ?? 'U')), 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <span class="bms-public-user-name"><?= htmlspecialchars($currentUser['name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="bms-public-user-role"><?= htmlspecialchars($publicRoleLabels[$currentUser['role']] ?? ucfirst((string)$currentUser['role']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <?php if (in_array(($currentUser['role'] ?? ''), ['owner', 'admin'], true)): ?>
                            <a href="<?= APP_URL ?>/<?= $currentUser['role'] ?>/dashboard" class="btn btn-sm btn-primary-gradient"><i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>Dashboard</a>
                            <a href="<?= APP_URL ?>/logout" class="btn btn-sm btn-outline-custom" aria-label="Log out"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Log out</a>
                        <?php endif; ?>
                        <?php if (($currentUser['role'] ?? '') === 'user'): ?>
                            <a href="<?= APP_URL ?>/logout" class="btn btn-sm btn-outline-danger" aria-label="Log out"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Log out</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?= APP_URL ?>/login" class="btn btn-outline-custom">Log In</a>
                        <a href="<?= APP_URL ?>/register?role=owner" class="btn btn-primary-gradient">List Studio <i class="bi bi-arrow-right ms-1"></i></a>
                    <?php endif; ?>
                    <button type="button" class="bms-theme-toggle" data-theme-toggle aria-label="Theme mode: system" title="Theme mode: system"><i class="bi bi-circle-half" aria-hidden="true"></i><span class="visually-hidden">Change color theme</span></button>
                </div>
            </div>
        </div>
    </nav>

    <?php
        $isPublicCustomer = !$currentUser || ($currentUser['role'] ?? '') === 'user';
        $isBookingsPage = str_starts_with($currentPublicPath, '/user/bookings');
        $isFavoritesPage = str_starts_with($currentPublicPath, '/user/favorites');
        $isBlogsPage = str_starts_with($currentPublicPath, '/blogs');
        $isContactPage = $currentPublicPath === '/page/contact';
        $showBottomNav = $isPublicCustomer && ($isHomePage || $isStudiosPage || $isBookingsPage || $isFavoritesPage || $isBlogsPage || $isContactPage);
    ?>
    <?php if ($showBottomNav): ?>
    <nav class="bms-bottom-nav" aria-label="Main navigation">
        <a href="<?= APP_URL ?>/" class="<?= $isHomePage ? 'is-active' : '' ?>" <?= $isHomePage ? 'aria-current="page"' : '' ?>><i class="bi bi-house-door-fill"></i><span>Home</span></a>
        <a href="<?= APP_URL ?>/studios" class="<?= $isStudiosPage ? 'is-active' : '' ?>" <?= $isStudiosPage ? 'aria-current="page"' : '' ?>><i class="bi bi-search"></i><span>Explore</span></a>
        <a href="<?= APP_URL ?>/blogs" class="<?= $isBlogsPage ? 'is-active' : '' ?>" <?= $isBlogsPage ? 'aria-current="page"' : '' ?>><i class="bi bi-journal-text"></i><span>Blog</span></a>
        <a class="bms-bottom-nav-book <?= $isBookingsPage ? 'is-active' : '' ?>" href="<?= APP_URL ?>/user/bookings" <?= $isBookingsPage ? 'aria-current="page"' : '' ?>><i class="bi bi-calendar2-check"></i><span>Bookings</span></a>
        <a href="<?= APP_URL ?>/user/favorites" class="<?= $isFavoritesPage ? 'is-active' : '' ?>" <?= $isFavoritesPage ? 'aria-current="page"' : '' ?>><i class="bi bi-heart"></i><span>Favorites</span></a>
    </nav>
    <?php endif; ?>

    <!-- Server flash messages are announced as accessible toasts by main.js. -->
    <?php if ($flashSuccess): ?><div data-bms-toast="success" hidden><?= $flashSuccess ?></div><?php endif; ?>
    <?php if ($flashError): ?><div data-bms-toast="error" hidden><?= $flashError ?></div><?php endif; ?>
    <?php if ($flashInfo): ?><div data-bms-toast="info" hidden><?= $flashInfo ?></div><?php endif; ?>

































