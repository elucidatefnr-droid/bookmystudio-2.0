<div class="container py-5">
    <div class="row justify-content-center py-4">
        <div class="col-md-6 col-lg-5">
            <div class="glass-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="p-3 rounded-circle bg-primary-subtle text-primary d-inline-flex mb-3">
                        <i class="bi bi-key fs-2"></i>
                    </span>
                    <h3 class="fw-bold text-white mb-1">Forgot Password</h3>
                    <p class="text-white-50 small">Enter your email address to receive password reset instructions</p>
                </div>

                <form action="<?= APP_URL ?>/forgot-password" method="POST">
                    <?= $csrfField ?>
                    <div class="mb-4">
                        <label class="form-label text-white-50 small fw-bold">Account Email</label>
                        <input type="email" name="email" class="form-control form-control-dark" placeholder="user@example.com" required>
                    </div>

                    <button type="submit" class="btn btn-primary-gradient w-100 py-2.5 mb-3 fw-bold">Send Reset Link</button>
                </form>

                <div class="text-center border-top border-secondary pt-3 mt-3">
                    <a href="<?= APP_URL ?>/login" class="text-white-50 small text-decoration-none"><i class="bi bi-arrow-left me-1"></i> Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>
