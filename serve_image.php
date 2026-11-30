<?php
// Sends a post image only to people who are allowed to see that post.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/posts.php';
$user = current_user();
if (!$user) { http_response_code(403); exit; }
$id = get_int('post');

if ($user['role'] === 'admin') {
    $st = $pdo->prepare('SELECT image_path FROM posts WHERE id = ? AND image_path IS NOT NULL');
    $st->execute([$id]);
} else {
    $st = $pdo->prepare('SELECT p.image_path FROM posts p LEFT JOIN rooms r ON r.id = p.room_id
        WHERE p.id = :pid AND p.image_path IS NOT NULL
        AND (' . visible_post_clause() . " OR (p.user_id = :owner AND p.status IN ('published','hidden')))");
    $st->execute([':pid' => $id, ':viewer' => $user['id'], ':owner' => $user['id']]);
}
$rel = $st->fetchColumn();
$base = realpath(ROOT_PATH . '/' . UPLOAD_DIR_POSTS);
$file = $rel ? realpath(ROOT_PATH . '/' . $rel) : false;
if (!$rel || !$base || !$file || strpos($file, $base) !== 0 || !is_file($file)) { http_response_code(404); exit; }

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
if (!isset($types[$ext])) { http_response_code(404); exit; }
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($file);
