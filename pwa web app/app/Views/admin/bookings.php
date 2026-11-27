<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Platform Bookings</h2>
            <p class="text-white-50 mb-0">Monitor booking requests across all studios</p>
        </div>
        <a href="<?= APP_URL ?>/admin/reports/export?type=bookings&format=excel" class="btn btn-outline-custom"><i class="bi bi-file-earmark-excel text-success me-1"></i> Export Bookings</a>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-white-50 border-secondary">
                        <th>Booking #</th>
                        <th>Studio Name</th>
                        <th>Customer</th>
                        <th>Date & Slot</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($b['booking_number']) ?></td>
                            <td><?= htmlspecialchars($b['studio_name']) ?></td>
                            <td><?= htmlspecialchars($b['customer_name'] ?? $b['user_name'] ?? 'Customer') ?><br><small class="text-white-50"><?= htmlspecialchars($b['customer_email'] ?? '') ?></small></td>
                            <td><?= htmlspecialchars($b['booking_date']) ?><br><small class="text-white-50"><?= htmlspecialchars($b['start_time']) ?> - <?= htmlspecialchars($b['end_time']) ?></small></td>
                            <td class="fw-bold text-white">₹<?= number_format($b['final_amount'], 2) ?></td>
                            <td>
                                <?php if ($b['payment_status'] === 'paid'): ?>
                                    <span class="badge bg-success">Paid</span>
                                <?php elseif ($b['payment_status'] === 'refunded'): ?>
                                    <span class="badge bg-warning text-dark">Refunded</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= ucfirst($b['payment_status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/booking/invoice/<?= (int)$b['id'] ?>" target="_blank" class="btn btn-sm btn-outline-custom" title="View booking details"><i class="bi bi-receipt"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
