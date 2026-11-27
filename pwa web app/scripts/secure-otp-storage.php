<?php
/** Remove historical plaintext OTPs from an existing database. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

try {
    $db = \App\Core\Database::getInstance();
    $db->exec('DELETE FROM login_otps');
    $columns = $db->query("SHOW COLUMNS FROM login_otps LIKE 'plain_otp'")->fetchAll();
    if ($columns) $db->exec('ALTER TABLE login_otps DROP COLUMN plain_otp');
    fwrite(STDOUT, "Expired OTP records cleared; plaintext OTP storage removed.\n");
} catch (\Throwable $error) {
    fwrite(STDERR, "OTP storage migration failed. Confirm the database is available and initialized.\n");
    exit(1);
}
