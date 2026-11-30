<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
require_once __DIR__ . '/../includes/study_stats.php';
require_once __DIR__ . '/../includes/quotes.php';
$user = require_login();
$uid = (int)$user['id'];
$page_title = 'Home';

$recent = fetch_posts($pdo, $uid, '', [], 6, 0);

// Discussions this student opened most recently (only ones they are still allowed to see)
$st = $pdo->prepare('SELECT p.id, p.title, p.user_id, u.nickname, s.name AS subject_name, h.last_viewed_at
    FROM reading_history h JOIN posts p ON p.id = h.post_id JOIN users u ON u.id = p.user_id
    JOIN subject_tags s ON s.id = p.subject_id LEFT JOIN rooms r ON r.id = p.room_id
    WHERE h.user_id = :uid AND ' . visible_post_clause() . ' ORDER BY h.last_viewed_at DESC LIMIT 5');
$st->execute([':uid' => $uid, ':viewer' => $uid]);
$opened = $st->fetchAll();

$st = $pdo->prepare('SELECT s.id, s.name, COUNT(*) AS c FROM posts p JOIN subject_tags s ON s.id = p.subject_id
    LEFT JOIN rooms r ON r.id = p.room_id WHERE ' . visible_post_clause() . ' GROUP BY s.id, s.name ORDER BY c DESC, s.name LIMIT 6');
$st->execute([':viewer' => $uid]);
$popular = $st->fetchAll();

$today = date('Y-m-d');
[$m_from, $m_to] = period_range('month', $today);
$month = period_stats(study_daily_totals($pdo, $uid, $m_from, $m_to), $m_from, $m_to);
$streak = streak_stats(study_all_dates($pdo, $uid), $today);

include __DIR__ . '/../includes/header.php';
?>
<section class="card welcome">
    <?= avatar_img($user['profile_picture'], 'avatar avatar-lg') ?>
    <div style="flex:1;min-width:240px">
        <h2><?= e(greeting()) ?>, <?= e($user['nickname']) ?>!</h2>
        <?php if ($user['bio']): ?><p class="bio"><?= e($user['bio']) ?></p>
        <?php else: ?><p class="bio">You have no bio yet. <a href="<?= e(url('student/profile.php')) ?>">Add one to your profile</a>.</p><?php endif; ?>
        <blockquote class="quote">&ldquo;<?= e(daily_quote()) ?>&rdquo;<small>Today's motivation</small></blockquote>
        <div class="quick-links">
            <a class="btn btn-primary" href="<?= e(url('student/create-post.php')) ?>"><?= icon('plus') ?> Create a post</a>
            <a class="btn btn-secondary" href="<?= e(url('student/study-calendar.php')) ?>"><?= icon('calendar') ?> Start studying</a>
            <a class="btn btn-secondary" href="<?= e(url('student/rooms.php')) ?>"><?= icon('users') ?> Browse rooms</a>
        </div>
    </div>
</section>

<form method="get" action="<?= e(url('student/explore.php')) ?>" role="search" style="display:flex;gap:.5rem;margin-bottom:1rem">
    <input type="text" name="q" placeholder="Search topics or keywords" aria-label="Search discussions">
    <button class="btn btn-secondary" type="submit">Search</button>
</form>

<div class="two-col">
    <div>
        <section class="card">
            <h3 class="card-title">Continue where you left off</h3>
            <?php if (!$opened): ?><p class="empty">Discussions you open will show up here.</p><?php endif; ?>
            <?php foreach ($opened as $o): ?>
                <div class="recent-item">
                    <div><a href="<?= e(url('student/post.php?id=' . (int)$o['id'])) ?>"><strong><?= e($o['title']) ?></strong></a>
                        <div class="meta"><span class="tag"><?= e($o['subject_name']) ?></span><span class="muted">by <?= e($o['nickname']) ?></span></div></div>
                    <span class="muted" style="white-space:nowrap"><?= e(date('M j, g:i A', strtotime($o['last_viewed_at']))) ?></span>
                </div>
            <?php endforeach; ?>
            <?php if ($opened): ?><p style="margin-top:.5rem"><a href="<?= e(url('student/history.php')) ?>">See full reading history</a></p><?php endif; ?>
        </section>
        <section class="card">
            <h3 class="card-title">Recent discussions</h3>
            <?php if (!$recent): ?><p class="empty">No discussions yet. Be the first to post.</p><?php endif; ?>
            <?php foreach ($recent as $p) echo render_post_row($p); ?>
            <p><a href="<?= e(url('student/explore.php')) ?>">See all discussions</a></p>
        </section>
    </div>
    <aside>
        <section class="card">
            <h3 class="card-title">Your study this month</h3>
            <p><strong><?= e(fmt_hours($month['seconds'])) ?></strong> hours &middot; <strong><?= (int)$month['sessions'] ?></strong> sessions &middot; <strong><?= (int)$month['active_days'] ?></strong> active days</p>
            <p class="muted">Current streak: <?= (int)$streak['current'] ?> day<?= $streak['current'] === 1 ? '' : 's' ?></p>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('student/study-calendar.php')) ?>">Open study calendar</a>
        </section>
        <section class="card">
            <h3 class="card-title">Popular topics</h3>
            <?php if (!$popular): ?><p class="muted">Nothing yet.</p><?php endif; ?>
            <?php foreach ($popular as $t): ?>
                <p><a href="<?= e(url('student/explore.php?subject=' . (int)$t['id'])) ?>"><?= e($t['name']) ?></a> <span class="muted">(<?= (int)$t['c'] ?>)</span></p>
            <?php endforeach; ?>
        </section>
    </aside>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
