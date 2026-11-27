<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/config.php';

$db = \App\Core\Database::getInstance();
$columns = $db->query(
    "SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'studios'"
)->fetchAll(PDO::FETCH_KEY_PAIR);

if (!isset($columns['google_map_link'])) {
    $db->exec('ALTER TABLE studios ADD COLUMN google_map_link VARCHAR(2000) DEFAULT NULL');
} elseif (preg_match('/^varchar\((\d+)\)$/i', (string)$columns['google_map_link'], $match) && (int)$match[1] < 2000) {
    $db->exec('ALTER TABLE studios MODIFY COLUMN google_map_link VARCHAR(2000) DEFAULT NULL');
}

if (!isset($columns['latitude'])) {
    $db->exec('ALTER TABLE `studios` ADD COLUMN `latitude` DECIMAL(10,8) DEFAULT NULL');
} elseif (strtolower((string)$columns['latitude']) !== 'decimal(10,8)') {
    $db->exec('ALTER TABLE `studios` MODIFY COLUMN `latitude` DECIMAL(10,8) DEFAULT NULL');
}

if (!isset($columns['longitude'])) {
    $db->exec('ALTER TABLE `studios` ADD COLUMN `longitude` DECIMAL(11,8) DEFAULT NULL');
} elseif (strtolower((string)$columns['longitude']) !== 'decimal(11,8)') {
    $db->exec('ALTER TABLE `studios` MODIFY COLUMN `longitude` DECIMAL(11,8) DEFAULT NULL');
}

$index = $db->query(
    "SELECT INDEX_NAME FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'studios' AND INDEX_NAME = 'idx_studios_nearby' LIMIT 1"
)->fetchColumn();
if (!$index) {
    $db->exec('ALTER TABLE `studios` ADD INDEX `idx_studios_nearby` (`is_approved`, `status`, `latitude`, `longitude`)');
}

echo "Nearby studio search migration complete.\n";
