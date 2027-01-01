<?php
/**
 * RLabZ Contact Form Submission Endpoint (SMTP)
 * - GET  ?action=token -> Issues session CSRF token for the public contact form
 * - POST               -> Validates CSRF, honeypot, rate limits, duplicate guard,
 *                         sanitizes inputs, sends formatted SMTP email to rlabzresearch@rajagiri.edu
 */

date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json; charset=UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/smtp_mailer.php';

if (empty($_SESSION['contact_csrf_token'])) {
    $_SESSION['contact_csrf_token'] = bin2hex(random_bytes(32));
}

$action = $_REQUEST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'token') {
    $_SESSION['contact_form_loaded_at'] = time();
    echo json_encode([
        'success' => true,
        'csrf_token' => $_SESSION['contact_csrf_token']
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
    exit;
}

// Parse standard POST or JSON payload
$input = $_POST;
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (empty($input) && stripos($contentType, 'application/json') !== false) {
    $rawJson = file_get_contents('php://input');
    $decoded = json_decode((string)$rawJson, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

// 1. CSRF verification
$submittedToken = (string)($input['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['contact_csrf_token'] ?? '');
if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Your session security token expired. Please refresh the page and try again.'
    ]);
    exit;
}

// 2. Honeypot spam protection
$honeypot = trim((string)($input['hp_url'] ?? ''));
if ($honeypot !== '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to process this submission.'
    ]);
    exit;
}

// 3. Header injection & input validation
$rawFirst   = (string)($input['firstName'] ?? $input['first_name'] ?? '');
$rawLast    = (string)($input['lastName'] ?? $input['last_name'] ?? '');
$rawEmail   = (string)($input['email'] ?? '');
$rawPhone   = (string)($input['phone'] ?? '');
$rawSubject = (string)($input['subject'] ?? '');
$rawMessage = (string)($input['message'] ?? '');

$hasNewlineControl = function ($val) {
    return (bool)preg_match('/[\r\n\0]|%0a|%0d|%00/i', (string)$val);
};

$firstName = rlabz_sanitize_header_value($rawFirst);
$lastName  = rlabz_sanitize_header_value($rawLast);
$email     = trim($rawEmail);
$phone     = rlabz_sanitize_header_value($rawPhone);
$subject   = rlabz_sanitize_header_value($rawSubject);
$message   = trim(str_replace("\0", '', str_replace(["\r\n", "\r"], "\n", $rawMessage)));

$errors = [];

$strLen = function ($str) {
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
};

if ($firstName === '' || $strLen($firstName) > 80 || $hasNewlineControl($rawFirst)) {
    $errors['firstName'] = 'Please enter a valid first name (max 80 characters).';
}
if ($lastName === '' || $strLen($lastName) > 80 || $hasNewlineControl($rawLast)) {
    $errors['lastName'] = 'Please enter a valid last name (max 80 characters).';
}
if ($email === '' || $hasNewlineControl($rawEmail) || $strLen($email) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if ($phone !== '' && ($hasNewlineControl($rawPhone) || !preg_match('/^[+\d\s\-().]{6,25}$/', $phone))) {
    $errors['phone'] = 'Please enter a valid phone number or leave it blank.';
}
if ($subject === '' || $strLen($subject) < 3 || $strLen($subject) > 150 || $hasNewlineControl($rawSubject)) {
    $errors['subject'] = 'Please enter a subject (3 to 150 characters).';
}
if ($message === '' || $strLen($message) < 5 || $strLen($message) > 4000) {
    $errors['message'] = 'Please enter a message (5 to 4000 characters).';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please review the highlighted fields and try again.',
        'errors' => $errors
    ]);
    exit;
}

// 4. Rate Limiting (per IP) & Duplicate Guard
$rlBaseDir = !empty($GLOBALS['RLABZ_CONTACT_RL_DIR'])
    ? rtrim((string)$GLOBALS['RLABZ_CONTACT_RL_DIR'], '/\\')
    : (rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'rlabz_contact_rl');

if (!is_dir($rlBaseDir)) {
    @mkdir($rlBaseDir, 0750, true);
}

$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ipHash = hash('sha256', (string)$clientIp);
$rlFile = $rlBaseDir . DIRECTORY_SEPARATOR . $ipHash . '.json';
$now = time();
$windowSeconds = 900; // 15 minutes
$maxAttempts = 5;
$dupWindowSeconds = 180; // 3 minutes

