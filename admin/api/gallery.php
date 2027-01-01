<?php
/**
 * Consolidated API for RLabZ Website Vertical Scrolling Gallery
 * - GET  ?action=public_list        -> Public visible gallery items (no auth required)
 * - GET  ?action=admin_list         -> All gallery items for Admin Panel (auth required)
 * - POST action=add                 -> Add image via upload or Image/Drive URL (auth required)
 * - POST action=edit                -> Update image URL/file/title/caption/order/visibility (auth required)
 * - POST action=toggle_visibility   -> Toggle is_visible flag (auth required)
 * - POST action=delete              -> Delete DB record and local upload only (auth required)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/internship_validation.php';

$action = $_REQUEST['action'] ?? 'public_list';

$resolvePublicImageUrl = function ($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') return '';
    if (preg_match('#^https?://#i', $raw)) {
        return normalize_internship_image_url($raw);
    }
    return ltrim($raw, '/');
};

$deleteLocalFileIfOwned = function ($rawPath) {
    $rawPath = trim((string)$rawPath);
    if ($rawPath === '' || preg_match('#^https?://#i', $rawPath)) {
        return; // Never delete externally hosted links
    }
    $norm = ltrim(str_replace('\\', '/', $rawPath), '/');
    if (strpos($norm, 'uploads/gallery/') !== 0) {
        return;
    }
    $baseDir = realpath(__DIR__ . '/../../uploads/gallery');
    $fullPath = realpath(__DIR__ . '/../../' . $norm);
    if ($baseDir && $fullPath && strpos($fullPath, $baseDir) === 0 && is_file($fullPath)) {
        @unlink($fullPath);
    }
};

$handleImageInput = function ($fileKey, $urlVal) {
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $hasUpload = isset($_FILES[$fileKey]) && ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($hasUpload) {
        $err = $_FILES[$fileKey]['error'] ?? UPLOAD_ERR_OK;
        if ($err !== UPLOAD_ERR_OK) {
            return ['error' => 'File upload failed (error code ' . (int)$err . ').'];
        }
        $ext = strtolower(pathinfo((string)($_FILES[$fileKey]['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            return ['error' => 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.'];
        }
        if (($_FILES[$fileKey]['size'] ?? 0) > 8 * 1024 * 1024) {
            return ['error' => 'Uploaded image exceeds the 8MB limit.'];
        }
        $uploadDir = __DIR__ . '/../../uploads/gallery/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = 'wg_' . uniqid() . '.' . $ext;
        if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $filename)) {
            return ['error' => 'Could not save uploaded gallery image.'];
        }
        return ['path' => 'uploads/gallery/' . $filename, 'is_upload' => true];
    }

    $urlVal = trim((string)$urlVal);
    if ($urlVal !== '') {
        if (!is_valid_http_url($urlVal)) {
            return ['error' => 'Please enter a valid image URL starting with http:// or https://.'];
        }
        return ['path' => normalize_internship_image_url($urlVal), 'is_upload' => false];
    }

    return ['path' => '', 'is_upload' => false];
};

// Public read endpoint
if ($action === 'public_list') {
    if (!$pdo) {
        echo json_encode(['success' => true, 'count' => 0, 'images' => []]);
        exit;
    }
    try {
        $stmt = $pdo->query("
            SELECT id, title, caption, image_path, display_order, created_at
            FROM website_gallery
            WHERE is_visible = 1 AND image_path != ''
            ORDER BY display_order ASC, id DESC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $images = array_map(function ($r) use ($resolvePublicImageUrl) {
            return [
                'id' => (int)$r['id'],
                'title' => $r['title'] ?? '',
                'caption' => $r['caption'] ?? '',
                'image_url' => $resolvePublicImageUrl($r['image_path']),
                'display_order' => (int)$r['display_order'],
                'created_at' => $r['created_at'] ?? ''
            ];
        }, $rows);

        echo json_encode([
            'success' => true,
            'count' => count($images),
            'images' => $images
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'count' => 0, 'images' => []]);
    }
    exit;
}

// All remaining actions require admin authentication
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
    if ($action === 'admin_list') {
        $stmt = $pdo->query("SELECT * FROM website_gallery ORDER BY display_order ASC, id DESC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $items = array_map(function ($r) use ($resolvePublicImageUrl) {
            $raw = $r['image_path'] ?? '';
            $isExternal = (bool)preg_match('#^https?://#i', $raw);
            return [
                'id' => (int)$r['id'],
                'title' => $r['title'] ?? '',
                'caption' => $r['caption'] ?? '',
                'raw_path' => $raw,
                'preview_url' => $isExternal ? $resolvePublicImageUrl($raw) : '../../' . ltrim($raw, '/'),
                'is_external' => $isExternal,
                'is_visible' => (int)$r['is_visible'],
                'display_order' => (int)$r['display_order'],
                'created_at' => $r['created_at'] ?? ''
            ];
        }, $rows);

        echo json_encode(['success' => true, 'count' => count($items), 'images' => $items]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        exit;
    }

    if ($action === 'add') {
        $title        = trim((string)($_POST['title'] ?? ''));
        $caption      = trim((string)($_POST['caption'] ?? ''));
        $displayOrder = is_numeric($_POST['display_order'] ?? null) ? (int)$_POST['display_order'] : 0;
        $isVisible    = (isset($_POST['is_visible']) && ($_POST['is_visible'] === '1' || $_POST['is_visible'] === 'true' || $_POST['is_visible'] === 'on')) ? 1 : 0;

        $media = $handleImageInput('gallery_image', $_POST['image_url'] ?? '');
        if (!empty($media['error'])) {
            echo json_encode(['success' => false, 'message' => $media['error']]);
            exit;
        }
        if (empty($media['path'])) {
            echo json_encode(['success' => false, 'message' => 'Please provide an image URL or upload an image file.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO website_gallery (title, caption, image_path, is_visible, display_order)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $caption, $media['path'], $isVisible, $displayOrder]);

        echo json_encode([
            'success' => true,
            'id' => (int)$pdo->lastInsertId(),
            'message' => 'Gallery image added successfully.'
        ]);
        exit;
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid image ID.']);
            exit;
        }

        $existingStmt = $pdo->prepare("SELECT * FROM website_gallery WHERE id = ?");
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(['success' => false, 'message' => 'Gallery image not found.']);
            exit;
        }

        $title        = trim((string)($_POST['title'] ?? ''));
        $caption      = trim((string)($_POST['caption'] ?? ''));
        $displayOrder = is_numeric($_POST['display_order'] ?? null) ? (int)$_POST['display_order'] : (int)$existing['display_order'];
        $isVisible    = (isset($_POST['is_visible']) && ($_POST['is_visible'] === '1' || $_POST['is_visible'] === 'true' || $_POST['is_visible'] === 'on')) ? 1 : 0;

        $hasUpload = isset($_FILES['gallery_image']) && ($_FILES['gallery_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $newUrlRaw = trim((string)($_POST['image_url'] ?? ''));
        $finalPath = $existing['image_path'];

        if ($hasUpload || $newUrlRaw !== '') {
            $media = $handleImageInput('gallery_image', $newUrlRaw);
            if (!empty($media['error'])) {
                echo json_encode(['success' => false, 'message' => $media['error']]);
                exit;
            }
            if (!empty($media['path']) && $media['path'] !== $existing['image_path']) {
                $deleteLocalFileIfOwned($existing['image_path']);
                $finalPath = $media['path'];
            }
        }

        $upd = $pdo->prepare("
            UPDATE website_gallery
            SET title = ?, caption = ?, image_path = ?, is_visible = ?, display_order = ?
            WHERE id = ?
        ");
        $upd->execute([$title, $caption, $finalPath, $isVisible, $displayOrder, $id]);

        echo json_encode(['success' => true, 'message' => 'Gallery image updated successfully.']);
        exit;
    }

    if ($action === 'toggle_visibility') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid image ID.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT is_visible FROM website_gallery WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Gallery image not found.']);
            exit;
        }
        $next = ((int)$row['is_visible'] === 1) ? 0 : 1;
        $upd = $pdo->prepare("UPDATE website_gallery SET is_visible = ? WHERE id = ?");
        $upd->execute([$next, $id]);

        echo json_encode([
            'success' => true,
            'is_visible' => $next,
            'message' => $next ? 'Image is now visible on the website.' : 'Image hidden from the website.'
        ]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid image ID.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id, image_path FROM website_gallery WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Gallery image not found.']);
            exit;
        }

        // Safely removes local uploaded file only (never deletes externally hosted URLs)
        $deleteLocalFileIfOwned($row['image_path'] ?? '');
        $del = $pdo->prepare("DELETE FROM website_gallery WHERE id = ?");
        $del->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Gallery image removed from website gallery.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
