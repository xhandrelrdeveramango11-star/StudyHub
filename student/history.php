<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
$user = require_login();
$uid = (int)$user['id'];
if (is_post()) {
    csrf_check();
    $pdo->prepare('DELETE FROM reading_history WHERE user_id = ?')->execute([$uid]);
    flash('delete', 'Reading history successfully cleared.');
    redirect('student/history.php');
}
$st = $pdo->prepare('SELECT p.id, p.title, p.user_id, u.nickname, s.name AS subject_name, h.last_viewed_at
    FROM reading_history h JOIN posts p ON p.id = h.post_id JOIN users u ON u.id = p.user_id
    JOIN subject_tags s ON s.id = p.subject_id LEFT JOIN rooms r ON r.id = p.room_id
    WHERE h.user_id = :uid AND ' . visible_post_clause() . ' ORDER BY h.last_viewed_at DESC LIMIT 50');
$st->execute([':uid' => $uid, ':viewer' => $uid]);
$rows = $st->fetchAll();
$page_title = 'Reading History';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2>Recently opened</h2>
    <?php if ($rows): ?><form method="post" data-confirm="Clear your whole reading history?"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit">Clear history</button></form><?php endif; ?>
</div>
<div class="card">
    <?php if (!$rows): ?><p class="empty">Discussions you open will appear here.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Post</th><th>Subject</th><th>Author</th><th>Last opened</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><a href="<?= e(url('student/post.php?id=' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a></td>
                <td><span class="tag"><?= e($r['subject_name']) ?></span></td>
                <td><?= e($r['nickname']) ?></td><td><?= e(fmt_datetime($r['last_viewed_at'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
