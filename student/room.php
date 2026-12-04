<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
require_once __DIR__ . '/../includes/rooms.php';
$user = require_login();
$uid = (int)$user['id'];
$id = get_int('id');
$room = get_room_for_user($pdo, $id, $uid);   // null for a private room the user does not belong to
if (!$room) {
    http_response_code(404);
    $page_title = 'Room not found';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="card empty">This room does not exist, or it is private.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
$is_owner = $room['my_role'] === 'owner';
$is_member = $room['my_role'] !== null;
$back = 'student/room.php?id=' . $id;

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    if ($action === 'join' && !$is_member && $room['visibility'] === 'public') {
        if (add_room_member($pdo, $room, $uid, null)) flash('success', 'You successfully joined the room.');
        else flash('error', 'Could not join the room. It may be full.');
    } elseif ($action === 'leave' && $is_member && !$is_owner) {
        $pdo->prepare('DELETE FROM room_members WHERE room_id = ? AND user_id = ?')->execute([$id, $uid]);
        flash('info', 'You left the room.');
        redirect('student/rooms.php');
    } elseif ($action === 'add_members' && $is_owner) {
        [$added, $problems] = add_members_by_ids($pdo, $room, post_str('members'), $uid);
        if ($added) flash('success', 'Members successfully added: ' . implode(', ', $added));
        if ($problems) flash('warning', 'Not added: ' . implode(', ', $problems));
        if (!$added && !$problems) flash('error', 'Enter at least one nickname.');
    } elseif ($action === 'remove_member' && $is_owner) {
        $target = (int)($_POST['user_id'] ?? 0);
        if ($target !== $uid) {
            $st = $pdo->prepare("DELETE FROM room_members WHERE room_id = ? AND user_id = ? AND member_role = 'member'");
            $st->execute([$id, $target]);
            if ($st->rowCount()) { notify($pdo, $target, 'room_removed', 'You were removed from the room "' . $room['name'] . '".'); flash('delete', 'Member successfully removed.'); }
        }
    } elseif ($action === 'delete_room' && $is_owner) {
        $pdo->prepare("UPDATE rooms SET status = 'deleted' WHERE id = ? AND owner_id = ?")->execute([$id, $uid]);
        flash('delete', 'Room successfully deleted.');
        redirect('student/rooms.php');
    }
    redirect($back);
}

$where = ' AND p.room_id = :rid';
$params = [':rid' => $id];
$total = count_posts($pdo, $uid, $where, $params);
[$page, $pages, $offset] = paginate($total, PER_PAGE, get_int('page', 1));
$posts = fetch_posts($pdo, $uid, $where, $params, PER_PAGE, $offset);
$pid_col = has_column($pdo, 'users', 'public_id') ? ', u.public_id' : '';
$st = $pdo->prepare('SELECT u.id, u.nickname, u.profile_picture, m.member_role' . $pid_col . ' FROM room_members m JOIN users u ON u.id = m.user_id
    WHERE m.room_id = ? ORDER BY m.member_role = \'owner\' DESC, u.nickname');
$st->execute([$id]);
$members = $st->fetchAll();

$page_title = $room['name'];
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="page-head" style="margin-bottom:.5rem">
        <div><h2><?= e($room['name']) ?> <span class="badge <?= $room['visibility'] === 'private' ? 'badge-orange' : 'badge-green' ?>"><?= e(ucfirst($room['visibility'])) ?> room</span></h2>
            <p class="muted">Created by <?= e($room['owner_nick']) ?> &middot; <?= count($members) ?> member<?= count($members) === 1 ? '' : 's' ?></p></div>
        <div class="btn-row">
            <?php if ($is_member): ?><a class="btn btn-primary" href="<?= e(url('student/create-post.php?room_id=' . $id)) ?>">New post in this room</a><?php endif; ?>
            <?php if (!$is_member): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join"><button class="btn btn-primary" type="submit">Join room</button></form><?php endif; ?>
            <?php if ($is_member && !$is_owner): ?><form method="post" data-confirm="Leave this room?"><?= csrf_field() ?><input type="hidden" name="action" value="leave"><button class="btn btn-secondary" type="submit">Leave</button></form><?php endif; ?>
        </div>
    </div>
    <?php if ($room['description']): ?><p><?= nl2br(e($room['description'])) ?></p><?php endif; ?>
</div>
<div class="two-col">
    <section class="card"><h3 class="card-title">Discussions</h3>
        <?php if (!$posts): ?><p class="empty">No posts in this room yet.</p><?php endif; ?>
        <?php foreach ($posts as $p) echo render_post_row($p); ?>
        <?= pager($page, $pages, ['id' => $id]) ?>
    </section>
    <aside>
        <section class="card"><h3 class="card-title">Members</h3>
            <?php foreach ($members as $m): ?>
                <div class="meta" style="margin-bottom:.4rem;justify-content:space-between">
                    <span style="display:flex;gap:.5rem;align-items:center"><?= avatar_img($m['profile_picture']) ?><a href="<?= e(url('student/user.php?id=' . (int)$m['id'])) ?>"><?= e($m['nickname']) ?></a><?php if (!empty($m['public_id'])): ?> <span class="muted idtag"><?= e($m['public_id']) ?></span><?php endif; ?>
                        <?php if ($m['member_role'] === 'owner'): ?><span class="badge badge-gray">Owner</span><?php endif; ?></span>
                    <?php if ($is_owner && $m['member_role'] !== 'owner'): ?>
                        <form method="post" data-confirm="Remove <?= e($m['nickname']) ?> from this room?"><?= csrf_field() ?><input type="hidden" name="action" value="remove_member"><input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>"><button class="btn-link" type="submit">Remove</button></form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
        <?php if ($is_owner): ?>
        <section class="card"><h3 class="card-title">Add members</h3>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_members">
                <div class="form-group"><textarea name="members" style="min-height:70px" placeholder="SH-7K3Q9X, SH-M4P2WC" required></textarea>
                    <div class="help">Use each person's StudyHub ID (on their profile or in People).</div></div>
                <button class="btn btn-primary btn-sm" type="submit">Add</button></form>
            <form method="post" data-confirm="Delete this room? Its posts will no longer be visible." style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="delete_room"><button class="btn btn-danger btn-sm" type="submit">Delete room</button></form>
        </section>
        <?php endif; ?>
    </aside>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
