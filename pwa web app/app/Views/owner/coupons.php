<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Coupons & Promotional Discounts</h2>
            <p class="text-white-50 mb-0">Create percentage or fixed price discount codes for your customers</p>
        </div>
        <button class="btn btn-primary-gradient" data-bs-toggle="modal" data-bs-target="#createCouponModal"><i class="bi bi-plus-lg me-1"></i> Create Coupon</button>
    </div>

    <div class="glass-card p-4">
        <?php if (empty($coupons)): ?>
            <div class="text-center py-5 text-white-50">
                <i class="bi bi-ticket-perforated fs-1 mb-3"></i>
                <h5>No Active Coupons</h5>
                <p>Create discount codes to boost bookings during off-peak hours.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-white-50 border-secondary">
                            <th>Coupon Code</th>
                            <th>Studio Scope</th>
                            <th>Discount</th>
                            <th>Min Booking Amt</th>
                            <th>Usage Count</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coupons as $c): ?>
                            <tr>
                                <td class="fw-bold text-primary"><code><?= htmlspecialchars($c['code']) ?></code></td>
                                <td><?= htmlspecialchars($c['studio_name'] ?? 'All Studios') ?></td>
                                <td class="fw-bold text-white">
                                    <?= $c['discount_type'] === 'percentage' ? $c['discount_value'] . '%' : '₹' . number_format($c['discount_value'], 2) ?>
                                </td>
                                <td>₹<?= number_format($c['min_booking_amount'], 2) ?></td>
                                <td><?= $c['times_used'] ?> / <?= $c['usage_limit'] ?></td>
                                <td><span class="badge bg-success">Active</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="createCouponModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="bi bi-ticket-perforated text-primary me-2"></i> Create Coupon Code</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= APP_URL ?>/owner/coupons/store" method="POST">
                <?= $csrfField ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Coupon Code</label>
                        <input type="text" name="code" class="form-control form-control-dark" placeholder="e.g. SUMMER20" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">Type</label>
                            <select name="discount_type" class="form-select form-select-dark">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (₹)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">Discount Value</label>
                            <input type="number" name="discount_value" class="form-control form-control-dark" placeholder="10" step="1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Minimum Booking Amount (₹)</label>
                        <input type="number" name="min_booking_amount" class="form-control form-control-dark" value="1000">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Apply to Specific Studio</label>
                        <select name="studio_id" class="form-select form-select-dark">
                            <option value="">All My Studios</option>
                            <?php foreach ($studios as $st): ?>
                                <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="submit" class="btn btn-primary-gradient w-100">Save Coupon Code</button>
                </div>
            </form>
        </div>
    </div>
</div>
