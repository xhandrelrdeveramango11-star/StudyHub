<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
$user = require_login();
$uid = (int)$user['id'];
$errors = [];

// Nickname rule: only once every NICKNAME_COOLDOWN_DAYS days.
$next_nick_change = null;
if ($user['nickname_changed_at']) {
    $ts = strtotime($user['nickname_changed_at']) + NICKNAME_COOLDOWN_DAYS * 86400;
    if ($ts > time()) $next_nick_change = $ts;
}
$can_change_nick = $next_nick_change === null;

if (is_post()) {
    csrf_check();
    $real_name = post_str('real_name'); $bio = post_str('bio'); $age = post_str('age');
    $nick = $can_change_nick ? post_str('nickname') : $user['nickname'];
    $rn_vis = post_str('real_name_visibility'); $age_vis = post_str('age_visibility');
    $is_college = ($user['user_type'] === 'student' && isset($_POST['is_college'])) ? 1 : 0;
    $course_sel = post_str('course'); $course_other = post_str('course_other');

    if (mb_strlen($real_name) < 2 || mb_strlen($real_name) > 100) $errors[] = 'Enter your name (2 to 100 characters).';
    $nick_changed = $nick !== $user['nickname'];
    if ($nick_changed) {
        if ($err = nickname_error($nick)) $errors[] = $err;
        else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE nickname = ? AND id <> ?'); $st->execute([$nick, $uid]);
            if ($st->fetchColumn()) $errors[] = 'That nickname is already taken.';
        }
    }
    if (!valid_age($age)) $errors[] = 'Age must be a number from ' . AGE_MIN . ' to ' . AGE_MAX . '.';
    if (mb_strlen($bio) > 300) $errors[] = 'Your bio can be at most 300 characters.';
    if (!in_array($rn_vis, ['private', 'public'], true) || !in_array($age_vis, ['private', 'public'], true)) $errors[] = 'Choose Private or Public for name and age.';
    $course = null;
    if ($is_college) {
        if (!in_array($course_sel, COURSES, true)) $errors[] = 'Choose your course.';
        elseif ($course_sel === COURSE_OTHER) {
            if (mb_strlen($course_other) < 2 || mb_strlen($course_other) > 100) $errors[] = 'Type your course (2 to 100 characters).';
            else $course = $course_other;
        } else $course = $course_sel;
    }
    $new_avatar = null;
    if (!$errors && isset($_FILES['avatar']) && upload_present($_FILES['avatar'])) {
        [$new_avatar, $img_err] = save_image($_FILES['avatar'], 'avatar');
        if ($img_err) $errors[] = $img_err;
    }
    if (!$errors) {
        $avatar = $user['profile_picture'];
        if ($new_avatar) { delete_image($avatar); $avatar = $new_avatar; }
        elseif (($_POST['remove_avatar'] ?? '0') === '1') { delete_image($avatar); $avatar = null; }
        $pdo->prepare('UPDATE users SET real_name = ?, nickname = ?, nickname_changed_at = ?, age = ?, real_name_visibility = ?, age_visibility = ?,
                       is_college = ?, course = ?, bio = ?, profile_picture = ? WHERE id = ?')
            ->execute([$real_name, $nick, $nick_changed ? date('Y-m-d H:i:s') : $user['nickname_changed_at'], (int)$age, $rn_vis, $age_vis,
                       $is_college, $course, $bio !== '' ? $bio : null, $avatar, $uid]);
        flash('success', 'Profile successfully updated.');
        redirect('student/profile.php');
    }
    if ($new_avatar) delete_image($new_avatar);
    // keep what they typed
    $user['real_name'] = $real_name; $user['bio'] = $bio; $user['age'] = $age; $user['real_name_visibility'] = $rn_vis; $user['age_visibility'] = $age_vis;
    $user['is_college'] = $is_college; $user['course'] = $course_sel === COURSE_OTHER ? COURSE_OTHER : $course_sel;
    if ($can_change_nick) $user['nickname'] = $nick;
}
$course_value = in_array($user['course'], COURSES, true) ? $user['course'] : ($user['course'] ? COURSE_OTHER : '');
$course_other_value = ($user['course'] && !in_array($user['course'], COURSES, true)) ? $user['course'] : ($_POST['course_other'] ?? '');

