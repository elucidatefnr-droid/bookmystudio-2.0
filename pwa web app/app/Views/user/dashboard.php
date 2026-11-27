<div class="container py-4 user-dashboard-page">
    <div class="user-bookings-heading mb-4">
        <div>
            <h2 class="fw-bold mb-1">User Dashboard</h2>
            <p class="text-white-50 mb-0">Welcome back, <?= htmlspecialchars($currentUser['name']) ?>!</p>
        </div>
        <a href="<?= APP_URL ?>/studios" class="btn btn-primary-gradient"><i class="bi bi-plus-lg me-1"></i> Book New Studio</a>
    </div>

    <section class="glass-card p-3 p-md-4 mb-4" aria-labelledby="dashboard-help-title">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <h3 id="dashboard-help-title" class="h5 fw-bold text-white mb-2"><i class="bi bi-question-circle me-2"></i>Need help?</h3>
                <p class="text-white-50 mb-2">Contact BookMyStudio support for help with bookings or your account.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="mailto:care@bookmystudio.co" class="text-white">care@bookmystudio.co</a>
                    <a href="tel:+917727095487" class="text-white">+91 7727095487</a>
                    <a href="https://www.google.com/maps/search/?api=1&amp;query=Jaipur%2C%20Rajasthan" target="_blank" rel="noopener noreferrer" class="text-white">Jaipur, Rajasthan</a>
                </div>
            </div>
            <a href="<?= APP_URL ?>/page/contact" class="btn btn-outline-light">Help &amp; Contact</a>
        </div>
    </section>

    <?php if (!empty($currentUser['google_id'])): ?>
        <div class="glass-card p-3 p-md-4 mb-4 d-flex align-items-center gap-3">
            <?php if (!empty($currentUser['profile_picture'])): ?>
                <img src="<?= htmlspecialchars($currentUser['profile_picture'], ENT_QUOTES, 'UTF-8') ?>" alt="Google profile picture" referrerpolicy="no-referrer" class="rounded-circle" width="64" height="64">
            <?php else: ?>
                <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px"><i class="bi bi-person fs-3"></i></span>
            <?php endif; ?>
            <div class="min-w-0">
                <h5 class="fw-bold text-white mb-1">Welcome, <?= htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8') ?></h5>
                <div class="text-white-50 small"><?= htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="text-white-50 small">Google Account ID: <?= htmlspecialchars($currentUser['google_id'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php if (!empty($currentUser['last_login'])): ?><div class="text-white-50 small">Last Login: <?= htmlspecialchars(date('d M Y, h:i A', strtotime($currentUser['last_login'])), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-journal-check"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold text-white mb-0"><?= count($bookings) ?></h3>
                        <span class="text-white-50 small">Total Bookings</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold text-white mb-0"><?= count($upcomingBookings) ?></h3>
                        <span class="text-white-50 small">Upcoming Sessions</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-heart-fill"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold text-white mb-0"><?= count($wishlists) ?></h3>
                        <span class="text-white-50 small">Saved Favorites</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Bookings Table -->
    <div class="glass-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0"><i class="bi bi-receipt me-2 text-primary"></i> Recent Studio Bookings</h5>
            <a href="<?= APP_URL ?>/user/bookings" class="small text-primary text-decoration-none">View All Bookings &rarr;</a>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="text-center py-4 text-white-50">
                <p class="mb-2">You haven't made any studio bookings yet.</p>
                <a href="<?= APP_URL ?>/studios" class="btn btn-outline-custom btn-sm">Browse Available Studios</a>
            </div>
        <?php else: ?>
            <div class="table-responsive user-dashboard-bookings-desktop">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-white-50 border-secondary">
                            <th>Booking No</th>
                            <th>Studio</th>
                            <th>Date & Time</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($bookings, 0, 5) as $b): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($b['booking_number']) ?></td>
                                <td><?= htmlspecialchars($b['studio_name']) ?></td>
                                <td><?= htmlspecialchars($b['booking_date']) ?> <br><small class="text-white-50"><?= htmlspecialchars($b['start_time']) ?> - <?= htmlspecialchars($b['end_time']) ?></small></td>
                                <td class="fw-bold">₹<?= number_format($b['final_amount'], 2) ?></td>
                                <td>
                                    <?php if ($b['status'] === 'confirmed'): ?>
                                        <span class="badge bg-success">Confirmed</span>
                                    <?php elseif ($b['status'] === 'completed'): ?>
                                        <span class="badge bg-primary">Completed</span>
                                    <?php elseif ($b['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark">Waiting for studio owner</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= ucfirst($b['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (in_array($b['status'], ['confirmed', 'completed', 'cancelled'], true)): ?>
                                        <a href="<?= APP_URL ?>/booking/invoice/<?= (int)$b['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-custom" title="Print invoice"><i class="bi bi-printer"></i></a>
                                    <?php else: ?>
                                        <span class="btn btn-sm btn-outline-secondary disabled" title="Invoice available after studio owner confirmation"><i class="bi bi-hourglass-split"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="user-dashboard-bookings-mobile">
                <?php foreach (array_slice($bookings, 0, 5) as $b): ?>
                    <article class="booking-mobile-card">
                        <div class="booking-mobile-card-top">
                            <span class="booking-number">#<?= htmlspecialchars($b['booking_number'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($b['status'] === 'confirmed'): ?><span class="badge bg-success">Confirmed</span>
                            <?php elseif ($b['status'] === 'completed'): ?><span class="badge bg-primary">Completed</span>
                            <?php elseif ($b['status'] === 'pending'): ?><span class="badge bg-warning text-dark">Pending approval</span>
                            <?php else: ?><span class="badge bg-danger"><?= htmlspecialchars(ucfirst($b['status']), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        </div>
                        <strong class="booking-dashboard-studio-name"><?= htmlspecialchars($b['studio_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="booking-mobile-facts">
                            <div><span>Date &amp; time</span><strong><?= htmlspecialchars(date('M j, Y', strtotime($b['booking_date'])), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(date('g:i A', strtotime($b['start_time'])) . ' – ' . date('g:i A', strtotime($b['end_time'])), ENT_QUOTES, 'UTF-8') ?></small></div>
                            <div><span>Total</span><strong>₹<?= number_format((float)$b['final_amount'], 2) ?></strong></div>
                        </div>
                        <?php if (in_array($b['status'], ['confirmed', 'completed', 'cancelled'], true)): ?>
                            <a href="<?= APP_URL ?>/booking/invoice/<?= (int)$b['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-custom w-100"><i class="bi bi-printer me-1"></i> Print invoice</a>
                        <?php else: ?>
                            <span class="booking-awaiting"><i class="bi bi-hourglass-split me-1"></i>Invoice available after studio owner confirms</span>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
