<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$me     = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ────────────────── GET CONVERSATIONS LIST ──────────────────
if ($action === 'conversations') {
    $stmt = db()->prepare("
        SELECT 
            u.id, u.first_name, u.last_name, u.avatar, u.avatar_color,
            m.content AS last_message, m.created_at AS last_time, m.sender_id,
            (SELECT COUNT(*) FROM messages WHERE sender_id=u.id AND receiver_id=? AND is_read=0) AS unread_count
        FROM users u
        JOIN messages m ON m.id = (
            SELECT id FROM messages 
            WHERE (sender_id=? AND receiver_id=u.id) OR (sender_id=u.id AND receiver_id=?)
            ORDER BY created_at DESC LIMIT 1
        )
        WHERE u.id != ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$me['id'], $me['id'], $me['id'], $me['id']]);
    $convs = $stmt->fetchAll();
    foreach ($convs as &$c) {
        $c['ini']      = strtoupper(substr($c['first_name'],0,1).substr($c['last_name'],0,1));
        $c['time_ago'] = timeAgo($c['last_time']);
        $c['is_me']    = $c['sender_id'] == $me['id'];
    }
    jsonResponse(['conversations' => $convs]);
}

// ────────────────── GET MESSAGES WITH USER ──────────────────
if ($action === 'messages') {
    $uid    = (int)($_GET['user_id'] ?? 0);
    $offset = (int)($_GET['offset'] ?? 0);
    if (!$uid) jsonError('Invalid user');

    // Mark as read
    db()->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0")->execute([$uid, $me['id']]);

    $stmt = db()->prepare("
        SELECT m.*, u.first_name, u.last_name, u.avatar, u.avatar_color
        FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.created_at DESC LIMIT 50 OFFSET ?
    ");
    $stmt->execute([$me['id'],$uid,$uid,$me['id'],$offset]);
    $msgs = array_reverse($stmt->fetchAll());

    foreach ($msgs as &$m) {
        $m['ini']      = strtoupper(substr($m['first_name'],0,1).substr($m['last_name'],0,1));
        $m['time_ago'] = timeAgo($m['created_at']);
        $m['is_me']    = $m['sender_id'] == $me['id'];
    }

    // Get user info
    $stmt = db()->prepare("SELECT id, first_name, last_name, headline, avatar, avatar_color FROM users WHERE id=?");
    $stmt->execute([$uid]);
    $other = $stmt->fetch();
    if ($other) $other['ini'] = strtoupper(substr($other['first_name'],0,1).substr($other['last_name'],0,1));

    jsonResponse(['messages' => $msgs, 'other_user' => $other]);
}

// ────────────────── SEND MESSAGE ──────────────────
if ($action === 'send') {
    $uid     = (int)($_POST['user_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    if (!$uid || !$content) jsonError('Missing data');
    if ($uid == $me['id']) jsonError('Cannot message yourself');
    if (strlen($content) > 2000) jsonError('Message too long');

    // Verify user exists
    $stmt = db()->prepare("SELECT id, first_name, last_name FROM users WHERE id=?");
    $stmt->execute([$uid]);
    if (!$stmt->fetch()) jsonError('User not found');

    db()->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?,?,?)")->execute([$me['id'], $uid, $content]);
    $mid = (int)db()->lastInsertId();

    addNotification($uid, $me['id'], 'message', "<strong>{$me['first_name']} {$me['last_name']}</strong> sent you a message", $mid);

    jsonResponse([
        'success'    => true,
        'message_id' => $mid,
        'content'    => htmlspecialchars($content),
        'time_ago'   => 'Just now',
        'is_me'      => true,
        'ini'        => userInitials($me),
        'avatar_color' => $me['avatar_color'],
        'avatar'     => $me['avatar'],
    ]);
}

// ────────────────── POLL NEW MESSAGES (real-time) ──────────────────
if ($action === 'poll') {
    $uid      = (int)($_GET['user_id']   ?? 0);
    $since_id = (int)($_GET['since_id']  ?? 0);
    if (!$uid) jsonError('Invalid user');

    // Mark incoming as read while chat is open
    db()->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0")->execute([$uid, $me['id']]);

    $stmt = db()->prepare("
        SELECT m.id, m.sender_id, m.content, m.created_at, m.is_read,
               u.first_name, u.last_name, u.avatar, u.avatar_color
        FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE ((m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?))
          AND m.id > ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$me['id'], $uid, $uid, $me['id'], $since_id]);
    $msgs = $stmt->fetchAll();
    foreach ($msgs as &$m) {
        $m['ini']     = strtoupper(substr($m['first_name'],0,1).substr($m['last_name'],0,1));
        $m['time_ago'] = timeAgo($m['created_at']);
        $m['is_me']   = $m['sender_id'] == $me['id'];
    }
    jsonResponse(['messages' => $msgs]);
}


if ($action === 'unread_count') {
    $stmt = db()->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0");
    $stmt->execute([$me['id']]);
    jsonResponse(['count' => (int)$stmt->fetchColumn()]);
}

// ────────────────── NOTIFICATIONS ──────────────────
if ($action === 'notifications') {
    $stmt = db()->prepare("
        SELECT n.*, u.first_name, u.last_name, u.avatar, u.avatar_color
        FROM notifications n
        LEFT JOIN users u ON u.id = n.actor_id
        WHERE n.user_id=?
        ORDER BY n.created_at DESC LIMIT 30
    ");
    $stmt->execute([$me['id']]);
    $notifs = $stmt->fetchAll();
    foreach ($notifs as &$n) {
        $n['time_ago'] = timeAgo($n['created_at']);
        if ($n['actor_id']) $n['ini'] = strtoupper(substr($n['first_name'],0,1).substr($n['last_name'],0,1));
    }
    jsonResponse(['notifications' => $notifs]);
}

// ────────────────── MARK NOTIFICATIONS READ ──────────────────
if ($action === 'mark_read') {
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$me['id']]);
    jsonResponse(['success' => true]);
}

