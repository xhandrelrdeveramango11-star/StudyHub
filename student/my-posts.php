<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
require_once __DIR__ . '/../includes/upload.php';
$user = require_login();
$uid = (int)$user['id'];
if (is_post()) {
    csrf_check();
    if (delete_own_post($pdo, $uid, (int)($_POST['post_id'] ?? 0))) flash('delete', 'Post successfully deleted.');
    else flash('error', 'That post could not be deleted.');
    redirect('student/my-posts.php');
}
$st = $pdo->prepare("SELECT p.*, s.name AS subject_name, r.name AS room_name,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count
    FROM posts p JOIN subject_tags s ON s.id = p.subject_id LEFT JOIN rooms r ON r.id = p.room_id
    WHERE p.user_id = ? AND p.status <> 'deleted' ORDER BY p.created_at DESC");
$st->execute([$uid]);
$posts = $st->fetchAll();
$page_title = 'My Posts';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2>Your posts</h2><a class="btn btn-primary" href="<?= e(url('student/create-post.php')) ?>">New post</a></div>
<div class="card">
    <?php if (!$posts): ?><p class="empty">You have not posted yet.</p><?php endif; ?>
    <?php foreach ($posts as $p): ?>
        <article class="post-row">
            <a class="post-title" href="<?= e(url('student/post.php?id=' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a>
            <?php if ($p['status'] === 'hidden'): ?><span class="badge badge-red">Hidden by an administrator</span><?php endif; ?>
            <div class="meta"><span class="tag"><?= e($p['subject_name']) ?></span>
                <?php if ($p['room_name']): ?><span class="badge badge-gray"><?= e($p['room_name']) ?></span><?php endif; ?>
                <span class="muted"><?= e(fmt_datetime($p['created_at'])) ?></span><span class="muted"><?= (int)$p['comment_count'] ?> comments</span></div>
            <div class="btn-row" style="margin-top:.5rem">
                <?php if ($p['status'] === 'published'): ?><a class="btn btn-secondary btn-sm" href="<?= e(url('student/edit-post.php?id=' . (int)$p['id'])) ?>">Edit</a><?php endif; ?>
                <form method="post" class="inline-form" data-confirm="Delete this post? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
