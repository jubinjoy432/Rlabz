<?php
/**
 * Public Internship API
 * Provides endpoints for:
 *  - Live announcement count (action=count) -> Current published & public opportunities only
 *  - Listing (action=list) -> Returns both Current Opportunities & Past Opportunities
 *  - Single opportunity details (action=detail&id=...) -> Strips contact/application fields for past internships
 */

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
}

require_once __DIR__ . '/db.php';

if (!function_exists('normalize_asset_url')) {
    function normalize_asset_url($path) {
        if (empty($path)) return '';
        $path = trim($path);
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }
        $clean = ltrim($path, '/');
        return '../' . $clean;
    }
}

if (!function_exists('is_pdf_asset')) {
    function is_pdf_asset($path) {
        if (empty($path)) return false;
        $cleanPath = parse_url(trim($path), PHP_URL_PATH) ?: $path;
        return strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION)) === 'pdf';
    }
}

if (!function_exists('format_internship_period')) {
    function format_internship_period($startDate, $deadline, $duration) {
        $startFmt = !empty($startDate) ? date('M d, Y', strtotime($startDate)) : '';
        $endFmt = !empty($deadline) ? date('M d, Y', strtotime($deadline)) : '';
        if ($startFmt && $endFmt) {
            return $startFmt . ' – ' . $endFmt;
        }
        if ($startFmt) {
            return 'Started ' . $startFmt;
        }
        if ($endFmt) {
            return 'Ended ' . $endFmt;
        }
        return $duration ?: '';
    }
}

$action = $_GET['action'] ?? 'list';

