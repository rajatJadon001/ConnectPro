<?php
require_once __DIR__ . '/config.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } else {
        // Find unverified user
        $stmt = db()->prepare("SELECT id, first_name, email FROM users WHERE email = ? AND email_verified = 0");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate new token
            $token = generateVerificationToken();
            $expires = date('Y-m-d H:i:s', time() + 86400);
            
            $update = db()->prepare("UPDATE users SET verification_token = ?, verification_token_expires = ? WHERE id = ?");
            $update->execute([$token, $expires, $user['id']]);
            
            // Send email
            sendVerificationEmail($user['email'], $token, $user['first_name']);
            
            $success = true;
            $message = 'Verification email sent! Please check your inbox.';
        } else {
            $message = 'No unverified account found with this email.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resend Verification | ConnectPro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{
  --teal:#0A66C2;--teal2:#004182;--teal-light:#EBF3FE;
  --navy:#1C1C1C;--text:#1C1C1C;--text2:#555;--text3:#888;
  --bg:#F3F2EE;--surface:#fff;--border:#E0DDD8;
  --radius:8px;--radius-lg:12px;
  --shadow:0 2px 8px rgba(0,0,0,.08);--shadow-lg:0 4px 24px rgba(0,0,0,.12);
  --fb:'DM Sans',system-ui,sans-serif;--fh:'DM Serif Display',serif;
}
body{font-family:var(--fb);background:var(--navy);display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
.card{background:var(--surface);border-radius:var(--radius-lg);padding:40px;max-width:420px;width:100%;box-shadow:var(--shadow-lg)}
h1{font-family:var(--fh);font-size:1.6rem;color:var(--navy);margin-bottom:10px}
p{color:var(--text2);line-height:1.6;margin-bottom:20px;font-size:.9rem}
.fg{margin-bottom:16px}
label{display:block;font-size:.85rem;font-weight:600;color:var(--text2);margin-bottom:6px}
input{width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:.9rem;font-family:var(--fb)}
input:focus{outline:none;border-color:var(--teal)}
.btn{width:100%;padding:12px;background:var(--teal);color:#fff;border:none;border-radius:8px;font-weight:600;font-size:.9rem;cursor:pointer;transition:background .2s}
.btn:hover{background:var(--teal2)}
.alert{padding:12px;border-radius:8px;margin-bottom:16px;font-size:.85rem}
.alert-success{background:#D1FAE5;color:#065F46;border:1px solid #10B981}
.alert-error{background:#FEE2E2;color:#991B1B;border:1px solid #DC2626}
.back-link{display:block;text-align:center;margin-top:16px;color:var(--teal);text-decoration:none;font-size:.85rem}
.back-link:hover{text-decoration:underline}
</style>
</head>
<body>
<div class="card">
    <h1>Resend Verification Email</h1>
    <p>Enter your email address and we'll send you a new verification link.</p>
    
    <?php if ($message): ?>
        <div class="alert <?= $success ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="fg">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="you@example.com" required>
        </div>
        <button type="submit" class="btn">Send Verification Email</button>
    </form>
    
    <a href="<?= BASE_URL ?>/index.php" class="back-link">← Back to Login</a>
</div>
</body>
</html>
