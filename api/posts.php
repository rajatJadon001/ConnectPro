<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$me     = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ────────────────── REAL-TIME ENGAGEMENT UPDATES ──────────────────
if ($action === 'engagement') {
    $postIds = explode(',', $_GET['post_ids'] ?? '');
    $postIds = array_filter(array_map('intval', $postIds));
    if (empty($postIds)) jsonResponse(['posts' => []]);
    
    $placeholders = implode(',', array_fill(0, count($postIds), '?'));
    $stmt = db()->prepare("
        SELECT p.id,
               (SELECT COUNT(*) FROM post_reactions WHERE post_id=p.id) AS reaction_count,
               (SELECT COUNT(*) FROM comments WHERE post_id=p.id) AS comment_count,
               (SELECT COUNT(*) FROM reposts WHERE post_id=p.id) AS repost_count
        FROM posts p WHERE p.id IN ($placeholders)
    ");
    $stmt->execute($postIds);
    $posts = $stmt->fetchAll();
    
    $result = [];
    foreach ($posts as $post) {
        // Get top 3 reaction emojis
        $rs = db()->prepare("SELECT reaction FROM post_reactions WHERE post_id=? GROUP BY reaction ORDER BY COUNT(*) DESC LIMIT 3");
        $rs->execute([$post['id']]);
        $topReactions = array_column($rs->fetchAll(), 'reaction');
        
        $result[$post['id']] = [
            'reaction_count' => (int)$post['reaction_count'],
            'comment_count'  => (int)$post['comment_count'],
            'repost_count'   => (int)$post['repost_count'],
            'top_reactions'  => $topReactions
        ];
    }
    
    jsonResponse(['posts' => $result]);
}

// ────────────────── GET FEED ──────────────────
if ($action === 'feed') {
    $offset = (int)($_GET['offset'] ?? 0);
    $limit  = 10;

    $stmt = db()->prepare("
        SELECT p.*, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color,
               (SELECT COUNT(*) FROM post_reactions WHERE post_id=p.id) AS reaction_count,
               (SELECT reaction FROM post_reactions WHERE post_id=p.id AND user_id=?) AS my_reaction,
               (SELECT COUNT(*) FROM comments WHERE post_id=p.id) AS comment_count,
               (SELECT COUNT(*) FROM reposts WHERE post_id=p.id) AS repost_count,
               (SELECT COUNT(*) FROM reposts WHERE post_id=p.id AND user_id=?) AS my_repost
        FROM posts p
        JOIN users u ON u.id = p.user_id
        WHERE (p.visibility='public' OR p.user_id=?
           OR p.user_id IN (SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END FROM connections WHERE (requester_id=? OR addressee_id=?) AND status='accepted'))
        AND p.user_id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id=?)
        AND p.user_id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id=?)
        ORDER BY p.created_at DESC LIMIT ? OFFSET ?
    ");
    $stmt->execute([$me['id'],$me['id'],$me['id'],$me['id'],$me['id'],$me['id'],$me['id'],$me['id'],$limit,$offset]);
    $posts = $stmt->fetchAll();

    foreach ($posts as &$post) {
        $rs = db()->prepare("SELECT reaction, COUNT(*) as cnt FROM post_reactions WHERE post_id=? GROUP BY reaction ORDER BY cnt DESC LIMIT 3");
        $rs->execute([$post['id']]);
        $post['reactions']  = $rs->fetchAll();
        $post['time_ago']   = timeAgo($post['created_at']);
        $post['created_at_fmt'] = date('M j, Y \a\t g:i A', strtotime($post['created_at']));
        $post['ini']        = strtoupper(substr($post['first_name'],0,1).substr($post['last_name'],0,1));
    }
    jsonResponse(['posts' => $posts, 'has_more' => count($posts) === $limit]);
}

