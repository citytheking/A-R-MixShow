<?php
// Public tokens are independent of admin and password-reset tokens.
function publicCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('An active session is required.');
    }
    if (!isset($_SESSION['public_csrf_token']) || !is_string($_SESSION['public_csrf_token']) ||
        !preg_match('/\A[0-9a-f]{64}\z/', $_SESSION['public_csrf_token'])) {
        $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['public_csrf_token'];
}

function requirePublicCsrf(bool $allowAdminToken = false): void
{
    if (session_status() === PHP_SESSION_NONE && !session_start()) {
        http_response_code(503);
        exit('Unable to start session.');
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        http_response_code(503);
        exit('Unable to start session.');
    }
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['status' => 'error', 'message' => 'POST required.']));
    }
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    $expected = $_SESSION['public_csrf_token'] ?? null;
    $valid = is_string($expected) && preg_match('/\A[0-9a-f]{64}\z/', $expected) &&
        is_string($provided) && hash_equals($expected, $provided);

    // Logout is shared with the admin shell. Accept only its independently
    // issued, session- and user-bound token, never an admin role assertion.
    if (!$valid && $allowAdminToken) {
        $adminProvided = $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN'] ?? ($_POST['admin_csrf_token'] ?? null);
        $adminExpected = $_SESSION['admin_csrf_token'] ?? null;
        $valid = isset($_SESSION['user_id']) &&
            ($_SESSION['admin_csrf_session'] ?? null) === session_id() &&
            ($_SESSION['admin_csrf_user'] ?? null) === (string)$_SESSION['user_id'] &&
            is_string($adminExpected) && preg_match('/\A[0-9a-f]{64}\z/', $adminExpected) &&
            is_string($adminProvided) && hash_equals($adminExpected, $adminProvided);
    }
    if (!$valid) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['status' => 'error', 'message' => 'Invalid or expired security token. Reload the page and try again.']));
    }
}