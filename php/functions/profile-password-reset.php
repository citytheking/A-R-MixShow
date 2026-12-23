<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
$emailSent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'], $_POST['token'])) {
    $newPassword = $_POST['new_password'];
    $token = $_POST['token'];
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);
    $stmt = $pdo->prepare('SELECT * FROM users WHERE reset_token = ? AND token_expiry > NOW()');
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        if (!isset($_POST['new_confirm_password']) || $_POST['new_confirm_password'] !== $newPassword) {
            echo "Passwords do not match.";
            exit;
        }
        if (strlen($newPassword) < 8 || !preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/\d/', $newPassword) || !preg_match('/[@$!%*?&]/', $newPassword)) {
            echo "Password must be at least 8 characters, include uppercase and lowercase letters, a number, and a special character.";
            exit;
        }
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare('UPDATE users SET passwordhash = ?, reset_token = NULL, token_expiry = NULL WHERE id = ?');
        $updateStmt->execute([$hashedPassword, $user['id']]);
        echo "Password has been reset successfully.";
        exit;
    } else {
        echo "Invalid or expired token.";
        exit;
    }
}
if(isset($_POST['token'])) {
    $token = $_POST['token'];
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);
    $stmt = $pdo->prepare('SELECT * FROM users WHERE reset_token = ? AND token_expiry > NOW()');
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$user) {
        echo "Invalid or expired token.";
        exit;
    }
    echo '<form id="reset-password-form" class="edit-section" method="POST">
            <input type="hidden" name="token" value="' . htmlspecialchars($token) . '">
            <label for="new_password">New Password:</label>
            <input type="password" name="new_password" required placeholder="New Password">
            <input type="checkbox" id="show-password"> Show Password
            
            <input type="password" name="new_confirm_password" required placeholder="Confirm Password">
            <input type="checkbox" id="show-confirm-password"> Show Confirm Password
            <button value="Reset Password" type="submit">Reset Password</button>
            <span id="reset-password-message"></span>
        </form>';
    return;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = $_POST['email'];
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([]);
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $token = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare('UPDATE users SET reset_token = ?, token_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE email = ?');
        $stmt->execute([$token, $email]);
        $resetLink = "https://streetsaandrmixshow.com/streetaandrmixshow/new-new-one-page.php?rt=" . $token;
        $_POST['recipient'] = $email;
        $_POST['sender_name'] = 'Street A&R Mixshow';
        $_POST['sender_email'] = 'no-reply@streetsaandrmixshow.com';
        $_POST['subject'] = 'Password Reset Request';
        $_POST['message'] = "Click the link to reset your password: <a href='$resetLink'>$resetLink</a>";
        // The included legacy mailer reads $_POST; never forward caller-supplied recipients.
        $_POST['cc'] = '';
        $_POST['bcc'] = '';
        unset($_POST['send_to_all'], $_POST['admin_mailing']);
        include 'sendemail.php';
        $emailSent = true;
    } else {
       echo $error = 'No account found with that email address.';
       //remove thhis after testing
    }
}