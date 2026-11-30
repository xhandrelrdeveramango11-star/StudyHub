<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$aid = (int)$admin['id'];

// Hide / unhide / delete a post or comment (soft changes, so the evidence stays in the database).
function moderate_content(PDO $pdo, int $aid, string $kind, int $cid, string $op, string $reason): bool {
    $table = $kind === 'post' ? 'posts' : 'comments';
    $new = ['hide' => 'hidden', 'delete' => 'deleted', 'unhide' => $kind === 'post' ? 'published' : 'visible'][$op] ?? null;
    if (!$new) return false;
    $cond = $op === 'unhide' ? "status = 'hidden'" : "status <> 'deleted'";
    $st = $pdo->prepare("UPDATE $table SET status = ? WHERE id = ? AND $cond");
    $st->execute([$new, $cid]);
    if (!$st->rowCount()) return false;
    $a = $pdo->prepare("SELECT user_id FROM $table WHERE id = ?"); $a->execute([$cid]);
    $author = (int)$a->fetchColumn();
    log_action($pdo, $aid, $op . '_' . $kind, $author, $kind, $cid, $reason);
    if ($op !== 'unhide') notify($pdo, $author, 'content_' . $op, 'An administrator ' . ($op === 'hide' ? 'hid' : 'removed') . ' your ' . $kind . '. Reason: ' . $reason);
    return true;
}

if (is_post()) {
    csrf_check();
    $action = post_str('action'); $reason = post_str('reason');
    $tab_back = 'admin/moderation.php?tab=' . urlencode((string)($_GET['tab'] ?? 'pending'));
    if ($action === 'report_action') {
        $op = post_str('op');
        $st = $pdo->prepare("SELECT * FROM reports WHERE id = ? AND status = 'pending'"); $st->execute([(int)($_POST['report_id'] ?? 0)]);
        $rp = $st->fetch();
        if (!$rp) flash('error', 'That report was already reviewed.');
        elseif (!in_array($op, ['hide', 'delete', 'dismiss', 'resolve'], true)) flash('error', 'Choose an action.');
        elseif ($op !== 'dismiss' && mb_strlen($reason) < 3) flash('error', 'Enter the reason for your action.');
        else {
            $pdo->beginTransaction();
            if ($op === 'hide' || $op === 'delete') {
                $kind = $rp['content_type'];
                $cid = (int)($kind === 'post' ? $rp['post_id'] : $rp['comment_id']);
                moderate_content($pdo, $aid, $kind, $cid, $op, $reason);
            }
            $pdo->prepare('UPDATE reports SET status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_note = ? WHERE id = ?')
                ->execute([$op === 'dismiss' ? 'dismissed' : 'resolved', $aid, $reason !== '' ? $reason : null, $rp['id']]);
            notify($pdo, (int)$rp['reporter_id'], 'report_reviewed', $op === 'dismiss' ? 'Your report was reviewed. No action was needed. Thank you for helping.' : 'Your report was reviewed and action was taken. Thank you for helping.');
            log_action($pdo, $aid, 'report_' . ($op === 'dismiss' ? 'dismissed' : 'resolved'), null, 'report', (int)$rp['id'], $reason);
            $pdo->commit();
            flash(in_array($op, ['hide', 'delete'], true) ? 'delete' : 'success', $op === 'hide' ? 'Content successfully hidden. Report reviewed.' : ($op === 'delete' ? 'Content successfully deleted. Report reviewed.' : 'Report successfully reviewed.'));
        }
    } elseif ($action === 'content_action') {
        $kind = post_str('kind') === 'comment' ? 'comment' : 'post';
        if ($reason === '' || mb_strlen($reason) < 3) flash('error', 'Enter the reason for your action.');
        elseif (moderate_content($pdo, $aid, $kind, (int)($_POST['id'] ?? 0), post_str('op'), $reason)) flash(post_str('op') === 'unhide' ? 'success' : 'delete', ['hide' => 'Successfully hidden.', 'delete' => 'Successfully deleted.', 'unhide' => 'Successfully restored.'][post_str('op')] ?? 'Done.');
        else flash('error', 'Nothing was changed.');
    } elseif ($action === 'room_action') {
        $op = post_str('op'); $rid = (int)($_POST['room_id'] ?? 0);
        if (mb_strlen($reason) < 3) flash('error', 'Enter the reason for your action.');
        elseif (in_array($op, ['hide', 'restore'], true)) {
            $st = $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ? AND status <> \'deleted\'');
            $st->execute([$op === 'hide' ? 'hidden' : 'active', $rid]);
            if ($st->rowCount()) { log_action($pdo, $aid, $op . '_room', null, 'room', $rid, $reason); flash($op === 'hide' ? 'delete' : 'success', $op === 'hide' ? 'Room successfully hidden.' : 'Room successfully restored.'); }
        }
    }
    redirect($tab_back);
}

