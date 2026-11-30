<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
$user = require_login();
$uid = (int)$user['id'];
$page_title = 'Favorites';
$where = ' AND EXISTS (SELECT 1 FROM favorites f WHERE f.post_id = p.id AND f.user_id = :fav_user)';
$params = [':fav_user' => $uid];
$total = count_posts($pdo, $uid, $where, $params);
[$page, $pages, $offset] = paginate($total, PER_PAGE, get_int('page', 1));
$posts = fetch_posts($pdo, $uid, $where, $params, PER_PAGE, $offset);
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h3 class="card-title">Saved discussions</h3>
    <?php if (!$posts): ?><p class="empty">You have not saved any discussions yet. Open a post and choose "Add to favorites".</p><?php endif; ?>
    <?php foreach ($posts as $p) echo render_post_row($p); ?>
</div>
<?= pager($page, $pages) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
