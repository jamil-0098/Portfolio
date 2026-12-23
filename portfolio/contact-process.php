<?php
/**
 * Receives the public contact form (POST) and stores it in the `messages` table.
 * Answers JSON when called via fetch() (see assets/js/main.js) and falls back to
 * a normal redirect + flash message when JavaScript is disabled.
 */
require __DIR__ . '/includes/bootstrap.php';

$wantsJson = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
          || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function contact_respond(bool $ok, string $message, array $errors = [], int $status = 200): never
{
    global $wantsJson;

    if ($wantsJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
        exit;
    }

    flash($ok ? 'success' : 'danger', $message);
    if (!$ok) {
        $_SESSION['old'] = [
            'full_name' => post('full_name'),
            'email'     => post('email'),
            'subject'   => post('subject'),
            'message'   => post('message'),
        ];
    }
    redirect(url('index.php') . '#contact');
}

if (!is_post()) {
    redirect(url('index.php') . '#contact');
}

if (!csrf_valid()) {
    contact_respond(false, 'Your session expired. Please refresh the page and try again.', [], 419);
}

// Honeypot: bots fill every field. Pretend success so they don't retry.
if (post('website') !== '') {
    contact_respond(true, setting('form_success_message', 'Thanks! Your message has been sent.'));
}

$data = [
    'full_name' => post('full_name'),
    'email'     => post('email'),
    'subject'   => post('subject'),
    'message'   => post('message'),
];

$errors = [];
if (str_len($data['full_name']) < 2 || str_len($data['full_name']) > 100) {
    $errors['full_name'] = 'Please enter your name (2–100 characters).';
}
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 190) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (str_len($data['subject']) < 3 || str_len($data['subject']) > 150) {
    $errors['subject'] = 'Please enter a subject (3–150 characters).';
}
if (str_len($data['message']) < 10 || str_len($data['message']) > 5000) {
    $errors['message'] = 'Please write a message (10–5000 characters).';
}
if ($errors) {
    contact_respond(false, 'Please fix the highlighted fields and try again.', $errors, 422);
}

// Rate limit: max 3 messages per IP per 10 minutes.
$recent = (int) db_val(
    'SELECT COUNT(*) FROM messages WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)',
    [client_ip()]
);
if ($recent >= 3) {
    contact_respond(false, 'You have sent several messages recently. Please wait a few minutes and try again.', [], 429);
}

db_insert(
    'INSERT INTO messages (full_name, email, subject, message, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)',
    [
        $data['full_name'], $data['email'], $data['subject'], $data['message'],
        client_ip(), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]
);

send_notification($data);

unset($_SESSION['old']);
contact_respond(true, setting('form_success_message', 'Thanks! Your message has been sent.'));