$tab = in_array($_GET['tab'] ?? '', ['pending', 'reviewed', 'content', 'rooms'], true) ? $_GET['tab'] : 'pending';
$page_title = 'Moderation';
include __DIR__ . '/../includes/admin/admin_header.php';

function reason_input(): string { return '<input type="text" name="reason" placeholder="Reason" required style="width:180px;display:inline-block">'; }
?>
<div class="tabs">
    <?php foreach (['pending' => 'Pending reports', 'reviewed' => 'Reviewed reports', 'content' => 'Posts and comments', 'rooms' => 'Rooms'] as $k => $n): ?>
        <a class="<?= $tab === $k ? 'active' : '' ?>" href="?tab=<?= e($k) ?>"><?= e($n) ?></a><?php endforeach; ?>
</div>

<?php if ($tab === 'pending' || $tab === 'reviewed'):
    $cond = $tab === 'pending' ? "rp.status = 'pending'" : "rp.status <> 'pending'";
    $rows = $pdo->query("SELECT rp.*, rep.nickname AS reporter_nick, rv.nickname AS reviewer_nick,
            p.title AS post_title, p.explanation AS post_text, p.status AS post_status, p.user_id AS post_author, p.image_path, pu.nickname AS post_author_nick, pr.visibility AS room_vis,
            c.body AS comment_body, c.status AS comment_status, c.user_id AS comment_author, cu.nickname AS comment_author_nick
        FROM reports rp JOIN users rep ON rep.id = rp.reporter_id LEFT JOIN users rv ON rv.id = rp.reviewed_by
        LEFT JOIN posts p ON p.id = rp.post_id LEFT JOIN users pu ON pu.id = p.user_id LEFT JOIN rooms pr ON pr.id = p.room_id
        LEFT JOIN comments c ON c.id = rp.comment_id LEFT JOIN users cu ON cu.id = c.user_id
        WHERE $cond ORDER BY rp.created_at DESC LIMIT 50")->fetchAll();
    if (!$rows): ?><div class="card empty">No <?= e($tab) ?> reports.</div><?php endif;
    foreach ($rows as $r):
        $is_post = $r['content_type'] === 'post';
        $author_id = (int)($is_post ? $r['post_author'] : $r['comment_author']);
        $author_nick = $is_post ? $r['post_author_nick'] : $r['comment_author_nick'];
        $status = $is_post ? $r['post_status'] : $r['comment_status']; ?>
    <div class="card report-card">
        <p><span class="badge badge-orange"><?= e(ucfirst($r['content_type'])) ?> report</span>
            <?php if ($r['room_vis'] === 'private'): ?><span class="badge badge-gray">Private room</span><?php endif; ?>
            <strong><?= e($r['reason']) ?></strong> <span class="muted">reported by <?= e($r['reporter_nick']) ?> on <?= e(fmt_datetime($r['created_at'])) ?></span></p>
        <?php if ($r['description']): ?><p><em>"<?= e($r['description']) ?>"</em></p><?php endif; ?>
        <?php if ($is_post): ?>
            <div class="content-preview"><strong><?= e($r['post_title']) ?></strong>
<?= e(excerpt((string)$r['post_text'], 500)) ?></div>
            <?php if ($r['image_path']): ?><p><a href="<?= e(post_image_url((int)$r['post_id'])) ?>" target="_blank" rel="noopener">View attached image</a></p><?php endif; ?>
        <?php else: ?>
            <div class="content-preview"><?= e($r['comment_body']) ?></div>
        <?php endif; ?>
        <p class="muted">Author: <a href="<?= e(url('admin/student-view.php?id=' . $author_id)) ?>"><?= e($author_nick) ?></a> &middot; content status: <?= e($status) ?></p>
        <?php if ($tab === 'pending'): ?>
        <form method="post" class="btn-row"><?= csrf_field() ?><input type="hidden" name="action" value="report_action"><input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
            <?= reason_input() ?>
            <button class="btn btn-secondary btn-sm" name="op" value="hide" type="submit">Hide <?= e($r['content_type']) ?></button>
            <button class="btn btn-danger btn-sm" name="op" value="delete" type="submit" data-confirm="Delete this content?">Delete <?= e($r['content_type']) ?></button>
            <button class="btn btn-secondary btn-sm" name="op" value="resolve" type="submit">Resolve (no change)</button>
            <button class="btn btn-secondary btn-sm" name="op" value="dismiss" type="submit" formnovalidate>Dismiss report</button>
            <a class="btn btn-primary btn-sm" href="<?= e(url('admin/student-view.php?id=' . $author_id . '&report=' . (int)$r['id'] . ($is_post ? '&post=' . (int)$r['post_id'] : '&comment=' . (int)$r['comment_id']))) ?>">Warn author</a>
        </form>
        <?php else: ?>
            <p><span class="badge <?= $r['status'] === 'resolved' ? 'badge-green' : 'badge-gray' ?>"><?= e(ucfirst($r['status'])) ?></span> by <?= e($r['reviewer_nick'] ?? '-') ?> on <?= e(fmt_datetime($r['reviewed_at'])) ?><?= $r['admin_note'] ? ': ' . e($r['admin_note']) : '' ?></p>
        <?php endif; ?>
    </div>
<?php endforeach; endif; ?>

<?php if ($tab === 'content'):
    $posts = $pdo->query("SELECT p.id, p.title, p.status, p.created_at, u.nickname FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN rooms r ON r.id = p.room_id
        WHERE p.status <> 'deleted' AND (p.room_id IS NULL OR r.visibility = 'public') ORDER BY p.created_at DESC LIMIT 30")->fetchAll();
    $comments = $pdo->query("SELECT c.id, c.body, c.status, c.created_at, c.post_id, u.nickname FROM comments c JOIN users u ON u.id = c.user_id
        JOIN posts p ON p.id = c.post_id LEFT JOIN rooms r ON r.id = p.room_id
        WHERE c.status <> 'deleted' AND (p.room_id IS NULL OR r.visibility = 'public') ORDER BY c.created_at DESC LIMIT 30")->fetchAll(); ?>
    <p class="muted">Posts and comments in private rooms are not listed here. They are reviewed only when someone reports them.</p>
    <div class="card"><h3 class="card-title">Recent public posts</h3><div class="table-wrap"><table class="table"><thead><tr><th>Post</th><th>Author</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($posts as $p): ?><tr><td><?= e($p['title']) ?><br><span class="muted"><?= e(fmt_datetime($p['created_at'])) ?></span></td><td><?= e($p['nickname']) ?></td><td><?= e($p['status']) ?></td>
            <td><form method="post" class="btn-row"><?= csrf_field() ?><input type="hidden" name="action" value="content_action"><input type="hidden" name="kind" value="post"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><?= reason_input() ?>
                <?php if ($p['status'] === 'hidden'): ?><button class="btn btn-secondary btn-sm" name="op" value="unhide">Unhide</button><?php else: ?><button class="btn btn-secondary btn-sm" name="op" value="hide">Hide</button><?php endif; ?>
                <button class="btn btn-danger btn-sm" name="op" value="delete" data-confirm="Delete this post?">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <div class="card"><h3 class="card-title">Recent public comments</h3><div class="table-wrap"><table class="table"><thead><tr><th>Comment</th><th>Author</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($comments as $c): ?><tr><td><?= e(excerpt($c['body'], 120)) ?></td><td><?= e($c['nickname']) ?></td><td><?= e($c['status']) ?></td>
            <td><form method="post" class="btn-row"><?= csrf_field() ?><input type="hidden" name="action" value="content_action"><input type="hidden" name="kind" value="comment"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><?= reason_input() ?>
                <?php if ($c['status'] === 'hidden'): ?><button class="btn btn-secondary btn-sm" name="op" value="unhide">Unhide</button><?php else: ?><button class="btn btn-secondary btn-sm" name="op" value="hide">Hide</button><?php endif; ?>
                <button class="btn btn-danger btn-sm" name="op" value="delete" data-confirm="Delete this comment?">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
<?php endif; ?>

<?php if ($tab === 'rooms'):
    $rooms = $pdo->query("SELECT r.*, u.nickname AS owner_nick, (SELECT COUNT(*) FROM room_members WHERE room_id = r.id) AS members FROM rooms r JOIN users u ON u.id = r.owner_id
        WHERE r.status <> 'deleted' ORDER BY r.created_at DESC LIMIT 50")->fetchAll(); ?>
    <div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Room</th><th>Owner</th><th>Type</th><th>Members</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php if (!$rooms): ?><tr><td colspan="6" class="muted">No rooms.</td></tr><?php endif; ?>
        <?php foreach ($rooms as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['owner_nick']) ?></td><td><?= e($r['visibility']) ?></td><td><?= (int)$r['members'] ?></td><td><?= e($r['status']) ?></td>
            <td><form method="post" class="btn-row"><?= csrf_field() ?><input type="hidden" name="action" value="room_action"><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>"><?= reason_input() ?>
                <button class="btn btn-secondary btn-sm" name="op" value="<?= $r['status'] === 'hidden' ? 'restore' : 'hide' ?>"><?= $r['status'] === 'hidden' ? 'Restore' : 'Hide' ?></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
