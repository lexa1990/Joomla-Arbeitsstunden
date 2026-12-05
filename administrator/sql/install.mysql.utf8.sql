CREATE TABLE IF NOT EXISTS `#__arbeitsstunden_entries` (
	`id` int unsigned NOT NULL AUTO_INCREMENT,
	`user_id` int unsigned NOT NULL,
	`entry_date` date NOT NULL,
	`hours` decimal(5,2) NOT NULL DEFAULT 0.00,
	`note` text NOT NULL,
	`created` datetime NOT NULL,
	`modified` datetime NOT NULL,
	`created_by` int unsigned NOT NULL DEFAULT 0,
	PRIMARY KEY (`id`),
	KEY `idx_user_date` (`user_id`,`entry_date`),
	KEY `idx_entry_date` (`entry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__arbeitsstunden_member_settings` (
	`user_id` int unsigned NOT NULL,
	`exempt` tinyint(1) NOT NULL DEFAULT 0,
	PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__arbeitsstunden_settlements` (
	`user_id` int unsigned NOT NULL,
	`year` smallint unsigned NOT NULL,
	`settled` tinyint(1) NOT NULL DEFAULT 0,
	`settled_by` int unsigned NOT NULL DEFAULT 0,
	`settled_at` datetime NULL DEFAULT NULL,
	PRIMARY KEY (`user_id`,`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