// ────────────────── RECENT POSTS (for the recent posts module) ──────────────────
if ($action === 'recent_posts') {
    $limit = (int)($_GET['limit'] ?? 6);
    $stmt  = db()->prepare("
        SELECT p.id, p.content, p.created_at, p.image,
               u.id AS user_id, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color,
               (SELECT COUNT(*) FROM post_reactions WHERE post_id=p.id) AS reaction_count,
               (SELECT COUNT(*) FROM comments WHERE post_id=p.id) AS comment_count
        FROM posts p JOIN users u ON u.id=p.user_id
        WHERE p.visibility='public'
          AND p.user_id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id=?)
          AND p.user_id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id=?)
        ORDER BY p.created_at DESC LIMIT ?
    ");
    $stmt->execute([$me['id'], $me['id'], $limit]);
    $posts = $stmt->fetchAll();
    foreach ($posts as &$p) {
        $p['time_ago']       = timeAgo($p['created_at']);
        $p['created_at_fmt'] = date('M j, Y \a\t g:i A', strtotime($p['created_at']));
        $p['ini']            = strtoupper(substr($p['first_name'],0,1).substr($p['last_name'],0,1));
        $p['snippet']        = mb_strimwidth(strip_tags($p['content']), 0, 120, '…');
    }
    jsonResponse(['posts' => $posts]);
}

