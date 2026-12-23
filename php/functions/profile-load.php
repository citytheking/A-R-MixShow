<?php
    require_once __DIR__ . '/public-errors.php';
    session_start();
    header('Content-Type: application/json; charset=utf-8');
    //$json_raw = file_get_contents('php://input');
    //$data = json_decode($json_raw, true);
    $itemloaaded = strtolower($_POST['username']);
    
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);
    $finduser = $pdo->prepare("SELECT id, username, email, phone, zipcode, location, picture FROM users WHERE LOWER(username) = ?");
    $finduser->execute([$itemloaaded]);
    try {
        $profile = [];
        while ($row = $finduser->fetch(PDO::FETCH_ASSOC)) {
            $isOwner = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$row['id'];
            $profile = [
                'username' => $row['username'],
                'email' => $isOwner ? $row['email'] : '',
                'phone' => $isOwner ? $row['phone'] : '',
                'zipcode' => $isOwner ? $row['zipcode'] : '',
                'location' => $isOwner ? $row['location'] : '',
                'picture' => $row['picture'],
                'status' => 'success' 
            ];
        }
        echo json_encode($profile);
    } catch (Exception $e) {
        error_log('Profile load failed: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'replyto' => $itemloaaded, 'message' => 'Unable to load profile.']);
    }
    exit();