$payloadHash = hash('sha256', strtolower($email) . '|' . strtolower($subject) . '|' . $message);

// Session-level duplicate check
if (!empty($_SESSION['last_contact_hash']) && hash_equals($_SESSION['last_contact_hash'], $payloadHash)) {
    $elapsed = $now - (int)($_SESSION['last_contact_ts'] ?? 0);
    if ($elapsed >= 0 && $elapsed < $dupWindowSeconds) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'This enquiry was already sent a moment ago. Please wait a few minutes before sending the same message again.'
        ]);
        exit;
    }
}

$rlData = ['attempts' => [], 'recent_hashes' => []];
$fp = @fopen($rlFile, 'c+');
if ($fp) {
    flock($fp, LOCK_EX);
    $rawRl = stream_get_contents($fp);
    if ($rawRl !== false && $rawRl !== '') {
        $decodedRl = json_decode($rawRl, true);
        if (is_array($decodedRl)) {
            $rlData['attempts'] = is_array($decodedRl['attempts'] ?? null) ? $decodedRl['attempts'] : [];
            $rlData['recent_hashes'] = is_array($decodedRl['recent_hashes'] ?? null) ? $decodedRl['recent_hashes'] : [];
        }
    }

    // Prune expired records
    $rlData['attempts'] = array_values(array_filter($rlData['attempts'], function ($ts) use ($now, $windowSeconds) {
        return is_numeric($ts) && ($now - (int)$ts) < $windowSeconds;
    }));
    foreach ($rlData['recent_hashes'] as $h => $ts) {
        if (!is_numeric($ts) || ($now - (int)$ts) >= $dupWindowSeconds) {
            unset($rlData['recent_hashes'][$h]);
        }
    }

    if (count($rlData['attempts']) >= $maxAttempts) {
        flock($fp, LOCK_UN);
        fclose($fp);
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Too many contact requests from your network. Please wait a few minutes before trying again.'
        ]);
        exit;
    }

    if (isset($rlData['recent_hashes'][$payloadHash])) {
        flock($fp, LOCK_UN);
        fclose($fp);
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'This enquiry was already sent recently. Please avoid duplicate submissions.'
        ]);
        exit;
    }

    // Record attempt timestamp before attempting SMTP to limit abuse
    $rlData['attempts'][] = $now;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($rlData));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

// 5. Load SMTP config (never hardcode secrets or pass them to client)
$mailConfig = !empty($GLOBALS['RLABZ_TEST_MAIL_CONFIG']) && is_array($GLOBALS['RLABZ_TEST_MAIL_CONFIG'])
    ? $GLOBALS['RLABZ_TEST_MAIL_CONFIG']
    : rlabz_load_mail_config();

$recipient = 'rlabzresearch@rajagiri.edu';
if (!empty($mailConfig['recipient']) && filter_var($mailConfig['recipient'], FILTER_VALIDATE_EMAIL)) {
    $recipient = $mailConfig['recipient'];
}

$fullName = trim($firstName . ' ' . $lastName);
$submittedAt = date('Y-m-d h:i:s A T');

$textLines = [
    'New Website Enquiry - RLabZ Contact Form',
    str_repeat('=', 44),
    'Sender Name : ' . $fullName,
    'Sender Email: ' . $email,
];
if ($phone !== '') {
    $textLines[] = 'Phone Number: ' . $phone;
}
$textLines[] = 'Subject     : ' . $subject;
$textLines[] = 'Submitted At: ' . $submittedAt;
$textLines[] = str_repeat('-', 44);
$textLines[] = 'Message:';
$textLines[] = $message;
$textBody = implode("\n", $textLines);

$esc = function ($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
};

$phoneHtmlRow = $phone !== ''
    ? '<tr><td style="padding:8px 12px;color:#475569;font-weight:600;border-bottom:1px solid #e2e8f0;width:140px;">Phone</td><td style="padding:8px 12px;color:#0f172a;border-bottom:1px solid #e2e8f0;">' . $esc($phone) . '</td></tr>'
    : '';

