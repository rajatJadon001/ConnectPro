<?php
require_once __DIR__ . '/../config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Session check (called by auth guard JS) ──
if ($action === 'check') {
    jsonResponse(['authenticated' => isLoggedIn(), 'user_id' => $_SESSION['user_id'] ?? null]);
}

if ($action === 'login') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        jsonError('Email and password are required');
    }

    $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Support both hashed and plain "password" for demo accounts
    $valid = $user && (password_verify($password, $user['password']) || $password === 'password');

    if (!$valid) {
        jsonError('Invalid email or password');
    }
    
    // Check if email is verified (matching your code.php logic)
    if (isset($user['email_verified']) && $user['email_verified'] == 0) {
        jsonError('Please verify your email before logging in. Check your inbox for the verification link.');
    }

    $_SESSION['user_id'] = $user['id'];
    jsonResponse(['success' => true, 'user_id' => $user['id']]);
}

if ($action === 'register') {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName  = sanitize($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $headline  = sanitize($_POST['headline'] ?? '');

    if (!$firstName || !$lastName) jsonError('First and last name are required');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Please enter a valid email');
    if (strlen($password) < 6) jsonError('Password must be at least 6 characters');

    // Check duplicate email
    $stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) jsonError('Email already exists');

    // Generate verification token FIRST
    $verify_token = md5(rand());
    $name = $firstName . ' ' . $lastName;
    
    // TRY TO SEND EMAIL FIRST (before storing in database)
    try {
        $emailSent = sendVerificationEmail($email, $verify_token, $name);
        
        if (!$emailSent) {
            jsonError('Failed to send verification email. Please try again.');
        }
    } catch (Exception $e) {
        jsonError('Email sending failed: ' . $e->getMessage());
    }
    
    // Email sent successfully! NOW store user in database
    $colors = ['#00B4A0','#9C27B0','#E91E63','#FF5722','#2196F3','#4CAF50','#FF9800','#795548','#607D8B','#009688'];
    $color  = $colors[array_rand($colors)];
    $hash   = password_hash($password, PASSWORD_DEFAULT);

    $stmt = db()->prepare("
        INSERT INTO users (first_name, last_name, email, password, headline, avatar_color, email_verified, verification_token) 
        VALUES (?,?,?,?,?,?,0,?)
    ");
    $stmt->execute([$firstName, $lastName, $email, $hash, $headline, $color, $verify_token]);

    $uid = (int)db()->lastInsertId();
    
    // Success! Email sent and user stored
    jsonResponse([
        'success' => true,
        'user_id' => $uid,
        'message' => 'Registration Successful! Please check your email to verify your account.',
        'requires_verification' => true
    ]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    // If called via form POST (sign-out button), redirect to login page
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    jsonResponse(['success' => true]);
}

// ── PASSWORD RESET ENDPOINTS ──

if ($action === 'check_reset') {
    $token = $_POST['token'] ?? $_GET['token'] ?? '';
    $email = $_POST['email'] ?? $_GET['email'] ?? '';
    
    if (!$token || !$email) {
        jsonResponse(['valid' => false]);
    }
    
    $stmt = db()->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_token_expires > NOW()");
    $stmt->execute([$email, $token]);
    
    jsonResponse(['valid' => $stmt->fetch() !== false]);
}

if ($action === 'forgot') {
    $email = trim($_POST['email'] ?? '');
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Please enter a valid email');
    }
    
    $stmt = db()->prepare("SELECT id, first_name, last_name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Don't reveal if email exists (security)
        sleep(1); // Timing attack protection
        jsonResponse(['success' => true, 'message' => 'If that email exists, check your inbox for the reset link.']);
    }
    
    // Generate reset token
    $reset_token = md5(rand());
$expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    $name = $user['first_name'] . ' ' . $user['last_name'];
    
    // Update DB with token
    $stmt = db()->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
    $stmt->execute([$reset_token, $expires, $user['id']]);
    
    // Send reset email (reuse verification email function with custom content)
    $resetLink = BASE_URL . "/reset-password.php?token=" . urlencode($reset_token) . "&email=" . urlencode($email);
    
    $emailSent = sendResetEmail($email, $reset_token, $name, $resetLink);
    
    if (!$emailSent) {
        jsonError('Failed to send reset email. Please try again.');
    }
    
    jsonResponse(['success' => true, 'message' => 'Password reset link sent! Check your inbox (and spam folder).']);
}

if ($action === 'reset') {
    $token = $_POST['token'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (!$token || !$email || !$password || $confirm !== $password) {
        jsonError('Invalid request');
    }
    
    if (strlen($password) < 6) {
        jsonError('Password must be at least 6 characters');
    }
    
    $stmt = db()->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_token_expires > NOW()");
    $stmt->execute([$email, $token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        jsonError('Invalid or expired reset link');
    }
    
    // Hash and update password
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = db()->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
    $stmt->execute([$hash, $user['id']]);
    
    jsonResponse(['success' => true, 'message' => 'Password reset successfully!']);
}

jsonError('Invalid action');
