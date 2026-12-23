<?php
    header('Content-Type: application/json; charset=utf-8');
    // Temporary shutdown; do not read input or connect to the database.
    http_response_code(503);
    echo json_encode(['status' => 'error', 'message' => 'Comments are temporarily unavailable.']);
    exit;
    $json_raw = file_get_contents('php://input');
    $data = json_decode($json_raw, true);
    $itemloaaded = $data['postid'];
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);
    $findcomments = $pdo->prepare("SELECT id, user FROM posts WHERE replyto = ? ORDER BY created_at DESC");
    $findcomments->execute([$itemloaaded]);
    $checker = $findcomments->fetchAll();
    try {
        
        if(empty($checker)){
            $comments = [];
            $comments[] = [
                'status' => 'empty',
                'message' => 'No comments found for this post.',
                'replyto' => $itemloaaded,
                'postid' => $itemloaaded
            ];
            echo json_encode($comments);
        }else{
            $reallyfindcomments = $pdo->prepare("SELECT id, user, caption, datapath, created_at, postid, replyto FROM posts WHERE replyto = ? ORDER BY created_at DESC");
            $reallyfindcomments->execute([$itemloaaded]);
            $comments = [];
            while ($row = $reallyfindcomments->fetch(PDO::FETCH_ASSOC)) {
                $pi = $row['postid'];
                $comments[$pi] = [
                    'postid' => $row['postid'],
                    'replyto' => $row['replyto'],
                    'user' => $row['user'],
                    'caption' => $row['caption'],
                    'date' => date('M j, Y, g:i a', strtotime($row['created_at'])),
                    'status' => 'success' 
                ];
            }
            echo json_encode($comments);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'replyto' => $itemloaaded , 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit();