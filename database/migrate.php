<?php
/**
 * RLabz Safe Database Migration & Upgrade Script
 *
 * Safe & Idempotent:
 * - Creates missing tables without altering or dropping existing ones.
 * - Adds missing columns without deleting existing records.
 * - Expands photo and thumbnail path lengths to 500 characters to support external image URLs.
 * - Seeds missing initial projects from dev/projects_dump.json WITHOUT overwriting existing projects or statuses.
 * - Preserves existing milestone and SSL records.
 */

require_once __DIR__ . '/../admin/api/db.php';

$isFresh = in_array('--fresh', $argv ?? []);

echo "==================================================\n";
echo "RLabz Database Migration & Schema Upgrade\n";
echo "Mode: " . ($isFresh ? "FRESH INSTALLATION (Wipe & Rebuild)" : "SAFE UPGRADE (Preserve existing data)") . "\n";
echo "==================================================\n";

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    if ($isFresh) {
        echo "Wiping existing tables for fresh installation...\n";
        $pdo->exec("DROP TABLE IF EXISTS `admin_announcements`, `project_milestones`, `project_ssl_certs`, `project_screenshots`, `project_faculty`, `project_members`, `projects`, `admin_users`;");
    }

    // 1. Create Tables IF NOT EXISTS
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_users` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `role` VARCHAR(50) DEFAULT 'admin',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
    ");

    $branchCols = $pdo->query("SHOW COLUMNS FROM `rlabz_branches`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_active', $branchCols, true)) {
        $pdo->exec("ALTER TABLE `rlabz_branches` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `display_order`");
    }

    // Seed verified site_overview & rlabz_branches defaults if missing
    $pdo->exec("INSERT IGNORE INTO `site_overview` (`id`, `establishment_year`, `milestone_label`, `headline`, `intro_summary`, `history_content`, `evolution_content`, `rajagiri_role`, `pillars_heading`, `pillars_intro`) VALUES (
        1,
        '2013',
        'Active Since July 2013 — Rajagiri Centre for Incubation',
        'From a Campus Live-Lab to Rajagiri''s Software & Innovation Hub',
        'RLabZ (Rajagiri Labs) is an initiative under the Rajagiri Centre for Incubation by the School of Computer Science, Rajagiri College of Social Sciences (Autonomous), Kalamassery. Built on Rajagiri''s spirit of ''Relentlessly towards Excellence'', it bridges academic learning with real-world software engineering.',
        'Established as an internal live-lab software development cell with earliest recorded project milestones dating back to 2013, RLabZ was founded to immerse students in real-world engineering workflows—supporting an \"earn while you learn\" environment while empowering faculty to lead software consultancy initiatives.',
        'What began as departmental student applications has grown into a multidisciplinary production hub delivering institutional platforms, analytics dashboards, mobile apps, and external client software—supported through an innovation ecosystem backed by Technopark TBI and KSIDC.',
        'Across Rajagiri, RLabZ builds and maintains mission-critical campus and academic solutions—from counselling and mentoring platforms to facility booking, exam cell workflows, cultural portals, and international conference websites—contributing to institutional industry-academia excellence.',
        'Three Pillars of RLabZ',
        'RLabZ brings together software development, creative design, and technical training to nurture industry-ready talent and deliver impactful solutions.'
    );");
    $pdo->exec("INSERT IGNORE INTO `rlabz_branches` (`branch_key`, `title`, `tagline`, `description`, `highlights`, `image_path`, `display_order`, `is_active`) VALUES
        ('origin', 'Origin (Since 2013)', 'Started in 2013 - Rajagiri Centre for Incubation', 'Started in 2013, RLabZ was established under the Rajagiri Centre for Incubation by the School of Computer Science. RLabZ has been divided into three branches: Development, Design, and Training.', 'Development,Design,Training', 'assets/images/Incubation-center.webp', 0, 1),
        ('development', 'Development', 'Web, Mobile & Enterprise Systems', 'Engineering full-stack web applications, Android and cross-platform mobile apps, analytics dashboards, and custom campus software solutions built under production standards.', 'Web Applications,Mobile Apps,Cloud Integration,Campus Platforms', '', 1, 1),
        ('design', 'Design', 'UI/UX, Branding & Visual Communication', 'Crafting intuitive user interfaces, modern digital experiences, cohesive visual identities, event branding, and responsive visual communication focused on clarity and usability.', 'UI/UX Design,Product Prototyping,Visual Identity,Interactive Web', '', 2, 1),
        ('training', 'Training', 'Workshops, Mentorship & Practical Learning', 'Delivering hands-on technical workshops, practical software engineering mentorship, short-term skill development programs, and collaborative peer knowledge sharing.', 'Technical Workshops,Hands-on Mentorship,Skill Development,Peer Learning', '', 3, 1);");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `rlabz_branch_images` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `branch_id` INT(11) NOT NULL,
        `image_path` VARCHAR(500) NOT NULL,
        `sort_order` INT(11) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        INDEX `idx_rbi_branch_id` (`branch_id`, `sort_order`, `id`),
        FOREIGN KEY (`branch_id`) REFERENCES `rlabz_branches`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("INSERT INTO `rlabz_branch_images` (`branch_id`, `image_path`, `sort_order`)
        SELECT rb.id, rb.image_path, 0
        FROM `rlabz_branches` rb
        WHERE rb.image_path IS NOT NULL AND rb.image_path != ''
          AND NOT EXISTS (SELECT 1 FROM `rlabz_branch_images` rbi WHERE rbi.branch_id = rb.id);");

    // 1.5 Ensure Default Admin User Exists (Username: admin | Password: admin123)
    $pdo->exec("INSERT IGNORE INTO `admin_users` (`id`, `username`, `password_hash`, `role`) VALUES (1, 'admin', '$2y$10$ZAXXwXTJinle7YPZ/m1BxOvUNUQbpVwD7eBhBspzn9/2pADj4wrei', 'admin');");


    // 2. Safe Column Upgrades for Existing Databases
    // Check and add projects columns
    $projCols = $pdo->query("SHOW COLUMNS FROM `projects`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('ssl_tracking_enabled', $projCols)) {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `ssl_tracking_enabled` TINYINT(1) DEFAULT 1 AFTER `poster_path`");
        echo "Added `ssl_tracking_enabled` to projects.\n";
    }
    if (!in_array('short_description', $projCols)) {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `short_description` VARCHAR(500) DEFAULT '' AFTER `year`");
        echo "Added `short_description` to projects.\n";
    }
    if (!in_array('client', $projCols)) {
        if (in_array('project_type', $projCols)) {
            $pdo->exec("ALTER TABLE `projects` CHANGE COLUMN `project_type` `client` VARCHAR(255) DEFAULT NULL;");
            echo "Renamed column `project_type` to `client`.\n";
        } else {
            $pdo->exec("ALTER TABLE `projects` ADD COLUMN `client` VARCHAR(255) DEFAULT NULL AFTER `category`;");
            echo "Added `client` column to projects.\n";
        }
    }

    // Widen path columns to 500 chars to safely store external URLs and Google Drive links
    $pdo->exec("ALTER TABLE `projects` MODIFY COLUMN `image_path` VARCHAR(500) NOT NULL;");
    $pdo->exec("ALTER TABLE `projects` MODIFY COLUMN `thumbnail_path` VARCHAR(500) DEFAULT '';");
    $pdo->exec("ALTER TABLE `projects` MODIFY COLUMN `poster_path` VARCHAR(500) DEFAULT '';");
    $pdo->exec("ALTER TABLE `project_members` MODIFY COLUMN `photo_path` VARCHAR(500) DEFAULT '';");
    $pdo->exec("ALTER TABLE `project_faculty` MODIFY COLUMN `photo_path` VARCHAR(500) DEFAULT '';");
    $pdo->exec("ALTER TABLE `project_screenshots` MODIFY COLUMN `image_path` VARCHAR(500) NOT NULL;");

    // Check linkedin_link columns
    $pmCols = $pdo->query("SHOW COLUMNS FROM `project_members`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('linkedin_link', $pmCols)) {
        $pdo->exec("ALTER TABLE `project_members` ADD COLUMN `linkedin_link` VARCHAR(255) DEFAULT '' AFTER `register_number`");
        echo "Added `linkedin_link` to project_members.\n";
    }
    $pfCols = $pdo->query("SHOW COLUMNS FROM `project_faculty`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('linkedin_link', $pfCols)) {
        $pdo->exec("ALTER TABLE `project_faculty` ADD COLUMN `linkedin_link` VARCHAR(255) DEFAULT '' AFTER `photo_path`");
        echo "Added `linkedin_link` to project_faculty.\n";
    }

    // Check SSL columns
    $sslCols = $pdo->query("SHOW COLUMNS FROM `project_ssl_certs`")->fetchAll(PDO::FETCH_COLUMN);
    $sslAdditions = [
        'certificate_fingerprint' => "VARCHAR(255) DEFAULT NULL AFTER `expiry_date`",
        'last_checked_at'        => "TIMESTAMP NULL DEFAULT NULL AFTER `certificate_fingerprint`",
        'status'                 => "VARCHAR(50) DEFAULT 'Pending' AFTER `last_checked_at`",
        'last_error'              => "TEXT DEFAULT NULL AFTER `status`",
        'last_alert_level'       => "VARCHAR(50) DEFAULT NULL AFTER `last_error`"
    ];
    foreach ($sslAdditions as $col => $def) {
        if (!in_array($col, $sslCols)) {
            $pdo->exec("ALTER TABLE `project_ssl_certs` ADD COLUMN `{$col}` {$def}");
            echo "Added `{$col}` to project_ssl_certs.\n";
        }
    }

    // 3. Ensure any existing projects with empty short_description fall back to full description
    $pdo->exec("UPDATE `projects` SET `short_description` = `description` WHERE `short_description` IS NULL OR TRIM(`short_description`) = ''");

    // 4. Seeding Initial Projects (Non-Destructive)
    // Only insert projects if the database has 0 projects, or insert individual projects if their slug does not exist.
    $dumpFile = __DIR__ . '/../dev/projects_dump.json';
    if (file_exists($dumpFile)) {
        $json = file_get_contents($dumpFile);
        $projects = json_decode($json, true) ?: [];

        $stmt_check = $pdo->prepare("SELECT id, status, description, short_description FROM projects WHERE slug = ?");
        $stmt_project = $pdo->prepare("INSERT INTO projects 
            (slug, title, year, short_description, description, objectives, problem_statement, key_features, expected_outcome, tech_stack, image_path, thumbnail_path, department, batch, category, project_type, duration, status, github_link, demo_link, poster_path, ssl_tracking_enabled) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");

        $stmt_member = $pdo->prepare("INSERT INTO project_members (project_id, name, photo_path, linkedin_link) VALUES (?, ?, '', '')");
        $stmt_faculty = $pdo->prepare("INSERT INTO project_faculty (project_id, name, designation, photo_path, linkedin_link) VALUES (?, ?, ?, '', '')");
        $stmt_screenshot = $pdo->prepare("INSERT INTO project_screenshots (project_id, image_path) VALUES (?, ?)");

        foreach ($projects as $p) {
            $slug = !empty($p['slug']) ? $p['slug'] : (!empty($p['id']) && !is_numeric($p['id']) ? $p['id'] : '');
            $title = $p['title'] ?? '';
            
            // Check by slug or title to prevent duplicate seeding
            $existing = null;
            if (!empty($slug)) {
                $stmt_check->execute([$slug]);
                $existing = $stmt_check->fetch(PDO::FETCH_ASSOC);
            }
            if (!$existing && !empty($title)) {
                $stmt_title = $pdo->prepare("SELECT id, status, description, short_description FROM projects WHERE title = ?");
                $stmt_title->execute([$title]);
                $existing = $stmt_title->fetch(PDO::FETCH_ASSOC);
            }

            if ($existing) {
                if (empty($existing['short_description']) && !empty($existing['description'])) {
                    $pdo->prepare("UPDATE projects SET short_description = ? WHERE id = ?")->execute([$existing['description'], $existing['id']]);
                }
                continue;
            }

            // Project does not exist: insert safely
            $short_desc = !empty($p['shortDescription']) ? $p['shortDescription'] : ($p['fullDescription'] ?? '');
            $tech_stack = isset($p['tech']) && is_array($p['tech']) ? implode(', ', $p['tech']) : '';
            $key_features = isset($p['keyFeatures']) && is_array($p['keyFeatures']) ? implode(', ', $p['keyFeatures']) : '';
            $status = !empty($p['status']) ? $p['status'] : 'In Development';

            $stmt_project->execute([
                $slug,
                $p['title'] ?? '',
                $p['year'] ?? '',
                $short_desc,
                $p['fullDescription'] ?? '',
                $p['objectives'] ?? '',
                $p['problemStatement'] ?? '',
                $key_features,
                $p['expectedOutcome'] ?? '',
                $tech_stack,
                $p['thumbnail'] ?? '',
                $p['thumbnail'] ?? '',
                $p['department'] ?? 'MCA',
                $p['batch'] ?? '',
                $p['category'] ?? 'Web Application',
                $p['projectType'] ?? 'Academic',
                $p['duration'] ?? '',
                $status,
                $p['githubLink'] ?? '',
                $p['demoLink'] ?? '',
                $p['poster'] ?? ''
            ]);

            $newId = $pdo->lastInsertId();

            if (!empty($p['team']) && is_array($p['team'])) {
                foreach ($p['team'] as $m) {
                    $m_name = is_array($m) ? ($m['name'] ?? '') : $m;
                    if (!empty($m_name)) {
                        $stmt_member->execute([$newId, $m_name]);
                    }
                }
            }

            if (!empty($p['faculty'])) {
                $f_name = is_array($p['faculty']) ? ($p['faculty']['name'] ?? '') : $p['faculty'];
                $f_desig = is_array($p['faculty']) ? ($p['faculty']['designation'] ?? '') : '';
                if (!empty($f_name)) {
                    $stmt_faculty->execute([$newId, $f_name, $f_desig]);
                }
            }

            if (!empty($p['screenshots']) && is_array($p['screenshots'])) {
                foreach ($p['screenshots'] as $ss) {
                    $ss_path = is_array($ss) ? ($ss['image_path'] ?? '') : $ss;
                    if (!empty($ss_path)) {
                        $stmt_screenshot->execute([$newId, $ss_path]);
                    }
                }
            }

            echo "Inserted new seed project: {$p['title']} ({$slug})\n";
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Migration finished successfully.\n";

} catch (PDOException $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
