<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rooms.php';
$user = require_login();
$uid = (int)$user['id'];
$errors = [];
$f = ['name' => '', 'description' => '', 'visibility' => 'public', 'members' => ''];
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = post_str($k);
    if (mb_strlen($f['name']) < 3 || mb_strlen($f['name']) > ROOM_NAME_MAX) $errors[] = 'Room name must be 3 to ' . ROOM_NAME_MAX . ' characters.';
    if (mb_strlen($f['description']) > ROOM_DESC_MAX) $errors[] = 'The description can be at most ' . ROOM_DESC_MAX . ' characters.';
    if (!in_array($f['visibility'], ROOM_VISIBILITIES, true)) $errors[] = 'Choose Public or Private.';
    if (!$errors) {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO rooms (owner_id, name, description, visibility) VALUES (?, ?, ?, ?)')
            ->execute([$uid, $f['name'], $f['description'] !== '' ? $f['description'] : null, $f['visibility']]);
        $room_id = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO room_members (room_id, user_id, member_role) VALUES (?, ?, 'owner')")->execute([$room_id, $uid]);
        $pdo->commit();
        $room = ['id' => $room_id, 'name' => $f['name']];
        if ($f['members'] !== '') {
            [$added, $problems] = add_members_by_ids($pdo, $room, $f['members'], $uid);
            if ($problems) flash('warning', 'Some people were not added: ' . implode(', ', $problems));
        }
        flash('success', 'Room successfully created.');
        redirect('student/room.php?id=' . $room_id);
    }
}
$page_title = 'Create Room';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Create a discussion room</h2>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
        <div class="form-group"><label for="name">Room name</label><input type="text" id="name" name="name" maxlength="<?= ROOM_NAME_MAX ?>" value="<?= e($f['name']) ?>" required></div>
        <div class="form-group"><label for="description">Description (optional)</label><textarea id="description" name="description" maxlength="<?= ROOM_DESC_MAX ?>" style="min-height:80px"><?= e($f['description']) ?></textarea></div>
        <div class="form-group"><label>Who can join?</label>
            <div class="radio-row">
                <label><input type="radio" name="visibility" value="public" <?= $f['visibility'] === 'public' ? 'checked' : '' ?>> Public: anyone can see and join</label>
                <label><input type="radio" name="visibility" value="private" <?= $f['visibility'] === 'private' ? 'checked' : '' ?>> Private: only people you add</label>
            </div>
            <div class="help">This cannot be changed after the room is created.</div></div>
        <div class="form-group"><label for="members">Add people by StudyHub ID (optional)</label>
            <textarea id="members" name="members" style="min-height:70px" placeholder="SH-7K3Q9X, SH-M4P2WC"><?= e($f['members']) ?></textarea>
            <div class="help">Every member has a permanent StudyHub ID on their profile and in People. Separate IDs with commas or spaces. You can add more later (up to <?= ROOM_MAX_MEMBERS ?> members).</div></div>
        <div class="btn-row"><button class="btn btn-primary" type="submit">Create room</button><a class="btn btn-secondary" href="<?= e(url('student/rooms.php')) ?>">Cancel</a></div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