// ────────────────── GET COMMENTS ──────────────────
if ($action === 'comments') {
    $postId = (int)($_GET['post_id'] ?? 0);
    $stmt   = db()->prepare("
        SELECT c.*, u.first_name, u.last_name, u.avatar, u.avatar_color,
               (SELECT COUNT(*) FROM comment_reactions WHERE comment_id=c.id) AS likes,
               (SELECT reaction FROM comment_reactions WHERE comment_id=c.id AND user_id=?) AS my_like
        FROM comments c
        JOIN users u ON u.id = c.user_id
        WHERE c.post_id=? AND c.parent_id IS NULL
        ORDER BY c.created_at ASC
    ");
    $stmt->execute([$me['id'], $postId]);
    $comments = $stmt->fetchAll();
    foreach ($comments as &$c) {
        $c['time_ago'] = timeAgo($c['created_at']);
        $c['ini']      = strtoupper(substr($c['first_name'],0,1).substr($c['last_name'],0,1));
    }
    jsonResponse(['comments' => $comments]);
}

// ────────────────── CREATE POST ──────────────────
if ($action === 'create') {
    $content = trim($_POST['content'] ?? '');
    $vis     = in_array($_POST['visibility']??'', ['public','connections']) ? $_POST['visibility'] : 'public';

    if (!$content) jsonError('Post content is required');
    if (strlen($content) > 3000) jsonError('Post too long (max 3000 chars)');

    $img = null;
    if (!empty($_FILES['image']['name'])) {
        $img = uploadFile($_FILES['image'], 'posts');
        if (!$img) jsonError('Invalid image file (JPG/PNG/GIF/WEBP, max 5MB)');
    }

    $stmt = db()->prepare("INSERT INTO posts (user_id, content, image, visibility) VALUES (?,?,?,?)");
    $stmt->execute([$me['id'], $content, $img, $vis]);
    $postId = (int)db()->lastInsertId();

    // Return the new post
    $stmt = db()->prepare("SELECT p.*, u.first_name, u.last_name, u.headline, u.avatar, u.avatar_color FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    $post['reactions']     = [];
    $post['reaction_count']= 0;
    $post['my_reaction']   = null;
    $post['comment_count'] = 0;
    $post['repost_count']  = 0;
    $post['time_ago']      = 'Just now';
    $post['ini']           = strtoupper(substr($me['first_name'],0,1).substr($me['last_name'],0,1));

    jsonResponse(['success' => true, 'post' => $post]);
}

// ────────────────── REACT TO POST ──────────────────
if ($action === 'react') {
    $postId   = (int)($_POST['post_id'] ?? 0);
    $reaction = $_POST['reaction'] ?? '👍';

    if (!$postId) jsonError('Invalid post');

    // Check if post exists
    $stmt = db()->prepare("SELECT user_id FROM posts WHERE id=?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post) jsonError('Post not found');

    // Toggle: if same reaction, remove; else upsert
    $cur = db()->prepare("SELECT reaction FROM post_reactions WHERE post_id=? AND user_id=?");
    $cur->execute([$postId, $me['id']]);
    $existing = $cur->fetchColumn();

    if ($existing === $reaction) {
        db()->prepare("DELETE FROM post_reactions WHERE post_id=? AND user_id=?")->execute([$postId, $me['id']]);
        $reacted = false;
    } else {
        db()->prepare("INSERT INTO post_reactions (post_id,user_id,reaction) VALUES (?,?,?) ON DUPLICATE KEY UPDATE reaction=?")->execute([$postId, $me['id'], $reaction, $reaction]);
        $reacted = true;
        if ($post['user_id'] != $me['id']) {
            addNotification($post['user_id'], $me['id'], 'post_reaction', "<strong>{$me['first_name']} {$me['last_name']}</strong> reacted {$reaction} to your post", $postId);
        }
    }

    $cnt = db()->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id=?");
    $cnt->execute([$postId]);
    $total = (int)$cnt->fetchColumn();

    $rs = db()->prepare("SELECT reaction, COUNT(*) as cnt FROM post_reactions WHERE post_id=? GROUP BY reaction ORDER BY cnt DESC LIMIT 3");
    $rs->execute([$postId]);
    $summary = $rs->fetchAll();

    jsonResponse(['success'=>true,'reacted'=>$reacted,'total'=>$total,'summary'=>$summary,'reaction'=>$reaction]);
}

// ────────────────── ADD COMMENT ──────────────────
if ($action === 'comment') {
    $postId  = (int)($_POST['post_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    if (!$postId || !$content) jsonError('Missing data');
    if (strlen($content) > 1000) jsonError('Comment too long');

    $stmt = db()->prepare("SELECT user_id FROM posts WHERE id=?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post) jsonError('Post not found');

    $stmt = db()->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?,?,?)");
    $stmt->execute([$postId, $me['id'], $content]);
    $cid = (int)db()->lastInsertId();

    if ($post['user_id'] != $me['id']) {
        addNotification($post['user_id'], $me['id'], 'comment', "<strong>{$me['first_name']} {$me['last_name']}</strong> commented on your post", $postId);
    }

    jsonResponse([
        'success'    => true,
        'comment_id' => $cid,
        'user'       => ['name' => $me['first_name'].' '.$me['last_name'], 'ini' => userInitials($me), 'avatar_color' => $me['avatar_color'], 'avatar' => $me['avatar']],
        'content'    => htmlspecialchars($content),
        'time_ago'   => 'Just now',
    ]);
}

// ────────────────── REPOST ──────────────────
if ($action === 'repost') {
    $postId = (int)($_POST['post_id'] ?? 0);
    if (!$postId) jsonError('Invalid post');

    $cur = db()->prepare("SELECT id FROM reposts WHERE post_id=? AND user_id=?");
    $cur->execute([$postId, $me['id']]);
    if ($cur->fetch()) {
        db()->prepare("DELETE FROM reposts WHERE post_id=? AND user_id=?")->execute([$postId, $me['id']]);
        $reposted = false;
    } else {
        db()->prepare("INSERT INTO reposts (post_id,user_id) VALUES (?,?)")->execute([$postId, $me['id']]);
        $reposted = true;
    }
    // Return fresh count
    $cnt = db()->prepare("SELECT COUNT(*) FROM reposts WHERE post_id=?");
    $cnt->execute([$postId]);
    jsonResponse(['success'=>true, 'reposted'=>$reposted, 'count'=>(int)$cnt->fetchColumn()]);
}

// ────────────────── DELETE POST ──────────────────
if ($action === 'delete') {
    $postId = (int)($_POST['post_id'] ?? 0);
    $stmt   = db()->prepare("SELECT user_id FROM posts WHERE id=?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post || $post['user_id'] != $me['id']) jsonError('Not authorized');
    db()->prepare("DELETE FROM posts WHERE id=?")->execute([$postId]);
    jsonResponse(['success'=>true]);
}

// ────────────────── LIKE COMMENT ──────────────────
if ($action === 'like_comment') {
    $cid = (int)($_POST['comment_id'] ?? 0);
    $cur = db()->prepare("SELECT id FROM comment_reactions WHERE comment_id=? AND user_id=?");
    $cur->execute([$cid, $me['id']]);
    if ($cur->fetch()) {
        db()->prepare("DELETE FROM comment_reactions WHERE comment_id=? AND user_id=?")->execute([$cid,$me['id']]);
        jsonResponse(['success'=>true,'liked'=>false]);
    } else {
        db()->prepare("INSERT INTO comment_reactions (comment_id,user_id) VALUES (?,?)")->execute([$cid,$me['id']]);
        jsonResponse(['success'=>true,'liked'=>true]);
    }
}

jsonError('Invalid action');
