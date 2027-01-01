<?php
/**
 * RLabZ SMTP Mailer & Protected Environment Config Loader
 * Pure PHP RFC-5321/4954/2047 SMTP client supporting implicit TLS (465) and STARTTLS (587)
 * using PHP OpenSSL streams (compatible with cPanel hosting without external libraries).
 */

/**
 * Loads .env key/value pairs and resolves mail configuration without exposing secrets.
 */
function rlabz_load_mail_config($envFileOverride = null) {
    $envPath = $envFileOverride ?: (__DIR__ . '/../../.env');
    $env = [];

    if (is_string($envPath) && is_file($envPath)) {
        $parsed = @parse_ini_file($envPath, false, INI_SCANNER_RAW);
        if (is_array($parsed)) {
            $env = $parsed;
        }
    }

    $getVal = function ($key, $default = '') use ($env) {
        if (isset($env[$key]) && trim((string)$env[$key]) !== '') {
            return trim((string)$env[$key], " \t\n\r\0\x0B\"'");
        }
        $g = getenv($key);
        if ($g !== false && trim((string)$g) !== '') {
            return trim((string)$g);
        }
        return $default;
    };

    $host = $getVal('SMTP_HOST', '');
    $port = (int)$getVal('SMTP_PORT', '465');
    if ($port <= 0 || $port > 65535) {
        $port = 465;
    }

    $enc = strtolower($getVal('SMTP_ENCRYPTION', $port === 587 ? 'tls' : 'ssl'));
    if (!in_array($enc, ['ssl', 'tls', 'none'], true)) {
        $enc = $port === 587 ? 'tls' : 'ssl';
    }

    $user = $getVal('SMTP_USER', '');
    $pass = $getVal('SMTP_PASS', '');
    $fromEmail = $getVal('SMTP_FROM_EMAIL', $user);
    $fromName = $getVal('SMTP_FROM_NAME', 'RLabZ Website');
    $recipient = $getVal('CONTACT_RECIPIENT', 'rlabzresearch@rajagiri.edu');
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $recipient = 'rlabzresearch@rajagiri.edu';
    }

    return [
        'host' => $host,
        'port' => $port,
        'encryption' => $enc,
        'user' => $user,
        'pass' => $pass,
        'from_email' => $fromEmail,
        'from_name' => $fromName !== '' ? $fromName : 'RLabZ Website',
        'recipient' => $recipient,
        'timeout' => (int)$getVal('SMTP_TIMEOUT', '12')
    ];
}

/**
 * Strips CR/LF/NUL and encoded newline variants to block email header injection.
 */
function rlabz_sanitize_header_value($value) {
    $str = (string)$value;
    $str = str_ireplace(["%0a", "%0d", "%00"], '', $str);
    $str = preg_replace('/[\r\n\0]+/', ' ', $str);
    return trim((string)$str);
}

/**
 * Encodes non-ASCII header display names / subjects safely per RFC 2047.
 */
function rlabz_encode_mime_header($value) {
    $clean = rlabz_sanitize_header_value($value);
    if ($clean === '') return '';
    if (preg_match('/[^\x20-\x7E]/', $clean)) {
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }
    return $clean;
}

/**
 * Formats an email address with an optional display name safely.
 */
function rlabz_format_mailbox($email, $name = '') {
    $safeEmail = rlabz_sanitize_header_value($email);
    $safeName = rlabz_sanitize_header_value(str_replace(['"', '<', '>'], '', $name));
    if ($safeName === '') {
        return '<' . $safeEmail . '>';
    }
    if (preg_match('/[^\x20-\x7E]/', $safeName)) {
        return rlabz_encode_mime_header($safeName) . ' <' . $safeEmail . '>';
    }
    return '"' . $safeName . '" <' . $safeEmail . '>';
}

/**
 * Reads a complete single-line or multi-line SMTP response from the socket.
 */
function rlabz_smtp_read($socket) {
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 1024);
        if ($line === false) break;
        $response .= $line;
        if (preg_match('/^\d{3}(?: |$)/', $line)) {
            break;
        }
    }
    return $response;
}

/**
 * Writes an SMTP command and validates the expected 3-digit response code(s).
 */
function rlabz_smtp_command($socket, $command, array $expectedCodes) {
    if ($command !== null) {
        if (fwrite($socket, $command . "\r\n") === false) {
            return ['ok' => false, 'code' => 0, 'message' => 'Failed writing to SMTP socket.'];
        }
    }
    $reply = rlabz_smtp_read($socket);
    $code = 0;
    if (preg_match('/^(\d{3})/m', trim($reply), $m)) {
        $code = (int)$m[1];
    }
    if (!in_array($code, $expectedCodes, true)) {
        $cleanReply = trim(preg_replace('/\s+/', ' ', $reply));
        return [
            'ok' => false,
            'code' => $code,
            'message' => 'SMTP unexpected response (' . $code . '): ' . ($cleanReply ?: 'empty response')
        ];
    }
    return ['ok' => true, 'code' => $code, 'reply' => $reply];
}

/**
 * Sends a MIME multipart (text/plain + text/html) email over SMTP.
 */
