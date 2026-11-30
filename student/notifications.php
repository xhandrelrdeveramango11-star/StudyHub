<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$uid = (int)$user['id'];
$st = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
$st->execute([$uid]);
$notices = $st->fetchAll();
$pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$uid]);   // opening the page marks them read
$page_title = 'Notifications';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php if (!$notices): ?><p class="empty">No notifications yet.</p><?php endif; ?>
    <?php foreach ($notices as $note): ?>
        <div class="notice-item<?= $note['is_read'] ? '' : ' unread' ?>">
            <?php if ($note['link']): ?><a href="<?= e(url($note['link'])) ?>"><?= e($note['message']) ?></a><?php else: ?><?= e($note['message']) ?><?php endif; ?>
            <div class="muted"><?= e(fmt_datetime($note['created_at'])) ?></div>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
