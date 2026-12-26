<?php
require_once __DIR__ . '/config.php';
requireLogin();
$me = currentUser();
$ini = userInitials($me);

// Unread counts
$stmt = db()->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0");
$stmt->execute([$me['id']]);
$unreadMsgs = (int)$stmt->fetchColumn();

$stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
$stmt->execute([$me['id']]);
$unreadNotifs = (int)$stmt->fetchColumn();

$stmt = db()->prepare("SELECT COUNT(*) FROM connections WHERE addressee_id=? AND status='pending'");
$stmt->execute([$me['id']]);
$pendingConns = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ConnectPro — Professional Network</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
</head>
<body>

<!-- INLINE SVG SYMBOLS -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <symbol id="ico-logo" viewBox="0 0 36 36"><path d="M4 4h12v12H4z" fill="currentColor"/><path d="M20 4h12v12H20z" fill="currentColor" opacity=".5"/><path d="M4 20h12v12H4z" fill="currentColor" opacity=".5"/><path d="M20 20h12v12H20z" fill="currentColor"/></symbol>
  <symbol id="ico-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></symbol>
  <symbol id="ico-net" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
  <symbol id="ico-job" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></symbol>
  <symbol id="ico-msg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></symbol>
  <symbol id="ico-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></symbol>
  <symbol id="ico-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
  <symbol id="ico-srch" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></symbol>
  <symbol id="ico-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></symbol>
  <symbol id="ico-like" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></symbol>
  <symbol id="ico-cm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></symbol>
  <symbol id="ico-rep" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></symbol>
  <symbol id="ico-snd" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></symbol>
  <symbol id="ico-photo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></symbol>
  <symbol id="ico-map" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></symbol>
  <symbol id="ico-bk" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m19 21-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></symbol>
  <symbol id="ico-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></symbol>
  <symbol id="ico-edit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></symbol>
  <symbol id="ico-out" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></symbol>
  <symbol id="ico-set" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></symbol>
  <symbol id="ico-clk" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></symbol>
  <symbol id="ico-$" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></symbol>
  <symbol id="ico-att" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></symbol>
  <symbol id="ico-vcall" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></symbol>
</svg>

