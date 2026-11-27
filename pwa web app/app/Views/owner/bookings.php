<section class="owner-bookings-page">
<div class="owner-bookings-heading">
    <div>
        <span class="owner-bookings-eyebrow">RESERVATIONS</span>
        <h1>Booking Requests</h1>
        <p>Review studio reservations, update payment status, and manage each booking.</p>
    </div>
    <div class="owner-bookings-heading-actions">
        <a href="<?= APP_URL ?>/owner/reports/export?format=csv" class="btn btn-outline-custom">
            <i class="bi bi-download me-1"></i> Export bookings
        </a>
    </div>
</div>

<div class="glass-card owner-bookings-card">
    <?php if (empty($bookings)): ?>
        <div class="text-center py-5" style="color:#64748b;">
            <i class="bi bi-inbox fs-1 mb-3 d-block text-primary opacity-50"></i>
            <h5>No Bookings Received Yet</h5>
            <p>When customers reserve your studios, their booking requests will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0 owner-bookings-table" id="bookingsTable">
                <thead>
                    <tr style="font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;border-bottom:1px solid #f1f5f9;">
                        <th class="py-3 px-3" style="background:#f8fafc;">Booking #</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Studio</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Customer</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Slot Date &amp; Time</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Amount</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Status</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Payment</th>
                        <th class="py-3 px-3 text-end" style="background:#f8fafc;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td class="px-3"><span class="owner-booking-number"><?= htmlspecialchars($b['booking_number']) ?></span></td>
                            <td class="px-3"><?= htmlspecialchars($b['studio_name']) ?></td>
                            <td class="px-3">
                                <div class="owner-booking-primary"><?= htmlspecialchars($b['customer_name']) ?></div>
                                <small class="owner-booking-secondary"><?= htmlspecialchars($b['customer_email']) ?> <span aria-hidden="true">Â·</span> <?= htmlspecialchars($b['customer_phone']) ?></small>
                            </td>
                            <td class="px-3">
                                <div class="owner-booking-primary"><?= htmlspecialchars(date('d M Y', strtotime((string)$b['booking_date']))) ?></div>
                                <small class="owner-booking-secondary"><?= htmlspecialchars(substr((string)$b['start_time'], 0, 5)) ?> â€“ <?= htmlspecialchars(substr((string)$b['end_time'], 0, 5)) ?></small>
                            </td>
                            <td class="px-3 owner-booking-amount-cell" style="min-width:185px;">
                                <?php if (($b['status'] ?? '') === 'pending' && (float)($b['hourly_rate'] ?? 0) <= 0): ?>
                                    <div class="fw-bold mb-1 text-warning">Quote needed</div>
                                <?php else: ?>
                                    <div class="fw-bold mb-1" style="color:#0f172a;">&#8377;<?= number_format((float)$b['final_amount'], 2) ?></div>
                                <?php endif; ?>
                                <?php if (($b['created_by'] ?? '') === 'owner'): ?>
                                    <form action="<?= APP_URL ?>/owner/bookings/price/<?= (int)$b['id'] ?>" method="POST" class="owner-booking-inline-form">
                                        <?= $csrfField ?>
                                        <input type="number" name="custom_hourly_rate" class="form-control form-control-sm" min="0.01" max="10000000" step="0.01" value="<?= htmlspecialchars((string)$b['hourly_rate'], ENT_QUOTES, 'UTF-8') ?>" aria-label="Custom hourly price">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </form>
                                    <small class="text-muted">Custom hourly rate</small>
                                <?php elseif (($b['created_by'] ?? '') === 'user' && ($b['status'] ?? '') === 'pending'): ?>
                                    <form action="<?= APP_URL ?>/owner/bookings/quote/<?= (int)$b['id'] ?>" method="POST" class="owner-booking-inline-form">
                                        <?= $csrfField ?>
                                        <input type="number" name="quote_hourly_rate" class="form-control form-control-sm" min="0.01" max="10000000" step="0.01" value="<?= (float)($b['hourly_rate'] ?? 0) > 0 ? htmlspecialchars((string)$b['hourly_rate'], ENT_QUOTES, 'UTF-8') : '' ?>" placeholder="Hourly quote" aria-label="Hourly quote for booking <?= htmlspecialchars($b['booking_number']) ?>" required>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save quote</button>
                                    </form>
                                    <small class="text-muted">Total for <?= number_format((float)$b['total_hours'], 2) ?> hours</small>
                                <?php endif; ?>
                            </td>
                            <td class="px-3">
                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <span class="badge bg-success">Confirmed</span>
                                <?php elseif ($b['status'] === 'completed'): ?>
                                    <span class="badge bg-primary">Completed</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><?= ucfirst($b['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3">
                                <?php if ($b['status'] === 'pending'): ?>
                                    <span class="badge bg-secondary">Set when accepting</span>
                                <?php else: ?>
                                    <form action="<?= APP_URL ?>/owner/bookings/payment/<?= (int)$b['id'] ?>" method="POST" class="d-flex gap-1 align-items-center">
                                        <?= $csrfField ?>
                                        <select name="payment_status" class="form-select form-select-sm" aria-label="Payment status for booking <?= htmlspecialchars($b['booking_number']) ?>">
                                            <option value="unpaid" <?= $b['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                            <option value="paid" <?= $b['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                                            <?php if ($b['payment_status'] === 'refunded'): ?><option value="refunded" selected>Refunded</option><?php endif; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 owner-booking-actions-cell">
                                <div class="owner-booking-actions">
                                    <!-- Print Invoice Button -->
                                    <?php if (in_array($b['status'], ['confirmed', 'completed', 'cancelled'], true)): ?>
                                        <a class="btn btn-sm btn-outline-custom" href="<?= APP_URL ?>/owner/bookings/invoice/<?= (int)$b['id'] ?>" target="_blank" rel="noopener" title="Print Invoice">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    <?php endif; ?>
                                    <form action="<?= APP_URL ?>/owner/bookings/status/<?= (int)$b['id'] ?>" method="POST" class="owner-booking-inline-form owner-booking-status-form">
                                        <?= $csrfField ?>
                                        <?php if ($b['status'] === 'pending'): ?>
                                            <select name="payment_status" class="form-select form-select-sm" aria-label="Payment status when accepting booking <?= htmlspecialchars($b['booking_number']) ?>">
                                                <option value="unpaid" selected>Unpaid</option>
                                                <option value="paid">Paid</option>
                                            </select>
                                            <button type="submit" name="status" value="confirmed" class="btn btn-sm btn-success" <?= (float)($b['hourly_rate'] ?? 0) <= 0 ? 'disabled title="Save a price quote first"' : '' ?>>Accept</button>
                                            <button type="submit" name="status" value="rejected" class="btn btn-sm btn-danger">Reject</button>
                                        <?php elseif ($b['status'] === 'confirmed'): ?>
                                            <button type="submit" name="status" value="completed" class="btn btn-sm btn-primary">Mark Done</button>
                                            <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-outline-danger">Cancel</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</section>

<!-- Invoice Print Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content glass-card">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-receipt me-2 text-primary"></i> Booking Invoice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="invoicePrintArea">
                <!-- Invoice content rendered here by JS -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary-gradient" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Invoice
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function printInvoice(b) {
    const invoiceHtml = `
        <div style="font-family:'Inter',sans-serif;max-width:680px;margin:0 auto;padding:32px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;padding-bottom:20px;border-bottom:2px solid #f1f5f9;">
                <div>
                    <h2 style="margin:0;font-size:1.35rem;font-weight:800;color:#0f172a;">Book<span style="background:linear-gradient(120deg,#94691f,#c79c4a);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">MyStudio</span></h2>
                    <p style="margin:4px 0 0;color:#64748b;font-size:0.85rem;">Booking Invoice</p>
                </div>
                <div style="text-align:right;">
                    <div style="font-weight:700;font-size:1.1rem;color:#4f46e5;">${b.booking_number}</div>
                    <div style="color:#64748b;font-size:0.85rem;">${b.booking_date}</div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
                <div style="background:#f8fafc;padding:16px;border-radius:12px;">
                    <p style="margin:0 0 4px;font-size:0.7rem;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;font-weight:600;">Studio</p>
                    <p style="margin:0;font-weight:700;color:#0f172a;">${b.studio_name}</p>
                </div>
                <div style="background:#f8fafc;padding:16px;border-radius:12px;">
                    <p style="margin:0 0 4px;font-size:0.7rem;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;font-weight:600;">Customer</p>
                    <p style="margin:0;font-weight:700;color:#0f172a;">${b.customer_name}</p>
                    <p style="margin:0;font-size:0.85rem;color:#64748b;">${b.customer_email}</p>
                </div>
            </div>
            <table style="width:100%;border-collapse:collapse;margin-bottom:24px;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th style="padding:12px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">Date</th>
                        <th style="padding:12px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">Start Time</th>
                        <th style="padding:12px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">End Time</th>
                        <th style="padding:12px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">Hours</th>
                        <th style="padding:12px;text-align:right;font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding:14px 12px;color:#334155;border-bottom:1px solid #f1f5f9;">${b.booking_date}</td>
                        <td style="padding:14px 12px;color:#334155;border-bottom:1px solid #f1f5f9;">${b.start_time}</td>
                        <td style="padding:14px 12px;color:#334155;border-bottom:1px solid #f1f5f9;">${b.end_time}</td>
                        <td style="padding:14px 12px;color:#334155;border-bottom:1px solid #f1f5f9;">${parseFloat(b.total_hours||0).toFixed(1)} hrs</td>
                        <td style="padding:14px 12px;color:#334155;border-bottom:1px solid #f1f5f9;text-align:right;">â‚¹${parseFloat(b.base_price||0).toFixed(2)}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr style="background:#eef2ff;">
                        <td colspan="4" style="padding:14px 12px;text-align:right;font-weight:700;color:#0f172a;border-top:2px solid #c7d2fe;">Total Amount</td>
                        <td style="padding:14px 12px;text-align:right;font-weight:800;color:#4f46e5;font-size:1.1rem;border-top:2px solid #c7d2fe;">â‚¹${parseFloat(b.final_amount||0).toFixed(2)}</td>
                    </tr>
                </tfoot>
            </table>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:20px;border-top:1px solid #f1f5f9;">
                <div>
                    <span style="font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#94a3b8;font-weight:600;">Payment Method</span><br>
                    <span style="font-weight:600;color:#0f172a;">${(b.payment_method||'').toUpperCase()}</span>
                </div>
                <div style="text-align:right;">
                    <span style="font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#94a3b8;font-weight:600;">Status</span><br>
                    <span style="background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;padding:3px 12px;border-radius:20px;font-size:0.85rem;font-weight:600;">${(b.status||'').toUpperCase()}</span>
                </div>
            </div>
            <div style="margin-top:28px;padding-top:20px;border-top:1px solid #f1f5f9;text-align:center;color:#94a3b8;font-size:0.8rem;">
                Thank you for choosing BookMyStudio. This is a computer-generated invoice.
            </div>
        </div>`;
    document.getElementById('invoicePrintArea').innerHTML = invoiceHtml;
    new bootstrap.Modal(document.getElementById('invoiceModal')).show();
}
</script>
