<?php
require_once __DIR__ . '/config.php';

$token = $_GET['token'] ?? '';
$message = '';
$success = false;

if ($token) {
    // Find user with this token 
    $stmt = db()->prepare("
        SELECT id, first_name, email, email_verified
        FROM users 
        WHERE verification_token = ?
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $message = 'Invalid verification link.';
    } elseif ($user['email_verified'] == 1) {
        $message = 'Email already verified! You can now log in.';
        $success = true;
    } else {
        // Verify the email
        $update = db()->prepare("
            UPDATE users 
            SET email_verified = 1
            WHERE id = ?
        ");
        $update->execute([$user['id']]);
        
        $success = true;
        $message = 'Email verified successfully! You can now log in.';
        
        // Auto-login the user after verification
        $_SESSION['user_id'] = $user['id'];
    }
} else {
    $message = 'No verification token provided.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Email Verification | ConnectPro</title>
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
.verify-card{background:var(--surface);border-radius:var(--radius-lg);padding:40px;max-width:480px;width:100%;text-align:center;box-shadow:var(--shadow-lg)}
.verify-icon{font-size:4rem;margin-bottom:20px}
.verify-icon.success{color:#16A34A}
.verify-icon.error{color:#DC2626}
h1{font-family:var(--fh);font-size:1.8rem;color:var(--navy);margin-bottom:12px}
p{color:var(--text2);line-height:1.6;margin-bottom:24px}
.btn{display:inline-block;padding:12px 32px;background:var(--teal);color:#fff;text-decoration:none;border-radius:24px;font-weight:600;transition:background .2s}
.btn:hover{background:var(--teal2)}
.resend-link{color:var(--teal);text-decoration:none;font-size:.9rem}
.resend-link:hover{text-decoration:underline}
</style>
</head>
<body>
<div class="verify-card">
    <?php if ($success): ?>
        <div class="verify-icon success">✅</div>
        <h1>Email Verified!</h1>
        <p>Your email has been successfully verified. You're being redirected to your dashboard...</p>
        <a href="<?= BASE_URL ?>/app.php" class="btn">Go to Dashboard</a>
        <script>
            setTimeout(() => window.location.href = '<?= BASE_URL ?>/app.php', 3000);
        </script>
    <?php else: ?>
        <div class="verify-icon error">❌</div>
        <h1>Verification Failed</h1>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="<?= BASE_URL ?>/index.php" class="btn">Back to Login</a>
        <p style="margin-top:20px">
            <a href="<?= BASE_URL ?>/resend-verification.php" class="resend-link">Resend verification email</a>
        </p>
    <?php endif; ?>
</div>
</body>
</html>