<!-- TOPBAR -->
<header class="topbar" id="topbar">
  <div class="tlogo" onclick="APP.nav('feed')">
    <svg width="22" height="22" style="color:var(--teal)"><use href="#ico-logo"/></svg>
    <span>Connect<span style="color:var(--teal)">Pro</span></span>
  </div>

  <div class="srch">
    <svg class="srch-icon"><use href="#ico-srch"/></svg>
    <input type="text" id="srch-inp" placeholder="Search people, jobs…" oninput="APP.search(this.value)" autocomplete="off">
    <div class="sdrop" id="sdrop"></div>
  </div>

  <nav class="snav">
    <div class="nb" id="nb-feed" onclick="APP.nav('feed')"><svg><use href="#ico-home"/></svg><span>Home</span></div>
    <div class="nb" id="nb-network" onclick="APP.nav('network')">
      <svg><use href="#ico-net"/></svg><span>Network</span>
      <?php if ($pendingConns > 0): ?><span class="nbadge"><?= $pendingConns ?></span><?php endif; ?>
    </div>
    <div class="nb" id="nb-jobs" onclick="APP.nav('jobs')"><svg><use href="#ico-job"/></svg><span>Jobs</span></div>
    <div class="nb" id="nb-recent-jobs" onclick="APP.nav('recent-jobs')"><svg><use href="#ico-bk"/></svg><span>Recent Jobs</span></div>
    <div class="nb" id="nb-messaging" onclick="APP.nav('messaging')">
      <svg><use href="#ico-msg"/></svg><span>Messaging</span>
      <span class="nbadge" id="msg-badge" <?= $unreadMsgs ? '' : 'style="display:none"' ?>><?= $unreadMsgs ?></span>
    </div>
    <div class="nb" id="nb-notif" onclick="APP.toggleNotifs()" style="position:relative">
      <svg><use href="#ico-bell"/></svg><span>Alerts</span>
      <span class="nbadge" id="notif-badge" <?= $unreadNotifs ? '' : 'style="display:none"' ?>><?= $unreadNotifs ?></span>
      <div class="ndrop" id="ndrop"></div>
    </div>
  </nav>

  <!-- Profile avatar + dropdown — vertically centered in topbar -->
  <div class="tav-wrap" id="tav-wrap">
    <div class="tav" id="tav" onclick="APP.toggleProfile()"
         style="background:<?= htmlspecialchars($me['avatar_color']) ?>;color:#fff"
         title="<?= htmlspecialchars($me['first_name'] . ' ' . $me['last_name']) ?>">
      <?php if ($me['avatar']): ?>
        <img src="<?= UPLOAD_URL ?>avatars/<?= htmlspecialchars($me['avatar']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
      <?php else: ?>
        <?= $ini ?>
      <?php endif; ?>
    </div>
    <!-- Profile dropdown -->
    <div class="pdrop" id="pdrop">
      <!-- User summary header -->
      <div class="pd-hd">
        <div class="pd-hd-av" style="background:<?= htmlspecialchars($me['avatar_color']) ?>;color:#fff">
          <?php if ($me['avatar']): ?>
            <img src="<?= UPLOAD_URL ?>avatars/<?= htmlspecialchars($me['avatar']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
          <?php else: ?>
            <?= $ini ?>
          <?php endif; ?>
        </div>
        <div class="pd-hd-info">
          <div class="n"><?= htmlspecialchars($me['first_name'] . ' ' . $me['last_name']) ?></div>
          <div class="s"><?= htmlspecialchars(substr($me['headline'] ?? 'ConnectPro Member', 0, 52)) ?></div>
        </div>
      </div>
      <a class="pd-view-btn" onclick="APP.nav('profile');APP.closeDrops()">View Profile</a>
      <div class="pd-div"></div>
      <div class="pd-item" onclick="APP.nav('profile');APP.closeDrops()">
        <svg width="15" height="15"><use href="#ico-user"/></svg>My Profile
      </div>
      <div class="pd-item" onclick="APP.nav('jobs');APP.closeDrops()">
        <svg width="15" height="15"><use href="#ico-job"/></svg>Jobs
      </div>
      <div class="pd-item" onclick="APP.nav('settings');APP.closeDrops()">
        <svg width="15" height="15"><use href="#ico-set"/></svg>Settings & Privacy
      </div>
      <div class="pd-div"></div>
      <!-- Sign Out — clearly styled as a destructive action -->
      <div class="pd-item pd-signout" onclick="APP.logout()">
        <svg width="15" height="15"><use href="#ico-out"/></svg>Sign Out
      </div>
    </div>
  </div>

  <!-- Mobile menu toggle -->
  <button class="mobile-menu-btn" onclick="document.getElementById('snav-mobile').classList.toggle('open')">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
</header>

<!-- Mobile nav -->
<nav class="snav-mobile" id="snav-mobile">
  <div class="snm-item" onclick="APP.nav('feed')"><svg width="18" height="18"><use href="#ico-home"/></svg> Home</div>
  <div class="snm-item" onclick="APP.nav('network')"><svg width="18" height="18"><use href="#ico-net"/></svg> Network</div>
  <div class="snm-item" onclick="APP.nav('jobs')"><svg width="18" height="18"><use href="#ico-job"/></svg> Jobs</div>
  <div class="snm-item" onclick="APP.nav('messaging')"><svg width="18" height="18"><use href="#ico-msg"/></svg> Messaging</div>
  <div class="snm-item" onclick="APP.nav('profile')"><svg width="18" height="18"><use href="#ico-user"/></svg> Profile</div>
  <div class="snm-item" onclick="APP.logout()"><svg width="18" height="18"><use href="#ico-out"/></svg> Sign Out</div>
</nav>

