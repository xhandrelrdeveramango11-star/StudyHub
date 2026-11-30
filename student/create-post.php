<?php
// Create a post. edit-post.php sets $edit_id and loads this same file, so both share one form.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
require_once __DIR__ . '/../includes/rooms.php';
require_once __DIR__ . '/../includes/upload.php';
$user = require_login();
$uid = (int)$user['id'];
$edit_id = $edit_id ?? 0;

$post = null;
if ($edit_id) {
    $st = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ? AND status = 'published'");
    $st->execute([$edit_id, $uid]);
    $post = $st->fetch();
    if (!$post) { flash('error', 'That post cannot be edited.'); redirect('student/my-posts.php'); }
}
$subjects = $pdo->query('SELECT id, name FROM subject_tags WHERE is_active = 1 ORDER BY name')->fetchAll();
$rooms = my_rooms($pdo, $uid);
// When editing, keep the post's current room in the list even if it is no longer one of the active rooms.
if ($post && $post['room_id'] && !in_array((int)$post['room_id'], array_map('intval', array_column($rooms, 'id')), true)) {
    $cur = $pdo->prepare('SELECT id, name, visibility FROM rooms WHERE id = ?'); $cur->execute([$post['room_id']]);
    if ($cur_room = $cur->fetch()) $rooms[] = $cur_room;
}
$f = [
    'title' => $post['title'] ?? '', 'subject_id' => (int)($post['subject_id'] ?? 0),
    'room_id' => (int)($post['room_id'] ?? get_int('room_id')),
    'explanation' => $post['explanation'] ?? '', 'questions' => $post['questions'] ?? '',
];
$errors = [];

