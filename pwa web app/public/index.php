<?php
/**
 * StudioHub Front Controller & Router Entry Point
 */

require_once __DIR__ . '/../config/config.php';

set_exception_handler(static function (\Throwable $error): void {
    if (class_exists(\App\Core\ActivityLog::class)) {
        \App\Core\ActivityLog::captureException($error);
    }
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $location = basename($error->getFile()) . ':' . $error->getLine();
    $logMessage = '[StudioHub] Unhandled request error (' . get_class($error) . ') at ' . $location
        . ' for ' . ($_SERVER['REQUEST_METHOD'] ?? 'GET') . ' ' . $requestPath;

    // Keep exception details out of the browser response. On local installs,
    // include the message in the PHP error log so the failure can be diagnosed.
    $appHost = strtolower((string)(parse_url(APP_URL, PHP_URL_HOST) ?: ''));
    if (in_array(APP_ENV, ['local', 'development'], true) || in_array($appHost, ['localhost', '127.0.0.1', '::1'], true)) {
        $safeMessage = preg_replace('/[\r\n\t]+/', ' ', $error->getMessage());
        error_log($logMessage . ': ' . substr((string)$safeMessage, 0, 1000));
    } else {
        error_log($logMessage . '.');
    }
    http_response_code(500);
    $isApi = str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/api/');
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'The service is temporarily unavailable.']);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo <<<'HTML'
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Service unavailable</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; padding: 12vh 24px 24px; background: #f8fafc; color: #334155; font: 16px/1.55 system-ui, sans-serif; }
        main { width: min(100%, 560px); margin: 0 auto; padding: 32px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 12px 36px rgb(15 23 42 / 8%); }
        h1 { margin: 0 0 12px; font-size: clamp(1.5rem, 4vw, 2rem); line-height: 1.2; }
        p { margin: 0 0 14px; }
        a { color: #4f46e5; }
    </style>
</head>
<body>
    <main>
        <h1>We could not complete that request</h1>
        <p>The service is temporarily unavailable. Please try again in a moment.</p>
        <p><a href="/login">Return to sign in</a></p>
    </main>
</body>
</html>
HTML;
    }
    exit;
});

use App\Core\Router;
use App\Core\Session;
use App\Core\Auth;
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\GoogleAuthController;
use App\Controllers\StudioController;
use App\Controllers\BookingController;
use App\Controllers\ReviewController;
use App\Controllers\WishlistController;
use App\Controllers\OwnerController;
use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\CookieAnalyticsController;

Session::start();

// Remember the last public page a guest viewed so a regular user can return
// there after signing in. Protected routes set auth_return_to in Auth::requireAuth.
$requestMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$requestPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($requestMethod === 'GET' && !Auth::check()
    && !preg_match('#^/(login|register|forgot-password|auth|api)(/|$)#', $requestPath)) {
    Session::set('last_guest_page', (string)($_SERVER['REQUEST_URI'] ?? '/'));
}

$router = new Router();

$router->post('/analytics/visit', [CookieAnalyticsController::class, 'recordVisit']);

// ------------------------------------------------------------
// WEB PUBLIC ROUTES
// ------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);
$router->get('/robots.txt', [HomeController::class, 'robots']);
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);
$router->get('/blogs', [HomeController::class, 'blogs']);
$router->get('/blogs/feed.xml', [HomeController::class, 'blogFeed']);
$router->get('/blogs/{slug}', [HomeController::class, 'blog']);
$router->get('/page/{slug}', [HomeController::class, 'page']);
$router->get('/coming-soon/{feature}', [HomeController::class, 'comingSoon']);

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'handleLogin']);
$router->get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle']);
$router->get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

// OTP Two-Factor Authentication Routes
$router->get('/login/otp', [AuthController::class, 'showOtp']);
$router->post('/login/otp', [AuthController::class, 'handleOtpVerify']);
$router->post('/login/otp/resend', [AuthController::class, 'handleOtpResend']);
$router->get('/login/otp/cancel', [AuthController::class, 'cancelOtp']);

$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'handleRegister']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'handleForgotPassword']);
$router->get('/logout', [AuthController::class, 'logout']);

