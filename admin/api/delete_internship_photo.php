<?php
/**
 * Admin API: Delete a Single Internship Gallery Photo (or Logo / Brochure)
 * Requires authenticated admin session.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$photoId = (int)($_POST['photo_id'] ?? 0);
$internshipId = (int)($_POST['internship_id'] ?? 0);

if ($photoId <= 0 || $internshipId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid photo or internship ID.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, image_path FROM internship_gallery WHERE id = ? AND internship_id = ?");
    $stmt->execute([$photoId, $internshipId]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$photo) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Photograph not found.']);
        exit;
    }

    $delStmt = $pdo->prepare("DELETE FROM internship_gallery WHERE id = ? AND internship_id = ?");
    $delStmt->execute([$photoId, $internshipId]);

    $clean = trim(str_replace('\\', '/', $photo['image_path'] ?? ''));
    if (strpos($clean, 'uploads/internships/') === 0) {
        $fullPath = __DIR__ . '/../../' . $clean;
        if (file_exists($fullPath) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Photograph deleted successfully.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