$htmlBody = '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
    . '<div style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">'
    . '<div style="background:#002C49;color:#ffffff;padding:20px 24px;">'
    . '<h2 style="margin:0;font-size:18px;">New RLabZ Website Enquiry</h2>'
    . '<p style="margin:6px 0 0;font-size:13px;color:#bae6fd;">Submitted on ' . $esc($submittedAt) . '</p>'
    . '</div>'
    . '<div style="padding:24px;">'
    . '<table style="width:100%;border-collapse:collapse;font-size:14px;margin-bottom:20px;">'
    . '<tr><td style="padding:8px 12px;color:#475569;font-weight:600;border-bottom:1px solid #e2e8f0;width:140px;">Full Name</td><td style="padding:8px 12px;color:#0f172a;border-bottom:1px solid #e2e8f0;">' . $esc($fullName) . '</td></tr>'
    . '<tr><td style="padding:8px 12px;color:#475569;font-weight:600;border-bottom:1px solid #e2e8f0;">Email</td><td style="padding:8px 12px;color:#0b5394;border-bottom:1px solid #e2e8f0;"><a href="mailto:' . $esc($email) . '" style="color:#0b5394;text-decoration:none;">' . $esc($email) . '</a></td></tr>'
    . $phoneHtmlRow
    . '<tr><td style="padding:8px 12px;color:#475569;font-weight:600;border-bottom:1px solid #e2e8f0;">Subject</td><td style="padding:8px 12px;color:#0f172a;font-weight:600;border-bottom:1px solid #e2e8f0;">' . $esc($subject) . '</td></tr>'
    . '<tr><td style="padding:8px 12px;color:#475569;font-weight:600;border-bottom:1px solid #e2e8f0;">Date &amp; Time</td><td style="padding:8px 12px;color:#0f172a;border-bottom:1px solid #e2e8f0;">' . $esc($submittedAt) . '</td></tr>'
    . '</table>'
    . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">'
    . '<div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#475569;margin-bottom:8px;">Message</div>'
    . '<div style="font-size:14px;line-height:1.65;color:#1e293b;">' . nl2br($esc($message)) . '</div>'
    . '</div>'
    . '</div>'
    . '<div style="padding:14px 24px;background:#f1f5f9;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">'
    . 'Replying directly to this email will reply to ' . $esc($fullName) . ' (' . $esc($email) . ').'
    . '</div></div></body></html>';

$sendResult = rlabz_smtp_send($mailConfig, [
    'to_email' => $recipient,
    'reply_to_email' => $email,
    'reply_to_name' => $fullName,
    'subject' => '[RLabZ Contact] ' . $subject,
    'text_body' => $textBody,
    'html_body' => $htmlBody
]);

if (empty($sendResult['success'])) {
    error_log('RLabZ Contact Mail Error: ' . ($sendResult['error'] ?? 'Unknown SMTP error'));
    http_response_code(502);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to send your message right now because the mail server could not deliver it. Please try again shortly or email rlabzresearch@rajagiri.edu directly.'
    ]);
    exit;
}

// Mark duplicate hash only after confirmed successful delivery so transient failures can be retried
$_SESSION['last_contact_hash'] = $payloadHash;
$_SESSION['last_contact_ts'] = $now;

$fpSuccess = @fopen($rlFile, 'c+');
if ($fpSuccess) {
    flock($fpSuccess, LOCK_EX);
    $rawRl = stream_get_contents($fpSuccess);
    $dataRl = ($rawRl !== false && $rawRl !== '') ? json_decode($rawRl, true) : [];
    if (!is_array($dataRl)) $dataRl = [];
    if (!is_array($dataRl['recent_hashes'] ?? null)) $dataRl['recent_hashes'] = [];
    $dataRl['recent_hashes'][$payloadHash] = $now;
    ftruncate($fpSuccess, 0);
    rewind($fpSuccess);
    fwrite($fpSuccess, json_encode($dataRl));
    fflush($fpSuccess);
    flock($fpSuccess, LOCK_UN);
    fclose($fpSuccess);
}

// Rotate CSRF token and return new token for any subsequent enquiry
$_SESSION['contact_csrf_token'] = bin2hex(random_bytes(32));

echo json_encode([
    'success' => true,
    'message' => 'Thank you! Your message has been sent to our team at rlabzresearch@rajagiri.edu.',
    'csrf_token' => $_SESSION['contact_csrf_token']
]);
