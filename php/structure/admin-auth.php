<?php
function appAuthorizationDatabase(): PDO
{
    $settings = (static function () {
        $databaseConfigOnly = true;
        require __DIR__ . '/databasetables.php';
        return [$servername, $dbname, $username, $password];
    })();
    return new PDO('mysql:host=' . $settings[0] . ';dbname=' . $settings[1] . ';charset=utf8mb4', $settings[2], $settings[3], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

// Authorization is based on the current database role, never the session's
// cached profile. Return an HTTP status so login pages can remain accessible.
function adminAuthStatus(): int
{
    if (session_status() === PHP_SESSION_NONE && !session_start()) {
        return 503;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return 503;
    }
    $id = $_SESSION['user_id'] ?? null;
    if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]*$/', (string)$id)) {
        return 401;
    }
    try {
        $pdo = appAuthorizationDatabase();
        $stmt = $pdo->prepare('SELECT admin FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $role = $stmt->fetchColumn();
        if ($role === false || !is_numeric($role) || (int)$role < 4) {
            return 403;
        }
        // Keep the existing admin navigation in sync after a role change.
        if (isset($_SESSION['profile']) && is_array($_SESSION['profile'])) {
            $_SESSION['profile']['itpaa'] = (int)$role;
        }
        return 200;
    } catch (Throwable $e) {
        error_log('Administrator authorization database check failed.');
        return 503;
    }
}

// Separate from public and mailing-list CSRF tokens. A regenerated session or
// different signed-in user must obtain a fresh token from an admin shell.
function adminCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user_id'])) {
        throw new RuntimeException('An authenticated session is required.');
    }
    if (!isset($_SESSION['admin_csrf_token'], $_SESSION['admin_csrf_session'], $_SESSION['admin_csrf_user']) ||
        !is_string($_SESSION['admin_csrf_token']) ||
        $_SESSION['admin_csrf_session'] !== session_id() ||
        $_SESSION['admin_csrf_user'] !== (string)$_SESSION['user_id']) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['admin_csrf_session'] = session_id();
        $_SESSION['admin_csrf_user'] = (string)$_SESSION['user_id'];
    }
    return $_SESSION['admin_csrf_token'];
}

function requireAdminCsrf(bool $json = false): void
{
    if (in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? ''), ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $provided = $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN'] ?? ($_POST['admin_csrf_token'] ?? null);
    $expected = $_SESSION['admin_csrf_token'] ?? null;
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id']) &&
        ($_SESSION['admin_csrf_session'] ?? null) === session_id() &&
        ($_SESSION['admin_csrf_user'] ?? null) === (string)$_SESSION['user_id'] &&
        is_string($expected) && preg_match('/\A[0-9a-f]{64}\z/', $expected) &&
        is_string($provided) && hash_equals($expected, $provided)) {
        return;
    }
    http_response_code(403);
    header('Cache-Control: no-store');
    if ($json || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Invalid or expired admin security token. Reload the page and try again.', 'error' => 'Invalid or expired admin security token.']);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Invalid or expired admin security token. Reload the page and try again.';
    }
    exit;
}

function requireAdmin(bool $json = false): void
{
    $status = adminAuthStatus();
    if ($status === 200) {
        requireAdminCsrf($json);
        return;
    }
    http_response_code($status);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Administrator authorization required.', 'error' => 'Administrator authorization required.']);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Administrator authorization required.';
    }
    exit;
}