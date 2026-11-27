<?php
/**
 * StudioHub - SaaS Configuration
 */

// Load private environment files. Process environment wins; .env.local overrides
// .env, and empty local values do not accidentally mask populated base values.
$loadedFileValues = [];
$processEnvironment = [];
foreach ([dirname(__DIR__) . '/.env', dirname(__DIR__) . '/.env.local'] as $envFile) {
    if (!is_file($envFile) || !is_readable($envFile)) continue;
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $envLine) {
        $envLine = trim($envLine);
        if ($envLine === '' || str_starts_with($envLine, '#') || !str_contains($envLine, '=')) continue;
        [$envName, $envValue] = explode('=', $envLine, 2);
        $envName = trim($envName);
        $envValue = trim($envValue);
        if ($envName === '') continue;
        if (strlen($envValue) >= 2 && (($envValue[0] === '"' && str_ends_with($envValue, '"')) || ($envValue[0] === "'" && str_ends_with($envValue, "'")))) {
            $envValue = substr($envValue, 1, -1);
        }

        if (!array_key_exists($envName, $processEnvironment)) {
            $processEnvironment[$envName] = getenv($envName);
        }
        $processValue = $processEnvironment[$envName];
        if ($processValue !== false && $processValue !== '') continue;
        if ($envValue === '' && isset($loadedFileValues[$envName]) && $loadedFileValues[$envName] !== '') continue;

        putenv($envName . '=' . $envValue);
        $_ENV[$envName] = $envValue;
        $loadedFileValues[$envName] = $envValue;
    }
}

define('APP_NAME', 'BookMyStudio');
define('APP_TAGLINE', 'Book Premium Studios On-Demand');
define('APP_URL', rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/'));
define('APP_ENV', getenv('APP_ENV') ?: 'production');

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'studiohub');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// PHPMailer / SMTP Configuration
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: SMTP_USER);
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: APP_NAME);
define('APP_ADMIN_EMAIL', getenv('APP_ADMIN_EMAIL') ?: 'elucidatefnr@gmail.com');

// Google OAuth 2.0 web client credentials.
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: APP_URL . '/auth/google/callback');

// Upload Rules
define('MAX_IMAGE_SIZE_BYTES', 3 * 1024 * 1024); // 5 MB
define('MAX_STUDIO_IMAGES', 5);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Session & Security
define('SESSION_LIFETIME', 86400); // 24 hours
define('CSRF_TOKEN_KEY', 'studiohub_csrf_token');

// Helper Autoloader fallback
require_once __DIR__ . '/autoload.php';
