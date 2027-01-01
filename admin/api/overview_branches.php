<?php
/**
 * Consolidated API for RLabZ Homepage Introduction (site_overview) & Multi-Image Branches/Phases (rlabz_branches + rlabz_branch_images)
 * - GET  ?action=public             -> Public introduction + active branches with images[] (no auth)
 * - GET  ?action=admin_get          -> Admin introduction + all branches with images[] (auth required)
 * - POST action=save_intro          -> Update site_overview record id=1 (auth required)
 * - POST action=save_branch         -> Update branch + optionally append uploaded/URL images (auth required)
 * - POST action=add_branch          -> Create new phase/branch with optional images (auth required)
 * - POST action=delete_branch       -> Delete custom phase/branch and owned upload files (auth required)
 * - POST action=toggle_branch       -> Toggle branch is_active status (auth required)
 * - POST action=remove_branch_image -> Remove a specific image (by image_id) from a branch (auth required)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/internship_validation.php';

$action = $_REQUEST['action'] ?? 'public';

$resolvePublicImageUrl = function ($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') return '';
    if (preg_match('#^https?://#i', $raw)) {
        return normalize_internship_image_url($raw);
    }
    return ltrim($raw, '/');
};

$deleteOwnedBranchUpload = function ($rawPath) {
    $rawPath = trim((string)$rawPath);
    if ($rawPath === '' || preg_match('#^https?://#i', $rawPath)) {
        return; // Never delete externally hosted URLs
    }
    $norm = ltrim(str_replace('\\', '/', $rawPath), '/');
    if (strpos($norm, 'uploads/branches/') !== 0) {
        return;
    }
    $baseDir = realpath(__DIR__ . '/../../uploads/branches');
    $fullPath = realpath(__DIR__ . '/../../' . $norm);
    if ($baseDir && $fullPath && strpos($fullPath, $baseDir) === 0 && is_file($fullPath)) {
        @unlink($fullPath);
    }
};

$syncPrimaryBranchImage = function ($pdo, $branchId) {
    $stmt = $pdo->prepare("SELECT image_path FROM rlabz_branch_images WHERE branch_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
    $stmt->execute([$branchId]);
    $first = $stmt->fetchColumn();
    $upd = $pdo->prepare("UPDATE rlabz_branches SET image_path = ? WHERE id = ?");
    $upd->execute([$first !== false ? $first : '', $branchId]);
    return $first !== false ? $first : '';
};

$fetchBranchImagesMap = function ($pdo, $isAdmin = false) use ($resolvePublicImageUrl) {
    $map = [];
    try {
        $stmt = $pdo->query("SELECT id, branch_id, image_path, sort_order FROM rlabz_branch_images ORDER BY sort_order ASC, id ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $img) {
            $bid = (int)$img['branch_id'];
            $raw = trim((string)$img['image_path']);
            if ($raw === '') continue;
            $isExternal = (bool)preg_match('#^https?://#i', $raw);
            $resolved = $isExternal ? $resolvePublicImageUrl($raw) : ltrim($raw, '/');
            $item = [
                'id' => (int)$img['id'],
                'image_url' => $resolved
            ];
            if ($isAdmin) {
                $item['raw_path'] = $raw;
                $item['preview_url'] = $isExternal ? $resolved : '../../' . ltrim($raw, '/');
                $item['is_external'] = $isExternal;
            }
            $map[$bid][] = $item;
        }
    } catch (PDOException $e) {}
    return $map;
};

$collectUploadedAndUrlImages = function () {
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $collected = [];
    $uploadDir = __DIR__ . '/../../uploads/branches/';

    $processSingleUpload = function ($name, $tmpName, $size, $err) use ($allowedExts, $uploadDir, &$collected) {
        if ($err === UPLOAD_ERR_NO_FILE) return null;
        if ($err !== UPLOAD_ERR_OK) {
            return 'Image upload failed (error code ' . (int)$err . ').';
        }
        $ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            return 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.';
        }
        if ($size > 8 * 1024 * 1024) {
            return 'Uploaded image exceeds the 8MB limit.';
        }
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = 'branch_' . uniqid() . '.' . $ext;
        if (!move_uploaded_file($tmpName, $uploadDir . $filename)) {
            return 'Failed to save uploaded branch image.';
        }
        $collected[] = 'uploads/branches/' . $filename;
        return null;
    };

    // Multi-file input: branch_images[]
    if (isset($_FILES['branch_images']) && is_array($_FILES['branch_images']['name'] ?? null)) {
        $names = $_FILES['branch_images']['name'];
        $tmps = $_FILES['branch_images']['tmp_name'];
        $sizes = $_FILES['branch_images']['size'];
        $errs = $_FILES['branch_images']['error'];
        for ($i = 0; $i < count($names); $i++) {
            $msg = $processSingleUpload($names[$i], $tmps[$i], $sizes[$i], $errs[$i]);
            if ($msg !== null) return ['error' => $msg];
        }
    }

    // Legacy single file input: branch_image
    if (isset($_FILES['branch_image']) && !is_array($_FILES['branch_image']['name'] ?? null)) {
        $msg = $processSingleUpload(
            $_FILES['branch_image']['name'] ?? '',
            $_FILES['branch_image']['tmp_name'] ?? '',
            $_FILES['branch_image']['size'] ?? 0,
            $_FILES['branch_image']['error'] ?? UPLOAD_ERR_NO_FILE
        );
        if ($msg !== null) return ['error' => $msg];
    }

    // Multi-line image URLs or single image_url input
    $rawUrls = (string)($_POST['image_urls'] ?? $_POST['image_url'] ?? '');
    if (trim($rawUrls) !== '') {
        $lines = preg_split('/[\r\n,]+/', $rawUrls);
        foreach ($lines as $line) {
            $u = trim($line);
            if ($u === '') continue;
            if (!is_valid_http_url($u)) {
                return ['error' => 'Invalid image URL ("' . $u . '"). URLs must start with http:// or https://.'];
            }
            $collected[] = normalize_internship_image_url($u);
        }
    }

    return ['paths' => $collected];
};

$insertBranchImages = function ($pdo, $branchId, $paths) {
    if (empty($paths)) return;
    $maxStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), -1) FROM rlabz_branch_images WHERE branch_id = ?");
    $maxStmt->execute([$branchId]);
    $nextOrder = (int)$maxStmt->fetchColumn() + 1;

    $ins = $pdo->prepare("INSERT INTO rlabz_branch_images (branch_id, image_path, sort_order) VALUES (?, ?, ?)");
    foreach ($paths as $p) {
        $ins->execute([$branchId, $p, $nextOrder++]);
    }
};

// Public read endpoint
if ($action === 'public') {
    if (!$pdo) {
        echo json_encode(['success' => true, 'introduction' => null, 'branches' => []]);
        exit;
    }
    try {
        $introStmt = $pdo->query("
            SELECT establishment_year, milestone_label, headline, intro_summary,
                   history_content, evolution_content, rajagiri_role, pillars_heading, pillars_intro
            FROM site_overview
            WHERE id = 1
            LIMIT 1
        ");
        $intro = $introStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $branchStmt = $pdo->query("
            SELECT id, branch_key, title, tagline, description, highlights, image_path, display_order
            FROM rlabz_branches
            WHERE is_active = 1
            ORDER BY display_order ASC, id ASC
        ");
        $rows = $branchStmt->fetchAll(PDO::FETCH_ASSOC);
        $imgMap = $fetchBranchImagesMap($pdo, false);

        $branches = array_map(function ($r) use ($resolvePublicImageUrl, $imgMap) {
            $bid = (int)$r['id'];
            $imgs = $imgMap[$bid] ?? [];
            if (empty($imgs) && !empty($r['image_path'])) {
                $imgs[] = [
                    'id' => 0,
                    'image_url' => $resolvePublicImageUrl($r['image_path'])
                ];
            }
            $primaryUrl = !empty($imgs) ? $imgs[0]['image_url'] : '';
            return [
                'id' => $bid,
                'branch_key' => $r['branch_key'] ?? '',
                'title' => $r['title'] ?? '',
                'tagline' => $r['tagline'] ?? '',
                'description' => $r['description'] ?? '',
                'highlights' => $r['highlights'] ?? '',
                'image_url' => $primaryUrl,
                'images' => $imgs,
                'display_order' => (int)$r['display_order']
            ];
        }, $rows);

        echo json_encode([
            'success' => true,
            'introduction' => $intro,
            'branches' => $branches
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'introduction' => null, 'branches' => []]);
    }
    exit;
}

// All admin actions require authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

try {
    if ($action === 'admin_get') {
        $introStmt = $pdo->query("SELECT * FROM site_overview WHERE id = 1 LIMIT 1");
        $intro = $introStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $branchStmt = $pdo->query("SELECT * FROM rlabz_branches ORDER BY display_order ASC, id ASC");
        $rows = $branchStmt->fetchAll(PDO::FETCH_ASSOC);
        $imgMap = $fetchBranchImagesMap($pdo, true);

        $branches = array_map(function ($r) use ($resolvePublicImageUrl, $imgMap) {
            $bid = (int)$r['id'];
            $imgs = $imgMap[$bid] ?? [];
            if (empty($imgs) && !empty($r['image_path'])) {
                $raw = $r['image_path'];
                $isExternal = (bool)preg_match('#^https?://#i', $raw);
                $imgs[] = [
                    'id' => 0,
                    'image_url' => $isExternal ? $resolvePublicImageUrl($raw) : ltrim($raw, '/'),
                    'raw_path' => $raw,
                    'preview_url' => $isExternal ? $resolvePublicImageUrl($raw) : '../../' . ltrim($raw, '/'),
                    'is_external' => $isExternal
                ];
            }
            return [
                'id' => $bid,
                'branch_key' => $r['branch_key'] ?? '',
                'title' => $r['title'] ?? '',
                'tagline' => $r['tagline'] ?? '',
                'description' => $r['description'] ?? '',
                'highlights' => $r['highlights'] ?? '',
                'images' => $imgs,
                'preview_url' => !empty($imgs) ? $imgs[0]['preview_url'] : '',
                'display_order' => (int)$r['display_order'],
                'is_active' => isset($r['is_active']) ? (int)$r['is_active'] : 1
            ];
        }, $rows);

        echo json_encode(['success' => true, 'introduction' => $intro, 'branches' => $branches]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        exit;
    }

    if ($action === 'save_intro') {
        $estYear        = trim((string)($_POST['establishment_year'] ?? ''));
        $milestoneLabel = trim((string)($_POST['milestone_label'] ?? ''));
        $headline       = trim((string)($_POST['headline'] ?? ''));
        $introSummary   = trim((string)($_POST['intro_summary'] ?? ''));
        $historyContent = trim((string)($_POST['history_content'] ?? ''));
        $evolution      = trim((string)($_POST['evolution_content'] ?? ''));
        $rajagiriRole   = trim((string)($_POST['rajagiri_role'] ?? ''));
        $pillarsHeading = trim((string)($_POST['pillars_heading'] ?? 'Three Pillars of RLabZ'));
        $pillarsIntro   = trim((string)($_POST['pillars_intro'] ?? ''));

        if ($headline === '' || $introSummary === '' || $historyContent === '') {
            echo json_encode(['success' => false, 'message' => 'Headline, introduction summary, and establishment background are required.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO site_overview (
                id, establishment_year, milestone_label, headline, intro_summary,
                history_content, evolution_content, rajagiri_role, pillars_heading, pillars_intro
            )
            VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                establishment_year = VALUES(establishment_year),
                milestone_label = VALUES(milestone_label),
                headline = VALUES(headline),
                intro_summary = VALUES(intro_summary),
                history_content = VALUES(history_content),
                evolution_content = VALUES(evolution_content),
                rajagiri_role = VALUES(rajagiri_role),
                pillars_heading = VALUES(pillars_heading),
                pillars_intro = VALUES(pillars_intro)
        ");
        $stmt->execute([
            $estYear !== '' ? $estYear : '2013',
            $milestoneLabel,
            $headline,
            $introSummary,
            $historyContent,
            $evolution,
            $rajagiriRole,
            $pillarsHeading !== '' ? $pillarsHeading : 'Three Pillars of RLabZ',
            $pillarsIntro
        ]);

        echo json_encode(['success' => true, 'message' => 'RLabZ Introduction updated successfully.']);
        exit;
    }

    if ($action === 'save_branch') {
        $id           = (int)($_POST['id'] ?? 0);
        $title        = trim((string)($_POST['title'] ?? ''));
        $tagline      = trim((string)($_POST['tagline'] ?? ''));
        $description  = trim((string)($_POST['description'] ?? ''));
        $highlights   = trim((string)($_POST['highlights'] ?? ''));
        $displayOrder = is_numeric($_POST['display_order'] ?? null) ? (int)$_POST['display_order'] : 1;
        $isActive     = (isset($_POST['is_active']) && ($_POST['is_active'] === '1' || $_POST['is_active'] === 'true' || $_POST['is_active'] === 'on')) ? 1 : 0;

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid branch ID.']);
            exit;
        }
        if ($title === '' || $description === '') {
            echo json_encode(['success' => false, 'message' => 'Branch name and description are required.']);
            exit;
        }

        $existingStmt = $pdo->prepare("SELECT * FROM rlabz_branches WHERE id = ?");
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(['success' => false, 'message' => 'Branch not found.']);
            exit;
        }

        $media = $collectUploadedAndUrlImages();
        if (!empty($media['error'])) {
            echo json_encode(['success' => false, 'message' => $media['error']]);
            exit;
        }
        if (!empty($media['paths'])) {
            $insertBranchImages($pdo, $id, $media['paths']);
        }

        $upd = $pdo->prepare("
            UPDATE rlabz_branches
            SET title = ?, tagline = ?, description = ?, highlights = ?, display_order = ?, is_active = ?
            WHERE id = ?
        ");
        $upd->execute([$title, $tagline, $description, $highlights, $displayOrder, $isActive, $id]);

        $primary = $syncPrimaryBranchImage($pdo, $id);

        echo json_encode([
            'success' => true,
            'message' => $title . ' saved successfully.',
            'image_path' => $primary
        ]);
        exit;
    }

    if ($action === 'remove_branch_image') {
        $imageId = (int)($_POST['image_id'] ?? 0);
        $branchId = (int)($_POST['id'] ?? 0);

        if ($imageId > 0) {
            $stmt = $pdo->prepare("SELECT id, branch_id, image_path FROM rlabz_branch_images WHERE id = ?");
            $stmt->execute([$imageId]);
            $imgRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$imgRow) {
                echo json_encode(['success' => false, 'message' => 'Image record not found.']);
                exit;
            }
            $deleteOwnedBranchUpload($imgRow['image_path'] ?? '');
            $pdo->prepare("DELETE FROM rlabz_branch_images WHERE id = ?")->execute([$imageId]);
            $syncPrimaryBranchImage($pdo, (int)$imgRow['branch_id']);
            echo json_encode(['success' => true, 'message' => 'Image removed from branch.']);
            exit;
        }

        if ($branchId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid image or branch ID.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT image_path FROM rlabz_branch_images WHERE branch_id = ?");
        $stmt->execute([$branchId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $p) {
            $deleteOwnedBranchUpload($p);
        }
        $pdo->prepare("DELETE FROM rlabz_branch_images WHERE branch_id = ?")->execute([$branchId]);

        $bStmt = $pdo->prepare("SELECT image_path FROM rlabz_branches WHERE id = ?");
        $bStmt->execute([$branchId]);
        $legacyPath = $bStmt->fetchColumn();
        if ($legacyPath) {
            $deleteOwnedBranchUpload($legacyPath);
        }
        $pdo->prepare("UPDATE rlabz_branches SET image_path = '' WHERE id = ?")->execute([$branchId]);

        echo json_encode(['success' => true, 'message' => 'Branch images removed successfully.']);
        exit;
    }

    if ($action === 'toggle_branch') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid branch ID.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id, title, is_active FROM rlabz_branches WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Branch not found.']);
            exit;
        }
        $next = ((int)$row['is_active'] === 1) ? 0 : 1;
        $upd = $pdo->prepare("UPDATE rlabz_branches SET is_active = ? WHERE id = ?");
        $upd->execute([$next, $id]);

        echo json_encode([
            'success' => true,
            'is_active' => $next,
            'message' => $row['title'] . ($next ? ' enabled on homepage.' : ' hidden from homepage.')
        ]);
        exit;
    }

    if ($action === 'add_branch') {
        $title        = trim((string)($_POST['title'] ?? ''));
        $tagline      = trim((string)($_POST['tagline'] ?? ''));
        $description  = trim((string)($_POST['description'] ?? ''));
        $highlights   = trim((string)($_POST['highlights'] ?? ''));
        $displayOrder = is_numeric($_POST['display_order'] ?? null) ? (int)$_POST['display_order'] : 4;
        $isActive     = (isset($_POST['is_active']) && ($_POST['is_active'] === '1' || $_POST['is_active'] === 'true' || $_POST['is_active'] === 'on')) ? 1 : 0;

        if ($title === '' || $description === '') {
            echo json_encode(['success' => false, 'message' => 'Phase/branch title and description are required.']);
            exit;
        }

        $baseSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
        if ($baseSlug === '') $baseSlug = 'phase';
        $branchKey = substr($baseSlug, 0, 32);

        $check = $pdo->prepare("SELECT COUNT(*) FROM rlabz_branches WHERE branch_key = ?");
        $check->execute([$branchKey]);
        if ((int)$check->fetchColumn() > 0) {
            $branchKey = substr($baseSlug, 0, 24) . '-' . substr(uniqid(), -5);
        }

        $media = $collectUploadedAndUrlImages();
        if (!empty($media['error'])) {
            echo json_encode(['success' => false, 'message' => $media['error']]);
            exit;
        }
        $paths = $media['paths'] ?? [];
        $primary = !empty($paths) ? $paths[0] : '';

        $ins = $pdo->prepare("
            INSERT INTO rlabz_branches (branch_key, title, tagline, description, highlights, image_path, display_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([$branchKey, $title, $tagline, $description, $highlights, $primary, $displayOrder, $isActive]);
        $newId = (int)$pdo->lastInsertId();

        if (!empty($paths)) {
            $insertBranchImages($pdo, $newId, $paths);
        }

        echo json_encode([
            'success' => true,
            'id' => $newId,
            'message' => $title . ' added successfully.'
        ]);
        exit;
    }

    if ($action === 'delete_branch') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid branch ID.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id, branch_key, title, image_path FROM rlabz_branches WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Branch/phase not found.']);
            exit;
        }
        if (in_array($row['branch_key'], ['development', 'design', 'training'], true)) {
            echo json_encode(['success' => false, 'message' => 'Core branches (Development, Design, Training) cannot be deleted—toggle "Active on Homepage" OFF instead.']);
            exit;
        }

        $imgStmt = $pdo->prepare("SELECT image_path FROM rlabz_branch_images WHERE branch_id = ?");
        $imgStmt->execute([$id]);
        foreach ($imgStmt->fetchAll(PDO::FETCH_COLUMN) as $p) {
            $deleteOwnedBranchUpload($p);
        }
        $deleteOwnedBranchUpload($row['image_path'] ?? '');

        $del = $pdo->prepare("DELETE FROM rlabz_branches WHERE id = ?");
        $del->execute([$id]);

        echo json_encode(['success' => true, 'message' => $row['title'] . ' deleted successfully.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
