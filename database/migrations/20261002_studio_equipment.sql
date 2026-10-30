-- Stores the owner-managed equipment list displayed on the public studio page.
ALTER TABLE `studios`
    ADD COLUMN `equipment` TEXT DEFAULT NULL AFTER `description`;
