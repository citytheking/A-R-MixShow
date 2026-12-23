<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json; charset=utf-8');
$loginIdentifier = trim($_POST['loginusername']);
$password = $_POST['password'];
// Database connection (configured via environment)
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);
// Attempt login
$stmt = $pdo->prepare("SELECT id, username, passwordhash FROM users WHERE username = ? OR email = ?");
$stmt->execute([$loginIdentifier, $loginIdentifier]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if ($user && password_verify($password, $user['passwordhash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userWelcome = "Welcome, " . htmlspecialchars($user['username']) . "<br>";
        $userProfile = [
            'username' => htmlspecialchars($user['username']),
            'email' => htmlspecialchars($user['email']),
            'phone' => htmlspecialchars($user['phone']),
            'zipcode' => htmlspecialchars($user['zipcode']),
            'picture' => htmlspecialchars($user['picture']),
            'location' => htmlspecialchars($user['location']),
            'itpaa' => $user['admin']
        ];
    $_SESSION['profile'] = $userProfile; // Store profile in session for later use
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found after login.']);
        exit;
    } 
    try {
        $stmt = $pdo->prepare("SELECT postid, type FROM favorites WHERE username = :username");
        $stmt->execute([':username' => $_SESSION['username']]);
        $_SESSION['favorites'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $_SESSION['favorites'] = [];
        error_log('Could not load favorites during admin login.');
    }
    echo json_encode($userProfile);
}else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid username/email or password.']);
}
