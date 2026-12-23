<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json');
$username = $_POST['user'];
$postid = $_POST['postid'];
$type = $_POST['type'];
require_once __DIR__ . '/../config/env.php';
try {
    $pdo = appPdo();
    $stmt = $pdo->prepare("SELECT * FROM favorites WHERE username = :username AND postid = :postid");
    $stmt->execute([':username' => $username, ':postid' => $postid]);
    $favorite = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($favorite) {
        echo json_encode(['status' => 'error', 'message' => 'This post is already in your favorites.']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO favorites (username, postid, type) VALUES (:username, :postid, :type)");
    $stmt->execute([':username' => $username, ':postid' => $postid, ':type' => $type]);

    // Update the favorites count in the posts table
    $updateStmt = $pdo->prepare("UPDATE posts SET favorites = favorites + 1 WHERE id = :postid");
    $updateStmt->execute([':postid' => $postid]);

    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    error_log('Adding favorite failed: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unable to add favorite.']);
}