try {
    if (!$pdo) {
        throw new Exception("Database connection not available.");
    }

    // Automatically promote any scheduled internships whose scheduled_at has arrived
    if (function_exists('syncScheduledInternships')) {
        syncScheduledInternships($pdo);
    }

    if ($action === 'count') {
        // Count ONLY Current Opportunities (Published, public, non-deleted, deadline >= today)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM internship_opportunities 
            WHERE status = 'Published' 
              AND is_public = 1
              AND deleted_at IS NULL 
              AND application_deadline >= CURDATE()
        ");
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();

        $label = "";
        if ($count === 1) {
            $label = "Internship Opportunities";
        } elseif ($count > 1) {
            $label = "Internship Opportunities (" . $count . ")";
        }

        echo json_encode([
            'success' => true,
            'count' => $count,
            'label' => $label,
            'has_opportunities' => ($count > 0)
        ]);
        exit;
    }

    if ($action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid internship ID.']);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT * 
            FROM internship_opportunities 
            WHERE id = ? 
              AND is_public = 1
              AND deleted_at IS NULL 
              AND status IN ('Published', 'Closed')
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $internship = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$internship) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Internship opportunity not found or no longer available.']);
            exit;
        }

        $today = date('Y-m-d');
        $isExpired = (!empty($internship['application_deadline']) && $internship['application_deadline'] < $today);
        $isPast = ($internship['status'] === 'Closed' || ($internship['status'] === 'Published' && $isExpired));

        if ($isPast && (int)($internship['show_in_past'] ?? 1) !== 1) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Internship opportunity not found or no longer available.']);
            exit;
        }

        $deadlineTs = strtotime($internship['application_deadline']);
        $daysLeft = ceil(($deadlineTs - time()) / 86400);

        $posterRaw = $internship['poster_path'] ?? '';
        $posterNorm = !empty($posterRaw) ? normalize_asset_url($posterRaw) : '';

        // Fetch gallery photos
        $gallery = [];
        try {
            $galStmt = $pdo->prepare("
                SELECT id, image_path, caption, photo_category 
                FROM internship_gallery 
                WHERE internship_id = ? 
                ORDER BY sort_order ASC, id ASC
            ");
            $galStmt->execute([$id]);
            foreach ($galStmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
                if (empty($g['image_path'])) continue;
                $gallery[] = [
                    'id' => (int)$g['id'],
                    'image_path' => normalize_asset_url($g['image_path']),
                    'caption' => $g['caption'] ?? '',
                    'photo_category' => $g['photo_category'] ?? ''
                ];
            }
        } catch (Exception $e) {}

        $projectDetails = [
            'title' => trim($internship['project_title'] ?? ''),
            'description' => trim($internship['project_description'] ?? ''),
            'technologies' => trim($internship['project_technologies'] ?? ''),
            'outcomes' => trim($internship['project_outcomes'] ?? ''),
            'url' => trim($internship['project_url'] ?? '')
        ];
        $hasProject = !empty($projectDetails['title'])
            || !empty($projectDetails['description'])
            || !empty($projectDetails['technologies'])
            || !empty($projectDetails['outcomes'])
            || !empty($projectDetails['url']);

        $data = [
            'id' => (int)$internship['id'],
            'is_past' => $isPast,
            'archive_status' => $isPast ? 'Closed' : 'Active',
            'company_name' => $internship['company_name'],
            'company_logo' => !empty($internship['company_logo']) ? normalize_asset_url($internship['company_logo']) : '',
            'company_website' => $internship['company_website'] ?? '',
            'company_location' => $internship['company_location'] ?? '',
            'internship_title' => $internship['internship_title'],
            'category' => $internship['category'],
            'short_description' => $internship['short_description'],
            'description' => $internship['description'],
            'responsibilities' => $internship['responsibilities'] ?? '',
            'requirements' => $internship['requirements'] ?? '',
            'eligibility' => $internship['eligibility'] ?? '',
            'duration' => $internship['duration'],
            'work_mode' => $internship['work_mode'],
            'location' => $internship['location'] ?? '',
            'stipend_type' => $internship['stipend_type'],
            'stipend_amount' => $internship['stipend_amount'] ?? '',
            'openings' => $internship['openings'] ? (int)$internship['openings'] : null,
            'start_date' => $internship['start_date'] ? date('M d, Y', strtotime($internship['start_date'])) : '',
            'application_deadline' => date('M d, Y', $deadlineTs),
            'raw_deadline' => $internship['application_deadline'],
            'internship_period' => format_internship_period($internship['start_date'] ?? '', $internship['application_deadline'] ?? '', $internship['duration'] ?? ''),
            'days_left' => $isPast ? -1 : max(0, (int)$daysLeft),
            // Strictly omit contact & application fields for closed/expired (past) internships
            'application_email' => $isPast ? '' : ($internship['application_email'] ?? ''),
            'application_url' => $isPast ? '' : ($internship['application_url'] ?? ''),
            'application_instructions' => $isPast ? '' : ($internship['application_instructions'] ?? ''),
            'contact_person' => $isPast ? '' : ($internship['contact_person'] ?? ''),
            'contact_phone' => $isPast ? '' : ($internship['contact_phone'] ?? ''),
            'poster_path' => $posterNorm,
            'poster_is_pdf' => is_pdf_asset($posterRaw),
            'has_project' => $hasProject,
            'project' => $hasProject ? $projectDetails : null,
            'gallery' => $gallery,
            'published_at' => $internship['published_at'] ? date('M d, Y', strtotime($internship['published_at'])) : ''
        ];

        echo json_encode([
            'success' => true,
            'internship' => $data,
            'data' => $data
        ]);
        exit;
    }

    // Default action: list (returns Current Opportunities and Past Opportunities)
    $search = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $workMode = trim($_GET['work_mode'] ?? '');
    $stipendType = trim($_GET['stipend_type'] ?? '');

    $baseWhere = "
        deleted_at IS NULL
        AND is_public = 1
    ";
    $params = [];

    if (!empty($search)) {
        $baseWhere .= " AND (internship_title LIKE ? OR company_name LIKE ? OR category LIKE ? OR short_description LIKE ? OR requirements LIKE ?)";
        $term = "%{$search}%";
        array_push($params, $term, $term, $term, $term, $term);
    }

    if (!empty($category)) {
        $baseWhere .= " AND category = ?";
        $params[] = $category;
    }

    if (!empty($workMode)) {
        $baseWhere .= " AND work_mode = ?";
        $params[] = $workMode;
    }

    if (!empty($stipendType)) {
        $baseWhere .= " AND stipend_type = ?";
        $params[] = $stipendType;
    }

    $selectCols = "
        id, company_name, company_logo, company_website, company_location,
        internship_title, category, short_description, duration, work_mode,
        location, stipend_type, stipend_amount, openings, start_date,
        application_deadline, poster_path, status, is_public, show_in_past,
        published_at, created_at
    ";

    // A. Current Opportunities
    $currStmt = $pdo->prepare("
        SELECT $selectCols
        FROM internship_opportunities
        WHERE $baseWhere
          AND status = 'Published'
          AND application_deadline >= CURDATE()
        ORDER BY application_deadline ASC, id DESC
    ");
    $currStmt->execute($params);
    $currRows = $currStmt->fetchAll(PDO::FETCH_ASSOC);

    // B. Past Opportunities (Closed or Expired with show_in_past = 1)
    $pastStmt = $pdo->prepare("
        SELECT $selectCols
        FROM internship_opportunities
        WHERE $baseWhere
          AND show_in_past = 1
          AND (status = 'Closed' OR (status = 'Published' AND application_deadline < CURDATE()))
        ORDER BY application_deadline DESC, id DESC
    ");
    $pastStmt->execute($params);
    $pastRows = $pastStmt->fetchAll(PDO::FETCH_ASSOC);

    $formatRow = function($r, $isPast) {
        $deadlineTs = strtotime($r['application_deadline']);
        $daysLeft = ceil(($deadlineTs - time()) / 86400);
        return [
            'id' => (int)$r['id'],
            'is_past' => $isPast,
            'archive_status' => $isPast ? 'Closed' : 'Active',
            'company_name' => $r['company_name'],
            'company_logo' => !empty($r['company_logo']) ? normalize_asset_url($r['company_logo']) : '',
            'company_website' => $r['company_website'] ?? '',
            'company_location' => $r['company_location'] ?? '',
            'internship_title' => $r['internship_title'],
            'category' => $r['category'],
            'short_description' => $r['short_description'],
            'duration' => $r['duration'],
            'work_mode' => $r['work_mode'],
            'location' => $r['location'] ?? '',
            'stipend_type' => $isPast ? '' : ($r['stipend_type'] ?? ''),
            'stipend_amount' => $isPast ? '' : ($r['stipend_amount'] ?? ''),
            'openings' => $r['openings'] ? (int)$r['openings'] : null,
            'start_date' => $r['start_date'] ? date('M d, Y', strtotime($r['start_date'])) : '',
            'application_deadline' => date('M d, Y', $deadlineTs),
            'raw_deadline' => $r['application_deadline'],
            'internship_period' => format_internship_period($r['start_date'] ?? '', $r['application_deadline'] ?? '', $r['duration'] ?? ''),
            'days_left' => $isPast ? -1 : max(0, (int)$daysLeft),
            'has_poster' => !empty($r['poster_path']),
            'poster_path' => !empty($r['poster_path']) ? normalize_asset_url($r['poster_path']) : '',
            'poster_is_pdf' => is_pdf_asset($r['poster_path'] ?? '')
        ];
    };

    $currentResults = array_map(fn($r) => $formatRow($r, false), $currRows);
    $pastResults = array_map(fn($r) => $formatRow($r, true), $pastRows);

    // Filter options across all publicly visible (Current + Past) internships
    $visibleCond = "
        deleted_at IS NULL
        AND is_public = 1
        AND (
            (status = 'Published' AND application_deadline >= CURDATE())
            OR (show_in_past = 1 AND (status = 'Closed' OR (status = 'Published' AND application_deadline < CURDATE())))
        )
    ";

    $availableCategories = $pdo->query("SELECT DISTINCT category FROM internship_opportunities WHERE $visibleCond AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
    $availableWorkModes = $pdo->query("SELECT DISTINCT work_mode FROM internship_opportunities WHERE $visibleCond AND work_mode != '' ORDER BY work_mode ASC")->fetchAll(PDO::FETCH_COLUMN);
    $availableStipendTypes = $pdo->query("SELECT DISTINCT stipend_type FROM internship_opportunities WHERE deleted_at IS NULL AND is_public = 1 AND status = 'Published' AND application_deadline >= CURDATE() AND stipend_type != '' ORDER BY stipend_type ASC")->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'success' => true,
        'count' => count($currentResults),
        'current_count' => count($currentResults),
        'past_count' => count($pastResults),
        'categories' => $availableCategories,
        'work_modes' => $availableWorkModes,
        'stipend_types' => $availableStipendTypes,
        'current' => $currentResults,
        'past' => $pastResults,
        'internships' => $currentResults,
        'data' => $currentResults
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