function rlabz_smtp_send(array $config, array $mail) {
    $host = rlabz_sanitize_header_value($config['host'] ?? '');
    $port = (int)($config['port'] ?? 465);
    $enc = strtolower((string)($config['encryption'] ?? 'ssl'));
    $user = (string)($config['user'] ?? '');
    $pass = (string)($config['pass'] ?? '');
    $fromEmail = rlabz_sanitize_header_value($config['from_email'] ?? $user);
    $fromName = rlabz_sanitize_header_value($config['from_name'] ?? 'RLabZ Website');
    $toEmail = rlabz_sanitize_header_value($mail['to_email'] ?? ($config['recipient'] ?? ''));
    $replyToEmail = rlabz_sanitize_header_value($mail['reply_to_email'] ?? '');
    $replyToName = rlabz_sanitize_header_value($mail['reply_to_name'] ?? '');
    $subject = rlabz_sanitize_header_value($mail['subject'] ?? '');
    $textBody = (string)($mail['text_body'] ?? '');
    $htmlBody = (string)($mail['html_body'] ?? '');
    $timeout = max(3, min(30, (int)($config['timeout'] ?? 12)));

    if ($host === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Mail server SMTP settings are not configured cleanly.'];
    }
    if ($user !== '' && $pass === '' && empty($config['allow_empty_auth'])) {
        return ['success' => false, 'error' => 'SMTP password is not configured.'];
    }

    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctxOptions = [
        'ssl' => [
            'verify_peer' => isset($config['verify_peer']) ? (bool)$config['verify_peer'] : true,
            'verify_peer_name' => isset($config['verify_peer_name']) ? (bool)$config['verify_peer_name'] : true,
            'allow_self_signed' => !empty($config['allow_self_signed'])
        ]
    ];
    $context = stream_context_create($ctxOptions);

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        return [
            'success' => false,
            'error' => 'Could not connect to SMTP server (' . $errno . ': ' . ($errstr ?: 'Connection failed') . ').'
        ];
    }

    stream_set_timeout($socket, $timeout);

    try {
        // 1. Greeting
        $step = rlabz_smtp_command($socket, null, [220]);
        if (!$step['ok']) return ['success' => false, 'error' => $step['message']];

        $ehloHost = 'localhost';
        if (!empty($_SERVER['HTTP_HOST'])) {
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', explode(':', $_SERVER['HTTP_HOST'])[0]) ?: 'localhost';
        }

        // 2. EHLO
        $step = rlabz_smtp_command($socket, 'EHLO ' . $ehloHost, [250]);
        if (!$step['ok']) return ['success' => false, 'error' => $step['message']];

        // 3. Upgrade STARTTLS if encryption is tls
        if ($enc === 'tls') {
            $step = rlabz_smtp_command($socket, 'STARTTLS', [220]);
            if (!$step['ok']) return ['success' => false, 'error' => $step['message']];
            $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if ($crypto !== true) {
                return ['success' => false, 'error' => 'Failed to establish TLS encryption with SMTP server.'];
            }
            $step = rlabz_smtp_command($socket, 'EHLO ' . $ehloHost, [250]);
            if (!$step['ok']) return ['success' => false, 'error' => $step['message']];
        }

        // 4. Authentication
        if ($user !== '' && $pass !== '') {
            $auth = rlabz_smtp_command($socket, 'AUTH LOGIN', [334]);
            if ($auth['ok']) {
                $uStep = rlabz_smtp_command($socket, base64_encode($user), [334]);
                if (!$uStep['ok']) return ['success' => false, 'error' => 'SMTP authentication username rejected.'];
                $pStep = rlabz_smtp_command($socket, base64_encode($pass), [235]);
                if (!$pStep['ok']) return ['success' => false, 'error' => 'SMTP authentication credentials rejected.'];
            } else {
                // Fallback to AUTH PLAIN
                $plainToken = base64_encode("\0" . $user . "\0" . $pass);
                $plainStep = rlabz_smtp_command($socket, 'AUTH PLAIN ' . $plainToken, [235]);
                if (!$plainStep['ok']) {
                    return ['success' => false, 'error' => 'SMTP server rejected authentication.'];
                }
            }
        }

        // 5. Envelope
        $step = rlabz_smtp_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
        if (!$step['ok']) return ['success' => false, 'error' => $step['message']];

        $step = rlabz_smtp_command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
        if (!$step['ok']) return ['success' => false, 'error' => $step['message']];

        // 6. DATA
        $step = rlabz_smtp_command($socket, 'DATA', [354]);
        if (!$step['ok']) return ['success' => false, 'error' => $step['message']];

        $boundary = 'rlabz_' . bin2hex(random_bytes(12));
        $domainPart = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $msgId = '<' . bin2hex(random_bytes(10)) . '@' . $domainPart . '>';

        $headers = [
            'Date: ' . date('r'),
            'Message-ID: ' . $msgId,
            'From: ' . rlabz_format_mailbox($fromEmail, $fromName),
            'To: <' . $toEmail . '>',
        ];
        if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . rlabz_format_mailbox($replyToEmail, $replyToName);
        }
        $headers[] = 'Subject: ' . rlabz_encode_mime_header($subject);
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $headers[] = 'X-Mailer: RLabZ-Contact-Mailer';

        $bodyLines = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($textBody), 76, "\r\n"), "\r\n"),
            '',
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n"), "\r\n"),
            '',
            '--' . $boundary . '--',
            ''
        ];

        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $bodyLines);
        // Dot-stuffing per RFC 5321 Section 4.5.2
        $rawMessage = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $rawMessage));
        $rawMessage = str_replace("\n", "\r\n", $rawMessage);

        if (fwrite($socket, $rawMessage . "\r\n.\r\n") === false) {
            return ['success' => false, 'error' => 'Failed transmitting email payload.'];
        }

        $done = rlabz_smtp_command($socket, null, [250]);
        if (!$done['ok']) return ['success' => false, 'error' => $done['message']];

        @fwrite($socket, "QUIT\r\n");
        return ['success' => true];
    } finally {
        @fclose($socket);
    }
}
