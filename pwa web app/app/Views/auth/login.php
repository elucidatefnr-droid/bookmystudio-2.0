<main class="auth-shell">
    <div class="auth-panel">
        <?php require __DIR__ . '/_welcome-panel.php'; ?>
        <section class="auth-form-panel" aria-labelledby="loginTitle">
            <div class="auth-form-inner">
                <h1 class="auth-form-title" id="loginTitle">Welcome Back</h1>
                <p class="auth-form-subtitle">Sign in to discover studios and manage your bookings.</p>

                <nav class="auth-tabs" aria-label="Account access">
                    <a href="<?= APP_URL ?>/register">Sign Up</a>
                    <a class="active" href="<?= APP_URL ?>/login" aria-current="page">Log In</a>
                </nav>

                <?php if (!empty($flashError)): ?>
                    <div class="alert alert-danger auth-error d-flex align-items-start gap-2" role="alert">
                        <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <form action="<?= APP_URL ?>/login" method="POST">
                    <?= $csrfField ?>
                    <div class="mb-3">
                        <label class="form-label" for="loginEmail">Email Address</label>
                        <input id="loginEmail" type="email" name="email" class="form-control form-control-dark" placeholder="you@example.com" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" for="loginPassword">Password</label>
                            <a href="<?= APP_URL ?>/forgot-password" class="small text-primary text-decoration-none">Forgot password?</a>
                        </div>
                        <input id="loginPassword" type="password" name="password" class="form-control form-control-dark" placeholder="Enter your password" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn auth-primary-btn w-100 mb-2">Log In <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></button>
                    <p class="text-muted small text-center mb-3">We may email you a one-time verification code after your password is accepted.</p>
                </form>

                <div class="auth-divider"><span>Or</span></div>
                <a class="auth-google-btn" href="<?= APP_URL ?>/auth/google" aria-label="Continue with Google">
                    <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.9c-.58 2.96-2.26 5.48-4.75 7.18l7.73 6C44.38 38.08 46.98 31.9 46.98 24.55Z"/><path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.52 2.56 10.78l7.97-6.19Z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.8l-7.73-6c-2.14 1.44-4.88 2.3-8.17 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>
                    <span>Continue with Google</span>
                </a>
                <p class="auth-form-foot">Don't have an account? <a href="<?= APP_URL ?>/register">Sign Up</a></p>
            </div>
        </section>
    </div>
</main>
