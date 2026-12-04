<?php
/**
 * Admin API: Edit Internship Action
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

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header("Location: ../pages/manage_internships.php?error=" . urlencode("Invalid internship ID."));
    exit;
}

// Fetch existing record
$stmt = $pdo->prepare("SELECT * FROM internship_opportunities WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$existing) {
    header("Location: ../pages/manage_internships.php?error=" . urlencode("Internship record not found."));
    exit;
}

// 1 & 2. Parse & Validate inputs
$parsed = parse_and_validate_internship_input($_POST, true, $existing['status']);
if (!empty($parsed['errors'])) {
    header("Location: ../pages/edit_internship.php?id=" . $id . "&error=" . urlencode(implode(' ', $parsed['errors'])));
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

// 3. File upload & URL handling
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

// Safe delete file helper
$safeDeleteFile = function($path) {
    if (empty($path)) return;
    $clean = trim(str_replace('\\', '/', $path));
    if (strpos($clean, 'uploads/internships/') === 0 || strpos($clean, 'uploads/') === 0) {
        $fullPath = __DIR__ . '/../../' . $clean;
        if (file_exists($fullPath) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
};

// Company Logo
$company_logo = $existing['company_logo'];
if (isset($_POST['remove_logo']) && $_POST['remove_logo'] == '1') {
    $safeDeleteFile($company_logo);
    $company_logo = '';
}
if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['company_logo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        header("Location: ../pages/edit_internship.php?id=" . $id . "&error=" . urlencode("Invalid logo format. Allowed: JPG, PNG, WEBP, GIF."));
        exit;
    }
    if ($_FILES['company_logo']['size'] > 5 * 1024 * 1024) {
        header("Location: ../pages/edit_internship.php?id=" . $id . "&error=" . urlencode("Logo file size exceeds 5MB limit."));
        exit;
    }
    $safeDeleteFile($company_logo);
    $logoFilename = 'logo_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $uploadDir . $logoFilename)) {
        $company_logo = 'uploads/internships/' . $logoFilename;
    }
} elseif (!empty($d['company_logo_url'])) {
    if ($d['company_logo_url'] !== $company_logo) {
        $safeDeleteFile($company_logo);
    }
    $company_logo = $d['company_logo_url'];
}

// Poster / Brochure (Image or PDF)
$poster_path = $existing['poster_path'];
if (isset($_POST['remove_poster']) && $_POST['remove_poster'] == '1') {
    $safeDeleteFile($poster_path);
    $poster_path = '';
}
if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $posterAllowedExts)) {
        header("Location: ../pages/edit_internship.php?id=" . $id . "&error=" . urlencode("Invalid brochure/poster format. Allowed: JPG, PNG, WEBP, GIF, PDF."));
        exit;
    }
    if ($_FILES['poster']['size'] > 10 * 1024 * 1024) {
        header("Location: ../pages/edit_internship.php?id=" . $id . "&error=" . urlencode("Brochure/poster file size exceeds 10MB limit."));
        exit;
    }
    $safeDeleteFile($poster_path);
    $posterFilename = 'poster_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($_FILES['poster']['tmp_name'], $uploadDir . $posterFilename)) {
        $poster_path = 'uploads/internships/' . $posterFilename;
    }
} elseif (!empty($d['poster_url'])) {
    if ($d['poster_url'] !== $poster_path) {
        $safeDeleteFile($poster_path);
    }
    $poster_path = $d['poster_url'];
}

// Published timestamp
$published_at = $existing['published_at'];
if ($status === 'Published' && empty($published_at)) {
    $published_at = date('Y-m-d H:i:s');
} elseif ($status !== 'Scheduled') {
    $scheduled_at = null;
}

// 4. Update Database
try {
    $sql = "UPDATE internship_opportunities SET 
        company_name = :company_name,
        company_logo = :company_logo,
        company_website = :company_website,
        company_location = :company_location,
        internship_title = :internship_title,
        category = :category,
        short_description = :short_description,
        description = :description,
        responsibilities = :responsibilities,
        requirements = :requirements,
        eligibility = :eligibility,
        duration = :duration,
        work_mode = :work_mode,
        location = :location,
        stipend_type = :stipend_type,
        stipend_amount = :stipend_amount,
        openings = :openings,
        start_date = :start_date,
        application_deadline = :application_deadline,
        application_email = :application_email,
        application_url = :application_url,
        application_instructions = :application_instructions,
        contact_person = :contact_person,
        contact_phone = :contact_phone,
        poster_path = :poster_path,
        project_title = :project_title,
        project_description = :project_description,
        project_technologies = :project_technologies,
        project_outcomes = :project_outcomes,
        project_url = :project_url,
        status = :status,
        is_public = :is_public,
        show_in_past = :show_in_past,
        scheduled_at = :scheduled_at,
        published_at = :published_at,
        updated_at = NOW()
    WHERE id = :id";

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
        ':published_at' => $published_at,
        ':id' => $id
    ]);

    // 5. Handle Existing Gallery Updates (Caption / Category / Replacement / Deletion fallback)
    if (!empty($_POST['delete_gallery_ids']) && is_array($_POST['delete_gallery_ids'])) {
        $delGalFetch = $pdo->prepare("SELECT image_path FROM internship_gallery WHERE id = ? AND internship_id = ?");
        $delGalStmt = $pdo->prepare("DELETE FROM internship_gallery WHERE id = ? AND internship_id = ?");
        foreach ($_POST['delete_gallery_ids'] as $galIdRaw) {
            $galId = (int)$galIdRaw;
            if ($galId <= 0) continue;
            $delGalFetch->execute([$galId, $id]);
            $row = $delGalFetch->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $safeDeleteFile($row['image_path'] ?? '');
                $delGalStmt->execute([$galId, $id]);
            }
        }
    }

    if (!empty($_POST['existing_gallery_captions']) && is_array($_POST['existing_gallery_captions'])) {
        $existingCats = $_POST['existing_gallery_categories'] ?? [];
        $updMeta = $pdo->prepare("UPDATE internship_gallery SET caption = ?, photo_category = ? WHERE id = ? AND internship_id = ?");
        foreach ($_POST['existing_gallery_captions'] as $galIdRaw => $capVal) {
            $galId = (int)$galIdRaw;
            if ($galId <= 0) continue;
            $updMeta->execute([
                trim((string)$capVal),
                trim((string)($existingCats[$galIdRaw] ?? '')),
                $galId,
                $id
            ]);
        }
    }

    $replacedIds = [];
    if (!empty($_FILES['replace_gallery_images']['name']) && is_array($_FILES['replace_gallery_images']['name'])) {
        $fetchOld = $pdo->prepare("SELECT image_path FROM internship_gallery WHERE id = ? AND internship_id = ?");
        $updImg = $pdo->prepare("UPDATE internship_gallery SET image_path = ? WHERE id = ? AND internship_id = ?");
        foreach ($_FILES['replace_gallery_images']['name'] as $galIdRaw => $origName) {
            $galId = (int)$galIdRaw;
            if ($galId <= 0) continue;
            if (($_FILES['replace_gallery_images']['error'][$galIdRaw] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts)) continue;
            if (($_FILES['replace_gallery_images']['size'][$galIdRaw] ?? 0) > 8 * 1024 * 1024) continue;

            $fetchOld->execute([$galId, $id]);
            $oldRow = $fetchOld->fetch(PDO::FETCH_ASSOC);
            if (!$oldRow) continue;

            $newFile = 'gallery_' . $id . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['replace_gallery_images']['tmp_name'][$galIdRaw], $galleryDir . $newFile)) {
                $safeDeleteFile($oldRow['image_path'] ?? '');
                $updImg->execute(['uploads/internships/gallery/' . $newFile, $galId, $id]);
                $replacedIds[$galId] = true;
            }
        }
    }

    if (!empty($_POST['replace_gallery_urls']) && is_array($_POST['replace_gallery_urls'])) {
        $fetchOld = $pdo->prepare("SELECT image_path FROM internship_gallery WHERE id = ? AND internship_id = ?");
        $updImg = $pdo->prepare("UPDATE internship_gallery SET image_path = ? WHERE id = ? AND internship_id = ?");
        foreach ($_POST['replace_gallery_urls'] as $galIdRaw => $rawUrl) {
            $galId = (int)$galIdRaw;
            if ($galId <= 0 || isset($replacedIds[$galId])) continue;
            $rawUrl = trim((string)$rawUrl);
            if ($rawUrl === '' || !is_valid_http_url($rawUrl)) continue;
            $normUrl = normalize_internship_image_url($rawUrl);

            $fetchOld->execute([$galId, $id]);
            $oldRow = $fetchOld->fetch(PDO::FETCH_ASSOC);
            if (!$oldRow) continue;
            if ($normUrl !== ($oldRow['image_path'] ?? '')) {
                $safeDeleteFile($oldRow['image_path'] ?? '');
                $updImg->execute([$normUrl, $galId, $id]);
            }
        }
    }

    // 6. Handle Newly Uploaded Gallery Photographs & URLs
    $maxSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), -1) FROM internship_gallery WHERE internship_id = " . (int)$id)->fetchColumn();
    process_internship_gallery_inserts($pdo, $id, $galleryDir, $allowedExts, $maxSort + 1);

    $successMsg = ($status === 'Scheduled')
        ? "Internship scheduled for publishing on " . date('M d, Y h:i A', strtotime($scheduled_at)) . "."
        : "Internship updated successfully.";
    header("Location: ../pages/manage_internships.php?success=" . urlencode($successMsg));
    exit;

} catch (PDOException $e) {
    header("Location: ../pages/edit_internship.php?id=" . $id . "&error=" . urlencode("Database error: " . $e->getMessage()));
    exit;
}