<!-- APP BODY -->
<main class="abody" id="abody">
  <aside class="lsb" id="lsb">
    <div class="card sb-profile-card">
      <!-- Banner with avatar overlapping its bottom edge -->
      <div class="pcb" style="background:linear-gradient(135deg,<?= $me['avatar_color'] ?>,<?= $me['avatar_color'] ?>88)">
        <div class="scav" onclick="APP.nav('profile')" style="background:<?= $me['avatar_color'] ?>;color:#fff">
          <?php if ($me['avatar']): ?>
            <img src="<?= UPLOAD_URL ?>avatars/<?= htmlspecialchars($me['avatar']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
          <?php else: ?>
            <?= $ini ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="pci">
        <div class="pcn" onclick="APP.nav('profile')"><?= htmlspecialchars($me['first_name'] . ' ' . $me['last_name']) ?></div>
        <div class="pch"><?= htmlspecialchars(substr($me['headline'] ?? '', 0, 65)) ?></div>
        <div class="pcs">
          <div class="sr"><span class="l">Profile viewers</span><span class="v" id="sb-views"><?= $me['profile_views'] ?></span></div>
          <div class="sr"><span class="l">Post impressions</span><span class="v" id="sb-imp">—</span></div>
          <div class="sr" onclick="APP.nav('network')" style="cursor:pointer"><span class="l">Connections</span><span class="v" id="sb-conn"><?= formatCount($me['connections_count']) ?></span></div>
        </div>
      </div>
    </div>

    <div class="card">
      <ul class="lnav">
        <li class="lni active" id="lni-feed" onclick="APP.nav('feed')"><svg width="17" height="17"><use href="#ico-home"/></svg>Feed</li>
        <li class="lni" id="lni-profile" onclick="APP.nav('profile')"><svg width="17" height="17"><use href="#ico-user"/></svg>My Profile</li>
        <li class="lni" id="lni-network" onclick="APP.nav('network')"><svg width="17" height="17"><use href="#ico-net"/></svg>Network</li>
        <li class="lni" id="lni-jobs" onclick="APP.nav('jobs')"><svg width="17" height="17"><use href="#ico-job"/></svg>Jobs</li>
        <li class="lni" id="lni-messaging" onclick="APP.nav('messaging')"><svg width="17" height="17"><use href="#ico-msg"/></svg>Messaging</li>
      </ul>
    </div>
  </aside>

  <div id="mc"></div>

  <aside class="rsb" id="rsb"></aside>
</main>

<!-- POST MODAL -->
<div class="moverlay" id="pmod" onclick="if(event.target===this)APP.closePM()">
  <div class="modal">
    <div class="mhd">
      <h3>Create a post</h3>
      <button class="mcl" onclick="APP.closePM()"><svg width="17" height="17"><use href="#ico-x"/></svg></button>
    </div>
    <div class="mbody">
      <div style="display:flex;gap:10px;margin-bottom:13px;align-items:center">
        <div style="width:42px;height:42px;border-radius:50%;background:<?= $me['avatar_color'] ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0"><?= $ini ?></div>
        <div>
          <div style="font-weight:700;font-size:.93rem"><?= htmlspecialchars($me['first_name'] . ' ' . $me['last_name']) ?></div>
          <select id="post-vis" style="font-size:.76rem;color:var(--text3);border:1px solid var(--border);border-radius:13px;padding:2px 8px;background:var(--bg);margin-top:3px">
            <option value="public">🌐 Anyone</option>
            <option value="connections">🔗 Connections only</option>
          </select>
        </div>
      </div>
      <textarea id="pta" class="pta" placeholder="What do you want to talk about?" rows="5" oninput="document.getElementById('psub').disabled=this.value.trim().length===0"></textarea>
      <div id="pm-img-preview" style="margin-top:8px;display:none">
        <img id="pm-img" style="max-height:180px;border-radius:8px;object-fit:cover">
        <button onclick="APP.removePostImg()" style="margin-left:8px;color:var(--red);font-size:.8rem">Remove</button>
      </div>
      <input type="file" id="pm-file" accept="image/*" style="display:none" onchange="APP.previewPostImg(this)">
    </div>
    <div class="mft">
      <div style="display:flex;gap:3px;margin-right:auto">
        <button class="cact" style="flex:none;padding:7px 9px" onclick="document.getElementById('pm-file').click()">
          <svg width="16" height="16" style="color:#0A66C2"><use href="#ico-photo"/></svg>
        </button>
        <button class="cact" style="flex:none;padding:7px 9px;font-size:1.1rem" onclick="APP.addEmoji()">😊</button>
      </div>
      <button class="bsec" onclick="APP.closePM()">Discard</button>
      <button class="bteal" id="psub" onclick="APP.submitPost()" disabled>Post</button>
    </div>
  </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<!-- DATA INJECTED FOR JS -->