if (is_post()) {
    csrf_check();
    $f['title'] = post_str('title'); $f['subject_id'] = (int)($_POST['subject_id'] ?? 0);
    $f['explanation'] = post_str('explanation'); $f['questions'] = post_str('questions');
    $f['room_id'] = (int)($_POST['room_id'] ?? 0);

    if (mb_strlen($f['title']) < 3 || mb_strlen($f['title']) > 150) $errors[] = 'Topic title must be 3 to 150 characters.';
    if (!in_array($f['subject_id'], array_map('intval', array_column($subjects, 'id')), true)) $errors[] = 'Choose a subject category.';
    if (mb_strlen($f['explanation']) < 10 || mb_strlen($f['explanation']) > 10000) $errors[] = '"Explain It Simply" must be 10 to 10,000 characters.';
    if (mb_strlen($f['questions']) < 5 || mb_strlen($f['questions']) > 5000) $errors[] = '"What I Don\'t Understand" must be 5 to 5,000 characters.';
    $room_id = null;
    if ($f['room_id']) {   // 0 = General (public). Otherwise it must be a room the student belongs to.
        if (!in_array($f['room_id'], array_map('intval', array_column($rooms, 'id')), true)) $errors[] = 'You can only post in rooms you belong to.';
        else $room_id = $f['room_id'];
    }

    $new_path = null;
    if (!$errors && isset($_FILES['image']) && upload_present($_FILES['image'])) {
        [$new_path, $img_err] = save_image($_FILES['image'], 'post');
        if ($img_err) $errors[] = $img_err;
    }
    if (!$errors) {
        $remove = (($_POST['remove_image'] ?? '0') === '1');
        if ($edit_id) {
            $path = $post['image_path'];
            if ($new_path) { delete_image($path); $path = $new_path; }
            elseif ($remove) { delete_image($path); $path = null; }
            $pdo->prepare('UPDATE posts SET title = ?, subject_id = ?, room_id = ?, explanation = ?, questions = ?, image_path = ? WHERE id = ? AND user_id = ?')
                ->execute([$f['title'], $f['subject_id'], $room_id, $f['explanation'], $f['questions'], $path, $edit_id, $uid]);
            flash('success', 'Post successfully updated.');
            redirect('student/post.php?id=' . $edit_id);
        }
        $pdo->prepare('INSERT INTO posts (user_id, room_id, subject_id, title, explanation, questions, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$uid, $room_id, $f['subject_id'], $f['title'], $f['explanation'], $f['questions'], $new_path]);
        flash('success', 'Post successfully published.');
        redirect('student/post.php?id=' . (int)$pdo->lastInsertId());
    }
    if ($new_path) delete_image($new_path);   // do not leave an orphan file behind
}
$has_image = $post && $post['image_path'];
$page_title = $edit_id ? 'Edit Post' : 'Create Post';
$page_scripts = ['image-preview.js'];
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2><?= $edit_id ? 'Edit your post' : 'Share what you are learning' ?></h2>
    <?php if ($errors): ?><div class="alert alert-error"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group"><label for="title">Topic title</label><input type="text" id="title" name="title" maxlength="150" value="<?= e($f['title']) ?>" required></div>
        <div class="form-row">
            <div class="form-group"><label for="subject_id">Subject category</label>
                <select id="subject_id" name="subject_id" required><option value="">Choose a subject</option>
                    <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $f['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="room_id">Post to</label>
                <select id="room_id" name="room_id"><option value="0">General discussions (public)</option>
                    <?php foreach ($rooms as $r): ?><option value="<?= (int)$r['id'] ?>" <?= $f['room_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?> (<?= e($r['visibility']) ?> room)</option><?php endforeach; ?>
                </select>
                <div class="help">General is visible to everyone. A private room is visible only to its members.
                    <?php if (!$rooms): ?>You have no rooms yet: <a href="<?= e(url('student/create-room.php')) ?>">create a private room</a>.<?php endif; ?>
                    <?php if ($edit_id): ?>You can move this post between General and your rooms.<?php endif; ?></div></div>
        </div>
        <div class="form-group"><label for="explanation">Explain it simply</label>
            <textarea id="explanation" name="explanation" required><?= e($f['explanation']) ?></textarea>
            <div class="help">Explain the topic in your own words, as if teaching a classmate.</div></div>
        <div class="form-group"><label for="questions">What I don't understand</label>
            <textarea id="questions" name="questions" required><?= e($f['questions']) ?></textarea>
            <div class="help">Where are you stuck? What would you like others to clarify?</div></div>
        <div class="form-group"><label for="image">Image (optional)</label>
            <input type="hidden" name="remove_image" id="remove-flag" value="0">
            <div class="upload-box">
                <div class="upload-preview">
                    <img id="image-preview" alt="Image preview" <?= $has_image ? 'src="' . e(post_image_url((int)$post['id'])) . '"' : 'hidden' ?>>
                    <span id="image-placeholder" <?= $has_image ? 'hidden' : '' ?>>No image selected</span>
                </div>
                <div class="upload-actions">
                    <div class="btn-row">
                        <input type="file" id="image" name="image" class="file-input" accept="image/jpeg,image/png,image/webp" data-image-input
                               data-max-pick="<?= MAX_PICK_BYTES ?>" data-max-px="<?= POST_IMAGE_MAX_PX ?>" data-quality="<?= IMAGE_QUALITY ?>"
                               data-preview="#image-preview" data-placeholder="#image-placeholder" data-remove="#image-remove" data-flag="#remove-flag" data-message="#image-msg">
                        <label for="image" class="btn btn-secondary"><?= icon('image') ?> <?= $has_image ? 'Change image' : 'Choose image' ?></label>
                        <button type="button" id="image-remove" class="btn btn-danger-soft" <?= $has_image ? '' : 'hidden' ?>><?= icon('x') ?> Remove</button>
                    </div>
                    <div class="help" id="image-msg" role="status"></div>
                    <div class="help">JPG, PNG or WebP, up to <?= (int)(MAX_PICK_BYTES / 1048576) ?> MB. Big photos are resized in your browser before upload. Do not show personal information.</div>
                </div>
            </div></div>
        <div class="btn-row">
            <button class="btn btn-primary" type="submit"><?= $edit_id ? 'Save changes' : 'Publish post' ?></button>
            <a class="btn btn-secondary" href="<?= e(url($edit_id ? 'student/post.php?id=' . $edit_id : 'student/home.php')) ?>">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
