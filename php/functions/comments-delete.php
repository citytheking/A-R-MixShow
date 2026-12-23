<?php
    header('Content-Type: application/json; charset=utf-8');
    // Temporary shutdown; do not read input or connect to the database.
    http_response_code(503);
    echo json_encode(['status' => 'error', 'message' => 'Comments are temporarily unavailable.']);
    exit;
    $json_raw = file_get_contents('php://input');
    // 2. Decode into an associative array (true makes it an array)
    $data = json_decode($json_raw, true);
    $username = $data['username'];
    $postid = $data['thispostid'];
    $replyto = $data['replyto'];
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo();
    // Input is valid, proceed with database insertion
    try {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $sql = "DELETE FROM posts WHERE postid = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$postid]);
            // Data saved successfully, you can perform additional actions here if needed
        echo json_encode([
            'status' => 'success',
            'message' => 'Comment deleted successfully',
            'postid' => $postid,
            'replyto' => $replyto
        ]);
            //exit();
        //mkdir($datapath, 0755, true);
    } catch (PDOException $e) {
        // 6. ERROR HANDLING
        // In production, don't show $e->getMessage() to users; log it instead.
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        //exit();
    }