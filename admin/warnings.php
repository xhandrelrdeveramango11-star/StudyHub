<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$total = (int)$pdo->query('SELECT COUNT(*) FROM warnings')->fetchColumn();
[$page, $pages, $offset] = paginate($total, 25, get_int('page', 1));
$rows = $pdo->query('SELECT w.*, u.nickname, a.nickname AS admin_nick FROM warnings w JOIN users u ON u.id = w.user_id JOIN users a ON a.id = w.issued_by
    ORDER BY w.created_at DESC, w.id DESC LIMIT 25 OFFSET ' . (int)$offset)->fetchAll();
$page_title = 'Warnings';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<div class="card"><p class="muted">Every warning ever issued. Monthly counts restart each calendar month, but the records are kept.</p>
<div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Student</th><th>Category</th><th>Reason</th><th>Issued by</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">No warnings yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $w): ?><tr><td><?= e(fmt_datetime($w['created_at'])) ?></td>
        <td><a href="<?= e(url('admin/student-view.php?id=' . (int)$w['user_id'])) ?>"><?= e($w['nickname']) ?></a><?= $w['is_final'] ? ' <span class="badge badge-red">final</span>' : '' ?></td>
        <td><?= e($w['violation_category']) ?></td><td><?= e($w['reason']) ?></td><td><?= e($w['admin_nick']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?= pager($page, $pages) ?>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
