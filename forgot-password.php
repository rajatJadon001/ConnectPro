<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - ConnectPro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
:root{--teal:#0A66C2;--teal2:#004182;--navy:#1C1C1C;--text:#1C1C1C;--text2:#555;--bg:#F3F2EE;--surface:#fff;--border:#E0DDD8;--radius:12px;--shadow:0 4px 24px rgba(0,0,0,.12);}
* {box-sizing:border-box;margin:0;padding:0}body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text)}
.lp-container{max-width:400px;margin:60px auto;padding:0 20px}
.lp-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);padding:40px 32px}
.lp-logo{display:flex;align-items:center;gap:12px;font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--teal);margin-bottom:8px}
.lp-logo svg{width:32px;height:32px}
.lp-title{font-size:1.6rem;font-weight:700;color:var(--navy);margin-bottom:8px}
.lp-subtitle{font-size:.95rem;color:var(--text2);margin-bottom:28px;line-height:1.5}
.fg{margin-bottom:16px}
.fg label{display:block;font-size:.82rem;font-weight:600;color:var(--text2);margin-bottom:6px}
.fg input{width:100%;padding:14px 16px;border:1.5px solid var(--border);border-radius:8px;font-size:.92rem;color:var(--text);transition:border-color .15s}
.fg input:focus{outline:none;border-color:var(--teal)}
.lp-submit{width:100%;padding:14px;border-radius:8px;background:var(--teal);color:#fff;font-size:.95rem;font-weight:700;border:none;cursor:pointer;transition:background .15s;margin-top:8px}
.lp-submit:hover{background:var(--teal2)}
.lp-submit:disabled{opacity:.6;cursor:not-allowed}
.lp-back{text-align:center;margin-top:24px;font-size:.88rem}
.lp-back a{color:var(--teal);font-weight:600;text-decoration:none}
.lp-back a:hover{text-decoration:underline}
.lp-toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);background:var(--navy);color:#fff;padding:12px 24px;border-radius:24px;font-size:.88rem;font-weight:500;z-index:1000;opacity:0;transition:all .3s;white-space:nowrap;max-width:90vw}
.lp-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.lp-toast.ok{background:#16A34A}
.lp-toast.err{background:#DC2626}
@media(max-width:480px){.lp-card{padding:32px 24px}.lp-container{margin:40px 16px}}
</style>
</head>
<body>
<div class="lp-container">
  <div class="lp-card">
    <div class="lp-logo">
      <svg viewBox="0 0 36 36" fill="none"><path d="M4 4h12v12H4z" fill="#0A66C2"/><path d="M20 4h12v12H20z" fill="#0A66C2" opacity=".45"/><path d="M4 20h12v12H4z" fill="#0A66C2" opacity=".45"/><path d="M20 20h12v12H20z" fill="#0A66C2"/></svg>
      ConnectPro
    </div>
    <h1 class="lp-title">Forgot your password?</h1>
    <p class="lp-subtitle">Enter your email address and we'll send you a link to reset your password.</p>
    
    <form id="forgot-form" onsubmit="return forgotPassword(event)">
      <div class="fg">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter your email address" required>
        <input type="hidden" name="action" value="forgot">
      </div>
      <button type="submit" class="lp-submit" id="submit-btn">Send Reset Link</button>
    </form>
    
    <div class="lp-back">
      <a href="index.php">← Back to sign in</a>
    </div>
  </div>
</div>

<div id="toast" class="lp-toast"></div>

<script>
async function forgotPassword(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('submit-btn');
  const email = document.getElementById('email').value.trim();
  
  btn.disabled = true;
  btn.textContent = 'Sending...';
  
  try {
    const res = await fetch('api/auth.php', {
      method: 'POST',
      body: new FormData(form)
    });
    const data = await res.json();
    
    if (data.success) {
      showToast('✅ Check your email for the password reset link!', true);
      form.reset();
    } else {
      showToast(data.error || 'Something went wrong', false);
    }
  } catch (err) {
    showToast('Network error. Please try again.', false);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Send Reset Link';
  }
}

function showToast(msg, isOk = false) {
  const toast = document.getElementById('toast');
  toast.textContent = msg;
  toast.className = `lp-toast show ${isOk ? 'ok' : 'err'}`;
  setTimeout(() => toast.className = 'lp-toast', 4000);
}
</script>
</body>
</html>
