<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/env.php';
try {
    $pdo = appPdo([PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'DB connection failed']);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';

$errors = [];
if (strlen($name) < 1) $errors[] = 'Name required';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';

if (!empty($errors)) {
    echo json_encode(['status' => 'error', 'message' => implode('; ', $errors)]);
    exit;
}

try {
    // Check if already subscribed
    $stmt = $pdo->prepare('SELECT id FROM mailinglist WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode(['status' => 'success', 'message' => 'Email already subscribed']);
        exit;
    }

    $ins = $pdo->prepare('INSERT INTO mailinglist (name, email) VALUES (?, ?)');
    $ins->execute([$name, $email]);
    echo json_encode(['status' => 'success', 'message' => 'Subscribed']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save subscription']);
}
