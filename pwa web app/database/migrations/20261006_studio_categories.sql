CREATE TABLE IF NOT EXISTS `studio_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_studio_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `studio_categories` (`name`) VALUES
('Music Studios'), ('Recording Studios'), ('Podcast Studios'),
('Photography Studios'), ('Videography Studios'), ('Teaching Studios'),
('Rehearsal Studios'), ('Content Creator Studios');
