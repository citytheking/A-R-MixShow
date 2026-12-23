<?php
// This legacy mailer is not used by the site and must not be a public mail relay.
http_response_code(410);
exit('This mail endpoint is disabled.');
$api_key = '';
$domain = '://streetsaanrmixshow.com';

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "https://api.mailgun.net/v3/streetsaandrmixshow.com/messages");
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_USERPWD, "api:" . $api_key);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'from'    => 'youngamsterdam@streetsaanrmixshow.com',
    'to'      => $_POST['recipient'],
    'subject' => $_POST['subject'],
    'text'    => $_POST['message']
]);

// 6. Execute cURL and store the response
$result = curl_exec($ch);
$httpStatusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// 7. Close cURL
curl_close($ch);

// 8. Check for success or errors
if ($httpStatusCode == 200) {
    echo "Email sent successfully!";
} else {
    echo "Failed to send email. HTTP Error Code: " . $httpStatusCode;
    echo "<br>Response: " . $result;
}
?>