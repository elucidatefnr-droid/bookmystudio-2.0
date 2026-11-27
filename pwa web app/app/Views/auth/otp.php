<div class="container py-5">
    <div class="row justify-content-center py-4">
        <div class="col-md-6 col-lg-5">
            <div class="glass-card p-4 p-md-5 text-center position-relative">
                <!-- Flow Icon -->
                <div class="mb-4">
                    <span class="p-3 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center shadow-lg" style="width:72px; height:72px;">
                        <?php if (($flow ?? 'login') === 'register'): ?>
                            <i class="bi bi-patch-check-fill fs-1 text-primary"></i>
                        <?php else: ?>
                            <i class="bi bi-shield-lock-fill fs-1 text-primary"></i>
                        <?php endif; ?>
                    </span>
                </div>

                <h3 class="fw-bold text-white mb-2">
                    <?= ($flow ?? 'login') === 'register' ? 'Verify Your Email' : 'Two-Factor Authentication' ?>
                </h3>
                <p class="text-white-50 small mb-2">
                    <?= ($flow ?? 'login') === 'register'
                        ? 'Step 2: Enter the 6-digit verification code sent to your email to activate your account:'
                        : 'To protect your account from unauthorized access, we have sent a 6-digit verification code to:' ?>
                </p>
                <div class="mb-4">
                    <span class="badge bg-primary-subtle border border-primary-subtle text-primary fs-6 px-3 py-1.5 font-monospace">
                        <i class="bi bi-envelope-at me-1"></i> <?= htmlspecialchars($maskedEmail ?? '') ?>
                    </span>
                </div>

                <!-- OTP Form -->
                <form action="<?= APP_URL ?>/login/otp" method="POST" id="otpForm" class="mb-4">
                    <?= $csrfField ?>

                    <div class="mb-3">
                        <label class="form-label text-white-50 small fw-bold d-block text-center mb-2">
                            Enter 6-Digit Verification Code
                        </label>
                        <div class="d-flex justify-content-center">
                            <input type="text" 
                                   name="otp" 
                                   id="otpInput"
                                   class="form-control form-control-dark text-center font-monospace fw-bold" 
                                   maxlength="6" 
                                   pattern="[0-9]{6}" 
                                   inputmode="numeric" 
                                   autocomplete="one-time-code"
                                   placeholder="••••••" 
                                   style="font-size: 32px; letter-spacing: 12px; max-width: 280px; padding: 12px 10px 12px 22px;"
                                   required 
                                   autofocus>
                        </div>
                    </div>

                    <!-- Countdown Timer -->
                    <div class="mb-4 text-white-50 small">
                        <i class="bi bi-clock-history me-1 text-warning"></i>
                        Code expires in: <span id="otpCountdown" class="text-white fw-bold">10:00</span>
                    </div>

                    <button type="submit" class="btn btn-primary-gradient w-100 py-2.5 fw-bold fs-6">
                        <i class="bi bi-check2-circle me-1"></i> 
                        <?= ($flow ?? 'login') === 'register' ? 'Verify & Activate Account' : 'Verify & Sign In' ?>
                    </button>
                </form>

                <!-- Resend & Cancel Actions -->
                <div class="d-flex justify-content-between align-items-center border-top border-secondary pt-3 mt-3">
                    <form action="<?= APP_URL ?>/login/otp/resend" method="POST" class="d-inline">
                        <?= $csrfField ?>
                        <button type="submit" id="resendBtn" class="btn btn-link text-primary text-decoration-none p-0 small fw-semibold">
                            <i class="bi bi-arrow-repeat me-1"></i> <span id="resendText">Resend Code</span>
                        </button>
                    </form>

                    <a href="<?= APP_URL ?>/login/otp/cancel" class="text-white-50 small text-decoration-none hover-white">
                        <i class="bi bi-arrow-left me-1"></i> 
                        <?= ($flow ?? 'login') === 'register' ? 'Cancel & Sign In Later' : 'Back to Login' ?>
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const expiresAt = <?= (int)($pending['expires_at'] ?? (time() + 600)) ?>;
    const resendAvailableAt = <?= (int)($pending['resend_available_at'] ?? (time() + 60)) ?>;
    const countdownEl = document.getElementById('otpCountdown');
    const resendBtn = document.getElementById('resendBtn');
    const resendText = document.getElementById('resendText');
    const otpInput = document.getElementById('otpInput');

    // Only allow numbers
    otpInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length === 6) {
            // Optional auto-submit when 6 digits are typed
            // document.getElementById('otpForm').submit();
        }
    });

    function updateTimers() {
        const now = Math.floor(Date.now() / 1000);
        
        // Expiry countdown
        const remExpiry = Math.max(0, expiresAt - now);
        const mins = Math.floor(remExpiry / 60);
        const secs = remExpiry % 60;
        countdownEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

        if (remExpiry <= 0) {
            countdownEl.textContent = 'Expired';
            countdownEl.classList.add('text-danger');
        }

        // Resend cooldown
        const remResend = Math.max(0, resendAvailableAt - now);
        if (remResend > 0) {
            resendBtn.disabled = true;
            resendBtn.classList.add('opacity-50', 'pe-none');
            resendText.textContent = `Resend Code in (${remResend}s)`;
        } else {
            resendBtn.disabled = false;
            resendBtn.classList.remove('opacity-50', 'pe-none');
            resendText.textContent = 'Resend Code';
        }
    }

    updateTimers();
    setInterval(updateTimers, 1000);
});
</script>
