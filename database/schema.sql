-- =====================================================
-- RLabz Database Schema (Expanded for Project Repository)
-- =====================================================

-- 1. Table for Admin Users
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) DEFAULT 'admin',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Note on Admin Users:
-- Do not insert placeholder/dummy hashes into production databases.
-- To create or reset the administrator password securely, run:
--   php dev/init_db.php  (sets default admin credentials in a local/dev environment)

-- 2. Table for Projects (Expanded)
CREATE TABLE IF NOT EXISTS `projects` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `title` VARCHAR(255) NOT NULL,
    `year` VARCHAR(10) NOT NULL,
    `short_description` VARCHAR(500) DEFAULT '',
    `description` TEXT NOT NULL,
    `objectives` TEXT DEFAULT NULL,
    `problem_statement` TEXT DEFAULT NULL,
    `key_features` TEXT DEFAULT NULL,
    `expected_outcome` TEXT DEFAULT NULL,
    `tech_stack` VARCHAR(255) DEFAULT '',
    `image_path` VARCHAR(500) NOT NULL,
    `thumbnail_path` VARCHAR(500) DEFAULT '',
    `department` VARCHAR(100) DEFAULT 'MCA',
    `batch` VARCHAR(20) DEFAULT '',
    `category` VARCHAR(50) DEFAULT 'Web Application',
    `client` VARCHAR(255) DEFAULT NULL,
    `duration` VARCHAR(50) DEFAULT '',
    `status` VARCHAR(30) DEFAULT 'In Development',
    `github_link` VARCHAR(255) DEFAULT '',
    `demo_link` VARCHAR(255) DEFAULT '',
    `poster_path` VARCHAR(500) DEFAULT '',
    `ssl_tracking_enabled` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_year` (`year`),
    INDEX `idx_status` (`status`),
    INDEX `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table for Project Team Members (Expanded)
CREATE TABLE IF NOT EXISTS `project_members` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `project_id` INT(11) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `photo_path` VARCHAR(500) DEFAULT '',
    `role` VARCHAR(50) DEFAULT '',
    `register_number` VARCHAR(20) DEFAULT '',
    `linkedin_link` VARCHAR(255) DEFAULT '',
    PRIMARY KEY (`id`),
    INDEX `idx_pm_project_id` (`project_id`),
    FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3.5 Table for Project Faculty
CREATE TABLE IF NOT EXISTS `project_faculty` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `project_id` INT(11) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `designation` VARCHAR(100) DEFAULT '',
    `photo_path` VARCHAR(500) DEFAULT '',
    `linkedin_link` VARCHAR(255) DEFAULT '',
    PRIMARY KEY (`id`),
    INDEX `idx_pf_project_id` (`project_id`),
    FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table for Project Screenshots
CREATE TABLE IF NOT EXISTS `project_screenshots` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `project_id` INT(11) NOT NULL,
    `image_path` VARCHAR(500) NOT NULL,
    `caption` VARCHAR(255) DEFAULT '',
    `sort_order` INT(11) DEFAULT 0,
    PRIMARY KEY (`id`),
    INDEX `idx_ps_project_id` (`project_id`),
    FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table for SSL Certificates (Integrated Monitoring Module)
CREATE TABLE IF NOT EXISTS `project_ssl_certs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `project_id` INT(11) NOT NULL,
    `domain_url` VARCHAR(255) NOT NULL,
    `provider` VARCHAR(100) DEFAULT '',
    `issue_date` DATE DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `certificate_fingerprint` VARCHAR(255) DEFAULT NULL,
    `last_checked_at` TIMESTAMP NULL DEFAULT NULL,
    `status` VARCHAR(50) DEFAULT 'Pending',
    `last_error` TEXT DEFAULT NULL,
    `last_alert_level` VARCHAR(50) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ssl_project_id` (`project_id`),
    INDEX `idx_ssl_status` (`status`),
    FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Table for Project Milestones / Timeline
