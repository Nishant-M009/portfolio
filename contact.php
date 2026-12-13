<?php
// Contact form handler. SET THESE before going live.
const RECIPIENT = 'CHANGE_ME@YOURDOMAIN.com';  // where messages are delivered
const SENDER    = 'noreply@YOURDOMAIN.com';    // must be a mailbox on your Hostinger domain
const COOLDOWN_SECONDS = 60;

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, int $code, bool $json): never {
    http_response_code($code);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message]);
    } else {
        header('Location: /?' . ($ok ? 'sent=1' : 'error=1') . '#contact');
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') respond(false, 'Method not allowed.', 405, $wantsJson);

// Same-site check
$origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
if ($origin && $origin !== ($_SERVER['HTTP_HOST'] ?? '')) respond(false, 'Request rejected.', 403, $wantsJson);

// Honeypot: pretend success so bots learn nothing
if (!empty($_POST['website'])) respond(true, 'Message sent.', 200, $wantsJson);

if (str_starts_with(RECIPIENT, 'CHANGE_ME')) respond(false, 'The contact form is not configured yet.', 503, $wantsJson);

// Simple per-IP rate limit
$stamp = sys_get_temp_dir() . '/cf_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'x');
if (is_file($stamp) && time() - filemtime($stamp) < COOLDOWN_SECONDS) {
    respond(false, 'Please wait a minute before sending another message.', 429, $wantsJson);
}

$clean = fn(string $k, int $max): string => mb_substr(trim(preg_replace('/[\r\n]+/', ' ', (string)($_POST[$k] ?? ''))), 0, $max);
$name = $clean('name', 80);
$email = $clean('email', 120);
$subject = $clean('subject', 120);
$message = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 2000);

if ($name === '' || $subject === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please fill in all fields with a valid email address.', 422, $wantsJson);
}

$headers = [
    'From' => 'Portfolio <' . SENDER . '>',
    'Reply-To' => $email,
    'Content-Type' => 'text/plain; charset=UTF-8',
];
$body = "Name: $name\nEmail: $email\n\n$message\n";
$sent = mail(RECIPIENT, '=?UTF-8?B?' . base64_encode("Portfolio: $subject") . '?=', $body, $headers);

if (!$sent) respond(false, 'Sorry, the message could not be sent. Please try again later.', 500, $wantsJson);
touch($stamp);
respond(true, "Message sent successfully! I'll get back to you soon.", 200, $wantsJson);
