<?php
require_once __DIR__ . '/../config/env.php';
// Direct requests are restricted to administrators; password-reset includes remain separate.
$directRequest = isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__;
if (!isset($_POST['admin_mailing']) && $directRequest) {
    require_once __DIR__ . '/../structure/admin-auth.php';
    requireAdmin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Expected a POST request.');
    }
}

// The admin suite uses an explicit JSON contract; legacy callers retain their existing response.
if ($directRequest && isset($_POST['admin_mailing'])) {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/../structure/admin-auth.php';
    requireAdmin(true);
    $respond = function ($statusCode, $status, $message) {
        http_response_code($statusCode);
        echo json_encode(['status' => $status, 'message' => $message]);
        exit;
    };
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $respond(405, 'error', 'POST required.');
    }
    if (!isset($_POST['mail_csrf_token'], $_SESSION['mail_csrf_token']) ||
        !is_string($_POST['mail_csrf_token']) ||
        !hash_equals($_SESSION['mail_csrf_token'], $_POST['mail_csrf_token'])) {
        $respond(403, 'error', 'Your session has expired. Reload the page and try again.');
    }

    $recipients = [];
    foreach (['recipient' => 'To', 'cc' => 'CC', 'bcc' => 'BCC'] as $field => $label) {
        if (isset($_POST[$field]) && !is_string($_POST[$field])) {
            $respond(400, 'error', 'Invalid ' . $label . ' addresses.');
        }
        $raw = trim($_POST[$field] ?? '');
        if ($raw === '') {
            $recipients[$field] = [];
            continue;
        }
        $addresses = array_map('trim', explode(',', $raw));
        foreach ($addresses as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $respond(400, 'error', 'Enter valid comma-separated email addresses in ' . $label . '.');
            }
        }
        $recipients[$field] = array_values(array_unique($addresses));
    }
    $recipientCount = count($recipients['recipient']) + count($recipients['cc']) + count($recipients['bcc']);
    if ($recipientCount === 0) {
        $respond(400, 'error', 'Enter at least one recipient in To, CC, or BCC.');
    }
    if ($recipientCount > 1000) {
        $respond(400, 'error', 'A message can have at most 1,000 recipients.');
    }
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    if (!is_string($subject) || !is_string($message) || trim($subject) === '' || trim($message) === '' ||
        strlen($subject) > 998 || preg_match('/[\r\n]/', $subject)) {
        $respond(400, 'error', 'Enter a valid subject and message.');
    }
    if (!function_exists('curl_init')) $respond(500, 'error', 'Email service is not available.');
    $payload = [
        'from' => 'Street A&R Mixshow <youngamsterdam@streetsaanrmixshow.com>',
        // Mailgun requires a To address; use the sender when only CC/BCC recipients are supplied.
        'to' => $recipients['recipient'] ? implode(', ', $recipients['recipient']) : 'youngamsterdam@streetsaanrmixshow.com',
        'subject' => trim($subject),
        'text' => $message
    ];
    if ($recipients['cc']) $payload['cc'] = implode(', ', $recipients['cc']);
    if ($recipients['bcc']) $payload['bcc'] = implode(', ', $recipients['bcc']);
    $api_key = appEnvRequired('MIXSHOW_MAILGUN_API_KEY');
    $mail = curl_init('https://api.mailgun.net/v3/streetsaandrmixshow.com/messages');
    curl_setopt_array($mail, [
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => 'api:' . $api_key,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);
    $result = curl_exec($mail);
    $statusCode = curl_getinfo($mail, CURLINFO_HTTP_CODE);
    curl_close($mail);
    if ($result === false || $statusCode < 200 || $statusCode >= 300) {
        $respond(502, 'error', 'The email provider could not accept the message. Please try again.');
    }
    $respond(200, 'success', 'Email accepted for delivery.');
}

$domain = '://streetsaanrmixshow.com';

$ch = curl_init();
$recipient_variables = [];
$post_data = [
    'from'    => $_POST['sender_name'] . ' <' . $_POST['sender_email'] . '>',
    'subject' => $_POST['subject'],
    'text'    => $_POST['message']
];
if(isset($_POST['send_to_all']) && $_POST['send_to_all'] === "all"){
    $post_data['to'] = 'no-reply@streetsaandrmixshow.com';
    $pdo = appPdo();
    $stmt = $pdo->prepare("SELECT email FROM mailinglist");
    $stmt->execute();
    $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $post_data['bcc'] = implode(',', $emails);
    $recipient_variables = $post_data['bcc'] ? explode(',', $post_data['bcc']) : [];
}else{
    $recipient_variables = explode(',', $_POST['recipient']);
    foreach ($recipient_variables as $recipient) {
        $post_data['to'] = trim($recipient);
    }
    $bcc_variables = explode(',', $_POST['bcc']);
    foreach ($bcc_variables as $bcc) {
        $post_data['bcc'] = trim($bcc);
    }
    $cc_variables = explode(',', $_POST['cc']);
    foreach ($cc_variables as $cc) {
        $post_data['cc'] = trim($cc);
    }
}
$api_key = appEnvRequired('MIXSHOW_MAILGUN_API_KEY');
curl_setopt($ch, CURLOPT_URL, "https://api.mailgun.net/v3/streetsaandrmixshow.com/messages");
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_USERPWD, "api:" . $api_key);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);

// 6. Execute cURL and store the response
$result = curl_exec($ch);
$httpStatusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// 7. Close cURL
curl_close($ch);

// 8. Check for success or errors
if ($httpStatusCode == 200) {
    echo "Email sent successfully! Recievers: " . implode(', ', $recipient_variables);
} else {
    error_log('Email provider request failed with HTTP status ' . $httpStatusCode);
    echo 'Failed to send email. Please try again later.';
}