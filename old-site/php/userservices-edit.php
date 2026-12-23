<?php
// This fragment depends on its parent establishing the session and database.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}
require_once __DIR__ . '/../../php/functions/public-csrf.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requirePublicCsrf();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SESSION['user_id']) &&
    (isset($_POST['editusername']) || isset($_POST['editemail']) || isset($_POST['editphone']) ||
     isset($_POST['editzipcode']) || isset($_FILES['editpicture']))) {
    http_response_code(401);
    exit('Please sign in first.');
}
/*
session_start();
require_once __DIR__ . '/../../php/config/env.php';
$pdo = appPdo([]);
*/

// Check if user is logged in

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    if (isset($_POST['editusername'])){
        $newUsername = trim($_POST['editusername']);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$newUsername, $_SESSION['user_id']]);
        if(!$usernameValidator->check($newUsername)) {
            $editMessage['username'] = $usernameValidator->message;
        } elseif ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $editMessage['username'] = "Username already taken. Please choose another.";
        } else {
            $update = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
            if ($update->execute([$newUsername, $_SESSION['user_id']])) {
                $editMessage['username'] = "Username updated successfully.";
                $_SESSION['username'] = $newUsername; // Update session username
            } else {
                $editMessage['username'] = "Failed to update username. Please try again.";
            }
        }
    }

    if (isset($_POST['editemail'])){
        $newEmail = trim($_POST['editemail']);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$newEmail, $_SESSION['user_id']]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $editMessage['email'] = "Email already registered. Please use another.";
        } elseif (!filter_var($_POST['editemail'], FILTER_VALIDATE_EMAIL)) {
            $editMessage['email'] = "Invalid email format.";
        } else {
            $update = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
            if ($update->execute([$newEmail, $_SESSION['user_id']])) {
                $editMessage['email'] = "Email updated successfully.";
            } else {
                $editMessage['email'] = "Failed to update email. Please try again.";
            }
        }
    }

    if (isset($_POST['editphone'])){
        $newPhone = trim($_POST['editphone']);
        if (!preg_match('/^\s*(?:\+?(\d{1,3}))?[-. (]*(\d{3})[-. )]*(\d{3})[-. ]*(\d{4})(?: *x(\d+))?\s*$/', $_POST['editphone'])) {
            $editMessage['phone'] = "Invalid phone number format. Please enter a valid phone number.";
        } else {
            $update = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
            if ($update->execute([$newPhone, $_SESSION['user_id']])) {
                $editMessage['phone'] = "Phone number updated successfully.";
            } else {
                $editMessage['phone'] = "Failed to update phone number. Please try again.";
            }
        }
    }

    if (isset($_POST['editzipcode'])){
        $newZipcode = trim($_POST['editzipcode']);
        if (!preg_match('/^\d{5}$/', $_POST['editzipcode'])) {
            $editMessage['zipcode'] = "Invalid zipcode format. Please enter a 5-digit zipcode.";
        } else {
            $update = $pdo->prepare("UPDATE users SET zipcode = ? WHERE id = ?");
            if ($update->execute([$newZipcode, $_SESSION['user_id']])) {
                $editMessage['zipcode'] = "Zipcode updated successfully.";
            } else {
                $editMessage['zipcode'] = "Failed to update zipcode. Please try again.";
            }
        }
    }

    if (isset($_FILES['editpicture']) && $_FILES['editpicture']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['editpicture']['error'] !== UPLOAD_ERR_OK) {
            $editMessage['picture'] = "Error uploading profile picture. Please try again.";
        } elseif (!($pictureInfo = @getimagesize($_FILES['editpicture']['tmp_name'])) || !in_array($pictureInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
            $editMessage['picture'] = "Uploaded file is not a valid image. Please upload a valid image file.";
        } elseif ($_FILES['editpicture']['size'] > 5 * 1024 * 1024) {
            $editMessage['picture'] = "Profile picture must be less than 5MB. Please upload a smaller image.";
        } elseif (!in_array(pathinfo(strtolower($_FILES['editpicture']['name']), PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'gif'])) {
            $editMessage['picture'] = "Invalid file type. Please upload an image file (jpg, jpeg, png, gif).";
        } else {
            $targetDir = 'images/profilepictures/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
            $targetFilePath = $targetDir . bin2hex(random_bytes(16)) . '.' . $extensions[$pictureInfo[2]];
            if (move_uploaded_file($_FILES['editpicture']['tmp_name'], $targetFilePath)) {
                $update = $pdo->prepare("UPDATE users SET picture = ? WHERE id = ?");
                if ($update->execute([$targetFilePath, $_SESSION['user_id']])) {
                    $editMessage['picture'] = "Profile picture updated successfully.";
                } else {
                    $editMessage['picture'] = "Failed to update profile picture in database. Please try again.";
                }
            } else {
                $editMessage['picture'] = "Failed to upload profile picture";
            }
        }
    }

    if (empty($editMessage)) {
        $editMessage['submit'] = "No changes made.";
    }

}