$page_title = 'My Profile';
$page_scripts = ['image-preview.js', 'register-form.js'];
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Edit your profile</h2>
    <p><a href="<?= e(url('student/user.php?id=' . $uid)) ?>">View how others see your profile</a></p>
    <?php if ($errors): ?><div class="alert alert-error"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" id="account-form" data-user-type="<?= e($user['user_type']) ?>">
        <?= csrf_field() ?>
        <div class="form-group"><label>Profile picture</label>
            <input type="hidden" name="remove_avatar" id="remove-avatar-flag" value="0">
            <div class="upload-box">
                <div class="upload-preview round"><img id="avatar-preview" src="<?= e(avatar_url($user['profile_picture'])) ?>" alt="Profile picture"></div>
                <div class="upload-actions">
                    <div class="btn-row">
                        <input type="file" id="avatar" name="avatar" class="file-input" accept="image/jpeg,image/png,image/webp" data-image-input
                               data-max-pick="<?= MAX_PICK_BYTES ?>" data-max-px="<?= AVATAR_MAX_PX ?>" data-quality="<?= IMAGE_QUALITY ?>"
                               data-preview="#avatar-preview" data-remove="#avatar-remove" data-flag="#remove-avatar-flag" data-message="#avatar-msg">
                        <label for="avatar" class="btn btn-secondary"><?= icon('image') ?> Change photo</label>
                        <button type="button" id="avatar-remove" class="btn btn-danger-soft" <?= $user['profile_picture'] ? '' : 'hidden' ?>><?= icon('x') ?> Remove</button>
                    </div>
                    <div class="help" id="avatar-msg" role="status">JPG, PNG or WebP. Large photos are resized automatically.</div>
                </div>
            </div></div>
        <?php if (!empty($user['public_id'])): ?>
        <div class="form-group"><label>Your StudyHub ID</label>
            <div class="id-row"><code class="id-chip"><?= e($user['public_id']) ?></code> <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($user['public_id']) ?>">Copy</button></div>
            <div class="help">Share this ID so classmates can add you to a private room. It never changes, even if you change your nickname.</div></div>
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group"><label for="nickname">Nickname</label>
                <input type="text" id="nickname" name="nickname" maxlength="<?= NICKNAME_MAX ?>" value="<?= e($user['nickname']) ?>" <?= $can_change_nick ? '' : 'disabled' ?>>
                <div class="help"><?= $can_change_nick ? 'Shown on your posts. You can change it once every ' . NICKNAME_COOLDOWN_DAYS . ' days.'
                    : 'You changed your nickname recently. You can change it again on ' . e(date('M j, Y', $next_nick_change)) . '.' ?></div></div>
            <div class="form-group"><label>Email</label><input type="text" value="<?= e($user['email']) ?>" disabled><div class="help"><?= e(user_type_label($user)) ?> account</div></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="real_name">Real name</label><input type="text" id="real_name" name="real_name" maxlength="100" value="<?= e($user['real_name']) ?>" required>
                <div class="radio-row"><label><input type="radio" name="real_name_visibility" value="private" <?= $user['real_name_visibility'] === 'private' ? 'checked' : '' ?>> Private</label>
                    <label><input type="radio" name="real_name_visibility" value="public" <?= $user['real_name_visibility'] === 'public' ? 'checked' : '' ?>> Public</label></div></div>
            <div class="form-group"><label for="age">Age</label><input type="number" id="age" name="age" min="<?= AGE_MIN ?>" max="<?= AGE_MAX ?>" value="<?= e($user['age']) ?>" required>
                <div class="radio-row"><label><input type="radio" name="age_visibility" value="private" <?= $user['age_visibility'] === 'private' ? 'checked' : '' ?>> Private</label>
                    <label><input type="radio" name="age_visibility" value="public" <?= $user['age_visibility'] === 'public' ? 'checked' : '' ?>> Public</label></div></div>
        </div>
        <?php if ($user['user_type'] === 'student'): ?>
        <div class="form-group" id="college-row"><label class="check"><input type="checkbox" id="is_college" name="is_college" value="1" <?= $user['is_college'] ? 'checked' : '' ?>> I am a college student</label></div>
        <div class="form-group" id="course-row"><label for="course">Course</label>
            <select id="course" name="course"><option value="">Choose your course</option>
                <?php foreach (COURSES as $c): ?><option value="<?= e($c) ?>" <?= $course_value === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="form-group" id="course-other-row"><label for="course_other">Your course</label><input type="text" id="course_other" name="course_other" maxlength="100" value="<?= e($course_other_value) ?>"></div>
        <?php endif; ?>
        <div class="form-group"><label for="bio">Bio (optional)</label><textarea id="bio" name="bio" maxlength="300" style="min-height:90px" placeholder="Tell others a little about yourself"><?= e($user['bio']) ?></textarea></div>
        <button class="btn btn-primary" type="submit">Save profile</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
