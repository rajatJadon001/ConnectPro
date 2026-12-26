<?php
require_once __DIR__ . '/../config.php';
requireLogin();
$me     = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Report content/user ──
if ($action === 'report') {
    $type   = in_array($_POST['target_type']??'',['user','post','comment']) ? $_POST['target_type'] : null;
    $tid    = (int)($_POST['target_id'] ?? 0);
    $reason = in_array($_POST['reason']??'',['spam','harassment','fake','hate_speech','misinformation','other']) ? $_POST['reason'] : 'spam';
    $desc   = substr(trim($_POST['description'] ?? ''), 0, 500);

    if (!$type || !$tid) jsonError('Invalid report target');
    if ($type === 'user' && $tid === $me['id']) jsonError('Cannot report yourself');

    $stmt = db()->prepare("INSERT IGNORE INTO reports (reporter_id, target_type, target_id, reason, description) VALUES (?,?,?,?,?)");
    $stmt->execute([$me['id'], $type, $tid, $reason, $desc]);

    if ($stmt->rowCount() === 0) jsonError('You already reported this');
    jsonResponse(['success' => true, 'message' => 'Report submitted. Our team will review it.']);
}

// ── Block user ──
if ($action === 'block') {
    $uid = (int)($_POST['user_id'] ?? 0);
    if (!$uid || $uid === $me['id']) jsonError('Invalid user');

    $stmt = db()->prepare("INSERT IGNORE INTO blocks (blocker_id, blocked_id) VALUES (?,?)");
    $stmt->execute([$me['id'], $uid]);

    // Also remove any connection
    db()->prepare("DELETE FROM connections WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)")
        ->execute([$me['id'],$uid,$uid,$me['id']]);
    db()->prepare("UPDATE users SET connections_count=GREATEST(connections_count-1,0) WHERE id IN (?,?)")
        ->execute([$me['id'],$uid]);

    jsonResponse(['success' => true, 'blocked' => true, 'message' => 'User blocked. You won\'t see their content anymore.']);
}

// ── Unblock user ──
if ($action === 'unblock') {
    $uid = (int)($_POST['user_id'] ?? 0);
    if (!$uid) jsonError('Invalid user');
    db()->prepare("DELETE FROM blocks WHERE blocker_id=? AND blocked_id=?")->execute([$me['id'], $uid]);
    jsonResponse(['success' => true, 'blocked' => false]);
}

// ── Check block status ──
if ($action === 'block_status') {
    $uid = (int)($_GET['user_id'] ?? 0);
    $stmt = db()->prepare("SELECT id FROM blocks WHERE blocker_id=? AND blocked_id=?");
    $stmt->execute([$me['id'], $uid]);
    jsonResponse(['blocked' => (bool)$stmt->fetch()]);
}

jsonError('Invalid action');
