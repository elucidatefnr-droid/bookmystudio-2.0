<section class="dashboard-list-page dashboard-overview">
    <header class="overview-hero admin-overview-hero">
        <div><span class="overview-eyebrow"><i class="bi bi-shield-check"></i> ADMIN PORTAL</span><h1>Platform overview</h1><p>Monitor renters, studio owners, listings, and bookings.</p></div>
        <div class="overview-hero-actions"><a class="btn btn-light" href="<?= APP_URL ?>/admin/studios"><i class="bi bi-building me-1"></i> Manage studios</a><a class="btn btn-outline-light" href="<?= APP_URL ?>/admin/reports/export?type=revenue&amp;format=excel"><i class="bi bi-download me-1"></i> Export revenue</a></div>
    </header>

    <div class="overview-metrics" aria-label="Platform summary">
        <article class="overview-metric"><span class="overview-metric-icon blue"><i class="bi bi-people"></i></span><div><span>Total renters</span><strong><?= (int)$stats['total_users'] ?></strong></div><a href="<?= APP_URL ?>/admin/users" aria-label="Manage renters"><i class="bi bi-arrow-up-right"></i></a></article>
        <article class="overview-metric"><span class="overview-metric-icon violet"><i class="bi bi-person-badge"></i></span><div><span>Studio owners</span><strong><?= (int)$stats['total_owners'] ?></strong></div><a href="<?= APP_URL ?>/admin/owners" aria-label="Manage owners"><i class="bi bi-arrow-up-right"></i></a></article>
        <article class="overview-metric"><span class="overview-metric-icon amber"><i class="bi bi-buildings"></i></span><div><span>Studios</span><strong><?= (int)$stats['total_studios'] ?></strong></div><a href="<?= APP_URL ?>/admin/studios" aria-label="Manage studios"><i class="bi bi-arrow-up-right"></i></a></article>
        <article class="overview-metric"><span class="overview-metric-icon green"><i class="bi bi-currency-rupee"></i></span><div><span>Gross revenue</span><strong>&#8377;<?= number_format((float)$stats['total_revenue'], 2) ?></strong></div></article>
    </div>

    <div class="overview-quick-actions" aria-label="Quick actions">
        <a href="<?= APP_URL ?>/admin/bookings"><i class="bi bi-receipt"></i><span><strong>Bookings</strong><small>Review reservations</small></span><i class="bi bi-arrow-right"></i></a>
        <a href="<?= APP_URL ?>/admin/users"><i class="bi bi-people"></i><span><strong>Users</strong><small>Manage accounts</small></span><i class="bi bi-arrow-right"></i></a>
        <a href="<?= APP_URL ?>/admin/activity-logs"><i class="bi bi-clock-history"></i><span><strong>Activity logs</strong><small>Track platform events</small></span><i class="bi bi-arrow-right"></i></a>
    </div>

    <section class="dashboard-list-card cookie-visits-panel" aria-labelledby="cookieVisitsTitle">
        <div class="cookie-visits-heading">
            <div>
                <span class="cookie-visits-eyebrow"><i class="bi bi-shield-lock"></i> SUPER ADMIN ONLY</span>
                <h2 id="cookieVisitsTitle">Cookie visit analytics</h2>
                <p>Anonymous visit sessions recorded after visitors accept analytics cookies.</p>
            </div>
            <span class="cookie-visits-privacy"><i class="bi bi-eye-slash"></i> No personal or page-level data</span>
        </div>
        <div class="cookie-visits-stats">
            <article><span>Today</span><strong><?= number_format((int)($cookieVisitStats['today'] ?? 0)) ?></strong><small>Since midnight</small></article>
            <article><span>Last 7 days</span><strong><?= number_format((int)($cookieVisitStats['last_7_days'] ?? 0)) ?></strong><small>Rolling week</small></article>
            <article><span>Last 30 days</span><strong><?= number_format((int)($cookieVisitStats['last_30_days'] ?? 0)) ?></strong><small>Rolling month</small></article>
            <article><span>All time</span><strong><?= number_format((int)($cookieVisitStats['all_time'] ?? 0)) ?></strong><small>Accepted sessions</small></article>
        </div>
    </section>

    <section class="dashboard-list-card overview-bookings-card">
        <div class="dashboard-list-title"><i class="bi bi-calendar-check"></i><h3>Bookings by studio</h3><a href="<?= APP_URL ?>/admin/bookings">All bookings <i class="bi bi-arrow-right"></i></a></div>
        <?php if (empty($studioBookingGroups)): ?><div class="dashboard-list-empty-state"><i class="bi bi-buildings"></i><strong>No studios yet</strong><span>Studio booking details will appear here.</span><a href="<?= APP_URL ?>/admin/studios/create">Create a studio</a></div>
        <?php else: ?>
            <div class="studio-booking-layout">
                <nav class="studio-picker-list" aria-label="Choose a studio">
                    <?php foreach ($studioBookingGroups as $studioGroup): $studioId = (int)$studioGroup['id']; ?>
                        <a class="studio-picker-link <?= $studioId === $selectedStudioId ? 'is-selected' : '' ?>" href="<?= APP_URL ?>/admin/dashboard?studio_id=<?= $studioId ?>" <?= $studioId === $selectedStudioId ? 'aria-current="page"' : '' ?>><span class="studio-picker-name"><?= htmlspecialchars($studioGroup['name'], ENT_QUOTES, 'UTF-8') ?></span><span class="studio-picker-meta"><?= (int)$studioGroup['booking_count'] ?> <?= (int)$studioGroup['booking_count'] === 1 ? 'booking' : 'bookings' ?> &middot; &#8377;<?= number_format((float)$studioGroup['revenue'], 0) ?> paid</span><i class="bi bi-chevron-right"></i></a>
                    <?php endforeach; ?>
                </nav>
                <div class="studio-booking-results">
                    <?php if (!$selectedStudio): ?><div class="studio-booking-prompt"><i class="bi bi-hand-index-thumb"></i><strong>Select a studio</strong><span>Its bookings will appear here.</span></div>
                    <?php else: ?>
                        <div class="studio-booking-heading"><div><h4><?= htmlspecialchars($selectedStudio['name'], ENT_QUOTES, 'UTF-8') ?></h4><span><?= (int)$selectedStudio['booking_count'] ?> total <?= (int)$selectedStudio['booking_count'] === 1 ? 'booking' : 'bookings' ?> &middot; &#8377;<?= number_format((float)$selectedStudio['revenue'], 2) ?> paid</span></div><a class="btn btn-sm btn-outline-custom" href="<?= APP_URL ?>/admin/reports/export?type=bookings&amp;studio_id=<?= (int)$selectedStudioId ?>&amp;format=excel"><i class="bi bi-download"></i> Export</a></div>
                        <?php if (!$selectedStudioBookings): ?><div class="studio-booking-empty">No bookings for this studio yet.</div>
                        <?php else: ?><div class="dashboard-record-list"><?php foreach ($selectedStudioBookings as $b): ?><div class="dashboard-record-row"><div class="dashboard-record-main"><strong><?= htmlspecialchars($b['booking_number'] ?? '', ENT_QUOTES, 'UTF-8') ?> <span class="dashboard-record-status"><?= htmlspecialchars(ucfirst($b['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></strong><span><?= htmlspecialchars($b['customer_name'] ?? 'Customer', ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($b['booking_date'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div><strong class="dashboard-record-amount">&#8377;<?= number_format((float)($b['final_amount'] ?? 0), 2) ?></strong></div><?php endforeach; ?></div><?php endif; ?>
                        <?php if ($totalBookingPages > 1): ?><nav class="studio-booking-pagination" aria-label="Booking pages"><span>Page <?= (int)$bookingPage ?> of <?= (int)$totalBookingPages ?></span><div><?php if ($bookingPage > 1): ?><a href="<?= APP_URL ?>/admin/dashboard?studio_id=<?= (int)$selectedStudioId ?>&amp;page=<?= (int)$bookingPage - 1 ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a><?php endif; ?><?php for ($pageNumber = max(1, $bookingPage - 2); $pageNumber <= min($totalBookingPages, $bookingPage + 2); $pageNumber++): ?><a class="<?= $pageNumber === $bookingPage ? 'is-current' : '' ?>" href="<?= APP_URL ?>/admin/dashboard?studio_id=<?= (int)$selectedStudioId ?>&amp;page=<?= $pageNumber ?>" <?= $pageNumber === $bookingPage ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a><?php endfor; ?><?php if ($bookingPage < $totalBookingPages): ?><a href="<?= APP_URL ?>/admin/dashboard?studio_id=<?= (int)$selectedStudioId ?>&amp;page=<?= (int)$bookingPage + 1 ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a><?php endif; ?></div></nav><?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-list-card overview-activity-card">
        <div class="dashboard-list-title"><i class="bi bi-activity"></i><h3>Recent activity</h3><a href="<?= APP_URL ?>/admin/activity-logs">All logs <i class="bi bi-arrow-right"></i></a></div>
        <?php if (empty($recentActivity)): ?><div class="dashboard-list-empty-state"><i class="bi bi-clock-history"></i><strong>No recent activity</strong><span>Platform events will appear here.</span></div>
        <?php else: ?><div class="dashboard-record-list"><?php foreach ($recentActivity as $activity): ?><div class="dashboard-record-row"><div class="dashboard-record-main"><strong><?= htmlspecialchars($activity['user_name'] ?: ($activity['user_id'] ? 'User #' . $activity['user_id'] : 'Guest'), ENT_QUOTES, 'UTF-8') ?> <span class="dashboard-record-status <?= (int)$activity['status_code'] >= 400 ? 'text-danger' : '' ?>"><?= (int)$activity['status_code'] ?></span></strong><span><?= htmlspecialchars($activity['action'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(date('d M Y H:i', strtotime($activity['created_at'])), ENT_QUOTES, 'UTF-8') ?></span></div><span class="text-muted small"><?= htmlspecialchars($activity['user_role'] ?: 'guest', ENT_QUOTES, 'UTF-8') ?></span></div><?php endforeach; ?></div><?php endif; ?>
    </section>

    <aside class="overview-support"><span><i class="bi bi-headset"></i></span><div><strong>Need help?</strong><small>Contact the BookMyStudio support team.</small></div><a href="<?= APP_URL ?>/admin/support">Help &amp; support <i class="bi bi-arrow-right"></i></a></aside>
</section>
