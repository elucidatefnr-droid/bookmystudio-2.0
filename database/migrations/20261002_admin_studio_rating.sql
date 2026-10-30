-- Stores the platform administrator's internal studio rating separately from customer reviews.
ALTER TABLE `studios`
    ADD COLUMN `admin_rating` TINYINT DEFAULT NULL AFTER `equipment`;