<script>
const ME = <?= json_encode([
  'id'            => (int)$me['id'],
  'name'          => $me['first_name'] . ' ' . $me['last_name'],
  'first_name'    => $me['first_name'],
  'last_name'     => $me['last_name'],
  'headline'      => $me['headline'] ?? '',
  'about'         => $me['about'] ?? '',
  'location'      => $me['location'] ?? '',
  'avatar'        => $me['avatar'] ?? '',
  'avatar_color'  => $me['avatar_color'],
  'ini'           => $ini,
  'conns'         => (int)$me['connections_count'],
  'open_to_work'  => (bool)$me['open_to_work'],
  'user_type'     => $me['user_type'] ?? 'job_seeker',
]) ?>;
const BASE_URL = '<?= BASE_URL ?>';
</script>

<!-- SESSION / AUTH VALIDATION -->
<script>
(function() {
  /* ── Auth Guard: check session validity every 45 seconds ── */
  var SESSION_CHECK_INTERVAL = 45000;
  var isShowingAuthModal = false;

  function checkSession() {
    fetch(BASE_URL + '/api/auth.php?action=check', { credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(function(d) {
        if (!d.authenticated && !isShowingAuthModal) {
          showSessionModal();
        }
      })
      .catch(function() { /* network error – silently ignore */ });
  }

  /* Run immediately on page load and then on interval */
  checkSession();
  setInterval(checkSession, SESSION_CHECK_INTERVAL);

  /* Also check whenever the tab becomes visible (copy-paste to new tab scenario) */
  document.addEventListener('visibilitychange', function() {
    if (document.visibilityState === 'visible') checkSession();
  });

  /* ── Session-expired modal ── */
  function showSessionModal() {
    isShowingAuthModal = true;
    /* Build overlay */
    var overlay = document.createElement('div');
    overlay.id  = 'auth-guard-overlay';
    overlay.style.cssText = [
      'position:fixed','inset:0','z-index:9999',
      'background:rgba(13,27,42,.75)','backdrop-filter:blur(6px)',
      'display:flex','align-items:center','justify-content:center','padding:20px',
      'animation:fi .25s ease'
    ].join(';');

    var box = document.createElement('div');
    box.style.cssText = [
      'background:#fff','border-radius:18px','padding:36px 32px','max-width:420px',
      'width:100%','text-align:center','box-shadow:0 24px 60px rgba(0,0,0,.25)',
      'animation:su .3s cubic-bezier(.4,0,.2,1)'
    ].join(';');

    /* Lock icon */
    box.innerHTML = [
      '<div style="width:64px;height:64px;border-radius:50%;background:var(--teal-light,#E0F7F5);',
        'display:flex;align-items:center;justify-content:center;margin:0 auto 18px">',
        '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--teal,#00B4A0)" stroke-width="2">',
          '<rect x="3" y="11" width="18" height="11" rx="2"/>',
          '<path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        '</svg>',
      '</div>',
      '<h2 style="font-family:var(--fh,serif);font-size:1.45rem;color:var(--navy,#0D1B2A);margin-bottom:10px">',
        'Session Expired',
      '</h2>',
      '<p style="font-size:.9rem;color:var(--text3,#6B7585);line-height:1.6;margin-bottom:24px">',
        'Your login session has ended or you are not signed in on this tab. ',
        'Please sign in again to continue.',
      '</p>',
      '<button id="auth-guard-btn" style="',
        'width:100%;padding:13px;background:var(--teal,#00B4A0);color:#fff;border:none;',
        'border-radius:9px;font-size:.95rem;font-weight:700;cursor:pointer;',
        'font-family:var(--fb,sans-serif);transition:background .2s">',
        '🔐 Sign In',
      '</button>',
      '<p style="margin-top:14px;font-size:.78rem;color:var(--text3,#6B7585)">',
        'Any unsaved changes on this page will be lost.',
      '</p>'
    ].join('');

    overlay.appendChild(box);
    document.body.appendChild(overlay);

    /* Hover effect */
    var btn = document.getElementById('auth-guard-btn');
    btn.addEventListener('mouseover',  function() { this.style.background = 'var(--teal2,#00907F)'; });
    btn.addEventListener('mouseout',   function() { this.style.background = 'var(--teal,#00B4A0)'; });

    /* Clicking "Sign In" redirects to login */
    btn.addEventListener('click', function() {
      window.location.href = BASE_URL + '/index.php';
    });

    /* Clicking outside the box also redirects */
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) window.location.href = BASE_URL + '/index.php';
    });
  }
})();
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
