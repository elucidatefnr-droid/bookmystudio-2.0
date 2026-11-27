<?php
/**
 * StudioHub Authentication Controller
 * Handles registration, multi-factor OTP verification, rate-limited login, and password resets.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\CSRF;
use App\Models\User;
use App\Helpers\Validator;
use App\Helpers\MailerHelper;
use App\Helpers\RateLimiter;
use App\Helpers\OtpHelper;

class AuthController extends Controller {

    public function showLogin(): void {
        if (Auth::check()) {
            $this->redirectRoleUser();
        }
        $this->view('auth/login', ['pageTitle' => 'Login to StudioHub']);
    }

    public function handleLogin(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/login');
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $clientIp = RateLimiter::getClientIp();

        // 1. IP-level rate limiting (max 15 login attempts per 5 minutes per IP)
        $ipKey = "login_ip_{$clientIp}";
        if (!RateLimiter::check($ipKey, 15, 300)) {
            $waitSec = RateLimiter::availableIn($ipKey);
            Session::setFlash('error', "Too many failed login attempts from your IP. Please try again in {$waitSec} seconds.");
            $this->redirect('/login');
        }

        // 2. Account-level rate limiting (max 5 failed attempts per 3 minutes per account+IP)
        $accountKey = "login_acc_" . md5(strtolower($email) . '_' . $clientIp);
        if (!RateLimiter::check($accountKey, 5, 180)) {
            $waitSec = RateLimiter::availableIn($accountKey);
            Session::setFlash('error', "Too many failed login attempts for this account. Please wait {$waitSec} seconds before retrying.");
            $this->redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !$userModel->verifyPassword($password, $user['password'])) {
            Session::setFlash('error', 'Invalid email or password.');
            $this->redirect('/login');
        }

        if ($user['status'] === 'suspended') {
            Session::setFlash('error', 'Your account has been suspended. Please contact support.');
            $this->redirect('/login');
        }

        // Owner access is self-service after email verification. Old pending
        // owner accounts are promoted here instead of waiting for an admin.
        if ($user['role'] === 'owner' && (int)($user['is_verified'] ?? 0) === 1) {
            if ($user['status'] === 'pending') {
                $userModel->update((int)$user['id'], ['status' => 'active']);
                $user['status'] = 'active';
            }
            RateLimiter::clear($accountKey);
            Auth::login($user);
            Session::setFlash('success', "Welcome back, {$user['name']}!");
            $this->redirectRoleUser();
            return;
        }

        // Password verification passed! Clear failed login counters for this account
        RateLimiter::clear($accountKey);

        $flow = (!empty($user['is_verified']) && (int)$user['is_verified'] === 1) ? 'login' : 'register';

        // Only continue when the hashed OTP is saved and the email has been accepted for delivery.
        try {
            $otpCode = OtpHelper::generate((int)$user['id'], $user['email']);
        } catch (\Throwable $error) {
            Session::setFlash('error', 'We could not start email verification. Please try again.');
            $this->redirect('/login');
        }
        $sent = $flow === 'register'
            ? MailerHelper::sendRegistrationOtpEmail($user['email'], $user['name'], $otpCode)
            : MailerHelper::sendOtpEmail($user['email'], $user['name'], $otpCode);
        if (!$sent) {
            OtpHelper::clear((int)$user['id']);
            Session::setFlash('error', 'We could not send your verification code. Please try again later.');
            $this->redirect('/login');
        }

        // Mask email for display (e.g. j***e@example.com)
        $emailParts = explode('@', $user['email']);
        $namePart = $emailParts[0];
        $domainPart = $emailParts[1] ?? '';
        $maskedName = (strlen($namePart) <= 2) 
            ? substr($namePart, 0, 1) . '*' 
            : substr($namePart, 0, 1) . str_repeat('*', strlen($namePart) - 2) . substr($namePart, -1);
        $maskedEmail = $maskedName . '@' . $domainPart;

        // Save pending OTP session
        Session::set('pending_otp_login', [
            'user_id'             => (int)$user['id'],
            'email'               => $user['email'],
            'masked_email'        => $maskedEmail,
            'name'                => $user['name'],
            'role'                => $user['role'],
            'flow'                => $flow,
            'token'               => bin2hex(random_bytes(16)),
            'expires_at'          => time() + 600, // 10 minutes
            'resend_available_at' => time() + 60,  // 60-second cooldown
            'resend_count'        => 0
        ]);

        $msg = ($flow === 'register')
            ? "Please complete your 2-step email verification. A 6-digit code has been sent to {$maskedEmail}."
            : "A 6-digit login verification code has been sent to {$maskedEmail}.";
        Session::setFlash('success', $msg);
        $this->redirect('/login/otp');
    }

    /**
     * Show OTP verification screen
     */
    public function showOtp(): void {
        if (Auth::check()) {
            $this->redirectRoleUser();
        }

        $pending = Session::get('pending_otp_login');
        if (!$pending || empty($pending['user_id'])) {
            Session::setFlash('error', 'Please enter your login or registration credentials first.');
            $this->redirect('/login');
        }

        if (time() > (int)$pending['expires_at']) {
            Session::remove('pending_otp_login');
            Session::setFlash('error', 'Your OTP verification session has expired. Please sign in again.');
            $this->redirect('/login');
        }

        $flow = $pending['flow'] ?? 'login';
        $pageTitle = ($flow === 'register') ? 'Two-Step Email Verification - StudioHub' : 'Two-Factor Authentication - StudioHub';

        $this->view('auth/otp', [
            'pageTitle'    => $pageTitle,
            'pending'      => $pending,
            'flow'         => $flow,
            'maskedEmail'  => $pending['masked_email'] ?? $pending['email']
        ]);
    }

    /**
     * Handle OTP verification submission
     */
    public function handleOtpVerify(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/login/otp');
        }

        $pending = Session::get('pending_otp_login');
        if (!$pending || empty($pending['user_id'])) {
            Session::setFlash('error', 'Verification session expired. Please enter your credentials.');
            $this->redirect('/login');
        }

        $clientIp = RateLimiter::getClientIp();
        $otpRateKey = "otp_verify_ip_{$clientIp}";

        // Limit OTP verification attempts to 10 per 5 minutes per IP
        if (!RateLimiter::check($otpRateKey, 10, 300)) {
            $wait = RateLimiter::availableIn($otpRateKey);
            Session::setFlash('error', "Too many verification attempts. Please wait {$wait} seconds before retrying.");
            $this->redirect('/login/otp');
        }

        // Get submitted code (single field or 6 digit inputs)
        $otp = trim($_POST['otp'] ?? '');
        if (empty($otp) && isset($_POST['digit1'])) {
            $otp = trim($_POST['digit1'] . $_POST['digit2'] . $_POST['digit3'] . $_POST['digit4'] . $_POST['digit5'] . $_POST['digit6']);
        }

        if (!preg_match('/^\d{6}$/', $otp)) {
            Session::setFlash('error', 'Please enter the 6-digit OTP code.');
            $this->redirect('/login/otp');
        }

        // Verify with OtpHelper
        $verification = OtpHelper::verify((int)$pending['user_id'], $otp);

        if (!$verification['success']) {
            if (isset($verification['remaining_attempts']) && $verification['remaining_attempts'] <= 0) {
                // Invalidated session
                Session::remove('pending_otp_login');
                Session::setFlash('error', $verification['message']);
                $this->redirect('/login');
            }

            Session::setFlash('error', $verification['message']);
            $this->redirect('/login/otp');
        }

        // Verification successful!
        Session::remove('pending_otp_login');
        RateLimiter::clear($otpRateKey);
        RateLimiter::clear("login_ip_{$clientIp}");

        $userModel = new User();
        $user = $userModel->find((int)$pending['user_id']);

        if (!$user) {
            Session::setFlash('error', 'User record not found.');
            $this->redirect('/login');
        }

        $flow = $pending['flow'] ?? 'login';

        // Registration 2-step verification completion
        if ($flow === 'register') {
            $userModel->update($user['id'], [
                'is_verified' => 1,
                'email_verification_token' => null,
                'status' => $user['role'] === 'owner' && $user['status'] === 'pending' ? 'active' : $user['status']
            ]);
            $user['is_verified'] = 1;
            if ($user['role'] === 'owner') $user['status'] = 'active';

            if ($user['role'] === 'owner') {
                Auth::login($user);
                Session::setFlash('success', "Email verified successfully! Welcome, {$user['name']}.");
                $this->redirectRoleUser();
                return;
            }

            Auth::login($user);
            Session::setFlash('success', "Email verified successfully! Welcome to StudioHub, {$user['name']}!");
            $this->redirectRoleUser();
            return;
        }

        // Login 2-step verification completion
        if ($user['role'] === 'owner' && $user['status'] === 'pending') {
            $userModel->update((int)$user['id'], ['status' => 'active']);
            $user['status'] = 'active';
        }
        Auth::login($user);
        Session::setFlash('success', "Welcome back, {$user['name']}!");
        $this->redirectRoleUser();
    }

    /**
     * Resend OTP verification code
     */
    public function handleOtpResend(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/login/otp');
        }

        $pending = Session::get('pending_otp_login');
        if (!$pending || empty($pending['user_id'])) {
            Session::setFlash('error', 'Verification session expired. Please sign in again.');
            $this->redirect('/login');
        }

        $now = time();
        if ($now < (int)($pending['resend_available_at'] ?? 0)) {
            $wait = (int)$pending['resend_available_at'] - $now;
            Session::setFlash('error', "Please wait {$wait} seconds before requesting another code.");
            $this->redirect('/login/otp');
        }

        $resendCount = (int)($pending['resend_count'] ?? 0);
        if ($resendCount >= 3) {
            Session::remove('pending_otp_login');
            OtpHelper::clear((int)$pending['user_id']);
            Session::setFlash('error', 'Maximum OTP resend limit reached. Please start again.');
            $this->redirect('/login');
        }

        // Generate and email a replacement OTP. Do not retain it in the session.
        try {
            $newOtp = OtpHelper::generate((int)$pending['user_id'], $pending['email']);
        } catch (\Throwable $error) {
            Session::setFlash('error', 'We could not start a new verification code. Please try again.');
            $this->redirect('/login/otp');
        }
        $flow = $pending['flow'] ?? 'login';
        $sent = $flow === 'register'
            ? MailerHelper::sendRegistrationOtpEmail($pending['email'], $pending['name'], $newOtp)
            : MailerHelper::sendOtpEmail($pending['email'], $pending['name'], $newOtp);
        if (!$sent) {
            OtpHelper::clear((int)$pending['user_id']);
            Session::remove('pending_otp_login');
            Session::setFlash('error', 'We could not send a verification email. Start again when mail service is available.');
            $this->redirect('/login');
        }

        $pending['resend_count'] = $resendCount + 1;
        $pending['expires_at'] = $now + 600;
        $pending['resend_available_at'] = $now + 60;
        Session::set('pending_otp_login', $pending);

        Session::setFlash('success', 'A fresh 6-digit verification code has been dispatched to your email.');
        $this->redirect('/login/otp');
    }

    /**
     * Cancel OTP flow
     */
    public function cancelOtp(): void {
        $pending = Session::get('pending_otp_login');
        if ($pending && !empty($pending['user_id'])) {
            OtpHelper::clear((int)$pending['user_id']);
        }
        $flow = $pending['flow'] ?? 'login';
        Session::remove('pending_otp_login');
        if ($flow === 'register') {
            Session::setFlash('info', 'Registration verification pending. You can log in with your email and password anytime to complete verification.');
        } else {
            Session::setFlash('info', 'Login verification cancelled.');
        }
        $this->redirect('/login');
    }

    public function showRegister(): void {
        if (Auth::check()) {
            $this->redirectRoleUser();
        }
        $requestedRole = $_GET['role'] ?? 'user';
        $selectedRole = in_array($requestedRole, ['user', 'owner'], true) ? $requestedRole : 'user';
        $this->view('auth/register', ['pageTitle' => 'Create StudioHub Account', 'selectedRole' => $selectedRole]);
    }

    public function handleRegister(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/register');
        }

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $name = trim((string)($_POST['name'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $validator = new Validator();
        $validator->required('name', $_POST['name'] ?? '')
                  ->required('email', $email)
                  ->email('email', $email)
                  ->required('password', $password)
                  ->minLen('password', $password, 6)
                  ->match('confirm_password', $confirmPassword, $password);

        if (!$validator->passes()) {
            Session::setFlash('error', $validator->getFirstError());
            $this->redirect('/register');
        }

        // Syntax alone accepts addresses at domains that cannot receive mail.
        // Check for a mail or host DNS record before creating the account;
        // the OTP sent below still confirms that the mailbox belongs to them.
        $emailDomain = substr(strrchr($email, '@'), 1);
        if (function_exists('checkdnsrr')
            && !checkdnsrr($emailDomain, 'MX')
            && !checkdnsrr($emailDomain, 'A')
            && !checkdnsrr($emailDomain, 'AAAA')) {
            Session::setFlash('error', 'This email domain cannot receive email. Please check the address and try again.');
            $this->redirect('/register');
        }

        $userModel = new User();
        $existing = $userModel->findByEmail($email);
        if ($existing) {
            Session::setFlash('error', 'An account with this email address already exists.');
            $this->redirect('/register');
        }

        $requestedRole = $_POST['role'] ?? 'user';
        $role = in_array($requestedRole, ['user', 'owner'], true) ? $requestedRole : 'user';
        $status = 'active';
        $verificationToken = bin2hex(random_bytes(20));

        $userId = $userModel->createAccount([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone' => trim($_POST['phone'] ?? ''),
            'role' => $role,
            'status' => $status,
            'is_verified' => 0,
            'email_verification_token' => $verificationToken
        ]);

        $user = $userModel->find($userId);

        // 2-Step Verification for Registration: generate and dispatch OTP
        try {
            $otpCode = OtpHelper::generate((int)$user['id'], $user['email']);
        } catch (\Throwable $error) {
            $userModel->delete($userId);
            Session::setFlash('error', 'We could not start email verification. Please register again later.');
            $this->redirect('/register');
        }
        if (!MailerHelper::sendRegistrationOtpEmail($user['email'], $user['name'], $otpCode)) {
            $mailError = MailerHelper::getLastError();
            OtpHelper::clear((int)$user['id']);
            $userModel->delete($userId);
            $message = 'We could not send a verification email. Please register again later.';
            $requestHost = strtolower((string)parse_url(APP_URL, PHP_URL_HOST));
            $isLocalApp = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
            if (APP_ENV === 'development' && $isLocalApp && $mailError) {
                $message .= ' Mail error: ' . htmlspecialchars($mailError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            Session::setFlash('error', $message);
            $this->redirect('/register');
        }

        // Mask email for display
        $emailParts = explode('@', $user['email']);
        $namePart = $emailParts[0];
        $domainPart = $emailParts[1] ?? '';
        $maskedName = (strlen($namePart) <= 2) 
            ? substr($namePart, 0, 1) . '*' 
            : substr($namePart, 0, 1) . str_repeat('*', strlen($namePart) - 2) . substr($namePart, -1);
        $maskedEmail = $maskedName . '@' . $domainPart;

        Session::set('pending_otp_login', [
            'user_id'             => (int)$user['id'],
            'email'               => $user['email'],
            'masked_email'        => $maskedEmail,
            'name'                => $user['name'],
            'role'                => $user['role'],
            'flow'                => 'register',
            'token'               => bin2hex(random_bytes(16)),
            'expires_at'          => time() + 600, // 10 minutes
            'resend_available_at' => time() + 60,  // 60-second cooldown
            'resend_count'        => 0
        ]);

        Session::setFlash('success', "Account registered! A 6-digit verification code has been dispatched to {$maskedEmail}. Please enter it below to activate your account.");
        $this->redirect('/login/otp');
    }

    public function showForgotPassword(): void {
        $this->view('auth/forgot-password', ['pageTitle' => 'Forgot Password']);
    }

    public function handleForgotPassword(): void {
        $email = trim($_POST['email'] ?? '');
        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if ($user) {
            $token = bin2hex(random_bytes(20));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $userModel->update($user['id'], [
                'reset_token' => $token,
                'reset_expires_at' => $expires
            ]);
            // Password reset completion is not implemented yet; send users to
            // the live recovery form instead of an unregistered endpoint.
            $resetLink = APP_URL . "/forgot-password?token={$token}";
            MailerHelper::send($user['email'], $user['name'], "Password Reset Request", "<p>Click below to reset your password:</p><a href='{$resetLink}' style='background:#6366f1;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;'>Reset Password</a>");
        }

        Session::setFlash('success', 'If an account exists for that email, a password reset link has been dispatched.');
        $this->redirect('/forgot-password');
    }

    public function logout(): void {
        Auth::logout();
        Session::setFlash('success', 'You have been logged out successfully.');
        $this->redirect('/login');
    }

    private function redirectRoleUser(): void {
        $role = Auth::role();
        if ($role === 'admin') {
            $this->redirect('/admin/dashboard');
        } elseif ($role === 'owner') {
            $studios = (new \App\Models\Studio())->getByOwner((int)Auth::id());
            $this->redirect($studios ? '/owner/dashboard' : '/owner/studios/setup');
        } else {
            $this->redirect($this->consumeLoginReturnPath());
        }
    }

    private function consumeLoginReturnPath(): string {
        $destination = Session::get('auth_return_to') ?: Session::get('last_guest_page');
        Session::remove('auth_return_to');
        Session::remove('last_guest_page');

        if (!is_string($destination) || $destination === '' || !str_starts_with($destination, '/')
            || str_starts_with($destination, '//')) {
            return '/';
        }

        $path = parse_url($destination, PHP_URL_PATH) ?: '/';
        if (preg_match('#^/(login|login/otp|register|forgot-password|auth)(/|$)#', $path)) {
            return '/';
        }

        $basePath = '/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/');
        if ($basePath !== '/' && str_starts_with($destination, $basePath . '/')) {
            $destination = substr($destination, strlen($basePath));
        }
        return $destination;
    }
}
