<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
if (!is_post()) json_out(['ok' => false, 'message' => 'POST only.'], 405);
csrf_check(true);
$user = current_user();
if (!$user || $user['role'] !== 'member') json_out(['ok' => false, 'message' => 'Please log in again.'], 401);
$uid = (int)$user['id'];
$post_id = (int)($_POST['post_id'] ?? 0);

$st = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND post_id = ?');
$st->execute([$uid, $post_id]);
if ($st->fetchColumn()) {   // already saved: removing is always allowed
    $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND post_id = ?')->execute([$uid, $post_id]);
    json_out(['ok' => true, 'favorited' => false]);
}
if (!get_visible_post($pdo, $uid, $post_id)) json_out(['ok' => false, 'message' => 'That post is not available.'], 404);
$pdo->prepare('INSERT IGNORE INTO favorites (user_id, post_id) VALUES (?, ?)')->execute([$uid, $post_id]);   // UNIQUE key blocks duplicates
json_out(['ok' => true, 'favorited' => true]);
