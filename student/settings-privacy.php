<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$uid = (int)$user['id'];
$has_active = array_key_exists('show_active_status', $user);      // false until sql/update_v2.sql is imported
$has_follow = array_key_exists('followers_visibility', $user);    // false until sql/update_v3.sql is imported
if (is_post()) {
    csrf_check();
    $rn = post_str('real_name_visibility'); $av = post_str('age_visibility');
    $fr = post_str('followers_visibility'); $fg = post_str('following_visibility');
    $ok = in_array($rn, ['private', 'public'], true) && in_array($av, ['private', 'public'], true)
       && (!$has_follow || (in_array($fr, ['private', 'public'], true) && in_array($fg, ['private', 'public'], true)));
    if (!$ok) {
        flash('error', 'Choose Private or Public for each option.');
    } else {
        $sets = ['real_name_visibility = ?', 'age_visibility = ?']; $vals = [$rn, $av];
        if ($has_active) { $sets[] = 'show_active_status = ?'; $vals[] = isset($_POST['show_active_status']) ? 1 : 0; }
        if ($has_follow) { $sets[] = 'followers_visibility = ?'; $vals[] = $fr; $sets[] = 'following_visibility = ?'; $vals[] = $fg; }
        $vals[] = $uid;
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
        flash('success', 'Privacy settings successfully saved.');
    }
    redirect('student/settings-privacy.php');
}
$st = $pdo->prepare('SELECT terms_version, accepted_at FROM terms_acceptance WHERE user_id = ? ORDER BY id DESC LIMIT 1');
$st->execute([$uid]);
$terms = $st->fetch();
function vis_radios(string $name, string $current): void { ?>
    <div class="radio-row"><label><input type="radio" name="<?= e($name) ?>" value="private" <?= $current === 'private' ? 'checked' : '' ?>> Private</label>
        <label><input type="radio" name="<?= e($name) ?>" value="public" <?= $current === 'public' ? 'checked' : '' ?>> Public</label></div>
<?php }
$page_title = 'Privacy Center';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="btn btn-secondary btn-sm" href="<?= e(url('student/settings.php')) ?>">&lsaquo; Back to Settings</a></p>
<?php if (!$has_active || !$has_follow): ?><div class="alert alert-warning">Some options need the database updates. Import <code>sql/update_v2.sql</code> and <code>sql/update_v3.sql</code> in phpMyAdmin, then reload this page.</div><?php endif; ?>
<form method="post" class="card"><?= csrf_field() ?>
    <h3 class="card-title">Privacy Center</h3>
    <label class="switch-row">
        <span><strong>Show my active status</strong><span class="help" style="display:block">When on, others can see "Active now" or when you were last active on your profile. Turn it off to hide it.</span></span>
        <input type="checkbox" class="switch" name="show_active_status" value="1" <?= (!$has_active || $user['show_active_status']) ? 'checked' : '' ?> <?= $has_active ? '' : 'disabled' ?>>
    </label>
    <div class="form-group" style="margin-top:1rem"><label>Real name</label><?php vis_radios('real_name_visibility', $user['real_name_visibility']); ?></div>
    <div class="form-group"><label>Age</label><?php vis_radios('age_visibility', $user['age_visibility']); ?></div>
    <?php if ($has_follow): ?>
    <div class="form-group"><label>Who can see my followers</label><?php vis_radios('followers_visibility', $user['followers_visibility']); ?>
        <div class="help">Private: only you can see the list and the number.</div></div>
    <div class="form-group"><label>Who can see the people I follow</label><?php vis_radios('following_visibility', $user['following_visibility']); ?></div>
    <?php endif; ?>
    <p class="muted">Your nickname and your posts are always visible to the people allowed to see them. Posts in a private room are visible only to that room's members.</p>
    <button class="btn btn-primary" type="submit">Save privacy settings</button>
</form>
<div class="card"><h3 class="card-title">Rules you accepted</h3>
    <p>Version <?= e($terms['terms_version'] ?? TERMS_VERSION) ?><?= $terms ? ', accepted on ' . e(fmt_date($terms['accepted_at'])) : '' ?>. <a href="<?= e(url('rules.php')) ?>">Read the Rules and Community Guidelines</a></p></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
