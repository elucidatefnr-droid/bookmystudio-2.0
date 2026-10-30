-- Add stable, readable public URLs for studio listings.
ALTER TABLE `studios`
    ADD COLUMN `slug` VARCHAR(180) DEFAULT NULL AFTER `name`,
    ADD UNIQUE KEY `uq_studios_slug` (`slug`);

-- Backfill a stable, readable, unique slug. The numeric ID suffix avoids
-- collisions between studios with the same name and works on MySQL/MariaDB.
UPDATE `studios`
SET `slug` = LOWER(CONCAT(
    'studio-', `id`, '-',
    TRIM(BOTH '-' FROM LEFT(REPLACE(REPLACE(REPLACE(`name`, ' ', '-'), '/', '-'), '&', 'and'), 140))
))
WHERE `slug` IS NULL;
