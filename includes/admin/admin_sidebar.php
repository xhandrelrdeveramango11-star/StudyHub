<?php
$nav_here = basename($_SERVER['SCRIPT_NAME'], '.php');
$nav_map = ['student-view' => 'students'];
$nav_here = $nav_map[$nav_here] ?? $nav_here;
$nav_items = [
    ['dashboard', 'Dashboard', 'home', 'admin/dashboard.php'],
    ['students', 'Students', 'users', 'admin/students.php'],
    ['appeals', 'Appeals', 'shield', 'admin/appeals.php'],
    ['moderation', 'Moderation', 'flag', 'admin/moderation.php'],
    ['warnings', 'Warnings', 'alert', 'admin/warnings.php'],
    ['problem-reports', 'Problem Reports', 'help', 'admin/problem-reports.php'],
    ['logs', 'Moderation Logs', 'file', 'admin/logs.php'],
    ['manage-subjects', 'Subjects', 'settings', 'admin/manage-subjects.php'],
];
?>
<aside class="sidebar admin-sidebar" id="sidebar" aria-label="Administrator navigation">
    <div class="sidebar-head">
        <a class="brand" href="<?= e(url('admin/dashboard.php')) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="28" height="28"><span class="nav-label">StudyHub Admin</span></a>
        <button type="button" class="icon-btn sidebar-toggle" id="sidebarToggle" aria-label="Minimize or expand sidebar" title="Minimize / expand"><?= icon('chevron') ?></button>
    </div>
    <nav class="nav">
        <?php foreach ($nav_items as [$nav_key, $nav_label, $nav_icon, $nav_href]): ?>
            <a href="<?= e(url($nav_href)) ?>" class="nav-link<?= $nav_here === $nav_key ? ' active' : '' ?>" data-label="<?= e($nav_label) ?>" title="<?= e($nav_label) ?>"><?= icon($nav_icon) ?><span class="nav-label"><?= e($nav_label) ?></span></a>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?><input type="hidden" name="to" value="admin">
            <button type="submit" class="nav-link nav-button" data-label="Logout" title="Logout"><?= icon('logout') ?><span class="nav-label">Logout</span></button>
        </form>
    </nav>
</aside>
