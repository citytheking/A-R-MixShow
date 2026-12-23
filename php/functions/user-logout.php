<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf(true);

// Invalidate the authenticated session and issue a new anonymous token, so
// the single-page public UI can continue to log in without a page reload.
if (!session_regenerate_id(true)) {
	http_response_code(503);
	exit(json_encode(['status' => 'error', 'message' => 'Unable to log out. Please try again.']));
}
$_SESSION = array();
header('Content-Type: application/json; charset=utf-8');
echo json_encode(["status" => "success", "message" => "Logged out successfully", 'csrfToken' => publicCsrfToken()]);
//exit;
?>