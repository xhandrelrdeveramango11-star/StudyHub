<?php
// Settings menu: each option is a button that opens its own page.
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$set_items = [
    ['user', 'Edit profile', 'Picture, nickname, bio, course', 'student/profile.php'],
    ['lock', 'Change password', 'Update the password you log in with', 'student/settings-password.php'],
    ['sun', 'Appearance', 'Light mode or dark mode', 'student/settings-appearance.php'],
    ['shield', 'Privacy Center', 'Active status, name, age, followers and following', 'student/settings-privacy.php'],
    ['help', 'Help and Support Center', 'Answers to common questions', 'student/settings-help.php'],
    ['flag', 'Report a Problem', 'Tell the administrators about a bug or an issue', 'student/settings-report.php'],
    ['book', 'Rules and Community Guidelines', 'Read the StudyHub rules again', 'rules.php'],
];
$page_title = 'Settings';
include __DIR__ . '/../includes/header.php';
?>
<div class="setting-list">
    <?php foreach ($set_items as [$s_icon, $s_title, $s_desc, $s_href]): ?>
        <a class="setting-item" href="<?= e(url($s_href)) ?>">
            <span class="s-icon"><?= icon($s_icon, 22) ?></span>
            <span class="s-text"><span class="s-title"><?= e($s_title) ?></span><span class="s-desc"><?= e($s_desc) ?></span></span>
            <span class="chev"><?= icon('chevron-right') ?></span>
        </a>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
