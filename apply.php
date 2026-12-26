<?php
require_once __DIR__ . '/config.php';
requireLogin();

$me = currentUser();
$jobId = (int)($_GET['job_id'] ?? 0);

if (!$jobId) {
    header('Location: ' . BASE_URL . '/app.php');
    exit;
}

// Fetch job details
$stmt = db()->prepare("
    SELECT j.*, u.first_name, u.last_name, u.avatar, u.avatar_color, u.headline
    FROM jobs j
    LEFT JOIN users u ON u.id = j.poster_id
    WHERE j.id=?
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: ' . BASE_URL . '/app.php');
    exit;
}

// Check if already applied
$check = db()->prepare("SELECT id FROM job_applications WHERE user_id=? AND job_id=?");
$check->execute([$me['id'], $jobId]);
$alreadyApplied = $check->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Apply - <?= htmlspecialchars($job['title']) ?> | ConnectPro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<style>
.apply-page{max-width:900px;margin:0 auto;padding:40px 20px}
.apply-header{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:24px}
.apply-job-title{font-size:1.8rem;font-weight:700;color:var(--navy);margin-bottom:8px}
.apply-company{font-size:1.1rem;color:var(--text2);margin-bottom:16px}
.apply-meta{display:flex;gap:16px;flex-wrap:wrap;font-size:.85rem;color:var(--text3)}
.apply-form-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px}
.apply-form-card h2{font-size:1.3rem;font-weight:700;margin-bottom:20px;color:var(--navy)}
.upload-box{border:2px dashed var(--border);border-radius:8px;padding:24px;text-align:center;margin-bottom:16px;cursor:pointer;transition:all .2s}
.upload-box:hover{border-color:var(--teal);background:var(--teal-light)}
.upload-box input{display:none}
.upload-label{font-size:.88rem;font-weight:600;color:var(--text2);margin-bottom:4px}
.upload-hint{font-size:.75rem;color:var(--text3)}
.already-applied{background:var(--teal-light);border:1px solid var(--teal);border-radius:var(--radius);padding:16px;text-align:center;color:var(--teal2);font-weight:600}
.poster-info{display:flex;align-items:center;gap:12px;margin-top:20px;padding-top:20px;border-top:1px solid var(--border)}
.poster-info .av{width:48px;height:48px;border-radius:50%;overflow:hidden}
</style>
</head>
<body>

<div class="apply-page">
  <div class="apply-header">
    <div class="apply-job-title"><?= htmlspecialchars($job['title']) ?></div>
    <div class="apply-company"><?= htmlspecialchars($job['company']) ?></div>
    <div class="apply-meta">
      <span>📍 <?= htmlspecialchars($job['location']) ?></span>
      <span>💼 <?= $job['job_type'] ?></span>
      <?php if ($job['salary']): ?>
        <span>💰 <?= htmlspecialchars($job['salary']) ?></span>
      <?php endif; ?>
      <span>👥 <?= $job['applicants'] ?> applicants</span>
    </div>
    
    <?php if ($job['poster_id']): ?>
    <div class="poster-info">
      <div class="av" style="background:<?= $job['avatar_color'] ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem">
        <?php if ($job['avatar']): ?>
          <img src="<?= UPLOAD_URL ?>avatars/<?= htmlspecialchars($job['avatar']) ?>" style="width:100%;height:100%;object-fit:cover">
        <?php else: ?>
          <?= strtoupper(substr($job['first_name'], 0, 1) . substr($job['last_name'], 0, 1)) ?>
        <?php endif; ?>
      </div>
      <div>
        <div style="font-weight:600;font-size:.9rem"><?= htmlspecialchars($job['first_name'] . ' ' . $job['last_name']) ?></div>
        <div style="font-size:.78rem;color:var(--text3)"><?= htmlspecialchars($job['headline'] ?? 'Job Poster') ?></div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="apply-form-card">
    <?php if ($alreadyApplied): ?>
      <div class="already-applied">✅ You have already applied to this position</div>
      <div style="text-align:center;margin-top:20px">
        <a href="<?= BASE_URL ?>/app.php" class="btn-prim">Back to Jobs</a>
      </div>
    <?php else: ?>
      <h2>Submit Your Application</h2>
      
      <form id="apply-form" enctype="multipart/form-data">
        <input type="hidden" name="action" value="apply_detailed">
        <input type="hidden" name="job_id" value="<?= $jobId ?>">
        
        <div class="form-row">
          <div class="fg">
            <label>Full Name</label>
            <input type="text" value="<?= htmlspecialchars($me['first_name'] . ' ' . $me['last_name']) ?>" readonly style="background:var(--bg)">
          </div>
        </div>
        
        <div class="form-row">
          <div class="fg">
            <label>Email</label>
            <input type="email" value="<?= htmlspecialchars($me['email']) ?>" readonly style="background:var(--bg)">
          </div>
        </div>
        
        <div class="form-row">
          <label class="upload-label">Resume / CV (PDF, DOC) *</label>
          <div class="upload-box" onclick="document.getElementById('resume-upload').click()">
            <input type="file" id="resume-upload" name="resume" accept=".pdf,.doc,.docx" required onchange="showFileName(this, 'resume-name')">
            <div style="font-size:2rem;margin-bottom:8px">📄</div>
            <div class="upload-label">Click to upload resume</div>
            <div class="upload-hint" id="resume-name">PDF, DOC, DOCX (Max 5MB)</div>
          </div>
        </div>
        
        <div class="form-row">
          <label class="upload-label">Photo (Optional)</label>
          <div class="upload-box" onclick="document.getElementById('photo-upload').click()">
            <input type="file" id="photo-upload" name="photo" accept="image/*" onchange="showFileName(this, 'photo-name')">
            <div style="font-size:2rem;margin-bottom:8px">📷</div>
            <div class="upload-label">Upload a professional photo</div>
            <div class="upload-hint" id="photo-name">JPG, PNG (Max 5MB)</div>
          </div>
        </div>
        
        <div class="form-row">
          <div class="fg">
            <label>Cover Letter</label>
            <textarea name="cover_letter" rows="6" placeholder="Why are you a great fit for this role?"></textarea>
          </div>
        </div>
        
        <button type="submit" class="btn-prim" id="submit-btn">Submit Application</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<script>
const BASE_URL = '<?= BASE_URL ?>';

function showFileName(input, targetId) {
  const file = input.files[0];
  const el = document.getElementById(targetId);
  if (file) el.textContent = '✓ ' + file.name;
}

document.getElementById('apply-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('submit-btn');
  btn.disabled = true;
  btn.textContent = 'Submitting...';
  
  const fd = new FormData(e.target);
  
  try {
    const res = await fetch(BASE_URL + '/api/jobs.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    });
    
    const data = await res.json();
    
    if (data.success) {
      alert('✅ ' + data.message);
      window.location.href = BASE_URL + '/app.php';
    } else {
      alert('⚠️ ' + (data.error || 'Failed to submit application'));
      btn.disabled = false;
      btn.textContent = 'Submit Application';
    }
  } catch (err) {
    alert('⚠️ Network error. Please try again.');
    btn.disabled = false;
    btn.textContent = 'Submit Application';
  }
});
</script>
</body>
</html>
