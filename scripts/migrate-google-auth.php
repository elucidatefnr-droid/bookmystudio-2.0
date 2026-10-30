<?php
/** Add Google identity fields to an existing StudioHub database. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

use App\Core\Database;

try {
    $db = Database::getInstance();
    $columns = [
        'google_id' => "ALTER TABLE users ADD COLUMN google_id VARCHAR(255) NULL UNIQUE AFTER id",
        'profile_picture' => 'ALTER TABLE users ADD COLUMN profile_picture TEXT NULL AFTER email',
        'last_login' => 'ALTER TABLE users ADD COLUMN last_login DATETIME NULL AFTER updated_at',
    ];

    foreach ($columns as $name => $sql) {
        $check = $db->prepare('SHOW COLUMNS FROM users LIKE :column_name');
        $check->execute(['column_name' => $name]);
        if (!$check->fetch()) {
            $db->exec($sql);
            fwrite(STDOUT, "Added users.{$name}.\n");
        } else {
            fwrite(STDOUT, "users.{$name} already exists.\n");
        }
    }
    fwrite(STDOUT, "Google sign-in database migration is complete.\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'Google sign-in migration failed: ' . get_class($error) . "\n");
    exit(1);
}
