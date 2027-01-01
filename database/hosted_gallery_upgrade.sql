-- =====================================================
-- RLabZ Hosted MySQL Upgrade Script: Website Gallery
-- Execute in phpMyAdmin or MySQL console against rlabz_db
-- =====================================================

CREATE TABLE IF NOT EXISTS `website_gallery` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) DEFAULT '',
    `caption` VARCHAR(500) DEFAULT '',
    `image_path` VARCHAR(500) NOT NULL,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `display_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_wg_visible_order` (`is_visible`, `display_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
