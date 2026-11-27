<section class="dashboard-list-page dashboard-overview">
    <header class="overview-hero owner-overview-hero">
        <div><span class="overview-eyebrow"><i class="bi bi-grid-1x2"></i> OWNER PORTAL</span><h1>Studio owner overview</h1><p>A clear view of your studio profiles, bookings, and earnings.</p></div>
        <div class="overview-hero-actions"><a class="btn btn-primary-gradient" href="<?= APP_URL ?>/owner/studios/create"><i class="bi bi-plus-lg me-1"></i> Add studio</a></div>
    </header>

    <div class="overview-metrics" aria-label="Studio summary">
        <article class="overview-metric"><span class="overview-metric-icon violet"><i class="bi bi-building"></i></span><div><span>Active studios</span><strong><?= (int)$stats['total_studios'] ?></strong></div><a href="<?= APP_URL ?>/owner/studios" aria-label="Manage studios"><i class="bi bi-arrow-up-right"></i></a></article>
        <article class="overview-metric"><span class="overview-metric-icon blue"><i class="bi bi-calendar2-check"></i></span><div><span>Total bookings</span><strong><?= (int)$stats['total_bookings'] ?></strong></div><a href="<?= APP_URL ?>/owner/bookings" aria-label="View bookings"><i class="bi bi-arrow-up-right"></i></a></article>
        <article class="overview-metric"><span class="overview-metric-icon green"><i class="bi bi-currency-rupee"></i></span><div><span>Total revenue</span><strong>&#8377;<?= number_format((float)$stats['total_revenue'], 2) ?></strong></div></article>
        <article class="overview-metric"><span class="overview-metric-icon amber"><i class="bi bi-calendar2-week"></i></span><div><span>This month</span><strong>&#8377;<?= number_format((float)$stats['monthly_revenue'], 2) ?></strong></div></article>
    </div>

    <?php
    $studioProfileCount = count($studioProfileProgress ?? []);
    $studioProfilePercentTotal = 0;
    $studioProfileReadyCount = 0;
    foreach (($studioProfileProgress ?? []) as $profileSummary) {
        $profilePercent = max(0, min(100, (int)($profileSummary['percent'] ?? 0)));
        $studioProfilePercentTotal += $profilePercent;
        $studioProfileReadyCount += $profilePercent === 100 ? 1 : 0;
    }
    $studioProfileAverage = $studioProfileCount ? (int)round($studioProfilePercentTotal / $studioProfileCount) : 0;
    ?>
    <section class="dashboard-list-card studio-profile-overview mb-4" aria-labelledby="studioProfileOverviewTitle">
        <div class="dashboard-list-title studio-profile-heading"><span class="studio-profile-heading-icon"><i class="bi bi-clipboard-check"></i></span><div class="studio-profile-heading-copy"><h3 id="studioProfileOverviewTitle">Studio profile overview</h3><p>Keep your listings complete so customers can find and book your space.</p></div>
            <div class="studio-profile-overall" aria-label="Overall studio profile completion">
                <span class="studio-profile-overall-ring" role="img" aria-label="Average completion: <?= $studioProfileAverage ?> percent" style="--completion:<?= $studioProfileAverage ?>%"><strong><?= $studioProfileAverage ?>%</strong></span>
                <span><strong>Average completion</strong><small><?= $studioProfileCount ?> <?= $studioProfileCount === 1 ? 'studio' : 'studios' ?> · <?= $studioProfileReadyCount ?> ready</small></span>
            </div>
        </div>
        <?php if (empty($studioProfileProgress)): ?>
            <div class="studio-profile-empty" role="status">
                <span class="studio-profile-empty-icon"><i class="bi bi-buildings"></i></span>
                <div class="studio-profile-empty-copy"><strong>Your first studio is one step away</strong><p>Add its name, location, contact details, hours, and map pin to get your profile ready for customers.</p></div>
                <a class="btn btn-primary-gradient" href="<?= APP_URL ?>/owner/studios/create"><i class="bi bi-plus-lg me-1"></i> Create studio profile</a>
            </div>
        <?php else: ?>
            <div class="studio-profile-grid">
                <?php foreach ($studioProfileProgress as $studioId => $profile): ?>
                    <article class="studio-profile-card <?= $profile['percent'] === 100 ? 'is-complete' : 'is-incomplete' ?>">
                        <div class="studio-profile-card-top">
                            <?php if ($profile['image'] !== ''): ?><img class="studio-profile-thumb" src="<?= htmlspecialchars($profile['image'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                            <?php else: ?><span class="studio-profile-thumb studio-profile-thumb-empty"><i class="bi bi-building"></i></span><?php endif; ?>
                            <div class="studio-profile-card-name"><strong><?= htmlspecialchars($profile['name'], ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars($profile['location'] !== '' ? $profile['location'] . ' · ' : '', ENT_QUOTES, 'UTF-8') ?>Studio #<?= (int)$studioId ?></span></div>
                            <span class="studio-profile-status <?= $profile['percent'] === 100 ? 'is-ready' : 'needs-work' ?>"><i class="bi <?= $profile['percent'] === 100 ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i><?= $profile['percent'] === 100 ? 'Ready' : 'Needs details' ?></span>
                        </div>
                        <div class="studio-profile-progress-heading"><span>Profile completion</span><strong><?= (int)$profile['percent'] ?>%</strong></div>
                        <div class="studio-profile-progress" role="progressbar" aria-label="<?= htmlspecialchars($profile['name'], ENT_QUOTES, 'UTF-8') ?> profile completion" aria-valuenow="<?= (int)$profile['percent'] ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= max(0, min(100, (int)$profile['percent'])) ?>%"></span></div>
                        <div class="studio-profile-card-bottom"><span><?= (int)$profile['done'] ?> of <?= (int)$profile['total'] ?> essential details complete</span>
                            <?php if ($profile['percent'] < 100): ?>
                                <a class="studio-profile-action" href="<?= APP_URL ?>/owner/studios/edit/<?= (int)$studioId ?>">Finish profile <i class="bi bi-arrow-right"></i></a>
                            <?php else: ?>
                                <span class="studio-profile-complete-note"><i class="bi bi-check2"></i> Essential details complete</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="studio-profile-footnote"><i class="bi bi-info-circle"></i> Completion tracks essential listing details. Photos, descriptions, and other extras can be added anytime.</p>
        <?php endif; ?>
    </section>

    <?php if (!empty($studios)): ?><div class="overview-quick-actions" aria-label="Quick actions">
        <a href="<?= APP_URL ?>/owner/bookings"><i class="bi bi-inbox"></i><span><strong>Booking requests</strong><small>Review and respond</small></span><i class="bi bi-arrow-right"></i></a>
        <a href="<?= APP_URL ?>/owner/calendar"><i class="bi bi-calendar3"></i><span><strong>Calendar &amp; slots</strong><small>Manage availability</small></span><i class="bi bi-arrow-right"></i></a>
        <a href="<?= APP_URL ?>/owner/reviews"><i class="bi bi-chat-square-text"></i><span><strong>Reviews</strong><small>Read and reply</small></span><i class="bi bi-arrow-right"></i></a>
    </div><?php endif; ?>

    <div class="overview-columns">
        <section class="dashboard-list-card overview-bookings-card <?= empty($studios) ? 'is-empty' : '' ?>">
            <div class="dashboard-list-title"><i class="bi bi-calendar-check"></i><h3>Bookings by studio</h3><a href="<?= APP_URL ?>/owner/bookings">All bookings <i class="bi bi-arrow-right"></i></a></div>
            <?php if (empty($studioBookingGroups)): ?><div class="dashboard-list-empty-state"><i class="bi bi-calendar2-check"></i><strong>Bookings will show here</strong><span>Once your studio is listed, new booking requests and their status will appear in this section.</span></div>
            <?php else: ?>
                <div class="studio-booking-layout">
                    <nav class="studio-picker-list" aria-label="Choose a studio">
                        <?php foreach ($studioBookingGroups as $studioGroup): $studioId = (int)$studioGroup['id']; ?>
                            <a class="studio-picker-link <?= $studioId === $selectedStudioId ? 'is-selected' : '' ?>" href="<?= APP_URL ?>/owner/dashboard?studio_id=<?= $studioId ?>" <?= $studioId === $selectedStudioId ? 'aria-current="page"' : '' ?>><span class="studio-picker-name"><?= htmlspecialchars($studioGroup['name'], ENT_QUOTES, 'UTF-8') ?></span><span class="studio-picker-meta"><?= (int)$studioGroup['booking_count'] ?> <?= (int)$studioGroup['booking_count'] === 1 ? 'booking' : 'bookings' ?></span><i class="bi bi-chevron-right"></i></a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="studio-booking-results">
                        <?php if (!$selectedStudio): ?><div class="studio-booking-prompt"><i class="bi bi-hand-index-thumb"></i><strong>Select a studio</strong><span>Its bookings will appear here.</span></div>
                        <?php else: ?>
                            <div class="studio-booking-heading"><div><h4><?= htmlspecialchars($selectedStudio['name'], ENT_QUOTES, 'UTF-8') ?></h4><span><?= (int)$selectedStudio['booking_count'] ?> total <?= (int)$selectedStudio['booking_count'] === 1 ? 'booking' : 'bookings' ?></span></div></div>
                            <?php if (!$selectedStudioBookings): ?><div class="studio-booking-empty">No bookings for this studio yet.</div>
                            <?php else: ?><div class="dashboard-record-list"><?php foreach ($selectedStudioBookings as $b): ?><div class="dashboard-record-row"><div class="dashboard-record-main"><strong><?= htmlspecialchars($b['booking_number'] ?? '', ENT_QUOTES, 'UTF-8') ?> <span class="dashboard-record-status"><?= htmlspecialchars(ucfirst($b['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></strong><span><?= htmlspecialchars($b['customer_name'] ?? 'Customer', ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($b['booking_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(substr((string)($b['start_time'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?>&ndash;<?= htmlspecialchars(substr((string)($b['end_time'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?></span></div><div class="dashboard-record-end"><strong class="dashboard-record-amount">&#8377;<?= number_format((float)($b['final_amount'] ?? 0), 2) ?></strong><a class="btn btn-sm btn-outline-custom" href="<?= APP_URL ?>/owner/bookings">Manage</a></div></div><?php endforeach; ?></div><?php endif; ?>
                            <?php if ($totalBookingPages > 1): ?><nav class="studio-booking-pagination" aria-label="Booking pages"><span>Page <?= (int)$bookingPage ?> of <?= (int)$totalBookingPages ?></span><div><?php if ($bookingPage > 1): ?><a href="<?= APP_URL ?>/owner/dashboard?studio_id=<?= (int)$selectedStudioId ?>&amp;page=<?= (int)$bookingPage - 1 ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a><?php endif; ?><?php for ($pageNumber = max(1, $bookingPage - 2); $pageNumber <= min($totalBookingPages, $bookingPage + 2); $pageNumber++): ?><a class="<?= $pageNumber === $bookingPage ? 'is-current' : '' ?>" href="<?= APP_URL ?>/owner/dashboard?studio_id=<?= (int)$selectedStudioId ?>&amp;page=<?= $pageNumber ?>" <?= $pageNumber === $bookingPage ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a><?php endfor; ?><?php if ($bookingPage < $totalBookingPages): ?><a href="<?= APP_URL ?>/owner/dashboard?studio_id=<?= (int)$selectedStudioId ?>&amp;page=<?= (int)$bookingPage + 1 ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a><?php endif; ?></div></nav><?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-list-card overview-reviews-card <?= empty($studios) ? 'is-empty' : '' ?>">
            <div class="dashboard-list-title"><i class="bi bi-star"></i><h3>Recent reviews</h3><a href="<?= APP_URL ?>/owner/reviews">View all <i class="bi bi-arrow-right"></i></a></div>
            <?php if (empty($recentReviews)): ?><div class="dashboard-list-empty-state"><i class="bi bi-chat-square-heart"></i><strong>Reviews will appear here</strong><span>Read and reply to guest reviews here.</span></div>
            <?php else: ?><div class="dashboard-record-list"><?php foreach ($recentReviews as $review): ?><div class="dashboard-record-row"><div class="dashboard-record-main"><strong><?= htmlspecialchars($review['studio_name'] ?? 'Studio review', ENT_QUOTES, 'UTF-8') ?> <span class="dashboard-record-rating">&#9733; <?= number_format((float)($review['rating'] ?? 0), 1) ?></span></strong><span><?= htmlspecialchars($review['user_name'] ?? 'Customer', ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($review['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></span><?php if (!empty($review['comment'])): ?><span><?= htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></div></div><?php endforeach; ?></div><?php endif; ?>
        </section>
    </div>

    <aside class="overview-support"><span><i class="bi bi-headset"></i></span><div><strong>Need help?</strong><small>Our support team is here for you.</small></div><a href="<?= APP_URL ?>/owner/support">Help &amp; support <i class="bi bi-arrow-right"></i></a></aside>
</section>
