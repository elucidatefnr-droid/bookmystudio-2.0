-- Optional coordinates and map link accepted by the BookMyStudio studio import.
ALTER TABLE `studios`
    ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN `google_map_link` VARCHAR(500) DEFAULT NULL;