CREATE TABLE IF NOT EXISTS `project_milestones` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `project_id` INT(11) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `status` ENUM('Completed', 'Current', 'Upcoming') DEFAULT 'Completed',
    `milestone_date` DATE NOT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_pmilestone_project_id` (`project_id`),
    FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Table for Admin Announcements (Notifications)
CREATE TABLE IF NOT EXISTS `admin_announcements` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `type` VARCHAR(50) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `severity` VARCHAR(50) DEFAULT 'info',
    `reference_type` VARCHAR(50) DEFAULT NULL,
    `reference_id` INT(11) DEFAULT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_announcement_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Table for Internship Opportunities
CREATE TABLE IF NOT EXISTS `internship_opportunities` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_name` VARCHAR(255) NOT NULL,
    `company_logo` VARCHAR(500) DEFAULT '',
    `company_website` VARCHAR(255) DEFAULT '',
    `company_location` VARCHAR(255) DEFAULT '',
    `internship_title` VARCHAR(255) NOT NULL,
    `category` VARCHAR(100) NOT NULL DEFAULT 'General',
    `short_description` VARCHAR(500) NOT NULL,
    `description` TEXT NOT NULL,
    `responsibilities` TEXT DEFAULT NULL,
    `requirements` TEXT DEFAULT NULL,
    `eligibility` TEXT DEFAULT NULL,
    `duration` VARCHAR(100) NOT NULL,
    `work_mode` VARCHAR(100) NOT NULL DEFAULT 'Remote',
    `location` VARCHAR(255) DEFAULT '',
    `stipend_type` VARCHAR(100) NOT NULL DEFAULT 'Paid',
    `stipend_amount` VARCHAR(100) DEFAULT '',
    `openings` INT(11) DEFAULT NULL,
    `start_date` DATE DEFAULT NULL,
    `application_deadline` DATE NOT NULL,
    `application_email` VARCHAR(255) DEFAULT '',
    `application_url` VARCHAR(500) DEFAULT '',
    `application_instructions` TEXT DEFAULT NULL,
    `contact_person` VARCHAR(150) DEFAULT '',
    `contact_phone` VARCHAR(50) DEFAULT '',
    `poster_path` VARCHAR(500) DEFAULT '',
    `project_title` VARCHAR(255) DEFAULT NULL,
    `project_description` TEXT DEFAULT NULL,
    `project_technologies` VARCHAR(500) DEFAULT NULL,
    `project_outcomes` TEXT DEFAULT NULL,
    `project_url` VARCHAR(500) DEFAULT NULL,
    `status` ENUM('Draft', 'Published', 'Scheduled', 'Closed', 'Archived') NOT NULL DEFAULT 'Draft',
    `is_public` TINYINT(1) NOT NULL DEFAULT 1,
    `show_in_past` TINYINT(1) NOT NULL DEFAULT 1,
    `scheduled_at` DATETIME NULL DEFAULT NULL,
    `published_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_internship_status` (`status`),
    INDEX `idx_internship_deadline` (`application_deadline`),
    INDEX `idx_internship_deleted` (`deleted_at`),
    INDEX `idx_internship_category` (`category`),
    INDEX `idx_internship_visibility` (`status`, `is_public`, `show_in_past`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8.5 Table for Internship Group Photo Gallery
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
    FOREIGN KEY (`internship_id`) REFERENCES `internship_opportunities`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8.6 Table for Public Website Vertical Scrolling Gallery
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

-- 8.7 Tables for Homepage RLabZ Introduction & Three Branches (Development, Design, Training)
CREATE TABLE IF NOT EXISTS `site_overview` (
    `id` INT(11) NOT NULL DEFAULT 1,
    `establishment_year` VARCHAR(32) NOT NULL DEFAULT '2013',
    `milestone_label` VARCHAR(160) NOT NULL DEFAULT '',
    `headline` VARCHAR(255) NOT NULL,
    `intro_summary` TEXT NOT NULL,
    `history_content` TEXT NOT NULL,
    `evolution_content` TEXT DEFAULT NULL,
    `rajagiri_role` TEXT DEFAULT NULL,
    `pillars_heading` VARCHAR(160) NOT NULL DEFAULT 'Three Pillars of RLabZ',
    `pillars_intro` VARCHAR(500) NOT NULL DEFAULT '',
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rlabz_branches` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `branch_key` VARCHAR(40) NOT NULL,
    `title` VARCHAR(100) NOT NULL,
    `tagline` VARCHAR(180) DEFAULT '',
    `description` TEXT NOT NULL,
    `highlights` VARCHAR(500) DEFAULT '',
    `image_path` VARCHAR(500) DEFAULT NULL,
    `display_order` INT(11) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_rb_branch_key` (`branch_key`),
    INDEX `idx_rb_order` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `site_overview` (`id`, `establishment_year`, `milestone_label`, `headline`, `intro_summary`, `history_content`, `evolution_content`, `rajagiri_role`, `pillars_heading`, `pillars_intro`) VALUES (
    1,
    '2013',
    'Active Since July 2013 — Rajagiri Centre for Incubation',
    'From a Campus Live-Lab to Rajagiri''s Software & Innovation Hub',
    'RLabZ (Rajagiri Labs) is an initiative under the Rajagiri Centre for Incubation by the School of Computer Science, Rajagiri College of Social Sciences (Autonomous), Kalamassery. Built on Rajagiri''s spirit of ''Relentlessly towards Excellence'', it bridges academic learning with real-world software engineering.',
    'Established as an internal live-lab software development cell with earliest recorded project milestones dating back to 2013, RLabZ was founded to immerse students in real-world engineering workflows—supporting an "earn while you learn" environment while empowering faculty to lead software consultancy initiatives.',
    'What began as departmental student applications has grown into a multidisciplinary production hub delivering institutional platforms, analytics dashboards, mobile apps, and external client software—supported through an innovation ecosystem backed by Technopark TBI and KSIDC.',
    'Across Rajagiri, RLabZ builds and maintains mission-critical campus and academic solutions—from counselling and mentoring platforms to facility booking, exam cell workflows, cultural portals, and international conference websites—contributing to institutional industry-academia excellence.',
    'Three Pillars of RLabZ',
    'RLabZ brings together software development, creative design, and technical training to nurture industry-ready talent and deliver impactful solutions.'
);

INSERT IGNORE INTO `rlabz_branches` (`branch_key`, `title`, `tagline`, `description`, `highlights`, `image_path`, `display_order`, `is_active`) VALUES
    ('origin', 'Origin (Since 2013)', 'Started in 2013 - Rajagiri Centre for Incubation', 'Started in 2013, RLabZ was established under the Rajagiri Centre for Incubation by the School of Computer Science. RLabZ has been divided into three branches: Development, Design, and Training.', 'Development,Design,Training', 'assets/images/Incubation-center.webp', 0, 1),
    ('development', 'Development', 'Web, Mobile & Enterprise Systems', 'Engineering full-stack web applications, Android and cross-platform mobile apps, analytics dashboards, and custom campus software solutions built under production standards.', 'Web Applications,Mobile Apps,Cloud Integration,Campus Platforms', '', 1, 1),
    ('design', 'Design', 'UI/UX, Branding & Visual Communication', 'Crafting intuitive user interfaces, modern digital experiences, cohesive visual identities, event branding, and responsive visual communication focused on clarity and usability.', 'UI/UX Design,Product Prototyping,Visual Identity,Interactive Web', '', 2, 1),
    ('training', 'Training', 'Workshops, Mentorship & Practical Learning', 'Delivering hands-on technical workshops, practical software engineering mentorship, short-term skill development programs, and collaborative peer knowledge sharing.', 'Technical Workshops,Hands-on Mentorship,Skill Development,Peer Learning', '', 3, 1);

CREATE TABLE IF NOT EXISTS `rlabz_branch_images` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `branch_id` INT(11) NOT NULL,
    `image_path` VARCHAR(500) NOT NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_rbi_branch_id` (`branch_id`, `sort_order`, `id`),
    FOREIGN KEY (`branch_id`) REFERENCES `rlabz_branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 9. Default Administrator Account
-- Credentials: Username = admin | Password = admin123
-- Uses INSERT IGNORE so it will not overwrite existing credentials if already created.
-- =====================================================
INSERT IGNORE INTO `admin_users` (`id`, `username`, `password_hash`, `role`) 
VALUES (1, 'admin', '$2y$10$ZAXXwXTJinle7YPZ/m1BxOvUNUQbpVwD7eBhBspzn9/2pADj4wrei', 'admin');

