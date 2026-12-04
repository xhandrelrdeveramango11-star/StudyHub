<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('student/home.php');

$page_title = 'Create account';
$page_scripts = ['register-form.js'];
$errors = [];
$old = ['real_name' => '', 'nickname' => '', 'email' => '', 'age' => '', 'user_type' => 'student', 'course' => '', 'course_other' => '', 'bio' => ''];
$old_college = false;

if (is_post()) {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = post_str($k);
    $old_college = isset($_POST['is_college']);
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($old['real_name']) < 2 || mb_strlen($old['real_name']) > 100) $errors[] = 'Enter your name (2 to 100 characters).';
    if ($err = nickname_error($old['nickname'])) $errors[] = $err;
    if (!valid_gmail($old['email'])) $errors[] = 'Email must contain @ and end with ' . EMAIL_DOMAIN . ' (example: juan@gmail.com).';
    if (mb_strlen($old['bio']) > 300) $errors[] = 'Your bio can be at most 300 characters.';
    if (!valid_age($old['age'])) $errors[] = 'Age must be a number from ' . AGE_MIN . ' to ' . AGE_MAX . '.';
    if (!in_array($old['user_type'], USER_TYPES, true)) $errors[] = 'Choose Student or Teacher.';

    $is_college = ($old['user_type'] === 'student' && $old_college) ? 1 : 0;
    $course = null;
    if ($is_college) {
        if (!in_array($old['course'], COURSES, true)) $errors[] = 'Choose your course.';
        elseif ($old['course'] === COURSE_OTHER) {
            if (mb_strlen($old['course_other']) < 2 || mb_strlen($old['course_other']) > 100) $errors[] = 'Type your course (2 to 100 characters).';
            else $course = $old['course_other'];
        } else $course = $old['course'];
    }
    if (strlen($password) < PASSWORD_MIN) $errors[] = 'Password must be at least ' . PASSWORD_MIN . ' characters.';
    elseif (strlen($password) > 72) $errors[] = 'Password must be 72 characters or fewer.';
    elseif ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (empty($_POST['agree'])) $errors[] = 'You must agree to the StudyHub Rules and Community Guidelines.';

    if (!$errors) {
        $email = strtolower($old['email']);
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?'); $st->execute([$email]);
        if ($st->fetchColumn()) $errors[] = 'That email is already registered.';
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE nickname = ?'); $st->execute([$old['nickname']]);
        if ($st->fetchColumn()) $errors[] = 'That nickname is already taken.';
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $cols = 'email, password_hash, nickname, real_name, age, user_type, is_college, course, bio';
            $vals = [$email, password_hash($password, PASSWORD_DEFAULT), $old['nickname'], $old['real_name'],
                     (int)$old['age'], $old['user_type'], $is_college, $course, $old['bio'] !== '' ? $old['bio'] : null];
            if (has_column($pdo, 'users', 'public_id')) { $cols .= ', public_id'; $vals[] = generate_public_id($pdo); }   // permanent StudyHub ID
            $pdo->prepare('INSERT INTO users (' . $cols . ') VALUES (' . implode(', ', array_fill(0, count($vals), '?')) . ')')->execute($vals);
            $new_id = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO terms_acceptance (user_id, terms_version) VALUES (?, ?)')->execute([$new_id, TERMS_VERSION]);
            $pdo->commit();
            flash('success', 'Account successfully created. You can log in now.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getCode() === '23000' ? 'That email or nickname was just taken. Try another.' : 'Could not create the account. Please try again.';
        }
    }
}
$show_about = true; $main_class = 'fold';
include __DIR__ . '/includes/public_header.php';
?>
<div class="card">
    <h2>Create your StudyHub account</h2>
    <?php if ($errors): ?><div class="alert alert-error"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" id="account-form" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="real_name">Name</label>
            <input type="text" id="real_name" name="real_name" maxlength="100" value="<?= e($old['real_name']) ?>" required>
            <div class="help">Your real name. It stays private unless you make it public in your profile.</div></div>
        <div class="form-group"><label for="nickname">Nickname</label>
            <input type="text" id="nickname" name="nickname" maxlength="<?= NICKNAME_MAX ?>" value="<?= e($old['nickname']) ?>" required>
            <div class="help">Shown on your posts. Letters, numbers, underscore and dot. You can change it once every <?= NICKNAME_COOLDOWN_DAYS ?> days.</div></div>
        <div class="form-row">
            <div class="form-group"><label for="age">Age</label>
                <input type="number" id="age" name="age" min="<?= AGE_MIN ?>" max="<?= AGE_MAX ?>" value="<?= e($old['age']) ?>" required>
                <div class="help">Private unless you make it public.</div></div>
            <div class="form-group"><label>I am a</label>
                <div class="radio-row">
                    <?php foreach (USER_TYPES as $t): ?><label><input type="radio" name="user_type" value="<?= e($t) ?>" <?= $old['user_type'] === $t ? 'checked' : '' ?>> <?= e(ucfirst($t)) ?></label><?php endforeach; ?>
                </div></div>
        </div>
        <div class="form-group" id="college-row"><label class="check"><input type="checkbox" id="is_college" name="is_college" value="1" <?= $old_college ? 'checked' : '' ?>> I am a college student</label></div>
        <div class="form-group" id="course-row"><label for="course">Course</label>
            <select id="course" name="course"><option value="">Choose your course</option>
                <?php foreach (COURSES as $c): ?><option value="<?= e($c) ?>" <?= $old['course'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group" id="course-other-row"><label for="course_other">Your course</label>
            <input type="text" id="course_other" name="course_other" maxlength="100" value="<?= e($old['course_other']) ?>"></div>
        <div class="form-group"><label for="bio">Bio (optional)</label>
            <textarea id="bio" name="bio" maxlength="300" style="min-height:80px" placeholder="Tell others a little about yourself"><?= e($old['bio']) ?></textarea>
            <div class="help">Shown on your profile. You can change it later.</div></div>
        <div class="form-group"><label for="email">Gmail address</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>" placeholder="name@gmail.com" required>
            <div class="help">Must end with <?= e(EMAIL_DOMAIN) ?>. It is not verified yet.</div></div>
        <div class="form-row">
            <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="new-password" required></div>
            <div class="form-group"><label for="confirm_password">Confirm password</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required></div>
        </div>
        <div class="form-group"><label class="check"><input type="checkbox" name="agree" value="1" required <?= (!empty($_POST['agree']) || isset($_GET['agreed'])) ? 'checked' : '' ?>>
            <span>I have read and agree to the StudyHub Rules and Community Guidelines. <a href="<?= e(url('rules.php?from=register')) ?>" data-save-form>Read the rules</a></span></label></div>
        <button class="btn btn-primary" type="submit">Create account</button>
        <p class="muted" style="margin-top:.75rem">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </form>
</div>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
