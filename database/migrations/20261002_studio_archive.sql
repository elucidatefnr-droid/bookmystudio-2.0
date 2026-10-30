-- Adds reversible studio archiving so listings can be removed without deleting bookings.
ALTER TABLE `studios`
    ADD COLUMN `deleted_at` DATETIME DEFAULT NULL AFTER `status`;
