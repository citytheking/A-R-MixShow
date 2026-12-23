<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json');
$username = $_POST['user'];
$postid = $_POST['postid'];
require_once __DIR__ . '/../config/env.php';
try {
    $pdo = appPdo([]);
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE username = :username AND postid = :postid)");
    $stmt->execute([ ':username' => $username, ':postid' => $postid ]);

    // Update the favorites count in the posts table
    $updateStmt = $pdo->prepare("UPDATE posts SET favorites = favorites - 1 WHERE id = :postid AND favorites > 0");
    $updateStmt->execute([':postid' => $postid]);
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    error_log('Deleting favorite failed: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unable to delete favorite.']);
}