$router->get('/studios', [StudioController::class, 'index']);
$router->get('/studios-near-me', [StudioController::class, 'nearbyPage']);
$router->get('/studios/{city}/{category}', [StudioController::class, 'cityCategory']);
$router->get('/studios/{slug}', [StudioController::class, 'detail']);

// ------------------------------------------------------------
// USER BOOKING & WISHLIST ROUTES
// ------------------------------------------------------------
$router->post('/booking/create', [BookingController::class, 'createBooking']);
$router->get('/user/bookings/{category}', [BookingController::class, 'userBookings']);
$router->get('/user/dashboard', [BookingController::class, 'userBookings']);
$router->get('/user/bookings', [BookingController::class, 'userBookings']);
$router->get('/user/favorites', [WishlistController::class, 'index']);
$router->get('/booking/invoice/{id}', [BookingController::class, 'downloadInvoice']);
$router->get('/booking/cancel/{id}', [BookingController::class, 'cancelBooking']);
$router->post('/wishlist/toggle', [WishlistController::class, 'toggle']);
$router->post('/reviews/store', [ReviewController::class, 'store']);
$router->post('/reviews/reply', [ReviewController::class, 'reply']);

// ------------------------------------------------------------
// STUDIO OWNER DASHBOARD ROUTES
// ------------------------------------------------------------
$router->get('/owner/dashboard', [OwnerController::class, 'dashboard']);
$router->get('/owner/studios/setup', [OwnerController::class, 'showFirstStudioSetup']);
$router->get('/owner/support', [OwnerController::class, 'support']);
$router->get('/owner/studios', [OwnerController::class, 'studios']);
$router->get('/owner/studios/create', [OwnerController::class, 'showCreateStudio']);
$router->post('/owner/studios/create', [OwnerController::class, 'storeStudio']);
$router->get('/owner/studios/edit/{id}', [OwnerController::class, 'editStudio']);
$router->post('/owner/studios/edit/{id}', [OwnerController::class, 'updateStudio']);
$router->post('/owner/studios/delete/{id}', [OwnerController::class, 'deleteStudio']);
$router->post('/owner/studios/facilities/{id}', [OwnerController::class, 'manageFacilities']);
$router->get('/owner/studios/toggle/{id}', [OwnerController::class, 'toggleVisibility']);
$router->get('/owner/calendar', [OwnerController::class, 'calendar']);
$router->post('/owner/calendar/manual-booking', [OwnerController::class, 'createManualBooking']);
$router->post('/owner/calendar/block-dates', [OwnerController::class, 'blockDates']);
$router->get('/owner/coupons', [OwnerController::class, 'coupons']);
$router->post('/owner/coupons/store', [OwnerController::class, 'storeCoupon']);
$router->get('/owner/bookings', [OwnerController::class, 'bookings']);
$router->get('/owner/bookings/invoice/{id}', [OwnerController::class, 'invoice']);
$router->post('/owner/bookings/status/{id}', [OwnerController::class, 'updateBookingStatus']);
$router->post('/owner/bookings/payment/{id}', [OwnerController::class, 'updateBookingPaymentStatus']);
$router->post('/owner/bookings/price/{id}', [OwnerController::class, 'updateOfflineBookingPrice']);
$router->post('/owner/bookings/quote/{id}', [OwnerController::class, 'updateBookingQuote']);
$router->get('/owner/reviews', [OwnerController::class, 'reviews']);
$router->get('/owner/reports/export', [OwnerController::class, 'exportReports']);

