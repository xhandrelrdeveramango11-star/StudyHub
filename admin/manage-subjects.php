<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
if (is_post()) {
    csrf_check();
    $action = post_str('action');
    if ($action === 'add') {
        $name = post_str('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) flash('error', 'Subject name must be 2 to 60 characters.');
        else {
            $st = $pdo->prepare('INSERT IGNORE INTO subject_tags (name) VALUES (?)'); $st->execute([$name]);
            if ($st->rowCount()) { log_action($pdo, (int)$admin['id'], 'add_subject', null, 'subject', (int)$pdo->lastInsertId(), $name); flash('success', 'Subject successfully added.'); }
            else flash('error', 'That subject already exists.');
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE subject_tags SET is_active = 1 - is_active WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Subject successfully updated.');
    }
    redirect('admin/manage-subjects.php');
}
$rows = $pdo->query('SELECT s.*, (SELECT COUNT(*) FROM posts p WHERE p.subject_id = s.id) AS posts FROM subject_tags s ORDER BY s.name')->fetchAll();
$page_title = 'Subjects';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<div class="card"><h3 class="card-title">Add a subject category</h3>
    <form method="post" class="btn-row"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="text" name="name" maxlength="60" placeholder="Subject name" required style="max-width:300px"><button class="btn btn-primary" type="submit">Add</button></form></div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Subject</th><th>Posts</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= (int)$s['posts'] ?></td><td><?= $s['is_active'] ? 'Active' : 'Hidden from new posts' ?></td>
        <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit"><?= $s['is_active'] ? 'Disable' : 'Enable' ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
