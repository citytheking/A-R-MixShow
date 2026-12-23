<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json; charset=utf-8');
$userId = $_SESSION['user_id'] ?? null;
if (session_status() !== PHP_SESSION_ACTIVE || (!is_int($userId) && !is_string($userId)) || !preg_match('/^[1-9][0-9]*$/', (string)$userId)) {
    http_response_code(401);
    exit(json_encode(['status' => 'error', 'message' => 'Please sign in first.']));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status' => 'error', 'message' => 'POST required.']));
}
require_once __DIR__ . '/../structure/admin-auth.php';
try {
    $authDb = appAuthorizationDatabase();
    $authUser = $authDb->prepare('SELECT id FROM users WHERE id = ?');
    $authUser->execute([$userId]);
    if ($authUser->fetchColumn() === false) {
        http_response_code(401);
        exit(json_encode(['status' => 'error', 'message' => 'Please sign in first.']));
    }
} catch (Throwable $e) {
    http_response_code(503);
    exit(json_encode(['status' => 'error', 'message' => 'Authorization is temporarily unavailable.']));
}
if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] === UPLOAD_ERR_NO_FILE) {
    // No file uploaded, use default picture
    $targetFilePath = $defaultPicture;
} elseif ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
    // Handle file upload error
    $registerMessage['status'] = "error";
    $registerMessage['message'] = "Error uploading profile picture. Please try again.";
    echo json_encode([$registerMessage]);
} elseif (!($pictureInfo = @getimagesize($_FILES['profile_picture']['tmp_name'])) || !in_array($pictureInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
    // Validate file is an image
    $registerMessage['status'] = "error";
    $registerMessage['message'] = "Uploaded file is not a valid image. Please upload a valid image file.";
    echo json_encode([$registerMessage]);
} elseif ($_FILES['profile_picture']['size'] > 5 * 1024 * 1024) {
    // Validate file size (max 5MB)
    $registerMessage['status'] = "error";
    $registerMessage['message'] = "Profile picture must be less than 5MB. Please upload a smaller image.";
    echo json_encode([$registerMessage]);
} elseif (!in_array(pathinfo(strtolower($_FILES['profile_picture']['name']) , PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'])) {
    // Validate file type
    $registerMessage['status'] = "error";
    $registerMessage['message'] = "Invalid file type. Please upload an image file (jpg, jpeg, png).";
    echo json_encode([$registerMessage]);
} else {
    $targetDir = 'images/profilepictures/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $extension = $pictureInfo[2] === IMAGETYPE_JPEG ? 'jpg' : 'png';
    $targetFilePath = $targetDir . bin2hex(random_bytes(16)) . '.' . $extension;
    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFilePath)) {
        // File uploaded successfully
        require_once __DIR__ . '/../config/env.php';
        $pdo = appPdo();
        try {
            $sql = "UPDATE users SET picture = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$targetFilePath, $_SESSION['user_id']]);
        } catch (PDOException $e) {
            error_log('Profile picture update failed: ' . $e->getMessage());
            unlink($targetFilePath); // Delete the uploaded file if database update fails
            echo json_encode(['status' => 'error', 'message' => 'Unable to update profile picture.']);
            exit();
        }
        $registerMessage['status'] = "success";
        $registerMessage['message'] = "Profile picture uploaded successfully.";
        echo json_encode([$registerMessage]);
    } else {
        // File upload failed
        $registerMessage['status'] = "error";
        $registerMessage['message'] = "Failed to upload profile picture";
        echo json_encode([$registerMessage]);
    }
}