// ────────────────── JOBS ──────────────────
if ($action === 'jobs') {
    $filter = $_GET['filter'] ?? 'all';
    $q      = sanitize($_GET['q'] ?? '');

    $where = ['j.is_active=1'];
    $params = [];

    if ($filter === 'remote') { $where[] = "j.location LIKE '%Remote%'"; }
    elseif ($filter === 'fulltime') { $where[] = "j.job_type='Full-time'"; }
    elseif ($filter === 'senior') { $where[] = "j.level IN ('Senior','Staff','Manager','Director','VP')"; }
    elseif ($filter === 'saved') {
        $where[] = "j.id IN (SELECT job_id FROM saved_jobs WHERE user_id=?)";
        $params[] = $me['id'];
    }

    if ($q) { $where[] = "(j.title LIKE ? OR j.company LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }

    $sql  = "SELECT j.*, (SELECT 1 FROM saved_jobs WHERE user_id={$me['id']} AND job_id=j.id) AS is_saved, DATEDIFF(NOW(),j.created_at) AS days_ago FROM jobs j WHERE " . implode(' AND ', $where) . " ORDER BY j.created_at DESC LIMIT 20";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();
    jsonResponse(['jobs' => $jobs]);
}

// ────────────────── SAVE JOB ──────────────────
if ($action === 'save_job') {
    $jid = (int)($_POST['job_id'] ?? 0);
    $cur = db()->prepare("SELECT id FROM saved_jobs WHERE user_id=? AND job_id=?");
    $cur->execute([$me['id'], $jid]);
    if ($cur->fetch()) {
        db()->prepare("DELETE FROM saved_jobs WHERE user_id=? AND job_id=?")->execute([$me['id'], $jid]);
        jsonResponse(['success'=>true,'saved'=>false]);
    } else {
        db()->prepare("INSERT INTO saved_jobs (user_id,job_id) VALUES (?,?)")->execute([$me['id'],$jid]);
        jsonResponse(['success'=>true,'saved'=>true]);
    }
}

// ────────────────── APPLY JOB ──────────────────
if ($action === 'apply_job') {
    $jid = (int)($_POST['job_id'] ?? 0);
    $cur = db()->prepare("SELECT id FROM job_applications WHERE user_id=? AND job_id=?");
    $cur->execute([$me['id'], $jid]);
    if ($cur->fetch()) jsonError('Already applied');
    db()->prepare("INSERT INTO job_applications (user_id,job_id) VALUES (?,?)")->execute([$me['id'],$jid]);
    db()->prepare("UPDATE jobs SET applicants=applicants+1 WHERE id=?")->execute([$jid]);
    jsonResponse(['success'=>true]);
}

jsonError('Invalid action');
