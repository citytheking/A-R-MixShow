<?php
    require_once __DIR__ . '/public-errors.php';
    require_once __DIR__ . '/public-csrf.php';
    requirePublicCsrf();
    header('Content-Type: application/json; charset=utf-8');
    $json_raw = file_get_contents('php://input');
    // 2. Decode into an associative array (true makes it an array)
    $data = json_decode($json_raw, true);
    $newvalue = trim($data['value']);
    $field = $data['field'];
    $allgood = true;
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);

    if ($field === 'username') {
        if ($_SESSION['username'] == $newvalue) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Nothing to update, username is the same as before.',
                'field' => $field,
                'value' => $newvalue
            ]);
        }
        $stmt = $pdo->prepare("SELECT username FROM users WHERE LOWER(username) = LOWER(?)");
        $stmt->execute([$newvalue]);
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
    }
    if ($field === 'email') {
        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $registerMessage['email'] = "Invalid email format.";
            $allgood = false;
        } 
        $emstmt = $pdo->prepare("SELECT email FROM users WHERE LOWER(email) = LOWER(?)");
        $stmt->execute([$newvalue]);
        if ($emstmt->fetch(PDO::FETCH_ASSOC)) {
            // Check for existing email
            $registerMessage['email'] = "Email already registered. Please use another.";
            $allgood = false;
        }
    }

    

    if ($_POST['zipcode'] && !preg_match('/^\d{5}$/', $_POST['zipcode'])) {
        // Validate zipcode format
        $registerMessage['zipcode'] = "Invalid zipcode format. Please enter a 5-digit zipcode.";
        $allgood = false;

    } 

    if ($field === 'phone' && !preg_match('/^\s*(?:\+?(\d{1,3}))?[-. (]*(\d{3})[-. )]*(\d{3})[-. ]*(\d{4})(?: *x(\d+))?\s*$/', $newvalue)) {
        // Validate phone number format
        $registerMessage['phone'] = "Invalid phone number format. Please enter a valid phone number.";
        $allgood = false;
    } 


    if($allgood){
        // Input is valid, proceed with database insertion
        try {
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "UPDATE users SET ? = ? WHERE username = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$field, $newvalue, $_SESSION['username']]);
                // Data saved successfully, you can perform additional actions here if needed
            echo json_encode([
                'status' => 'success',
                'message' => 'Data saved successfully',
                'field' => $field,
                'value' => $newvalue
            ]);
                //exit();
            //mkdir($datapath, 0755, true);
        } catch (PDOException $e) {
            // 6. ERROR HANDLING
            error_log('Profile update failed: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'field' => $field, 'message' => 'Unable to update profile.']);
            //exit();
        }
    } else{
        echo json_encode(['status' => 'error', 'message' => $registerMessage, 'field' => $field]);
    }