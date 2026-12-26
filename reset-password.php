<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password - ConnectPro</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Serif+Display&display=swap" rel="stylesheet">

<style>
:root {
  --teal:#0A66C2;
  --teal2:#004182;
  --navy:#1C1C1C;
  --text:#1C1C1C;
  --text2:#555;
  --bg:#F3F2EE;
  --surface:#fff;
  --border:#E0DDD8;
  --radius:12px;
  --shadow:0 4px 24px rgba(0,0,0,.12);
}

* {
  box-sizing:border-box;
  margin:0;
  padding:0;
}

body {
  font-family:'DM Sans',sans-serif;
  background:var(--bg);
  color:var(--text);
  display:flex;
  align-items:center;
  min-height:100vh;
  padding:20px;
}

.lp-container {
  max-width:420px;
  margin:0 auto;
  width:100%;
}

.lp-card {
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  padding:40px 32px;
}

.lp-logo {
  display:flex;
  align-items:center;
  gap:12px;
  font-family:'DM Serif Display',serif;
  font-size:1.5rem;
  color:var(--teal);
  margin-bottom:8px;
}

.lp-title {
  font-size:1.6rem;
  font-weight:700;
  text-align:center;
  margin-bottom:8px;
}

.lp-subtitle {
  font-size:.95rem;
  color:var(--text2);
  margin-bottom:28px;
  text-align:center;
}

.status-msg {
  padding:20px;
  border-radius:8px;
  margin:20px 0;
  text-align:center;
  display:none;
}

.status-msg.valid {
  background:rgba(34,197,94,.1);
  border:1px solid #86EFAC;
  color:#059669;
}

.status-msg.invalid {
  background:rgba(220,38,38,.1);
  border:1px solid #FECACA;
  color:#DC2626;
}

.fg {
  margin-bottom:16px;
}

.fg input {
  width:100%;
  padding:14px;
  border:1.5px solid var(--border);
  border-radius:8px;
}

.lp-submit {
  width:100%;
  padding:14px;
  border-radius:8px;
  background:var(--teal);
  color:#fff;
  border:none;
  font-weight:700;
  cursor:pointer;
}

.lp-submit:hover {
  background:var(--teal2);
}

.lp-back {
  text-align:center;
  margin-top:24px;
}

.lp-toast {
  position:fixed;
  bottom:24px;
  left:50%;
  transform:translateX(-50%);
  background:#1C1C1C;
  color:#fff;
  padding:12px 24px;
  border-radius:24px;
  opacity:0;
}

.lp-toast.show {
  opacity:1;
}
</style>
</head>

<body>

<div class="lp-container">
  <div class="lp-card">

    <div class="lp-logo">
      ConnectPro
    </div>

    <h1 class="lp-title">Reset your password</h1>
    <p class="lp-subtitle" id="page-subtitle">Enter your new password below</p>

    <div id="invalid-msg" class="status-msg invalid">
      Invalid or expired reset link.
    </div>

    <!-- <div id="valid-msg" class="status-msg valid">
      Token verified! You can now set your new password.
    </div> -->

    <form id="reset-form" onsubmit="return resetPassword(event)">
      <input type="hidden" id="token" name="token">
      <input type="hidden" id="email" name="email">
      <input type="hidden" name="action" value="reset">

      <div class="fg">
        <input type="password" id="password" placeholder="New Password" required>
      </div>

      <div class="fg">
        <input type="password" id="confirm" placeholder="Confirm Password" required>
      </div>

      <button type="submit" class="lp-submit" id="submit-btn">
        Reset Password
      </button>
    </form>

    <div class="lp-back">
      <a href="index.php">← Back to sign in</a>
    </div>

  </div>
</div>

<div id="toast" class="lp-toast"></div>

<script>
const params = new URLSearchParams(window.location.search);
const token = params.get('token');
const email = params.get('email');

if (!token || !email) {
  document.getElementById('invalid-msg').style.display = 'block';
} else {
  document.getElementById('valid-msg').style.display = 'block';
  document.getElementById('reset-form').style.display = 'block';

  document.getElementById('token').value = token;
  document.getElementById('email').value = email;
}

async function resetPassword(e) {
  e.preventDefault();

  const pwd1 = password.value;
  const pwd2 = confirm.value;

  if (pwd1 !== pwd2) {
    showToast('Passwords do not match');
    return;
  }

  const res = await fetch('api/auth.php', {
    method: 'POST',
    body: new FormData(e.target)
  });

  const data = await res.json();

  if (data.success) {
    showToast('Password reset successful');
    setTimeout(() => location.href='index.php', 2000);
  } else {
    showToast(data.message);
  }
}

function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'),3000);
}
</script>

</body>
</html>