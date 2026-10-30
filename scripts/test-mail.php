<?php
/** Send a diagnostic email using the application's configured mail transport. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

use App\Helpers\MailerHelper;

$recipient = $argv[1] ?? '';
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/test-mail.php recipient@example.com\n");
    exit(2);
}

$sent = MailerHelper::send(
    $recipient,
    'Mail delivery check',
    'Studio on Rent email delivery check',
    '<p>This diagnostic message confirms the configured SMTP transport can deliver email.</p>'
);

if (!$sent) {
    fwrite(STDERR, 'Mail delivery failed: ' . (MailerHelper::getLastError() ?? 'unknown mail error') . "\n");
    exit(1);
}

fwrite(STDOUT, "Mail delivery succeeded. Check the recipient inbox and spam folder.\n");
