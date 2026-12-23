<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// This legacy mailer is not used by the site and must not be a public mail relay.
http_response_code(410);
exit('This mail endpoint is disabled.');

require dirname(__DIR__) . '/functions/PHPMailer/src/Exception.php';
require dirname(__DIR__) . '/functions/PHPMailer/src/PHPMailer.php';

define('MAILGUN_API_KEY', '');
define('MAILGUN_DOMAIN', '://streetsaanrmixshow.com');
define('MAILGUN_API_URL', 'https://mailgun.net' . MAILGUN_DOMAIN . '/messages.mime'); 

// 3. Build the Email Payload using PHPMailer
$mail = new PHPMailer(true);

try {
    // Configure standard email metadata
    $mail->setFrom('youngamsterdam@streetsaanrmixshow.com', 'Streets A&R Mixshow');
    $mail->addAddress($_POST['recipient']);
    // Content settings
    $mail->isHTML(true); // Enable HTML email format
    $mail->Subject = $_POST['subject'];
    $mail->Body    = $_POST['message'];
    $mail->AltBody = strip_tags($_POST['message']);

    // (Optional) Add attachments if needed
    // $mail->addAttachment('/path/to/file.pdf');

    // CRITICAL: Compile the message but do NOT trigger standard SMTP send()
    $mail->preSend();
    $mimeMessage = $mail->getSentMIMEMessage();

} catch (Exception $e) {
    echo "PHPMailer failed to construct the email payload: {$mail->ErrorInfo}";
}

// 4. Send the compiled MIME payload to Mailgun using PHP cURL
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, MAILGUN_API_URL);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_USERPWD, 'api:' . MAILGUN_API_KEY);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); 

// Pass the raw MIME content directly to Mailgun
$postFields = [
    'to'      => $_POST['recipient'],
    'message' => new CURLFile(
        'data://text/plain;base64,' . base64_encode($mimeMessage), 
        'message.eml', 
        'message/rfc822'
    )
];

curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 5. Verify the HTTP response code from Mailgun
if ($httpCode === 200) {
    echo 'Message has been sent';
} else {
    echo "Mailgun API Error (HTTP Status {$httpCode}): " . $response;
}
