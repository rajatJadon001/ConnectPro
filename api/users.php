<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$me     = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ────────────────── PROFILE ──────────────────
if ($action === 'profile') {
    $uid = (int)($_GET['user_id'] ?? $me['id']);

    $stmt = db()->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user) jsonError('User not found', 404);

    // Log profile view (if viewing someone else)
    if ($uid !== $me['id']) {
        db()->prepare("INSERT INTO profile_views (profile_id, viewer_id) VALUES (?,?)")->execute([$uid, $me['id']]);
        db()->prepare("UPDATE users SET profile_views=profile_views+1 WHERE id=?")->execute([$uid]);
    }

    // Experience
    $stmt = db()->prepare("SELECT * FROM experience WHERE user_id=? ORDER BY sort_order ASC");
    $stmt->execute([$uid]);
    $user['experience'] = $stmt->fetchAll();

    // Education
    $stmt = db()->prepare("SELECT * FROM education WHERE user_id=? ORDER BY sort_order ASC");
    $stmt->execute([$uid]);
    $user['education'] = $stmt->fetchAll();

    // Skills
    $stmt = db()->prepare("SELECT skill_name FROM skills WHERE user_id=? ORDER BY sort_order ASC");
    $stmt->execute([$uid]);
    $user['skills'] = array_column($stmt->fetchAll(), 'skill_name');

    // Post count
    $stmt = db()->prepare("SELECT COUNT(*) FROM posts WHERE user_id=?");
    $stmt->execute([$uid]);
    $user['post_count'] = (int)$stmt->fetchColumn();

    // Total impressions
    $stmt = db()->prepare("SELECT COALESCE(SUM(impressions),0) FROM posts WHERE user_id=?");
    $stmt->execute([$uid]);
    $user['total_impressions'] = (int)$stmt->fetchColumn();

    // Connection status
    $user['connection_status'] = getConnectionStatus($me['id'], $uid);
    $user['is_me']             = $uid === $me['id'];
    unset($user['password']);

    jsonResponse(['user' => $user]);
}

// ────────────────── UPDATE PROFILE ──────────────────
if ($action === 'update_profile') {
    $fields = ['first_name','last_name','headline','about','location'];
    $data   = [];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) $data[$f] = sanitize($_POST[$f]);
    }
    if (isset($_POST['open_to_work'])) $data['open_to_work'] = (int)(bool)$_POST['open_to_work'];

    // Avatar upload
    if (!empty($_FILES['avatar']['name'])) {
        $name = uploadFile($_FILES['avatar'], 'avatars');
        if ($name) $data['avatar'] = $name;
    }

    if (!empty($data)) {
        $sets   = implode(', ', array_map(fn($k)=>"$k=?", array_keys($data)));
        $values = array_values($data);
        $values[] = $me['id'];
        db()->prepare("UPDATE users SET $sets WHERE id=?")->execute($values);
    }

    // Skills
    if (isset($_POST['skills'])) {
        db()->prepare("DELETE FROM skills WHERE user_id=?")->execute([$me['id']]);
        $skills = array_filter(array_map('trim', explode(',', $_POST['skills'])));
        $so = 1;
        foreach ($skills as $s) {
            if (strlen($s) < 100) {
                db()->prepare("INSERT INTO skills (user_id, skill_name, sort_order) VALUES (?,?,?)")->execute([$me['id'], $s, $so++]);
            }
        }
    }

    jsonResponse(['success' => true]);
}

// ────────────────── SUGGESTIONS / PEOPLE ──────────────────
if ($action === 'suggestions') {
    $limit = (int)($_GET['limit'] ?? 8);
    $id    = $me['id'];

    // Extract keywords from current user's headline for job-title matching
    $headline = strtolower($me['headline'] ?? '');
    $keywords = [];
    $titleWords = ['engineer','developer','designer','manager','analyst','scientist','director',
                   'product','frontend','backend','fullstack','full-stack','mobile','ios','android',
                   'data','ml','ai','machine learning','devops','cloud','security','research',
                   'marketing','sales','finance','hr','operations','ux','ui','qa','sre'];
    foreach ($titleWords as $w) {
        if (strpos($headline, $w) !== false) $keywords[] = $w;
    }

    // Build LIKE clauses for headline matching
    $likeParts = array_map(fn($k) => "u.headline LIKE ?", $keywords);
    $likeClause = $likeParts ? ('(' . implode(' OR ', $likeParts) . ')') : '1=1';
    $likeParams = array_map(fn($k) => "%$k%", $keywords);

    $params = array_merge(
        [$id,$id,$id,$id,$id,$id,$id,$id,$id,$id],
        $likeParams,
        [$limit]
    );

    $stmt = db()->prepare("
        SELECT u.id, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color, u.connections_count,
               (SELECT COUNT(*) FROM connections c2
                WHERE c2.status='accepted'
                AND ((c2.requester_id=u.id AND c2.addressee_id IN (SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM connections WHERE (requester_id=? OR addressee_id=?) AND status='accepted'))
                  OR (c2.addressee_id=u.id AND c2.requester_id IN (SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM connections WHERE (requester_id=? OR addressee_id=?) AND status='accepted')))
               ) AS mutual_connections,
               CASE WHEN $likeClause THEN 1 ELSE 0 END AS title_match
        FROM users u
        WHERE u.id != ?
        AND u.id NOT IN (SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM connections WHERE requester_id=? OR addressee_id=?)
        ORDER BY title_match DESC, mutual_connections DESC, u.connections_count DESC
        LIMIT ?
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    foreach ($users as &$u) {
        $u['ini'] = strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1));
        $u['same_field'] = (bool)$u['title_match'];
    }
    jsonResponse(['users' => $users]);
}

