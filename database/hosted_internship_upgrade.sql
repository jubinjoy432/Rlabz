-- =====================================================
-- RLabZ Hosted MySQL Upgrade Script (Internship System Enhancements)
-- Execute statements in order against your hosted rlabz_db database.
-- Take a SQL backup before running on production.
-- =====================================================

-- STEP 1: Expand work_mode, stipend_type, status and add scheduled_at (if not already applied)
ALTER TABLE `internship_opportunities`
    MODIFY COLUMN `work_mode` VARCHAR(100) NOT NULL DEFAULT 'Remote',
    MODIFY COLUMN `stipend_type` VARCHAR(100) NOT NULL DEFAULT 'Paid',
    MODIFY COLUMN `status` ENUM('Draft', 'Published', 'Scheduled', 'Closed', 'Archived') NOT NULL DEFAULT 'Draft';

-- Run only if scheduled_at does not exist yet:
ALTER TABLE `internship_opportunities`
    ADD COLUMN `scheduled_at` DATETIME NULL DEFAULT NULL AFTER `status`;

-- STEP 2: Add Public Visibility, Past Opportunities Visibility, and Optional Project/Work Details
ALTER TABLE `internship_opportunities`
    ADD COLUMN `is_public` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`,
    ADD COLUMN `show_in_past` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_public`,
    ADD COLUMN `project_title` VARCHAR(255) DEFAULT NULL AFTER `poster_path`,
    ADD COLUMN `project_description` TEXT DEFAULT NULL AFTER `project_title`,
    ADD COLUMN `project_technologies` VARCHAR(500) DEFAULT NULL AFTER `project_description`,
    ADD COLUMN `project_outcomes` TEXT DEFAULT NULL AFTER `project_technologies`,
    ADD COLUMN `project_url` VARCHAR(500) DEFAULT NULL AFTER `project_outcomes`,
    ADD INDEX `idx_internship_visibility` (`status`, `is_public`, `show_in_past`);

-- STEP 3: Create internship_gallery table for multiple group/activity/event photographs
CREATE TABLE IF NOT EXISTS `internship_gallery` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `internship_id` INT(11) NOT NULL,
    `image_path` VARCHAR(500) NOT NULL,
    `caption` VARCHAR(255) DEFAULT '',
    `photo_category` VARCHAR(100) DEFAULT '',
    `sort_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ig_internship_id` (`internship_id`),
    CONSTRAINT `fk_ig_internship`
        FOREIGN KEY (`internship_id`) REFERENCES `internship_opportunities`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
