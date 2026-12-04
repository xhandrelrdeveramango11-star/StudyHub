<?php
// Followers or following list of a person. Respects their privacy setting.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/follow.php';
$user = require_login();
$uid = (int)$user['id'];
$id = get_int('id', $uid);
$tab = (($_GET['tab'] ?? '') === 'followers') ? 'followers' : 'following';

$st = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'member'");
$st->execute([$id]);
$target = $st->fetch();
$page_title = 'People';
$page_scripts = ['follow.js'];
if (!$target) {
    http_response_code(404);
    include __DIR__ . '/../includes/header.php';
    echo '<div class="card empty">That profile was not found.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
$table_ok = follow_tables_ok($pdo);
$counts = $table_ok ? follow_counts($pdo, $id) : [0, 0];
$can_followers = list_visible($target, 'followers', $uid);
$can_following = list_visible($target, 'following', $uid);
$visible = $tab === 'followers' ? $can_followers : $can_following;
$is_me = $id === $uid;

$rows = []; $page = 1; $pages = 1;
if ($table_ok && $visible) {
    $join = $tab === 'followers' ? 'f.follower_id' : 'f.following_id';
    $where = $tab === 'followers' ? 'f.following_id' : 'f.follower_id';
    $st = $pdo->prepare("SELECT COUNT(*) FROM follows f JOIN users u ON u.id = $join WHERE $where = ? AND u.account_status = 'active'");
    $st->execute([$id]);
    [$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 20, get_int('page', 1));
    $id_col = array_key_exists('public_id', $user) ? ', u.public_id' : '';
    $st = $pdo->prepare("SELECT u.id, u.nickname, u.profile_picture, u.user_type, u.course, u.bio$id_col,
            EXISTS(SELECT 1 FROM follows x WHERE x.follower_id = ? AND x.following_id = u.id) AS i_follow
        FROM follows f JOIN users u ON u.id = $join WHERE $where = ? AND u.account_status = 'active'
        ORDER BY f.created_at DESC LIMIT 20 OFFSET " . (int)$offset);
    $st->execute([$uid, $id]);
    $rows = $st->fetchAll();
}
include __DIR__ . '/../includes/header.php';
$base = 'student/connections.php?id=' . $id . '&tab=';
?>
<?php if (!$table_ok): ?><div class="alert alert-warning">Following needs a database update. Import <code>sql/update_v3.sql</code> in phpMyAdmin.</div><?php endif; ?>
<div class="page-head"><h2><?= $is_me ? 'Your connections' : e($target['nickname']) . "'s connections" ?></h2>
    <div class="btn-row"><a class="btn btn-secondary btn-sm" href="<?= e(url('student/user.php?id=' . $id)) ?>">View profile</a>
        <?php if ($is_me): ?><a class="btn btn-primary btn-sm" href="<?= e(url('student/people.php')) ?>"><?= icon('user-plus', 16) ?> Find people</a><?php endif; ?></div></div>
<div class="tabs">
    <a class="<?= $tab === 'following' ? 'active' : '' ?>" href="<?= e(url($base . 'following')) ?>">Following<?= $can_following ? ' (' . (int)$counts[1] . ')' : '' ?></a>
    <a class="<?= $tab === 'followers' ? 'active' : '' ?>" href="<?= e(url($base . 'followers')) ?>">Followers<?= $can_followers ? ' (' . (int)$counts[0] . ')' : '' ?></a>
</div>
<div class="card">
    <?php if (!$visible): ?>
        <p class="empty"><?= icon('lock', 18) ?> <?= e($target['nickname']) ?> keeps their <?= $tab === 'followers' ? 'followers' : 'following' ?> list private.</p>
    <?php elseif (!$rows): ?>
        <p class="empty"><?= $tab === 'followers' ? 'No followers yet.' : 'Not following anyone yet.' ?></p>
    <?php else: foreach ($rows as $p) echo render_person_row($p, $uid); endif; ?>
</div>
<?= pager($page, $pages, ['id' => $id, 'tab' => $tab]) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
