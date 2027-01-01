-- =====================================================
-- RLabZ Hosted MySQL Upgrade Script: site_overview & rlabz_branches
-- Execute in phpMyAdmin or MySQL console against rlabz_db
-- =====================================================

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

-- If rlabz_branches already existed on hosting without is_active, run:
ALTER TABLE `rlabz_branches`
    ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `display_order`;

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

-- Multi-image table for branch/phase cards (supports 1, 2, or more photos per card)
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

INSERT INTO `rlabz_branch_images` (`branch_id`, `image_path`, `sort_order`)
SELECT rb.id, rb.image_path, 0
FROM `rlabz_branches` rb
WHERE rb.image_path IS NOT NULL AND rb.image_path != ''
  AND NOT EXISTS (SELECT 1 FROM `rlabz_branch_images` rbi WHERE rbi.branch_id = rb.id);
