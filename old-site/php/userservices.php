<?php
require_once __DIR__ . '/../../php/functions/public-errors.php';
require_once __DIR__ . '/../../php/functions/public-csrf.php';
session_start();
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requirePublicCsrf();
}

// Database connection (configured via environment)
require_once __DIR__ . '/../../php/config/env.php';
$pdo = appPdo([]);
//include 'validators.php';
$userWelcome = '';
$userProfile = [];
$loginMessage = '';
$registerMessage = [];
$defaultPicture = 'images/profilepictures/default.jpeg';
$loggedIn = false;

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    $loggedIn = true;
    // Load user profile
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userWelcome = "Welcome, " . htmlspecialchars($user['username']) . "<br>";
        $userProfile = [
            'username' => htmlspecialchars($user['username']),
            'email' => htmlspecialchars($user['email']),
            'phone' => htmlspecialchars($user['phone']),
            'zipcode' => htmlspecialchars($user['zipcode']),
            'picture' => htmlspecialchars($user['picture']),
            'location' => htmlspecialchars($user['location'])
        ];
    } else {
        $userWelcome = "Welcome, Guest<br>";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'], $_POST['username'], $_POST['password'])) {
    // Registration flow
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $zipcode = trim($_POST['zipcode']);
    $location = trim($_POST['location']);
    $targetFilePath = $defaultPicture; // Default picture path
    // Check for existing username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $emstmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $emstmt->execute([$email]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $registerMessage['username'] = "Username already taken. Please choose another.";
    } elseif (strlen($username) < 1 || strlen($username) > 50) {
        $registerMessage['username'] = "Username must be between 1 and 50 characters."; 
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password) || !preg_match('/[@$!%*?&]/', $password)) {
        $registerMessage['password'] = "Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.";
    } elseif ($_POST['password'] !== $_POST['confirm_password']) {
        $registerMessage['confirm_password'] = "Passwords do not match.";
    } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $registerMessage['email'] = "Invalid email format.";
    } elseif ($emstmt->fetch(PDO::FETCH_ASSOC)) {
        // Check for existing email
        $registerMessage['email'] = "Email already registered. Please use another.";
    } elseif ($_POST['zipcode'] && !preg_match('/^\d{5}$/', $_POST['zipcode'])) {
        // Validate zipcode format
        $registerMessage['zipcode'] = "Invalid zipcode format. Please enter a 5-digit zipcode.";
    } elseif (isset($_POST['phone']) && !preg_match('/^\s*(?:\+?(\d{1,3}))?[-. (]*(\d{3})[-. )]*(\d{3})[-. ]*(\d{4})(?: *x(\d+))?\s*$/', $_POST['phone'])) {
        // Validate phone number format
        $registerMessage['phone'] = "Invalid phone number format. Please enter a valid phone number.";
    } elseif (!isset($_POST['phone'])) {
        // If phone is empty, set it to null
        $phone = null;
    } else {
        // Handle file upload
        if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] === UPLOAD_ERR_NO_FILE) {
            // No file uploaded, use default picture
            $targetFilePath = $defaultPicture;
        } elseif ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            // Handle file upload error
            $registerMessage['picture'] = "Error uploading profile picture. Please try again.";
        } elseif (!($pictureInfo = @getimagesize($_FILES['profile_picture']['tmp_name'])) || !in_array($pictureInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
            // Validate file is an image
            $registerMessage['picture'] = "Uploaded file is not a valid image. Please upload a valid image file.";
        } elseif ($_FILES['profile_picture']['size'] > 5 * 1024 * 1024) {
            // Validate file size (max 5MB)
            $registerMessage['picture'] = "Profile picture must be less than 5MB. Please upload a smaller image.";
        } elseif (!in_array(pathinfo(strtolower($_FILES['profile_picture']['name']) , PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'gif'])) {
            // Validate file type
            $registerMessage['picture'] = "Invalid file type. Please upload an image file (jpg, jpeg, png, gif).";
        } else {
            $targetDir = 'images/profilepictures/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
            $targetFilePath = $targetDir . bin2hex(random_bytes(16)) . '.' . $extensions[$pictureInfo[2]];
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
        $insert = $pdo->prepare("INSERT INTO users (username, passwordhash, email, phone, zipcode, location, picture) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($insert->execute([$username, $passwordHash, $email, $phone, $zipcode, $location, $targetFilePath])) {
            $registerMessage['submit'] = "Registration successful. You can now log in.";
            $_POST = []; // Clear POST data to prevent resubmission
        } else {
            $registerMessage['submit'] = "Registration failed. Please try again.";
        }
        $emstmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $emstmt->execute([$email]);
        if ($emstmt->fetch(PDO::FETCH_ASSOC)) {
            $registerMessage['submit'] = "And you've been added to the mailing list!";
        } else {
            $insert = $pdo->prepare("INSERT INTO mailinglist (name, email) VALUES (? , ?)");
            
            if ($insert->execute([$username, $email])) {
                $registerMessage['mailing_list'] = "And you've been added to the mailing list!";
            } else {
                $registerMessage['mailing_list'] = "Adding to mailing list failed. Please try again.";
            }    
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login']) && isset($_POST['loginusername'], $_POST['loginpassword'])) {
        // Attempt login
        $loginIdentifier = trim($_POST['loginusername']);
        $password = $_POST['loginpassword'];
        
        $stmt = $pdo->prepare("SELECT id, username, passwordhash FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$loginIdentifier, $loginIdentifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['passwordhash'])) {
            session_regenerate_id(true);
            unset($_SESSION['profile']);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: " . $_SERVER['PHP_SELF']); // Redirect to reload profile
            exit;
        } else {
            $loginMessage = "Invalid credentials.";
        }
} else {
    $userProfile = null;
    $userWelcome = "Welcome, Guest<br>";
}