<?php
$username = $_POST['user'];
$postid = $_POST['postid'];
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);
$stmt = $pdo->prepare("SELECT * FROM favorites WHERE username = :username AND postid = :postid");
$stmt->execute([':username' => $username, ':postid' => $postid]);
$favorite = $stmt->fetch(PDO::FETCH_ASSOC);
if ($favorite) {
    echo json_encode(['status' => 'favorited']);
} else {
    echo json_encode(['status' => 'not_favorited']);
}