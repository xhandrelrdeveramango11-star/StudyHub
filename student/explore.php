<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
$user = require_login();
$uid = (int)$user['id'];
$page_title = 'Explore Discussions';

$q = trim((string)($_GET['q'] ?? ''));
$subject = get_int('subject');
$where = ''; $params = [];
$words = array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 5);
foreach ($words as $i => $w) {
    $like = '%' . like_escape($w) . '%';
    $where .= " AND (p.title LIKE :t$i OR p.explanation LIKE :e$i OR p.questions LIKE :q$i)";
    $params[":t$i"] = $like; $params[":e$i"] = $like; $params[":q$i"] = $like;
}
if ($subject) { $where .= ' AND p.subject_id = :subj'; $params[':subj'] = $subject; }

$total = count_posts($pdo, $uid, $where, $params);
[$page, $pages, $offset] = paginate($total, PER_PAGE, get_int('page', 1));
$posts = fetch_posts($pdo, $uid, $where, $params, PER_PAGE, $offset);
$subjects = $pdo->query('SELECT id, name FROM subject_tags WHERE is_active = 1 ORDER BY name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<form class="card" method="get" style="display:flex;gap:.5rem;flex-wrap:wrap" role="search">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by title or keywords" style="flex:1;min-width:200px" aria-label="Search">
    <select name="subject" style="width:auto" aria-label="Subject">
        <option value="0">All subjects</option>
        <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $subject === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Search</button>
</form>
<div class="card">
    <p class="muted"><?= $total ?> discussion<?= $total === 1 ? '' : 's' ?> found, newest first.</p>
    <?php if (!$posts): ?><p class="empty">No discussions match your search.</p><?php endif; ?>
    <?php foreach ($posts as $p) echo render_post_row($p); ?>
</div>
<?= pager($page, $pages, array_filter(['q' => $q, 'subject' => $subject])) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
