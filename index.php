<?php
require_once __DIR__ . '/config.php';
if (isLoggedIn() && !isset($_GET['page'])) {
    header('Location: ' . BASE_URL . '/app.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ConnectPro — Find your dream job and build your career</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --teal:#0A66C2;--teal2:#004182;--teal-light:#EBF3FE;
  --navy:#1C1C1C;--text:#1C1C1C;--text2:#555;--text3:#888;
  --bg:#F3F2EE;--surface:#fff;--border:#E0DDD8;
  --radius:8px;--radius-lg:12px;
  --shadow:0 2px 8px rgba(0,0,0,.08);--shadow-lg:0 4px 24px rgba(0,0,0,.12);
  --fb:'DM Sans',system-ui,sans-serif;--fh:'DM Serif Display',serif;
}
html{scroll-behavior:smooth;font-size:15px}
body{font-family:var(--fb);background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
button{font-family:var(--fb);cursor:pointer;border:none;outline:none}
input,select,textarea{font-family:var(--fb)}

/* ── Topbar ── */
.lp-nav{background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:100;height:52px;display:flex;align-items:center;padding:0 20px;gap:16px}
.lp-logo{display:flex;align-items:center;gap:8px;font-family:var(--fh);font-size:1.4rem;color:var(--teal);font-weight:700;flex-shrink:0}
.lp-logo svg{width:28px;height:28px}
.lp-nav-links{display:flex;align-items:center;gap:6px;margin-left:auto}
.lp-nav-links a{font-size:.85rem;color:var(--text2);padding:7px 14px;border-radius:24px;font-weight:500;transition:background .15s}
.lp-nav-links a:hover{background:var(--bg);color:var(--navy)}
.lp-btn-sign{padding:7px 18px;border:1.5px solid var(--teal);border-radius:24px;font-size:.85rem;font-weight:600;color:var(--teal);background:transparent;transition:all .15s}
.lp-btn-sign:hover{background:var(--teal-light)}
.lp-btn-join{padding:7px 18px;border-radius:24px;font-size:.85rem;font-weight:700;color:#fff;background:var(--teal);transition:background .15s}
.lp-btn-join:hover{background:var(--teal2)}

/* ── Hero ── */
.lp-hero{background:var(--surface);padding:36px 24px 0;display:flex;align-items:flex-end;gap:0;max-width:1128px;margin:0 auto}
.lp-hero-text{flex:1;padding-bottom:40px}
.lp-hero-text h1{font-family:var(--fh);font-size:2.8rem;line-height:1.18;color:#8B4513;margin-bottom:24px}
.lp-hero-text h1 em{color:#C68642;font-style:italic}
.lp-hero-img{width:380px;flex-shrink:0;align-self:flex-end}
.lp-hero-img img{width:100%;display:block}

/* Hero form card */
.lp-hero-form{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px 24px;max-width:400px;box-shadow:var(--shadow)}
.lp-hero-form h2{font-size:1.25rem;font-weight:700;margin-bottom:16px;color:var(--navy)}
.lp-btn-google{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:11px;border:1.5px solid var(--border);border-radius:24px;font-size:.9rem;font-weight:600;background:#fff;color:var(--navy);transition:background .15s;margin-bottom:14px}
.lp-btn-google:hover{background:var(--bg)}
.lp-btn-google svg{width:18px;height:18px;flex-shrink:0}
.lp-or{display:flex;align-items:center;gap:8px;color:var(--text3);font-size:.82rem;margin:14px 0}
.lp-or::before,.lp-or::after{content:'';flex:1;height:1px;background:var(--border)}
.lp-inp{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:24px;font-size:.88rem;color:var(--text);background:#fff;transition:border .15s;margin-bottom:10px}
.lp-inp:focus{outline:none;border-color:var(--teal)}
.lp-btn-agree{width:100%;padding:11px;border-radius:24px;background:var(--teal);color:#fff;font-size:.9rem;font-weight:700;margin-top:4px;transition:background .15s}
.lp-btn-agree:hover{background:var(--teal2)}
.lp-join-note{font-size:.74rem;color:var(--text3);margin-top:12px;line-height:1.5;text-align:center}
.lp-join-note a{color:var(--teal);font-weight:600}
.lp-signin-link{text-align:center;margin-top:16px;font-size:.85rem;color:var(--text2)}
.lp-signin-link a{color:var(--teal);font-weight:700}

/* ── Section common ── */
.lp-section{max-width:1128px;margin:0 auto;padding:36px 24px}
.lp-section-title{font-size:1.25rem;font-weight:700;color:var(--navy);margin-bottom:18px}
.lp-section-sub{font-size:.88rem;color:var(--text3);margin-top:4px;margin-bottom:18px}

/* ── Tag chips ── */
.lp-chips{display:flex;flex-wrap:wrap;gap:8px}
.lp-chip{padding:7px 16px;border:1.5px solid var(--border);border-radius:24px;font-size:.82rem;font-weight:600;background:var(--surface);color:var(--text2);cursor:pointer;transition:all .15s}
.lp-chip:hover{border-color:var(--teal);color:var(--teal);background:var(--teal-light)}
.lp-chip.featured{background:var(--teal-light);border-color:var(--teal);color:var(--teal)}
.lp-show-more{margin-top:12px}
.lp-show-more button{background:none;border:none;color:var(--teal);font-size:.85rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:4px;padding:4px 0}
.lp-show-more button:hover{text-decoration:underline}

/* ── Full-width CTA banners ── */
.lp-banner{padding:48px 24px;text-align:center}
.lp-banner h2{font-family:var(--fh);font-size:2rem;color:var(--navy);margin-bottom:16px}
.lp-banner p{font-size:.95rem;color:var(--text2);margin-bottom:22px;max-width:560px;margin-left:auto;margin-right:auto;line-height:1.6}
.lp-banner-btn{display:inline-block;padding:13px 32px;border-radius:24px;border:1.5px solid var(--navy);font-size:.9rem;font-weight:700;color:var(--navy);background:transparent;transition:all .15s;cursor:pointer}
.lp-banner-btn:hover{background:var(--navy);color:#fff}
.lp-banner-teal{background:linear-gradient(135deg,#EBF3FE 0%,#dbeafe 100%)}
.lp-banner-teal h2{color:var(--teal2)}
.lp-banner-teal .lp-banner-btn{border-color:var(--teal);color:var(--teal)}
.lp-banner-teal .lp-banner-btn:hover{background:var(--teal);color:#fff}
.lp-banner-amber{background:linear-gradient(135deg,#FEF9EC 0%,#FEF3C7 100%)}
.lp-banner-gray{background:var(--surface)}

/* ── Soft section divider ── */
.lp-divider{border:none;border-top:1px solid var(--border);margin:0}

/* ── Games row ── */
.lp-games{display:flex;gap:10px;flex-wrap:wrap}
.lp-game-chip{padding:8px 20px;border:1.5px solid var(--border);border-radius:24px;font-size:.82rem;font-weight:600;background:var(--surface);cursor:pointer;transition:all .15s;color:var(--text2)}
.lp-game-chip:hover{border-color:var(--teal);color:var(--teal)}

/* ── Open to Work banner ── */
.lp-otw{background:linear-gradient(90deg,#f0fdf4 0%,#dcfce7 100%);border-radius:var(--radius-lg);padding:28px 32px;display:flex;align-items:center;gap:32px;flex-wrap:wrap}
.lp-otw-text h3{font-size:1.15rem;font-weight:700;color:#166534;margin-bottom:6px}
.lp-otw-text p{font-size:.86rem;color:#166534;opacity:.85;line-height:1.5;max-width:480px}
.lp-otw-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.lp-otw-chip{padding:6px 14px;border:1.5px solid #166534;border-radius:24px;font-size:.78rem;font-weight:600;color:#166534;background:transparent;cursor:pointer}
.lp-otw-chip:hover{background:#166534;color:#fff}

/* ── Who is LinkedIn for ── */
.lp-who{display:flex;gap:40px;align-items:center;flex-wrap:wrap}
.lp-who-text{flex:1;min-width:260px}
.lp-who-text h2{font-family:var(--fh);font-size:2rem;color:var(--navy);margin-bottom:20px}
.lp-who-links{display:flex;flex-direction:column;gap:4px}
.lp-who-link{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border);font-size:.92rem;color:var(--text2);cursor:pointer;transition:color .15s}
.lp-who-link:hover{color:var(--teal)}
.lp-who-link svg{width:18px;height:18px;opacity:.5}
.lp-who-img{width:320px;flex-shrink:0;border-radius:var(--radius-lg);overflow:hidden}
.lp-who-img img{width:100%;display:block}

/* ── Chase dream section ── */
.lp-chase{background:var(--navy);padding:60px 24px;text-align:center}
.lp-chase h2{font-family:var(--fh);font-size:2.2rem;color:#fff;margin-bottom:10px}
.lp-chase h2 em{color:#F5A623;font-style:italic}
.lp-chase p{color:rgba(255,255,255,.65);font-size:.92rem;margin-bottom:22px}
.lp-chase-btn{display:inline-block;padding:12px 32px;border-radius:24px;background:var(--teal);color:#fff;font-size:.92rem;font-weight:700;cursor:pointer;transition:background .15s}
.lp-chase-btn:hover{background:var(--teal2)}

/* ── Footer ── */
.lp-footer{background:var(--surface);border-top:1px solid var(--border);padding:40px 24px 24px}
.lp-footer-inner{max-width:1128px;margin:0 auto}
.lp-footer-logo{display:flex;align-items:center;gap:8px;font-family:var(--fh);font-size:1.3rem;color:var(--teal);margin-bottom:24px}
.lp-footer-cols{display:flex;gap:32px;flex-wrap:wrap;margin-bottom:28px}
.lp-footer-col h4{font-size:.8rem;font-weight:700;color:var(--navy);margin-bottom:10px}
.lp-footer-col a{display:block;font-size:.78rem;color:var(--text3);margin-bottom:6px;transition:color .15s}
.lp-footer-col a:hover{color:var(--teal)}
.lp-footer-bottom{display:flex;align-items:center;gap:16px;flex-wrap:wrap;border-top:1px solid var(--border);padding-top:16px;font-size:.75rem;color:var(--text3)}
.lp-footer-bottom a{color:var(--text3)}
.lp-footer-bottom a:hover{text-decoration:underline}

/* ── Auth modal ── */
.lp-modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .25s}
.lp-modal-overlay.open{opacity:1;pointer-events:all}
.lp-modal{background:#fff;border-radius:var(--radius-lg);padding:32px 28px;width:100%;max-width:400px;box-shadow:var(--shadow-lg);transform:translateY(20px);transition:transform .25s}
.lp-modal-overlay.open .lp-modal{transform:translateY(0)}
.lp-modal h2{font-size:1.3rem;font-weight:700;margin-bottom:6px;color:var(--navy)}
.lp-modal p{font-size:.83rem;color:var(--text3);margin-bottom:20px}
.lp-modal-tabs{display:flex;border-bottom:2px solid var(--border);margin-bottom:22px}
.lp-modal-tab{flex:1;padding:9px;text-align:center;font-size:.88rem;font-weight:600;color:var(--text3);cursor:pointer;border-bottom:2.5px solid transparent;margin-bottom:-2px;transition:all .15s}
.lp-modal-tab.active{color:var(--teal);border-bottom-color:var(--teal)}
.mform{display:none;flex-direction:column;gap:10px}
.mform.active{display:flex}
.fg label{display:block;font-size:.78rem;font-weight:600;color:var(--text2);margin-bottom:4px}
.fg input{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:.88rem;color:var(--text);transition:border .15s}
.fg input:focus{outline:none;border-color:var(--teal)}
.name-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.lp-modal-submit{padding:12px;border-radius:8px;background:var(--teal);color:#fff;font-size:.9rem;font-weight:700;border:none;cursor:pointer;transition:background .15s;margin-top:4px}
.lp-modal-submit:hover{background:var(--teal2)}
.lp-modal-submit:disabled{opacity:.6;cursor:not-allowed}
.lp-modal-ft{text-align:center;font-size:.8rem;color:var(--text3);margin-top:10px}
.lp-modal-ft a{color:var(--teal);font-weight:600;cursor:pointer}
.lp-modal-close{position:absolute;top:14px;right:16px;width:30px;height:30px;display:flex;align-items:center;justify-content:center;border-radius:50%;cursor:pointer;color:var(--text3);font-size:1.2rem;background:none;border:none;transition:background .15s}
.lp-modal-close:hover{background:var(--bg)}
.lp-modal-wrap{position:relative}
.auth-forgot{display:block;font-size:.78rem;color:var(--teal);text-align:right;margin-bottom:4px;margin-top:-4px}

/* Toast */
.auth-toast{position:fixed;bottom:22px;left:50%;transform:translateX(-50%) translateY(18px);background:var(--navy);color:#fff;padding:10px 20px;border-radius:22px;font-size:.84rem;font-weight:500;z-index:2000;opacity:0;transition:all .3s ease;pointer-events:none;white-space:nowrap}
.auth-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.auth-toast.ok{background:#16A34A}
.auth-toast.err{background:#DC2626}

/* ── Responsive ── */
@media(max-width:768px){
  .lp-hero{flex-direction:column-reverse;padding:0 16px}
  .lp-hero-img{width:100%}
  .lp-hero-text h1{font-size:2rem;padding-top:24px}
  .lp-hero-form{max-width:100%;margin-top:20px;box-shadow:none;border:none;padding:0 0 24px}
  .lp-nav-links a:not(.lp-btn-sign):not(.lp-btn-join){display:none}
  .lp-who{flex-direction:column}
  .lp-who-img{width:100%}
  .lp-footer-cols{gap:20px}
  .lp-chase h2{font-size:1.7rem}
}
@media(max-width:480px){
  .lp-section{padding:28px 16px}
  .lp-hero-text h1{font-size:1.7rem}
  .lp-banner h2{font-size:1.5rem}
  .name-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>

<!-- ── Navbar ── -->
<nav class="lp-nav">
  <div class="lp-logo">
    <svg viewBox="0 0 36 36" fill="none"><path d="M4 4h12v12H4z" fill="#0A66C2"/><path d="M20 4h12v12H20z" fill="#0A66C2" opacity=".45"/><path d="M4 20h12v12H4z" fill="#0A66C2" opacity=".45"/><path d="M20 20h12v12H20z" fill="#0A66C2"/></svg>
    ConnectPro
  </div>
  <div class="lp-nav-links">
    <a href="#articles">Articles</a>
    <a href="#jobs">Jobs</a>
    <a href="#people">People</a>
    <a href="#learning">Learning</a>
    <a href="#" class="lp-btn-sign" onclick="openModal('login');return false">Sign in</a>
    <a href="#" class="lp-btn-join" onclick="openModal('register');return false">Join now</a>
  </div>
</nav>

<!-- ── Hero ── -->
<div style="background:var(--surface);border-bottom:1px solid var(--border)">
  <div class="lp-hero">
    <div class="lp-hero-text">
      <h1>Find your dream<br>job and build<br><em>your career</em></h1>
      <div class="lp-hero-form">
        <button class="lp-btn-google" onclick="openModal('register')">
          <svg viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
          Continue with Google
        </button>
        <div class="lp-or">or</div>
        <input class="lp-inp" type="email" id="hero-email" placeholder="Email or phone">
        <button class="lp-btn-agree" onclick="heroSignup()">Agree &amp; Join</button>
        <div class="lp-join-note">By clicking Agree &amp; Join, you agree to ConnectPro's <a href="#">User Agreement</a>, <a href="#">Privacy Policy</a>, and <a href="#">Cookie Policy</a>.</div>
        <div class="lp-signin-link">Already on ConnectPro? <a href="#" onclick="openModal('login');return false">Sign in</a></div>
      </div>
    </div>
    <div class="lp-hero-img">
      <!-- Professional illustration using CSS art -->
      <svg viewBox="0 0 380 420" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:block">
        <!-- Background blob -->
        <ellipse cx="280" cy="200" rx="180" ry="200" fill="#EBF3FE" opacity=".7"/>
        <!-- Person silhouette -->
        <circle cx="280" cy="110" r="48" fill="#C68642"/>
        <path d="M220 280 Q280 240 340 280 L350 420 H210 Z" fill="#1C3A6B"/>
        <!-- Shirt -->
        <path d="M235 260 Q280 245 325 260 L320 340 H240 Z" fill="#0A66C2"/>
        <!-- Face features -->
        <circle cx="268" cy="105" r="5" fill="#8B4513" opacity=".6"/>
        <circle cx="292" cy="105" r="5" fill="#8B4513" opacity=".6"/>
        <path d="M272 118 Q280 124 288 118" stroke="#8B4513" stroke-width="2" stroke-linecap="round" fill="none"/>
        <!-- Floating cards -->
        <rect x="20" y="80" width="140" height="72" rx="10" fill="#fff" filter="drop-shadow(0 4px 12px rgba(0,0,0,.12))"/>
        <circle cx="44" cy="110" r="14" fill="#0A66C2"/>
        <text x="44" y="115" fill="#fff" font-size="10" font-weight="700" text-anchor="middle" font-family="sans-serif">AK</text>
        <rect x="64" y="100" width="82" height="6" rx="3" fill="#E2E8F0"/>
        <rect x="64" y="112" width="60" height="5" rx="2.5" fill="#CBD5E1"/>
        <rect x="64" y="122" width="70" height="5" rx="2.5" fill="#EBF3FE"/>
        <rect x="20" y="32" width="60" height="30" rx="8" fill="#16A34A"/>
        <text x="50" y="51" fill="#fff" font-size="9" font-weight="700" text-anchor="middle" font-family="sans-serif">Hired!</text>
        <!-- Second card -->
        <rect x="18" y="180" width="130" height="60" rx="10" fill="#fff" filter="drop-shadow(0 4px 12px rgba(0,0,0,.10))"/>
        <rect x="30" y="194" width="60" height="6" rx="3" fill="#0A66C2" opacity=".7"/>
        <rect x="30" y="206" width="90" height="5" rx="2.5" fill="#E2E8F0"/>
        <rect x="30" y="217" width="75" height="5" rx="2.5" fill="#E2E8F0"/>
        <circle cx="128" cy="200" r="12" fill="#F5A623" opacity=".9"/>
        <text x="128" y="205" fill="#fff" font-size="10" font-weight="700" text-anchor="middle" font-family="sans-serif">+</text>
        <!-- Third card bottom right -->
        <rect x="190" y="310" width="150" height="68" rx="10" fill="#fff" filter="drop-shadow(0 4px 12px rgba(0,0,0,.10))"/>
        <rect x="205" y="325" width="80" height="6" rx="3" fill="#E2E8F0"/>
        <rect x="205" y="337" width="110" height="5" rx="2.5" fill="#EBF3FE"/>
        <rect x="205" y="349" width="60" height="5" rx="2.5" fill="#E2E8F0"/>
        <rect x="205" y="363" width="50" height="16" rx="8" fill="#0A66C2"/>
        <text x="230" y="375" fill="#fff" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">Apply</text>
      </svg>
    </div>
  </div>
</div>

<!-- ── Explore collaborative articles ── -->
<div id="articles" style="background:var(--surface);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-section-title">Explore collaborative articles</div>
    <div class="lp-section-sub">We're using community knowledge in a new way. Experts add insights directly into each article, started with the help of AI.</div>
    <div class="lp-chips">
      <div class="lp-chip featured">Technology</div>
      <div class="lp-chip">Public Administration</div>
      <div class="lp-chip">Healthcare</div>
      <div class="lp-chip">Engineering</div>
      <div class="lp-chip">IT Services</div>
      <div class="lp-chip">Sustainability</div>
      <div class="lp-chip">Business Administration</div>
      <div class="lp-chip">Finance</div>
      <div class="lp-chip">Mental Health</div>
    </div>
    <div class="lp-show-more"><button onclick="this.parentElement.style.display='none'">Show all <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg></button></div>
  </div>
</div>

<!-- ── Find the right job ── -->
<div id="jobs" style="background:var(--bg);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-section-title">Find the right job or internship for you</div>
    <div class="lp-chips">
      <div class="lp-chip">Engineering</div>
      <div class="lp-chip">Business Development</div>
      <div class="lp-chip">Finance</div>
      <div class="lp-chip">Administrative Assistant</div>
      <div class="lp-chip">Retail Associate</div>
      <div class="lp-chip">Customer Service</div>
      <div class="lp-chip">Operations</div>
      <div class="lp-chip">Information Technology</div>
      <div class="lp-chip">Marketing</div>
      <div class="lp-chip">Human Resources</div>
    </div>
    <div class="lp-show-more"><button onclick="this.parentElement.style.display='none'">Show all <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg></button></div>
  </div>
</div>

<!-- ── Post your job banner ── -->
<div class="lp-banner lp-banner-teal">
  <h2>Post your job for millions of people to see</h2>
  <button class="lp-banner-btn" onclick="openModal('register')">Post a job</button>
</div>

<hr class="lp-divider">

<!-- ── Discover software tools ── -->
<div style="background:var(--surface);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-section-title">Discover the best software tools</div>
    <div class="lp-section-sub">Connect with buyers who have first-hand experience to find the best products for you.</div>
    <div class="lp-chips">
      <div class="lp-chip">E-Commerce Software</div>
      <div class="lp-chip">CRM Software</div>
      <div class="lp-chip">Human Resources Management System</div>
      <div class="lp-chip">Project Management Software</div>
      <div class="lp-chip">Anti-Virus Software</div>
      <div class="lp-chip">Social Networking Software</div>
      <div class="lp-chip">Desktop Publishing Software</div>
    </div>
    <div class="lp-show-more"><button onclick="this.parentElement.style.display='none'">Show all <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg></button></div>
  </div>
</div>

<!-- ── Keep your mind sharp ── -->
<div style="background:var(--bg);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-section-title">Keep your mind sharp with games</div>
    <div class="lp-section-sub">Take a break and reconnect with your network through quick daily games.</div>
    <div class="lp-games">
      <div class="lp-game-chip">♟ Tango</div>
      <div class="lp-game-chip">🔢 Zip</div>
      <div class="lp-game-chip">🧩 Queens</div>
      <div class="lp-game-chip">🎯 Pinpoint</div>
      <div class="lp-game-chip">🔑 Crossword</div>
    </div>
  </div>
</div>

<!-- ── Open to Work ── -->
<div style="background:var(--surface);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-otw">
      <div class="lp-otw-text">
        <h3>Let the right people know you're open to work</h3>
        <p>With the Open To Work feature, you can privately tell recruiters or publicly share with the ConnectPro community that you are looking for new job opportunities.</p>
        <div class="lp-otw-chips">
          <div class="lp-otw-chip">Software Developer</div>
          <div class="lp-otw-chip">Marketing Manager</div>
          <div class="lp-otw-chip">Sales Representative</div>
          <div class="lp-otw-chip">Data Analyst</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ── Connect with people ── -->
<div class="lp-banner lp-banner-gray" style="border-bottom:1px solid var(--border)">
  <h2>Connect with people who can help</h2>
  <button class="lp-banner-btn" onclick="openModal('register')">Find people you know</button>
</div>

<hr class="lp-divider">

<!-- ── Learn the skills ── -->
<div style="background:var(--bg);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-section-title">Learn the skills you need to succeed</div>
    <div class="lp-section-sub">Choose a topic to learn about</div>
    <div class="lp-chips">
      <div class="lp-chip">Leadership & Management</div>
      <div class="lp-chip">Data Science</div>
      <div class="lp-chip">Digital Marketing</div>
      <div class="lp-chip">UX Design</div>
      <div class="lp-chip">Software Development</div>
      <div class="lp-chip">Communication</div>
      <div class="lp-chip">Project Management</div>
      <div class="lp-chip">Financial Analysis</div>
    </div>
  </div>
</div>

<!-- ── Who is ConnectPro for ── -->
<div style="background:var(--surface);border-bottom:1px solid var(--border)">
  <div class="lp-section">
    <div class="lp-who">
      <div class="lp-who-text">
        <h2>Who is ConnectPro for?</h2>
        <p style="font-size:.88rem;color:var(--text3);margin-bottom:18px">Anyone looking to advance their professional life.</p>
        <div class="lp-who-links">
          <div class="lp-who-link" onclick="openModal('register')">
            <span>Find a coworker or teammate</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </div>
          <div class="lp-who-link" onclick="openModal('register')">
            <span>Find a new job</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </div>
          <div class="lp-who-link" onclick="openModal('register')">
            <span>Find a course or training</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </div>
          <div class="lp-who-link" onclick="openModal('register')">
            <span>Find a business partner</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </div>
          <div class="lp-who-link" onclick="openModal('register')">
            <span>Find industry experts</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </div>
        </div>
      </div>
      <div class="lp-who-img">
        <svg viewBox="0 0 320 360" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:block;border-radius:12px">
          <rect width="320" height="360" fill="#F5A623" opacity=".15"/>
          <circle cx="160" cy="120" r="60" fill="#C68642"/>
          <path d="M80 300 Q160 255 240 300 L250 360 H70 Z" fill="#1C3A6B"/>
          <path d="M95 270 Q160 250 225 270 L230 330 H90 Z" fill="#0A66C2"/>
          <circle cx="145" cy="112" r="6" fill="#6B3A10" opacity=".7"/>
          <circle cx="175" cy="112" r="6" fill="#6B3A10" opacity=".7"/>
          <path d="M150 132 Q160 140 170 132" stroke="#6B3A10" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          <!-- Badge -->
          <rect x="20" y="20" width="80" height="32" rx="16" fill="#16A34A"/>
          <text x="60" y="40" fill="#fff" font-size="11" font-weight="700" text-anchor="middle" font-family="sans-serif">Open to Work</text>
        </svg>
      </div>
    </div>
  </div>
</div>

<!-- ── Chase your dream ── -->
<div class="lp-chase">
  <h2>In it to chase<br><em>my dream</em></h2>
  <p>Check your ConnectPro story of finding a new job on ConnectPro</p>
  <button class="lp-chase-btn" onclick="openModal('register')">Join ConnectPro</button>
</div>

<!-- ── Footer ── -->
<footer class="lp-footer">
  <div class="lp-footer-inner">
    <div class="lp-footer-logo">
      <svg width="22" height="22" viewBox="0 0 36 36"><path d="M4 4h12v12H4z" fill="#0A66C2"/><path d="M20 4h12v12H20z" fill="#0A66C2" opacity=".45"/><path d="M4 20h12v12H4z" fill="#0A66C2" opacity=".45"/><path d="M20 20h12v12H20z" fill="#0A66C2"/></svg>
      ConnectPro
    </div>
    <div class="lp-footer-cols">
      <div class="lp-footer-col">
        <h4>General</h4>
        <a href="#">Sign Up</a><a href="#">Help Center</a><a href="#">About</a><a href="#">Press</a><a href="#">Blog</a><a href="#">Careers</a><a href="#">Developers</a>
      </div>
      <div class="lp-footer-col">
        <h4>Browse ConnectPro</h4>
        <a href="#">Learning</a><a href="#">Jobs</a><a href="#">Salary</a><a href="#">Mobile App</a><a href="#">Services</a><a href="#">Products</a><a href="#">Top Companies</a>
      </div>
      <div class="lp-footer-col">
        <h4>Business Solutions</h4>
        <a href="#">Talent</a><a href="#">Marketing</a><a href="#">Sales</a><a href="#">Learning</a><a href="#">Post a Job</a>
      </div>
      <div class="lp-footer-col">
        <h4>Directories</h4>
        <a href="#">Members</a><a href="#">Jobs</a><a href="#">Companies</a><a href="#">Featured</a><a href="#">Learning</a><a href="#">Posts</a><a href="#">Articles</a>
      </div>
    </div>
    <div class="lp-footer-bottom">
      <span>ConnectPro © 2026</span>
      <a href="#">User Agreement</a>
      <a href="#">Privacy Policy</a>
      <a href="#">Cookie Policy</a>
      <a href="#">Copyright Policy</a>
      <a href="#">Brand Policy</a>
      <a href="#">Guest Controls</a>
      <a href="#">Language</a>
    </div>
  </div>
</footer>

<!-- ── Auth Modal ── -->
<div class="lp-modal-overlay" id="modal-overlay" onclick="handleOverlayClick(event)">
  <div class="lp-modal lp-modal-wrap">
    <button class="lp-modal-close" onclick="closeModal()">✕</button>
    <div class="lp-modal-tabs">
      <div class="lp-modal-tab active" id="mtab-login" onclick="switchModal('login')">Sign In</div>
      <div class="lp-modal-tab" id="mtab-register" onclick="switchModal('register')">Join Now</div>
    </div>

    <!-- LOGIN -->
    <form id="mform-login" class="mform active" onsubmit="return ajaxAuth(event,'login')">
      <input type="hidden" name="action" value="login">
      <div class="fg"><label>Email</label><input type="email" name="email" placeholder="Enter your Email ID" required></div>
      <div class="fg"><label>Password</label><input type="password" name="password" placeholder="Enter your Password" required></div>
<a href="forgot-password.php" class="auth-forgot">Forgot password?</a>
      <button type="submit" class="lp-modal-submit">Sign In</button>
      <div class="lp-modal-ft">
        New to ConnectPro? <a onclick="switchModal('register')">Join now</a><br>
        <!-- <a href="<?= BASE_URL ?>/resend-verification.php" style="font-size:.75rem;margin-top:8px;display:inline-block">Resend verification email</a> -->
      </div>
    </form>

    <!-- REGISTER -->
    <form id="mform-register" class="mform" onsubmit="return ajaxAuth(event,'register')">
      <input type="hidden" name="action" value="register">
      <div class="name-grid">
        <div class="fg"><label>First Name</label><input type="text" name="first_name" placeholder="First Name" required></div>
        <div class="fg"><label>Last Name</label><input type="text" name="last_name" placeholder="Last Name" required></div>
      </div>
      <div class="fg"><label>Email</label><input type="email" name="email" placeholder="Enter your email id" required></div>
      <div class="fg"><label>Password</label><input type="password" name="password" placeholder="Create a strong password" required minlength="6"></div>
      <div class="fg"><label>Job Title / Headline</label><input type="text" name="headline" placeholder="Job Title"></div>
      <button type="submit" class="lp-modal-submit">Create Account</button>
      <div class="lp-modal-ft">Already on ConnectPro? <a onclick="switchModal('login')">Sign in</a></div>
    </form>
  </div>
</div>

<div id="auth-toast" class="auth-toast"></div>

<script>
// If already logged in, redirect
(function(){
  fetch('api/auth.php?action=check',{credentials:'same-origin'})
    .then(r=>r.json()).then(d=>{if(d.authenticated)window.location.href='app.php';}).catch(()=>{});
})();

function openModal(tab) {
  document.getElementById('modal-overlay').classList.add('open');
  switchModal(tab || 'login');
  document.body.style.overflow = 'hidden';
}
function closeModal() {
  document.getElementById('modal-overlay').classList.remove('open');
  document.body.style.overflow = '';
}
function handleOverlayClick(e) {
  if (e.target === document.getElementById('modal-overlay')) closeModal();
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

function switchModal(t) {
  document.querySelectorAll('.lp-modal-tab').forEach(el => el.classList.toggle('active', el.id === 'mtab-' + t));
  document.querySelectorAll('.mform').forEach(el => el.classList.toggle('active', el.id === 'mform-' + t));
}

function heroSignup() {
  const email = document.getElementById('hero-email').value.trim();
  openModal('register');
  if (email) setTimeout(() => { const f = document.querySelector('#mform-register [name="email"]'); if(f) f.value = email; }, 100);
}

function showAuthToast(msg, ok=false) {
  const t = document.getElementById('auth-toast');
  t.textContent = msg;
  t.className = 'auth-toast show' + (ok ? ' ok' : ' err');
  setTimeout(() => t.className = 'auth-toast', 3200);
}

async function ajaxAuth(e, type) {
  e.preventDefault();
  const form = e.target;
  const btn  = form.querySelector('button[type="submit"]');
  btn.disabled = true; btn.textContent = 'Please wait…';
  try {
    const res  = await fetch('api/auth.php', { method:'POST', body: new FormData(form) });
    const data = await res.json();
    if (data.success) {
      if (data.requires_verification) {
        // Registration successful but needs email verification (matching your code.php)
        showAuthToast('✅ Registration Successful! Please check your email to verify your account.', true);
        btn.disabled = false;
        btn.textContent = type === 'login' ? 'Sign In' : 'Create Account';
        // Stay on the page - don't redirect (matching your code.php)
      } else {
        // Normal login success
        showAuthToast('Welcome! Redirecting…', true);
        setTimeout(() => window.location.href = 'app.php', 700);
      }
    } else {
      showAuthToast(data.error || 'Something went wrong');
      btn.disabled = false;
      btn.textContent = type === 'login' ? 'Sign In' : 'Create Account';
    }
  } catch {
    showAuthToast('Network error. Please try again.');
    btn.disabled = false;
    btn.textContent = type === 'login' ? 'Sign In' : 'Create Account';
  }
}
</script>
</body>
</html>
