<?php
// Follow or unfollow someone (one click toggles).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/follow.php';
if (!is_post()) json_out(['ok' => false, 'message' => 'POST only.'], 405);
csrf_check(true);
$me = current_user();
if (!$me || $me['role'] !== 'member') json_out(['ok' => false, 'message' => 'Please log in again.'], 401);
$target_id = (int)($_POST['user_id'] ?? 0);
if ($target_id === (int)$me['id']) json_out(['ok' => false, 'message' => 'You cannot follow yourself.'], 422);

try {
    $st = $pdo->prepare("SELECT id, nickname FROM users WHERE id = ? AND role = 'member' AND account_status = 'active'");
    $st->execute([$target_id]);
    $target = $st->fetch();
    if (!$target) json_out(['ok' => false, 'message' => 'That account is not available.'], 404);

    if (is_following($pdo, (int)$me['id'], $target_id)) {
        $pdo->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')->execute([$me['id'], $target_id]);
        $following = false;
        $message = 'You unfollowed ' . $target['nickname'] . '.';
    } else {
        $pdo->prepare('INSERT IGNORE INTO follows (follower_id, following_id) VALUES (?, ?)')->execute([$me['id'], $target_id]);
        $following = true;
        $message = 'You are now following ' . $target['nickname'] . '.';
        $text = $me['nickname'] . ' started following you.';
        $dupe = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id = ? AND type = 'follow' AND message = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $dupe->execute([$target_id, $text]);
        if (!$dupe->fetchColumn()) notify($pdo, $target_id, 'follow', $text, 'student/user.php?id=' . (int)$me['id']);   // no spam if someone toggles repeatedly
    }
    [$followers] = follow_counts($pdo, $target_id);
    json_out(['ok' => true, 'following' => $following, 'message' => $message, 'followers' => $followers]);
} catch (PDOException $ex) {
    json_out(['ok' => false, 'message' => 'Following needs the database update. Import sql/update_v3.sql in phpMyAdmin.'], 500);
}
