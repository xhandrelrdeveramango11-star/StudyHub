<?php
// Student sidebar. $nav_active (optional) overrides which item is highlighted.
$nav_here = $nav_active ?? basename($_SERVER['SCRIPT_NAME'], '.php');
$nav_map = ['post' => 'explore', 'edit-post' => 'create-post', 'room' => 'rooms', 'create-room' => 'rooms', 'user' => 'profile', 'connections' => 'people', 'notifications' => '',
    'settings-password' => 'settings', 'settings-appearance' => 'settings', 'settings-privacy' => 'settings', 'settings-help' => 'settings', 'settings-report' => 'settings'];
$nav_here = $nav_map[$nav_here] ?? $nav_here;
$nav_items = [
    ['home', 'Home', 'home', 'student/home.php'],
    ['explore', 'Explore Discussions', 'explore', 'student/explore.php'],
    ['people', 'People', 'user-plus', 'student/people.php'],
    ['rooms', 'Rooms', 'users', 'student/rooms.php'],
    ['create-post', 'Create Post', 'plus', 'student/create-post.php'],
    ['my-posts', 'My Posts', 'file', 'student/my-posts.php'],
    ['favorites', 'Favorites', 'star', 'student/favorites.php'],
    ['history', 'Reading History', 'clock', 'student/history.php'],
    ['study-calendar', 'Study Calendar', 'calendar', 'student/study-calendar.php'],
    ['profile', 'My Profile', 'user', 'student/profile.php'],
    ['settings', 'Settings', 'settings', 'student/settings.php'],
];
?>
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-head">
        <a class="brand" href="<?= e(url('student/home.php')) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="28" height="28"><span class="nav-label">StudyHub</span></a>
        <button type="button" class="icon-btn sidebar-toggle" id="sidebarToggle" aria-label="Minimize or expand sidebar" title="Minimize / expand"><?= icon('chevron') ?></button>
    </div>
    <nav class="nav">
        <?php foreach ($nav_items as [$nav_key, $nav_label, $nav_icon, $nav_href]): ?>
            <a href="<?= e(url($nav_href)) ?>" class="nav-link<?= $nav_here === $nav_key ? ' active' : '' ?>" data-label="<?= e($nav_label) ?>" title="<?= e($nav_label) ?>"><?= icon($nav_icon) ?><span class="nav-label"><?= e($nav_label) ?></span></a>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="nav-link nav-button" data-label="Logout" title="Logout"><?= icon('logout') ?><span class="nav-label">Logout</span></button>
        </form>
    </nav>
</aside>