// ------------------------------------------------------------
// ADMIN CONTROL PANEL ROUTES
// ------------------------------------------------------------
$router->get('/admin/dashboard', [AdminController::class, 'dashboard']);
$router->get('/admin/support', [AdminController::class, 'support']);
$router->get('/admin/activity-logs', [AdminController::class, 'activityLogs']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->get('/admin/users/toggle/{id}', [AdminController::class, 'toggleUserStatus']);
$router->get('/admin/owners', [AdminController::class, 'owners']);
$router->post('/admin/owners/status/{id}', [AdminController::class, 'updateOwnerStatus']);
$router->get('/admin/studios', [AdminController::class, 'studios']);
$router->get('/admin/studio-categories', [AdminController::class, 'studioCategories']);
$router->post('/admin/studio-categories/create', [AdminController::class, 'saveStudioCategory']);
$router->post('/admin/studio-categories/rename/{id}', [AdminController::class, 'renameStudioCategory']);
$router->post('/admin/studio-categories/delete/{id}', [AdminController::class, 'deleteStudioCategory']);
$router->get('/admin/studios/import', [AdminController::class, 'importStudios']);
$router->get('/admin/studios/import/template', [AdminController::class, 'downloadStudioImportTemplate']);
$router->post('/admin/studios/import/preview', [AdminController::class, 'previewStudioImport']);
$router->post('/admin/studios/import/process', [AdminController::class, 'processStudioImport']);
$router->post('/admin/studios/import/images', [AdminController::class, 'processStudioImageImport']);
$router->post('/admin/studios/import/images/delete', [AdminController::class, 'deleteStudioPhotos']);
$router->post('/admin/studios/rate/{id}', [AdminController::class, 'rateStudio']);
$router->post('/admin/studios/transfer/{id}', [AdminController::class, 'transferStudioOwnership']);
$router->get('/admin/studios/create', [AdminController::class, 'showCreateStudio']);
$router->post('/admin/studios/create', [AdminController::class, 'storeStudio']);
$router->get('/admin/studios/edit/{id}', [AdminController::class, 'editStudio']);
$router->post('/admin/studios/edit/{id}', [AdminController::class, 'updateStudio']);
$router->post('/admin/studios/delete/{id}', [AdminController::class, 'deleteStudio']);
$router->post('/admin/studios/restore/{id}', [AdminController::class, 'restoreStudio']);
$router->get('/admin/studios/verify/{id}', [AdminController::class, 'toggleStudioVerification']);
$router->get('/admin/bookings', [AdminController::class, 'bookings']);
$router->get('/admin/reviews', [AdminController::class, 'reviews']);
$router->get('/admin/reviews/toggle/{id}', [AdminController::class, 'toggleReviewStatus']);
$router->get('/admin/cms', [AdminController::class, 'cms']);
$router->post('/admin/cms/update', [AdminController::class, 'updateCms']);
$router->get('/admin/blogs', [AdminController::class, 'blogs']);
$router->get('/admin/blogs/create', [AdminController::class, 'blogEditor']);
$router->post('/admin/blogs/create', [AdminController::class, 'saveBlog']);
$router->get('/admin/blogs/edit/{id}', [AdminController::class, 'blogEditor']);
$router->post('/admin/blogs/edit/{id}', [AdminController::class, 'saveBlog']);
$router->post('/admin/blogs/delete/{id}', [AdminController::class, 'deleteBlog']);
$router->get('/admin/notifications', [AdminController::class, 'notifications']);
$router->post('/admin/notifications/broadcast', [AdminController::class, 'sendBroadcast']);
$router->get('/admin/reports/export', [AdminController::class, 'exportSystemReport']);

// ------------------------------------------------------------
// REST API ENDPOINTS
// ------------------------------------------------------------
$router->post('/api/v1/auth/login', [ApiController::class, 'login']);
$router->post('/api/v1/auth/register', [ApiController::class, 'register']);
$router->get('/api/v1/studios', [ApiController::class, 'getStudios']);
$router->post('/api/v1/studios/nearby', [StudioController::class, 'nearbyJson']);
$router->get('/api/v1/studios/map', [StudioController::class, 'mapJson']);
$router->post('/api/v1/studios/map', [StudioController::class, 'mapJson']);
$router->post('/api/v1/studios/resolve-location', [StudioController::class, 'resolveMapLocation']);
$router->get('/api/v1/studios/{id}', [ApiController::class, 'getStudioDetail']);
$router->get('/api/v1/studios/{id}/availability', [StudioController::class, 'getAvailabilityJson']);
$router->get('/api/v1/bookings/{id}', [ApiController::class, 'getBookingDetail']);

// Dispatch router
$router->dispatch();
