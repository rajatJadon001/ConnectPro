<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$me = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ────────────────── RECENT JOBS (Last 30 days) ──────────────────
if ($action === 'recent_jobs') {
    $limit = min((int)($_GET['limit'] ?? 20), 50);
    
    $stmt = db()->prepare("
        SELECT j.*, u.first_name, u.last_name,
               (SELECT COUNT(*) FROM saved_jobs WHERE user_id=? AND job_id=j.id) AS is_saved,
               DATEDIFF(NOW(), j.created_at) AS days_ago
        FROM jobs j
        LEFT JOIN users u ON u.id = j.poster_id
        WHERE j.is_active=1 AND j.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY j.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$me['id'], $limit]);
    $jobs = $stmt->fetchAll();
    
    jsonResponse(['jobs' => $jobs]);
}

// ────────────────── CREATE JOB POSTING ──────────────────
if ($action === 'create_job') {
    $title       = sanitize($_POST['title'] ?? '');
    $company     = sanitize($_POST['company'] ?? '');
    $location    = sanitize($_POST['location'] ?? '');
    $jobType     = $_POST['job_type'] ?? 'Full-time';
    $level       = $_POST['level'] ?? 'Mid';
    $salary      = sanitize($_POST['salary'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $requirements = sanitize($_POST['requirements'] ?? '');
    $skills      = sanitize($_POST['skills'] ?? '');
    
    if (!$title || !$company) jsonError('Title and company are required');
    
    $stmt = db()->prepare("
        INSERT INTO jobs (poster_id, title, company, location, job_type, level, salary, description, requirements, skills_required, is_active)
        VALUES (?,?,?,?,?,?,?,?,?,?,1)
    ");
    $stmt->execute([$me['id'], $title, $company, $location, $jobType, $level, $salary, $description, $requirements, $skills]);
    
    jsonResponse(['success' => true, 'job_id' => db()->lastInsertId(), 'message' => 'Job posted successfully!']);
}

// ────────────────── MY POSTED JOBS ──────────────────
if ($action === 'my_jobs') {
    $stmt = db()->prepare("
        SELECT id, title, company, location, job_type, salary, applicants, is_active, created_at
        FROM jobs WHERE poster_id=? ORDER BY created_at DESC
    ");
    $stmt->execute([$me['id']]);
    $jobs = $stmt->fetchAll();
    
    foreach ($jobs as &$job) {
        $job['days_ago'] = floor((time() - strtotime($job['created_at'])) / 86400);
    }
    
    jsonResponse(['jobs' => $jobs]);
}

// ────────────────── APPLY WITH DETAILS ──────────────────
if ($action === 'apply_detailed') {
    $jobId = (int)($_POST['job_id'] ?? 0);
    $coverLetter = sanitize($_POST['cover_letter'] ?? '');
    
    if (!$jobId) jsonError('Invalid job');
    
    // Check if already applied
    $check = db()->prepare("SELECT id FROM job_applications WHERE user_id=? AND job_id=?");
    $check->execute([$me['id'], $jobId]);
    if ($check->fetch()) jsonError('You have already applied to this job');
    
    // Handle file uploads (resume, photo)
    $resumeFile = null;
    $photoFile = null;
    
    if (!empty($_FILES['resume'])) {
        $resumeFile = uploadFile($_FILES['resume'], 'resumes');
    }
    if (!empty($_FILES['photo'])) {
        $photoFile = uploadFile($_FILES['photo'], 'application_photos');
    }
    
    // Insert application
    $stmt = db()->prepare("INSERT INTO job_applications (user_id, job_id, status) VALUES (?,?,'applied')");
    $stmt->execute([$me['id'], $jobId]);
    
    // Update applicant count
    db()->prepare("UPDATE jobs SET applicants=applicants+1 WHERE id=?")->execute([$jobId]);
    
    // Notify job poster
    $job = db()->prepare("SELECT poster_id, title, company FROM jobs WHERE id=?");
    $job->execute([$jobId]);
    $jobData = $job->fetch();
    
    if ($jobData && $jobData['poster_id']) {
        addNotification(
            $jobData['poster_id'],
            $me['id'],
            'job_application',
            "<strong>{$me['first_name']} {$me['last_name']}</strong> applied to your job: {$jobData['title']} at {$jobData['company']}",
            $jobId
        );
    }
    
    jsonResponse(['success' => true, 'message' => 'Application submitted successfully!']);
}

jsonError('Invalid action');
