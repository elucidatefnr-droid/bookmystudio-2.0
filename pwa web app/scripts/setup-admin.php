<?php
/** One-time CLI setup for the primary administrator. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

$email = defined('APP_ADMIN_EMAIL') ? strtolower(trim(APP_ADMIN_EMAIL)) : '';
$password = getenv('APP_ADMIN_PASSWORD') ?: '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    fwrite(STDERR, "Set APP_ADMIN_EMAIL and APP_ADMIN_PASSWORD (at least 8 characters) in .env.local, then rerun this command.\n");
    exit(1);
}

try {
    $db = \App\Core\Database::getInstance();
    $db->beginTransaction();
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Retire seeded demo access and any other old administrator accounts.
    $retire = $db->prepare("UPDATE users SET status = 'suspended', password = :random_password WHERE email <> :email AND (role = 'admin' OR email IN ('owner1@studiohub.com', 'owner2@studiohub.com', 'user1@studiohub.com', 'user2@studiohub.com'))");
    $retire->execute(['random_password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'email' => $email]);

    $lookup = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $lookup->execute(['email' => $email]);
    $userId = $lookup->fetchColumn();
    if ($userId) {
        $save = $db->prepare("UPDATE users SET name = 'Studio on Rent Administrator', password = :password, role = 'admin', status = 'active', is_verified = 1, email_verification_token = NULL, reset_token = NULL, reset_expires_at = NULL WHERE id = :id");
        $save->execute(['password' => $passwordHash, 'id' => $userId]);
    } else {
        $save = $db->prepare("INSERT INTO users (name, email, password, role, status, is_verified) VALUES ('Studio on Rent Administrator', :email, :password, 'admin', 'active', 1)");
        $save->execute(['email' => $email, 'password' => $passwordHash]);
    }

    $db->commit();
    fwrite(STDOUT, "Administrator account is ready for {$email}. Remove APP_ADMIN_PASSWORD from .env.local now.\n");
} catch (\Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "Administrator setup failed. Confirm MySQL is running and the database settings are correct.\n");
    exit(1);
}
