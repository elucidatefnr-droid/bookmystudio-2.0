<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Notification & Broadcast Center</h2>
            <p class="text-white-50 mb-0">Dispatch platform announcements via Email and in-app notifications</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass-card p-4 p-md-5">
                <form action="<?= APP_URL ?>/admin/notifications/broadcast" method="POST">
                    <?= $csrfField ?>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Target Recipient Role</label>
                        <select name="target_role" class="form-select form-select-dark">
                            <option value="all">All Registered Users & Studio Owners</option>
                            <option value="user">Studio Renters Only</option>
                            <option value="owner">Studio Owners Only</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold">Announcement Title / Subject</label>
                        <input type="text" name="subject" class="form-control form-control-dark" placeholder="e.g. Festival Discount Sale Live Now!" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-white-50 small fw-bold">Message Content</label>
                        <textarea name="message" class="form-control form-control-dark" rows="5" placeholder="Enter announcement text..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary-gradient w-100 py-3 fw-bold fs-5"><i class="bi bi-send me-2"></i> Send Broadcast Announcement</button>
                </form>
            </div>
        </div>
    </div>
</div>
