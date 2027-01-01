<?php
// admin/api/db.php
date_default_timezone_set('Asia/Kolkata');
$envPath = __DIR__ . '/../../.env';
if (file_exists($envPath)) {
    $env = parse_ini_file($envPath);
    $host = $env['DB_HOST'] ?? 'localhost';
    $dbname = $env['DB_NAME'] ?? 'rlabz_db';
    $username = $env['DB_USER'] ?? 'root';
    $password = $env['DB_PASS'] ?? '';
} else {
    // Fallback if .env is missing
    $host = 'localhost';
    $dbname = 'rlabz_db';
    $username = 'root';
    $password = '';
}

$pdo = null;
$db_error = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Auto-bootstrap: If tables do not exist when running the app, execute schema.sql automatically
    $checkTable = $pdo->query("SHOW TABLES LIKE 'projects'");
    if ($checkTable->rowCount() === 0) {
        $schemaPath = __DIR__ . '/../../database/schema.sql';
        if (file_exists($schemaPath)) {
            $rawSql = file_get_contents($schemaPath);
            $rawSql = preg_replace('!/\*.*?\*/!s', '', $rawSql);
            $lines = explode("\n", $rawSql);
            $currentSql = '';
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) continue;
                $currentSql .= $line . "\n";
                if (str_ends_with($trimmed, ';')) {
                    $q = trim($currentSql);
                    if (!empty($q)) {
                        $pdo->exec($q);
                    }
                    $currentSql = '';
                }
            }
            if (!empty(trim($currentSql))) {
                $pdo->exec(trim($currentSql));
            }
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
        }
    } else {
        // Safe check: Ensure internship_opportunities table exists
        $checkInternship = $pdo->query("SHOW TABLES LIKE 'internship_opportunities'");
        if ($checkInternship->rowCount() === 0) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `internship_opportunities` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } else {
            // Safe column upgrade for scheduled_at, visibility controls, project details, and flexible dropdowns
            try {
                $internCols = $pdo->query("SHOW COLUMNS FROM `internship_opportunities`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('scheduled_at', $internCols)) {
                    $pdo->exec("ALTER TABLE `internship_opportunities` 
                        MODIFY COLUMN `work_mode` VARCHAR(100) NOT NULL DEFAULT 'Remote',
                        MODIFY COLUMN `stipend_type` VARCHAR(100) NOT NULL DEFAULT 'Paid',
                        MODIFY COLUMN `status` ENUM('Draft', 'Published', 'Scheduled', 'Closed', 'Archived') NOT NULL DEFAULT 'Draft',
                        ADD COLUMN `scheduled_at` DATETIME NULL DEFAULT NULL AFTER `status`");
                }
                if (!in_array('is_public', $internCols)) {
                    $pdo->exec("ALTER TABLE `internship_opportunities`
                        ADD COLUMN `is_public` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`,
                        ADD COLUMN `show_in_past` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_public`");
                }
                if (!in_array('project_title', $internCols)) {
                    $pdo->exec("ALTER TABLE `internship_opportunities`
                        ADD COLUMN `project_title` VARCHAR(255) DEFAULT NULL AFTER `poster_path`,
                        ADD COLUMN `project_description` TEXT DEFAULT NULL AFTER `project_title`,
                        ADD COLUMN `project_technologies` VARCHAR(500) DEFAULT NULL AFTER `project_description`,
                        ADD COLUMN `project_outcomes` TEXT DEFAULT NULL AFTER `project_technologies`,
                        ADD COLUMN `project_url` VARCHAR(500) DEFAULT NULL AFTER `project_outcomes`");
                }
            } catch (PDOException $e) {}
        }

        // Ensure internship_gallery table exists
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `internship_gallery` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (PDOException $e) {}

        // Ensure website_gallery table exists
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `website_gallery` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (PDOException $e) {}
    }
} catch(PDOException $e) {
    $db_error = $e->getMessage();
    if (!defined('ALLOW_DB_FAIL')) {
        die("Connection failed: " . $e->getMessage());
    }
}

if (!function_exists('syncScheduledInternships')) {
    /**
     * Automatically promotes any Scheduled internships whose scheduled_at has arrived.
     */
    function syncScheduledInternships($pdo) {
        if (!$pdo) return;
        try {
            $pdo->exec("
                UPDATE `internship_opportunities`
                SET `status` = 'Published',
                    `published_at` = COALESCE(`published_at`, `scheduled_at`, NOW()),
                    `updated_at` = NOW()
                WHERE `status` = 'Scheduled'
                  AND `scheduled_at` IS NOT NULL
                  AND `scheduled_at` <= NOW()
                  AND `deleted_at` IS NULL
            ");
        } catch (PDOException $e) {
            // Ignore silently if table or column does not exist yet
        }
    }
}
?>
