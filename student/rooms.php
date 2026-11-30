<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rooms.php';
$user = require_login();
$uid = (int)$user['id'];
$q = trim((string)($_GET['q'] ?? ''));

$st = $pdo->prepare("SELECT r.*, m.member_role, (SELECT COUNT(*) FROM room_members WHERE room_id = r.id) AS members
    FROM rooms r JOIN room_members m ON m.room_id = r.id AND m.user_id = ?
    WHERE r.status = 'active' ORDER BY r.created_at DESC");
$st->execute([$uid]);
$mine = $st->fetchAll();

$sql = "SELECT r.*, u.nickname AS owner_nick, (SELECT COUNT(*) FROM room_members WHERE room_id = r.id) AS members
    FROM rooms r JOIN users u ON u.id = r.owner_id
    WHERE r.visibility = 'public' AND r.status = 'active'
    AND NOT EXISTS (SELECT 1 FROM room_members m WHERE m.room_id = r.id AND m.user_id = ?)";
$params = [$uid];
if ($q !== '') { $sql .= ' AND r.name LIKE ?'; $params[] = '%' . like_escape($q) . '%'; }
$st = $pdo->prepare($sql . ' ORDER BY r.created_at DESC LIMIT 30');
$st->execute($params);
$public = $st->fetchAll();

$page_title = 'Rooms';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2>Discussion rooms</h2><a class="btn btn-primary" href="<?= e(url('student/create-room.php')) ?>">Create a room</a></div>
<div class="card"><h3 class="card-title">My rooms</h3>
    <?php if (!$mine): ?><p class="empty">You are not in any room yet. Create one or join a public room below.</p><?php endif; ?>
    <?php foreach ($mine as $r): ?>
        <div class="room-card"><div><a href="<?= e(url('student/room.php?id=' . (int)$r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a>
            <span class="badge <?= $r['visibility'] === 'private' ? 'badge-orange' : 'badge-green' ?>"><?= e(ucfirst($r['visibility'])) ?></span>
            <?php if ($r['member_role'] === 'owner'): ?><span class="badge badge-gray">Owner</span><?php endif; ?>
            <div class="muted"><?= e(excerpt((string)$r['description'], 120)) ?> &middot; <?= (int)$r['members'] ?> member<?= (int)$r['members'] === 1 ? '' : 's' ?></div></div></div>
    <?php endforeach; ?>
</div>
<div class="card"><h3 class="card-title">Public rooms you can join</h3>
    <form method="get" style="display:flex;gap:.5rem;margin-bottom:.75rem"><input type="text" name="q" value="<?= e($q) ?>" placeholder="Search room names" aria-label="Search rooms"><button class="btn btn-secondary" type="submit">Search</button></form>
    <?php if (!$public): ?><p class="empty">No public rooms to show.</p><?php endif; ?>
    <?php foreach ($public as $r): ?>
        <div class="room-card"><div><a href="<?= e(url('student/room.php?id=' . (int)$r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a>
            <div class="muted"><?= e(excerpt((string)$r['description'], 120)) ?> &middot; by <?= e($r['owner_nick']) ?> &middot; <?= (int)$r['members'] ?> member<?= (int)$r['members'] === 1 ? '' : 's' ?></div></div>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('student/room.php?id=' . (int)$r['id'])) ?>">View</a></div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
