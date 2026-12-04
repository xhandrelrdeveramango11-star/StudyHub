<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$q = trim((string)($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['active', 'deactivated'], true) ? $_GET['status'] : '';
[$ms, $me] = month_bounds();
$where = "WHERE u.role = 'member'"; $params = [];
if ($q !== '') {
    $like = '%' . like_escape($q) . '%';
    $has_id = array_key_exists('public_id', $admin);
    $where .= ' AND (u.nickname LIKE ? OR u.email LIKE ? OR u.real_name LIKE ? OR u.course LIKE ?' . ($has_id ? ' OR u.public_id LIKE ?' : '') . ')';
    array_push($params, $like, $like, $like, $like);
    if ($has_id) $params[] = $like;
}
if ($status) { $where .= ' AND u.account_status = ?'; $params[] = $status; }
$st = $pdo->prepare("SELECT COUNT(*) FROM users u $where"); $st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 20, get_int('page', 1));
$st = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM warnings w WHERE w.user_id = u.id AND w.created_at >= ? AND w.created_at < ?) AS month_warnings
    FROM users u $where ORDER BY u.created_at DESC LIMIT 20 OFFSET " . (int)$offset);
$st->execute(array_merge([$ms, $me], $params));
$rows = $st->fetchAll();
$page_title = 'Students';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<form class="filter-bar" method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search nickname, ID, name, email or course" aria-label="Search">
    <select name="status" style="width:auto" aria-label="Status"><option value="">All statuses</option>
        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="deactivated" <?= $status === 'deactivated' ? 'selected' : '' ?>>Deactivated</option></select>
    <button class="btn btn-primary" type="submit">Search</button>
</form>
<div class="card"><div class="table-wrap"><table class="table">
    <thead><tr><th>ID</th><th>Nickname</th><th>Name</th><th>Email</th><th>Type</th><th>Course</th><th>Status</th><th>Warnings (month)</th><th>Registered</th><th></th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="10" class="muted">No accounts found.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['public_id'] ?? '-') ?></td><td><?= e($r['nickname']) ?></td><td><?= e($r['real_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e(user_type_label($r)) ?></td><td><?= e($r['course'] ?? '-') ?></td>
            <td><span class="badge <?= $r['account_status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= e(ucfirst($r['account_status'])) ?></span></td>
            <td><span class="warn-count<?= $r['month_warnings'] >= WARNINGS_FOR_DEACTIVATION ? ' hot' : '' ?>"><?= (int)$r['month_warnings'] ?></span></td>
            <td><?= e(fmt_date($r['created_at'])) ?></td>
            <td><a class="btn btn-secondary btn-sm" href="<?= e(url('admin/student-view.php?id=' . (int)$r['id'])) ?>">View</a></td></tr>
    <?php endforeach; ?>
</tbody></table></div></div>
<?= pager($page, $pages, array_filter(['q' => $q, 'status' => $status])) ?>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
