<?php
require_once __DIR__ . '/public-errors.php';
header('Content-Type: application/json');
$username = $_POST['username'];
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);
$stmt = $pdo->prepare("SELECT * FROM favorites WHERE username = :username");
$stmt->execute([':username' => $username]);
$favorite = $stmt->fetch(PDO::FETCH_ASSOC);
try {
    if ($favorite) {
        $stmt = $pdo->prepare("SELECT postid, type FROM favorites WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'favorites' => $favorites]);
    } else {
        echo json_encode(['status' => 'no_favorites']);
    }
} catch (PDOException $e) {
    error_log('Loading favorites failed: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unable to load favorites.']);
}