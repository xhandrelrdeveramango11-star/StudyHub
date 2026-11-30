<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$faq = [
    ['How do I create a study post?', 'Open Create Post, write a title, pick a subject, then fill in "Explain it simply" (what you understand) and "What I don\'t understand" (where you are stuck). You can attach one picture if it helps.'],
    ['How do I make a post private?', 'Posts in a private room can only be seen by that room\'s members. Create a private room from Rooms, add the people you want, then post in it. You can also edit an existing post and change "Post to" to one of your rooms.'],
    ['What is the difference between a public and a private room?', 'Anyone can see and join a public room. In a private room only the people the creator adds can see or join it. A room\'s type cannot be changed after it is created.'],
    ['Why can I not change my nickname?', 'A nickname can be changed once every ' . NICKNAME_COOLDOWN_DAYS . ' days to prevent impersonation. Your profile page shows when you can change it again.'],
    ['How does the study timer work?', 'In Study Calendar press Start, Pause or Resume as you study, then End and save. Only recorded sessions (or sessions you add manually) count. Sessions under 1 minute are not saved.'],
    ['How is my study streak counted?', 'A streak is the number of consecutive days with at least one saved session. It stays alive if you studied yesterday and have not studied yet today.'],
    ['What happens when I get a warning?', 'An administrator writes the reason and you get a notification. If you receive ' . WARNINGS_FOR_DEACTIVATION . ' warnings in the same calendar month, your account is suspended automatically. Serious violations can be suspended sooner.'],
    ['My account was suspended. What can I do?', 'Log in with your email and password. You will see the reason and a form to submit one appeal. You will be notified of the decision.'],
    ['Who can see my real name, age and active status?', 'Only you and administrators, unless you make them public. Change this any time in the Privacy Center.'],
    ['How do I follow someone?', 'Open People in the sidebar, search for a nickname and press Follow. You can also follow from a person\'s profile. Following is one-way, so they do not have to follow you back. Your Following and Followers lists are in People too.'],
    ['Can I hide who follows me?', 'Yes. In Settings > Privacy Center you can make your followers list and your following list Public or Private separately.'],
    ['How do I report a post or comment?', 'Open the post, choose Report under it (or under a comment), pick a reason and send. Administrators review reports.'],
];
$page_title = 'Help and Support Center';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="btn btn-secondary btn-sm" href="<?= e(url('student/settings.php')) ?>">&lsaquo; Back to Settings</a></p>
<div class="card">
    <h3 class="card-title">Frequently asked questions</h3>
    <?php foreach ($faq as [$faq_q, $faq_a]): ?>
        <details style="padding:.5rem 0;border-bottom:1px solid var(--border)"><summary><?= e($faq_q) ?></summary><p><?= e($faq_a) ?></p></details>
    <?php endforeach; ?>
</div>
<div class="card"><h3 class="card-title">Still need help?</h3>
    <div class="btn-row"><a class="btn btn-primary" href="<?= e(url('student/settings-report.php')) ?>"><?= icon('flag') ?> Report a problem</a>
        <a class="btn btn-secondary" href="<?= e(url('rules.php')) ?>"><?= icon('book') ?> Read the rules</a></div>
    <p style="margin-top:.9rem"><strong>Email us:</strong> <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></p>
    <p class="muted">StudyHub was created by Xhandrel R. De Vera.</p></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
