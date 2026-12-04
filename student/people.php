<?php
// Find people to follow. Search by nickname (real names are searchable only if their owner made them public).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/follow.php';
$user = require_login();
$uid = (int)$user['id'];
$q = trim((string)($_GET['q'] ?? ''));
$table_ok = follow_tables_ok($pdo);
$people = []; $counts = [0, 0];

if ($table_ok) {
    $counts = follow_counts($pdo, $uid);
    $has_id = array_key_exists('public_id', $user);
    $cols = 'u.id, u.nickname, u.profile_picture, u.user_type, u.course, u.bio' . ($has_id ? ', u.public_id' : '');
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $st = $pdo->prepare("SELECT $cols, EXISTS(SELECT 1 FROM follows f WHERE f.follower_id = ? AND f.following_id = u.id) AS i_follow
            FROM users u WHERE u.role = 'member' AND u.account_status = 'active' AND u.id <> ?
            AND (u.nickname LIKE ? OR (u.real_name_visibility = 'public' AND u.real_name LIKE ?)" . ($has_id ? ' OR u.public_id = ?' : '') . ") ORDER BY u.nickname LIMIT 30");
        $st->execute($has_id ? [$uid, $uid, $like, $like, normalize_public_id($q) ?? ''] : [$uid, $uid, $like, $like]);
        $people = $st->fetchAll();
    } else {
        // Suggestions: people who share a room with you, then the newest members
        $st = $pdo->prepare("SELECT DISTINCT $cols, 0 AS i_follow FROM users u
            JOIN room_members m1 ON m1.user_id = u.id JOIN room_members m2 ON m2.room_id = m1.room_id AND m2.user_id = ?
            WHERE u.role = 'member' AND u.account_status = 'active' AND u.id <> ?
            AND NOT EXISTS (SELECT 1 FROM follows f WHERE f.follower_id = ? AND f.following_id = u.id) ORDER BY u.nickname LIMIT 8");
        $st->execute([$uid, $uid, $uid]);
        $people = $st->fetchAll();
        $have = array_map('intval', array_column($people, 'id'));
        $st = $pdo->prepare("SELECT $cols, 0 AS i_follow FROM users u WHERE u.role = 'member' AND u.account_status = 'active' AND u.id <> ?
            AND NOT EXISTS (SELECT 1 FROM follows f WHERE f.follower_id = ? AND f.following_id = u.id) ORDER BY u.created_at DESC LIMIT 16");
        $st->execute([$uid, $uid]);
        foreach ($st->fetchAll() as $extra) {
            if (count($people) >= 8) break;
            if (!in_array((int)$extra['id'], $have, true)) $people[] = $extra;
        }
    }
}
$page_title = 'People';
$page_scripts = ['follow.js'];
include __DIR__ . '/../includes/header.php';
?>
<?php if (!$table_ok): ?><div class="alert alert-warning">Following needs a database update. Import <code>sql/update_v3.sql</code> in phpMyAdmin, then reload this page.</div><?php endif; ?>
<div class="tabs">
    <a class="active" href="<?= e(url('student/people.php')) ?>">Find people</a>
    <a href="<?= e(url('student/connections.php?id=' . $uid . '&tab=following')) ?>">Following (<?= (int)$counts[1] ?>)</a>
    <a href="<?= e(url('student/connections.php?id=' . $uid . '&tab=followers')) ?>">Followers (<?= (int)$counts[0] ?>)</a>
</div>
<form class="card" method="get" role="search" style="display:flex;gap:.5rem;flex-wrap:wrap">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by nickname or StudyHub ID" aria-label="Search people" style="flex:1;min-width:200px">
    <button class="btn btn-primary" type="submit">Search</button>
</form>
<div class="card">
    <h3 class="card-title"><?= $q !== '' ? 'Results for "' . e($q) . '"' : 'People you may know' ?></h3>
    <?php if ($table_ok && !$people): ?><p class="empty"><?= $q !== '' ? 'No one matches that search.' : 'No suggestions right now.' ?></p><?php endif; ?>
    <?php foreach ($people as $p) echo render_person_row($p, $uid); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