// ────────────────── CONNECTIONS ──────────────────
if ($action === 'connections') {
    $uid = (int)($_GET['user_id'] ?? $me['id']);
    $stmt = db()->prepare("
        SELECT u.id, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color, c.created_at
        FROM connections c
        JOIN users u ON u.id = CASE WHEN c.requester_id=? THEN c.addressee_id ELSE c.requester_id END
        WHERE (c.requester_id=? OR c.addressee_id=?) AND c.status='accepted'
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$uid, $uid, $uid]);
    $users = $stmt->fetchAll();
    foreach ($users as &$u) {
        $u['ini'] = strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1));
        $u['connection_status'] = 'connected';
    }
    jsonResponse(['users' => $users]);
}

// ────────────────── PENDING INVITATIONS ──────────────────
if ($action === 'pending') {
    $stmt = db()->prepare("
        SELECT u.id, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color, c.id AS conn_id,
               (SELECT COUNT(*) FROM connections c2 
                WHERE c2.status='accepted'
                AND ((c2.requester_id=u.id AND c2.addressee_id IN (SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM connections WHERE (requester_id=? OR addressee_id=?) AND status='accepted'))
                  OR (c2.addressee_id=u.id AND c2.requester_id IN (SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM connections WHERE (requester_id=? OR addressee_id=?) AND status='accepted')))
               ) AS mutual_connections
        FROM connections c
        JOIN users u ON u.id = c.requester_id
        WHERE c.addressee_id=? AND c.status='pending'
    ");
    $id = $me['id'];
    $stmt->execute([$id,$id,$id,$id,$id,$id,$id]);
    $users = $stmt->fetchAll();
    foreach ($users as &$u) {
        $u['ini'] = strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1));
    }
    jsonResponse(['users' => $users]);
}

// ────────────────── SEND CONNECTION REQUEST ──────────────────
if ($action === 'connect') {
    $uid = (int)($_POST['user_id'] ?? 0);
    if (!$uid || $uid === $me['id']) jsonError('Invalid user');

    // Check for blocks
    $blk = db()->prepare("SELECT id FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)");
    $blk->execute([$me['id'],$uid,$uid,$me['id']]);
    if ($blk->fetch()) jsonError('Cannot connect with this user');

    $cur = db()->prepare("SELECT id, status, requester_id FROM connections WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)");
    $cur->execute([$me['id'],$uid,$uid,$me['id']]);
    $existing = $cur->fetch();

    if ($existing) {
        if ($existing['status'] === 'accepted') {
            // Disconnect
            db()->prepare("DELETE FROM connections WHERE id=?")->execute([$existing['id']]);
            db()->prepare("UPDATE users SET connections_count=GREATEST(connections_count-1,0) WHERE id IN (?,?)")->execute([$me['id'],$uid]);
            jsonResponse(['success'=>true,'status'=>'none','message'=>'Connection removed']);
        } elseif ($existing['status'] === 'pending' && $existing['requester_id'] == $uid) {
            // Auto-accept if they already sent one
            db()->prepare("UPDATE connections SET status='accepted' WHERE id=?")->execute([$existing['id']]);
            db()->prepare("UPDATE users SET connections_count=connections_count+1 WHERE id IN (?,?)")->execute([$me['id'],$uid]);
            addNotification($uid, $me['id'], 'connection_accepted', "<strong>{$me['first_name']} {$me['last_name']}</strong> accepted your connection request");
            jsonResponse(['success'=>true,'status'=>'connected','message'=>'Connected!']);
        } elseif ($existing['status'] === 'pending') {
            // Withdraw pending request
            db()->prepare("DELETE FROM connections WHERE id=?")->execute([$existing['id']]);
            jsonResponse(['success'=>true,'status'=>'none','message'=>'Request withdrawn']);
        } else {
            // Rejected — allow re-request
            db()->prepare("DELETE FROM connections WHERE id=?")->execute([$existing['id']]);
            db()->prepare("INSERT INTO connections (requester_id, addressee_id, status) VALUES (?,?,'pending')")->execute([$me['id'],$uid]);
            jsonResponse(['success'=>true,'status'=>'pending_sent','message'=>'Connection request sent']);
        }
    } else {
        db()->prepare("INSERT INTO connections (requester_id, addressee_id, status) VALUES (?,?,'pending')")->execute([$me['id'],$uid]);
        addNotification($uid, $me['id'], 'connection_request', "<strong>{$me['first_name']} {$me['last_name']}</strong> sent you a connection request");
        jsonResponse(['success'=>true,'status'=>'pending_sent','message'=>'Connection request sent!']);
    }
}

