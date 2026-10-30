<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Calendar & Availability Management</h2>
            <p class="text-white-50 mb-0">View booked slots, create offline customer bookings, and block maintenance days</p>
        </div>
        <div class="d-flex gap-2 mt-3 mt-md-0">
            <button class="btn btn-primary-gradient" data-bs-toggle="modal" data-bs-target="#manualBookingModal"><i class="bi bi-person-plus me-1"></i> Manual Offline Booking</button>
            <button class="btn btn-outline-custom text-warning border-warning" data-bs-toggle="modal" data-bs-target="#blockDateModal"><i class="bi bi-slash-circle me-1"></i> Block Time / Date</button>
        </div>
    </div>

    <!-- Studio Selector Dropdown -->
    <div class="glass-card p-3 mb-4">
        <form method="GET" action="<?= APP_URL ?>/owner/calendar" class="row align-items-center g-3">
            <div class="col-md-6">
                <label class="form-label text-white-50 small fw-bold mb-0">Select Target Studio:</label>
            </div>
            <div class="col-md-6">
                <select name="studio_id" class="form-select form-select-dark" onchange="this.form.submit()">
                    <?php foreach ($studios as $st): ?>
                        <option value="<?= $st['id'] ?>" <?= $selectedStudioId == $st['id'] ? 'selected' : '' ?>><?= htmlspecialchars($st['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Interactive Calendar Slot Viewer -->
    <div class="glass-card p-4 mb-4">
        <h5 class="fw-bold text-white mb-3">Live Availability Grid</h5>
        <div id="ownerCalendarContainer"></div>
    </div>
</div>

<!-- Manual Booking Modal -->
<div class="modal fade" id="manualBookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-primary me-2"></i> Create Offline Customer Booking</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= APP_URL ?>/owner/calendar/manual-booking" method="POST">
                <?= $csrfField ?>
                <div class="modal-body">
                    <input type="hidden" name="studio_id" value="<?= $selectedStudioId ?>">
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Customer Name</label>
                        <input type="text" name="customer_name" class="form-control form-control-dark" placeholder="Offline Client" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">Email</label>
                            <input type="email" name="customer_email" class="form-control form-control-dark" placeholder="client@example.com" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">Phone</label>
                            <input type="text" name="customer_phone" class="form-control form-control-dark" placeholder="+91 9876543210" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Date</label>
                        <input type="date" name="booking_date" class="form-control form-control-dark" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">Start Time</label>
                            <input type="time" name="start_time" class="form-control form-control-dark" value="10:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">End Time</label>
                            <input type="time" name="end_time" class="form-control form-control-dark" value="12:00" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold" for="offlineBookingHourlyRate">Hourly rate (₹/hour)</label>
                        <input id="offlineBookingHourlyRate" type="number" name="custom_hourly_rate" class="form-control form-control-dark" min="0.01" max="10000000" step="0.01" placeholder="Enter this booking's agreed hourly rate" required>
                        <small class="text-white-50">Set the agreed price for this offline booking. The studio’s listed rate will not be used.</small>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-white-50 small fw-bold" for="offlineBookingPaymentStatus">Payment status</label>
                        <select id="offlineBookingPaymentStatus" name="payment_status" class="form-select form-select-dark" required>
                            <option value="unpaid" selected>Unpaid</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="submit" class="btn btn-primary-gradient w-100">Create Offline Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Block Date Modal -->
<div class="modal fade" id="blockDateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="bi bi-slash-circle text-warning me-2"></i> Block Time Slot / Maintenance</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= APP_URL ?>/owner/calendar/block-dates" method="POST">
                <?= $csrfField ?>
                <div class="modal-body">
                    <input type="hidden" name="studio_id" value="<?= $selectedStudioId ?>">
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Block Date</label>
                        <input type="date" name="block_date" class="form-control form-control-dark" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">Start Time (Optional)</label>
                            <input type="time" name="start_time" class="form-control form-control-dark">
                        </div>
                        <div class="col-6">
                            <label class="form-label text-white-50 small fw-bold">End Time (Optional)</label>
                            <input type="time" name="end_time" class="form-control form-control-dark">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Reason</label>
                        <select name="reason" class="form-select form-select-dark">
                            <option value="Studio Maintenance">Studio Maintenance</option>
                            <option value="Holiday / Closed">Holiday / Closed</option>
                            <option value="Private Booking">Private Event</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="submit" class="btn btn-warning w-100">Block Slot</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (<?= $selectedStudioId ? 'true' : 'false' ?>) {
            new StudioCalendar('ownerCalendarContainer', <?= $selectedStudioId ?>);
        }
    });
</script>
