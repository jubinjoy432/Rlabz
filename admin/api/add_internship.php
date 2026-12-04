<?php
/**
 * Admin API: Add Internship Opportunity
 */
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/internship_validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/manage_internships.php");
    exit;
}

// 1. Collect & Validate Input Fields
$parsed = parse_and_validate_internship_input($_POST, false, 'Draft');
if (!empty($parsed['errors'])) {
    header("Location: ../pages/add_internship.php?error=" . urlencode(implode(' ', $parsed['errors'])));
    exit;
}

$d = $parsed['data'];
$company_name = $d['company_name'];
$company_website = $d['company_website'];
$company_location = $d['company_location'];
$internship_title = $d['internship_title'];
$category = $d['category'];
$short_description = $d['short_description'];
$description = $d['description'];
$responsibilities = $d['responsibilities'];
$requirements = $d['requirements'];
$eligibility = $d['eligibility'];
$duration = $d['duration'];
$work_mode = $d['work_mode'];
$location = $d['location'];
$stipend_type = $d['stipend_type'];
$stipend_amount = $d['stipend_amount'];
$openings = $d['openings'];
$start_date = $d['start_date'];
$application_deadline = $d['application_deadline'];
$application_email = $d['application_email'];
$application_url = $d['application_url'];
$contact_person = $d['contact_person'];
$contact_phone = $d['contact_phone'];
$application_instructions = $d['application_instructions'];
$project_title = $d['project_title'];
$project_description = $d['project_description'];
$project_technologies = $d['project_technologies'];
$project_outcomes = $d['project_outcomes'];
$project_url = $d['project_url'];
$is_public = $d['is_public'];
$show_in_past = $d['show_in_past'];
$status = $d['status'];
$scheduled_at = $d['scheduled_at'];

// 3. File Upload / URL Handling (Uploads/internships)
$uploadDir = __DIR__ . '/../../uploads/internships/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$galleryDir = $uploadDir . 'gallery/';
if (!is_dir($galleryDir)) {
    mkdir($galleryDir, 0755, true);
}
$allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$posterAllowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];

// Handle Company Logo (Uploaded File takes priority, fallback to URL)
$company_logo = '';
if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['company_logo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        header("Location: ../pages/add_internship.php?error=" . urlencode("Invalid logo format. Allowed: JPG, PNG, WEBP, GIF."));
        exit;
    }
    if ($_FILES['company_logo']['size'] > 5 * 1024 * 1024) {
        header("Location: ../pages/add_internship.php?error=" . urlencode("Logo file size exceeds 5MB limit."));
        exit;
    }
    $logoFilename = 'logo_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $uploadDir . $logoFilename)) {
        $company_logo = 'uploads/internships/' . $logoFilename;
    }
} elseif (!empty($d['company_logo_url'])) {
    $company_logo = $d['company_logo_url'];
}

// Handle Poster / Brochure (Image or PDF; Uploaded File takes priority, fallback to URL)
$poster_path = '';
if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $posterAllowedExts)) {
        header("Location: ../pages/add_internship.php?error=" . urlencode("Invalid brochure/poster format. Allowed: JPG, PNG, WEBP, GIF, PDF."));
        exit;
    }
    if ($_FILES['poster']['size'] > 10 * 1024 * 1024) {
        header("Location: ../pages/add_internship.php?error=" . urlencode("Brochure/poster file size exceeds 10MB limit."));
        exit;
    }
    $posterFilename = 'poster_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($_FILES['poster']['tmp_name'], $uploadDir . $posterFilename)) {
        $poster_path = 'uploads/internships/' . $posterFilename;
    }
} elseif (!empty($d['poster_url'])) {
    $poster_path = $d['poster_url'];
}

$published_at = ($status === 'Published') ? date('Y-m-d H:i:s') : null;

// 4. Insert into database
try {
    $sql = "INSERT INTO internship_opportunities (
        company_name, company_logo, company_website, company_location,
        internship_title, category, short_description, description,
        responsibilities, requirements, eligibility, duration,
        work_mode, location, stipend_type, stipend_amount,
        openings, start_date, application_deadline, application_email,
        application_url, application_instructions, contact_person, contact_phone,
        poster_path, project_title, project_description, project_technologies,
        project_outcomes, project_url, status, is_public, show_in_past,
        scheduled_at, published_at
    ) VALUES (
        :company_name, :company_logo, :company_website, :company_location,
        :internship_title, :category, :short_description, :description,
        :responsibilities, :requirements, :eligibility, :duration,
        :work_mode, :location, :stipend_type, :stipend_amount,
        :openings, :start_date, :application_deadline, :application_email,
        :application_url, :application_instructions, :contact_person, :contact_phone,
        :poster_path, :project_title, :project_description, :project_technologies,
        :project_outcomes, :project_url, :status, :is_public, :show_in_past,
        :scheduled_at, :published_at
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':company_name' => $company_name,
        ':company_logo' => $company_logo,
        ':company_website' => $company_website,
        ':company_location' => $company_location,
        ':internship_title' => $internship_title,
        ':category' => $category,
        ':short_description' => $short_description,
        ':description' => $description,
        ':responsibilities' => $responsibilities,
        ':requirements' => $requirements,
        ':eligibility' => $eligibility,
        ':duration' => $duration,
        ':work_mode' => $work_mode,
        ':location' => $location,
        ':stipend_type' => $stipend_type,
        ':stipend_amount' => $stipend_amount,
        ':openings' => $openings,
        ':start_date' => $start_date,
        ':application_deadline' => $application_deadline,
        ':application_email' => $application_email,
        ':application_url' => $application_url,
        ':application_instructions' => $application_instructions,
        ':contact_person' => $contact_person,
        ':contact_phone' => $contact_phone,
        ':poster_path' => $poster_path,
        ':project_title' => $project_title !== '' ? $project_title : null,
        ':project_description' => $project_description !== '' ? $project_description : null,
        ':project_technologies' => $project_technologies !== '' ? $project_technologies : null,
        ':project_outcomes' => $project_outcomes !== '' ? $project_outcomes : null,
        ':project_url' => $project_url !== '' ? $project_url : null,
        ':status' => $status,
        ':is_public' => $is_public,
        ':show_in_past' => $show_in_past,
        ':scheduled_at' => $scheduled_at,
        ':published_at' => $published_at
    ]);

    $internshipId = (int)$pdo->lastInsertId();

    // 5. Handle Optional Multi-Image Gallery Uploads & URLs
    process_internship_gallery_inserts($pdo, $internshipId, $galleryDir, $allowedExts, 0);

    $successMsg = ($status === 'Scheduled')
        ? "Internship scheduled for publishing on " . date('M d, Y h:i A', strtotime($scheduled_at)) . "."
        : "Internship opportunity successfully added.";
    header("Location: ../pages/manage_internships.php?success=" . urlencode($successMsg));
    exit;

} catch (PDOException $e) {
    header("Location: ../pages/add_internship.php?error=" . urlencode("Database error: " . $e->getMessage()));
    exit;
}
