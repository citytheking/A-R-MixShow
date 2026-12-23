<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json; charset=utf-8');
// CAPTCHA verified successfully, proceed with login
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
    echo json_encode($userProfile);  
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found after login.']);
    } 
    $stmt = $pdo->prepare("SELECT * FROM favorites WHERE username = :username");
    $stmt->execute([':username' => $user]);
    $favorite = $stmt->fetch(PDO::FETCH_ASSOC);
    try {
        if ($favorite) {
            $stmt = $pdo->prepare("SELECT postid, type FROM favorites WHERE username = :username");
            $stmt->execute([':username' => $username]);
            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $_SESSION['favorites'] = $favorites; // Store favorites in session for later use
        } else {
            $_SESSION['favorites'] = []; // No favorites, store empty array
        }
    } catch (PDOException $e) {
        error_log('Login favorites load failed: ' . $e->getMessage());
        echo json_encode(['status' => 'favorites-error', 'message' => 'Unable to load favorites.']);
    }
} else {
    if(!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
    }
    $_SESSION['login_attempts']++;
    if($_SESSION['login_attempts'] >= 5) {
        echo json_encode(['status' => 'error', 'message' => 'Too many failed login attempts']);
        return;
    }
    echo json_encode(['status' => 'error', 'message' => 'Invalid username/email or password.']);
}
