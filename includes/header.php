<?php
// Student page header. Before including: call require_login() so $user exists, and set $page_title.
$hdr_stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$hdr_stmt->execute([$user['id']]);
$unread = (int)$hdr_stmt->fetchColumn();
// Remember when the student was last active (at most once a minute). Skipped if the v2 database update is not applied yet.
if (array_key_exists('last_active_at', $user) && (!$user['last_active_at'] || strtotime($user['last_active_at']) < time() - 60)) {
    $pdo->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);
}
include __DIR__ . '/head.php';
?>
<body class="app">
<?php include __DIR__ . '/bubbles.php'; ?>
<div class="shell">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="content-wrap">
    <header class="topbar">
        <button type="button" class="icon-btn mobile-only" id="mobileMenuBtn" aria-label="Open menu"><?= icon('menu') ?></button>
        <h1 class="topbar-title"><?= e($page_title) ?></h1>
        <div class="topbar-actions">
            <button type="button" class="icon-btn" id="themeToggle" aria-label="Switch light/dark theme" title="Switch light/dark theme"><span class="show-light"><?= icon('moon') ?></span><span class="show-dark"><?= icon('sun') ?></span></button>
            <a class="icon-btn notif-link" href="<?= e(url('student/notifications.php')) ?>" title="Notifications" aria-label="Notifications"><?= icon('bell') ?><?php if ($unread): ?><span class="count-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></a>
            <a class="topbar-user" href="<?= e(url('student/profile.php')) ?>"><?= avatar_img($user['profile_picture']) ?><span><?= e($user['nickname']) ?></span></a>
        </div>
    </header>
    <main class="main" id="main">
        <div class="container">
            <?php include __DIR__ . '/flashes.php'; ?>
