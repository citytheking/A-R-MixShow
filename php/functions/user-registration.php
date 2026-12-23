<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json; charset=utf-8');

    // Success! Process your form
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);
    $registerMessage = [];
    $defaultPicture = '../images/profilepictures/default.jpeg';
    // Registration flow
    $username = trim($_POST['username']);
    $lowercaseUsername = strtolower($username);
    $password = $_POST['password'];
    $email = trim($_POST['email']);
    $lowercaseEmail = strtolower($email);
    $phone = trim($_POST['phone']);
    $zipcode = trim($_POST['zipcode']);
    $location = trim($_POST['location']);
    $targetFilePath = $defaultPicture; // Default picture path
    // Check for existing username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = ?");
    $stmt->execute([$lowercaseUsername]);
    $emstmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
    $emstmt->execute([$lowercaseEmail]);
    $allgood = true;
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $registerMessage['username'] = "Username already taken. Please choose another.";
        $allgood = false;
    } 

    if (strlen($username) < 1 || strlen($username) > 50) {
        $registerMessage['username'] = "Username must be between 1 and 50 characters."; 
        $allgood = false;
    } 

    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
        $registerMessage['username'] = "Username can only contain letters, numbers, hyphens, and underscores."; 
        $allgood = false;
    } 

    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password) || !preg_match('/[@$!%*?&]/', $password)) {
        $registerMessage['password'] = "Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.";
        $allgood = false;
    } 

    if ($_POST['password'] !== $_POST['confirm_password']) {
        $registerMessage['confirm_password'] = "Passwords do not match.";
        $allgood = false;
    } 

    if (!filter_var($lowercaseEmail, FILTER_VALIDATE_EMAIL)) {
        $registerMessage['email'] = "Invalid email format.";
        $allgood = false;
    } 

    if ($emstmt->fetch(PDO::FETCH_ASSOC)) {
        // Check for existing email
        $registerMessage['email'] = "Email already registered. Please use another.";
        $allgood = false;
    }

    if ($_POST['zipcode'] && !preg_match('/^\d{5}$/', $_POST['zipcode'])) {
        // Validate zipcode format
        $registerMessage['zipcode'] = "Invalid zipcode format. Please enter a 5-digit zipcode.";
        $allgood = false;

    } 
    if (empty($_POST['phone'])) {
        // If phone is empty, set it to null
        $phone = null;
    } else if (isset($_POST['phone']) && !preg_match('/^\s*(?:\+?(\d{1,3}))?[-. (]*(\d{3})[-. )]*(\d{3})[-. ]*(\d{4})(?: *x(\d+))?\s*$/', $_POST['phone'])) {
        // Validate phone number format
        $registerMessage['phone'] = "Invalid phone number format. Please enter a valid phone number.";
        $allgood = false;
    } 

   

    if(!$allgood){
        $registerMessage['status'] = "error";
        echo json_encode([$registerMessage]);
    } else {
        // Handle file upload
        if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] === UPLOAD_ERR_NO_FILE) {
            // No file uploaded, use default picture
            $targetFilePath = $defaultPicture;
        } elseif ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            // Handle file upload error
            $registerMessage['status'] = "error";
            $registerMessage['picture'] = "Error uploading profile picture. Please try again.";
            echo json_encode([$registerMessage]);
        } elseif (!($pictureInfo = @getimagesize($_FILES['profile_picture']['tmp_name'])) || !in_array($pictureInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            // Validate file is an image
            $registerMessage['status'] = "error";
            $registerMessage['picture'] = "Uploaded file is not a valid image. Please upload a valid image file.";
            echo json_encode([$registerMessage]);
        } elseif ($_FILES['profile_picture']['size'] > 5 * 1024 * 1024) {
            // Validate file size (max 5MB)
            $registerMessage['status'] = "error";
            $registerMessage['picture'] = "Profile picture must be less than 5MB. Please upload a smaller image.";
            echo json_encode([$registerMessage]);
        } elseif (!in_array(pathinfo(strtolower($_FILES['profile_picture']['name']) , PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'])) {
            // Validate file type
            $registerMessage['status'] = "error";
            $registerMessage['picture'] = "Invalid file type. Please upload an image file (jpg, jpeg, png).";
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
                $registerMessage['picture'] = "Profile picture uploaded successfully.";
            } else {
                // File upload failed
                $registerMessage['picture'] = "Failed to upload profile picture";
            }
        }
        if (!isset($location) || empty($location)) {
            $location = null;
        }
        //either way we proceed with registration, using either the uploaded picture or the default picture
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare("INSERT INTO users (username, passwordhash, email, phone, zipcode, location, picture, admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($insert->execute([$username, $passwordHash, $email, $phone, $zipcode, $location, $targetFilePath, 0])) {
            $registerMessage['submit'] = "Registration successful. You can now log in.";
            if (isset($_POST['mailing_list']) && $_POST['mailing_list'] === 'yes') {
                $mlstmt = $pdo->prepare("INSERT INTO mailinglist (name, email) VALUES (?, ?)");
                if ($mlstmt->execute([$username, $email])) {
                    $registerMessage['mailing_list'] = "And you've been added to the mailing list!";
                    echo json_encode([$registerMessage]);
                } else {
                    $registerMessage['status'] = "error";
                    error_log('Mailing list registration failed: ' . ($mlstmt->errorInfo()[2] ?? 'Unknown database error'));
                    $registerMessage['error'] = 'Unable to add to the mailing list.';
                    echo json_encode([$registerMessage]);
                }
            } else {
                $registerMessage['status'] = "success";
                $registerMessage['submit'] = "Registration successful. You can now log in.";
                echo json_encode([$registerMessage]);
            }
        } else {
            $registerMessage['submit'] = "Registration failed. Please try again.";
            $registerMessage['status'] = "error";
            error_log('User registration failed: ' . ($insert->errorInfo()[2] ?? 'Unknown database error'));
            $registerMessage['error'] = 'Unable to complete registration.';
            echo json_encode([$registerMessage]);
        }
    }