// ────────────────── ACCEPT/REJECT ──────────────────
if ($action === 'respond_connection') {
    $uid    = (int)($_POST['user_id'] ?? 0);
    $accept = $_POST['accept'] ?? 'no';
    $stmt   = db()->prepare("SELECT id FROM connections WHERE requester_id=? AND addressee_id=? AND status='pending'");
    $stmt->execute([$uid, $me['id']]);
    $conn   = $stmt->fetch();
    if (!$conn) jsonError('Connection not found');

    if ($accept === 'yes') {
        db()->prepare("UPDATE connections SET status='accepted' WHERE id=?")->execute([$conn['id']]);
        db()->prepare("UPDATE users SET connections_count=connections_count+1 WHERE id IN (?,?)")->execute([$me['id'],$uid]);
        addNotification($uid, $me['id'], 'connection_accepted', "<strong>{$me['first_name']} {$me['last_name']}</strong> accepted your connection request");
        jsonResponse(['success'=>true,'accepted'=>true]);
    } else {
        db()->prepare("UPDATE connections SET status='rejected' WHERE id=?")->execute([$conn['id']]);
        jsonResponse(['success'=>true,'accepted'=>false]);
    }
}

// ────────────────── SEARCH ──────────────────
if ($action === 'search') {
    $q    = sanitize($_GET['q'] ?? '');
    $type = $_GET['type'] ?? 'people';
    if (!$q) jsonResponse(['results' => []]);

    if ($type === 'people') {
        $stmt = db()->prepare("SELECT id, first_name, last_name, headline, avatar, avatar_color FROM users WHERE id!=? AND (CONCAT(first_name,' ',last_name) LIKE ? OR headline LIKE ?) LIMIT 8");
        $stmt->execute([$me['id'], "%$q%", "%$q%"]);
        $results = $stmt->fetchAll();
        foreach ($results as &$r) $r['ini'] = strtoupper(substr($r['first_name'],0,1).substr($r['last_name'],0,1));
        jsonResponse(['results' => $results]);
    }

    if ($type === 'posts') {
        $stmt = db()->prepare("SELECT p.id, p.content, p.created_at, u.first_name, u.last_name FROM posts p JOIN users u ON u.id=p.user_id WHERE p.content LIKE ? LIMIT 5");
        $stmt->execute(["%$q%"]);
        jsonResponse(['results' => $stmt->fetchAll()]);
    }
}

// ────────────────── USER POSTS ──────────────────
if ($action === 'user_posts') {
    $uid = (int)($_GET['user_id'] ?? $me['id']);
    $stmt = db()->prepare("
        SELECT p.*, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color,
               (SELECT COUNT(*) FROM post_reactions WHERE post_id=p.id) AS reaction_count,
               (SELECT reaction FROM post_reactions WHERE post_id=p.id AND user_id=?) AS my_reaction,
               (SELECT COUNT(*) FROM comments WHERE post_id=p.id) AS comment_count
        FROM posts p JOIN users u ON u.id=p.user_id
        WHERE p.user_id=?
        ORDER BY p.created_at DESC LIMIT 20
    ");
    $stmt->execute([$me['id'], $uid]);
    $posts = $stmt->fetchAll();
    foreach ($posts as &$p) {
        $rs = db()->prepare("SELECT reaction, COUNT(*) as cnt FROM post_reactions WHERE post_id=? GROUP BY reaction ORDER BY cnt DESC LIMIT 3");
        $rs->execute([$p['id']]);
        $p['reactions'] = $rs->fetchAll();
        $p['time_ago']  = timeAgo($p['created_at']);
        $p['ini']       = strtoupper(substr($p['first_name'],0,1).substr($p['last_name'],0,1));
    }
    jsonResponse(['posts' => $posts]);
}

jsonError('Invalid action');
