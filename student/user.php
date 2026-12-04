<?php
// Public profile. Real name and age appear only if the owner made them public.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
require_once __DIR__ . '/../includes/follow.php';
$user = require_login();
$uid = (int)$user['id'];
$id = get_int('id', $uid);
$st = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'member'");
$st->execute([$id]);
$p = $st->fetch();
$page_title = 'Profile';
$page_scripts = ['follow.js'];
if (!$p) {
    http_response_code(404);
    include __DIR__ . '/../includes/header.php';
    echo '<div class="card empty">That profile was not found.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
$follow_ok = follow_tables_ok($pdo);
if ($follow_ok) {
    [$n_followers, $n_following] = follow_counts($pdo, $id);
    $i_follow = ($id !== $uid) && is_following($pdo, $uid, $id);
    $show_followers = list_visible($p, 'followers', $uid);
    $show_following = list_visible($p, 'following', $uid);
}
$posts = fetch_posts($pdo, $uid, ' AND p.user_id = :author', [':author' => $id], 10, 0);
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap">
    <?= avatar_img($p['profile_picture'], 'avatar avatar-lg') ?>
    <div>
        <h2 style="margin-bottom:.15rem"><?= e($p['nickname']) ?></h2>
        <div class="meta"><span class="badge badge-green"><?= e(user_type_label($p)) ?></span>
            <?php if ($p['course']): ?><span class="muted"><?= e($p['course']) ?></span><?php endif; ?>
            <?php if ($p['account_status'] === 'deactivated'): ?><span class="badge badge-red">Account deactivated</span><?php endif; ?></div>
        <?php if (!empty($p['public_id'])): ?>
        <div class="id-row"><span class="muted">StudyHub ID</span> <code class="id-chip"><?= e($p['public_id']) ?></code> <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($p['public_id']) ?>">Copy</button></div>
        <?php endif; ?>
        <?php if ($p['real_name_visibility'] === 'public'): ?><p style="margin:.4rem 0 0">Name: <?= e($p['real_name']) ?></p><?php endif; ?>
        <?php if ($p['age_visibility'] === 'public' && $p['age'] !== null): ?><p style="margin:0">Age: <?= (int)$p['age'] ?></p><?php endif; ?>
        <?php if ($p['bio']): ?><p style="margin:.4rem 0 0"><?= nl2br(e($p['bio'])) ?></p><?php endif; ?>
        <?php $as = ($p['account_status'] === 'active') ? active_status_text($p) : ''; if ($as): ?>
            <p style="margin:.4rem 0 0"><span class="badge <?= $as === 'Active now' ? 'badge-green' : 'badge-gray' ?>"><?= e($as) ?></span></p><?php endif; ?>
        <p class="muted" style="margin:.4rem 0 0">Joined <?= e(fmt_date($p['created_at'])) ?></p>
        <?php if ($follow_ok): ?>
            <p class="meta" style="margin:.5rem 0">
                <?php if ($show_followers): ?><a href="<?= e(url('student/connections.php?id=' . $id . '&tab=followers')) ?>"><strong id="followers-count"><?= (int)$n_followers ?></strong> followers</a>
                <?php else: ?><span class="muted"><?= icon('lock', 14) ?> Followers are private</span><?php endif; ?>
                <span class="muted">&middot;</span>
                <?php if ($show_following): ?><a href="<?= e(url('student/connections.php?id=' . $id . '&tab=following')) ?>"><strong><?= (int)$n_following ?></strong> following</a>
                <?php else: ?><span class="muted"><?= icon('lock', 14) ?> Following is private</span><?php endif; ?>
            </p>
            <?php if ($id !== $uid && $p['account_status'] === 'active') echo follow_button($id, $p['nickname'], $i_follow); ?>
        <?php endif; ?>
        <?php if ($id === $uid): ?><a class="btn btn-secondary btn-sm" href="<?= e(url('student/profile.php')) ?>">Edit profile</a><?php endif; ?>
    </div>
</div>
<div class="card"><h3 class="card-title">Recent posts</h3>
    <?php if (!$posts): ?><p class="empty">No posts to show.</p><?php endif; ?>
    <?php foreach ($posts as $post) echo render_post_row($post); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
