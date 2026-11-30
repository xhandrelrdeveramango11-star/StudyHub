<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/study_stats.php';
require_once __DIR__ . '/../includes/calendar_render.php';
$user = require_login();
$uid = (int)$user['id'];
$today = date('Y-m-d');

// Which view and date are we looking at? (Forms send the same values back so you stay where you were.)
$src = is_post() ? $_POST : $_GET;
$view = in_array($src['view'] ?? '', ['week', 'month', 'year'], true) ? $src['view'] : 'month';
$date = (isset($src['date']) && valid_date((string)$src['date'])) ? $src['date'] : $today;
$sel = (isset($src['sel']) && valid_date((string)$src['sel'])) ? $src['sel'] : $today;

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    if ($action === 'manual') {
        $d = post_str('study_date'); $subject = post_str('subject'); $notes = post_str('notes');
        $h = (int)($_POST['hours'] ?? 0); $m = (int)($_POST['minutes'] ?? 0);
        $secs = $h * 3600 + $m * 60;
        $err = '';
        if (!valid_date($d) || $d > $today) $err = 'Choose a study date that is today or earlier.';
        elseif (mb_strlen($subject) < 1 || mb_strlen($subject) > 100) $err = 'Subject or topic must be 1 to 100 characters.';
        elseif ($h < 0 || $h > 24 || $m < 0 || $m > 59 || $secs < 60 || $secs > MANUAL_MAX_SECONDS) $err = 'Enter a duration between 1 minute and 24 hours.';
        elseif (mb_strlen($notes) > 500) $err = 'Notes can be at most 500 characters.';
        if ($err) flash('error', $err);
        else {
            $pdo->prepare('INSERT INTO study_sessions (user_id, subject, study_date, duration_seconds, notes, source) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$uid, $subject, $d, $secs, $notes !== '' ? $notes : null, 'manual']);
            flash('success', 'Study session successfully added.');
            $sel = $d; $date = $d;
        }
    } elseif ($action === 'delete') {
        $st = $pdo->prepare('DELETE FROM study_sessions WHERE id = ? AND user_id = ?');
        $st->execute([(int)($_POST['session_id'] ?? 0), $uid]);
        flash($st->rowCount() ? 'delete' : 'error', $st->rowCount() ? 'Study session successfully deleted.' : 'Session not found.');
    }
    header('Location: ' . cal_url($view, $date, $sel));
    exit;
}

// Date ranges for the chosen view
[$from, $to, $label] = period_range($view, $date);
$year = (int)date('Y', strtotime($from));
$month = (int)date('n', strtotime($from));
$fetch_from = $from; $fetch_to = $to;
if ($view === 'month') { $fetch_from = week_start_of($from); $fetch_to = add_days(week_start_of($to), 6); }
$totals = study_daily_totals($pdo, $uid, $fetch_from, $fetch_to);
$stats = period_stats($totals, $from, $to);
$streak = streak_stats(study_all_dates($pdo, $uid), $today);
$subjects = subject_breakdown($pdo, $uid, $from, $to);
$day_sessions = sessions_on($pdo, $uid, $sel);
$day_total = array_sum(array_column($day_sessions, 'duration_seconds'));

// Navigation targets
if ($view === 'week') { $prev = add_days($from, -7); $next = add_days($from, 7); }
elseif ($view === 'month') { $prev = date('Y-m-d', strtotime($from . ' -1 month')); $next = date('Y-m-d', strtotime($from . ' +1 month')); }
else { $prev = ($year - 1) . '-01-01'; $next = ($year + 1) . '-01-01'; }
$names = ['week' => 'Week', 'month' => 'Month', 'year' => 'Year'];

$page_title = 'Study Calendar';
$page_scripts = ['timer.js', 'export-png.js'];
include __DIR__ . '/../includes/header.php';
?>
<div class="stats-grid">
    <div class="stat"><div class="n"><?= (int)$streak['current'] ?></div><div class="l">Current streak (days)</div></div>
    <div class="stat"><div class="n"><?= (int)$streak['longest'] ?></div><div class="l">Longest streak (days)</div></div>
    <div class="stat"><div class="n"><?= $streak['last'] ? e(date('M j', strtotime($streak['last']))) : '-' ?></div><div class="l">Last studied</div></div>
    <div class="stat"><div class="n"><?= (int)$stats['active_days'] ?></div><div class="l">Study days (<?= e($view) ?>)</div></div>
    <div class="stat"><div class="n"><?= (int)$stats['sessions'] ?></div><div class="l">Sessions</div></div>
    <div class="stat"><div class="n"><?= e(fmt_hours($stats['seconds'])) ?></div><div class="l">Hours studied</div></div>
</div>

<div class="two-col">
<div>
    <div class="card">
        <div class="tabs">
            <?php foreach ($names as $v => $n): ?><a class="<?= $view === $v ? 'active' : '' ?>" href="<?= e(cal_url($v, $date, $sel)) ?>"><?= e($n) ?></a><?php endforeach; ?>
        </div>
        <div class="cal-toolbar">
            <div class="btn-row">
                <?php if ($view === 'month'): ?><a class="btn btn-secondary btn-sm" href="<?= e(cal_url('month', ($year - 1) . '-' . sprintf('%02d', $month) . '-01', $sel)) ?>" title="Previous year">&laquo; Year</a><?php endif; ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(cal_url($view, $prev, $sel)) ?>">&lsaquo; Prev</a>
                <a class="btn btn-secondary btn-sm" href="<?= e(cal_url($view, $today, $today)) ?>"><?= $view === 'year' ? 'This year' : ($view === 'month' ? 'This month' : 'This week') ?></a>
                <a class="btn btn-secondary btn-sm" href="<?= e(cal_url($view, $next, $sel)) ?>">Next &rsaquo;</a>
                <?php if ($view === 'month'): ?><a class="btn btn-secondary btn-sm" href="<?= e(cal_url('month', ($year + 1) . '-' . sprintf('%02d', $month) . '-01', $sel)) ?>" title="Next year">Year &raquo;</a><?php endif; ?>
            </div>
            <div class="cal-title"><?= e($label) ?></div>
        </div>
        <?php
        if ($view === 'week') echo render_week_list($from, $totals, ['link' => true, 'sel' => $sel]);
        elseif ($view === 'month') echo render_month_grid($year, $month, $totals, ['link' => true, 'sel' => $sel]);
        else echo render_year_overview($year, $totals, true);
        echo render_legend();
        ?>
        <p class="muted" style="margin-top:.6rem">
            <?= e($label) ?>: <strong><?= e(fmt_duration($stats['seconds'])) ?></strong> studied on <strong><?= (int)$stats['active_days'] ?></strong> day<?= $stats['active_days'] === 1 ? '' : 's' ?>
            <?php if ($stats['sessions']): ?> &middot; average session <?= e(fmt_duration($stats['avg_session'])) ?><?php endif; ?>
            <?php if ($stats['best']['date']): ?> &middot; best day <?= e(date('M j', strtotime($stats['best']['date']))) ?> (<?= e(fmt_duration($stats['best']['seconds'])) ?>)<?php endif; ?>
        </p>
    </div>
    <?php if ($subjects): ?>
    <div class="card"><h3 class="card-title">Time per subject (<?= e($label) ?>)</h3>
        <?php $maxs = max(1, (int)$subjects[0]['s']); foreach ($subjects as $s): ?>
            <div class="wk-row" style="grid-template-columns:140px 1fr 80px"><span class="wk-day" style="overflow:hidden;text-overflow:ellipsis"><?= e($s['subject']) ?></span>
                <span class="wk-bar"><span class="wk-fill lv3" style="width:<?= (int)round($s['s'] / $maxs * 100) ?>%"></span></span>
                <span class="wk-time"><?= e(fmt_duration((int)$s['s'])) ?></span></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<aside>
    <div class="card">
        <h3 class="card-title">Study timer</h3>
        <div id="timer-box" data-save-url="<?= e(url('actions/save_study_session.php')) ?>" data-after-url="<?= e(cal_url($view, $date, $sel)) ?>">
            <div class="timer-display" id="timer-display">00:00:00</div>
            <div class="form-group"><label for="timer-subject">Subject or topic</label><input type="text" id="timer-subject" maxlength="100" placeholder="What are you studying?"></div>
            <div class="form-group"><label for="timer-notes">Notes (optional)</label><input type="text" id="timer-notes" maxlength="500"></div>
            <div class="btn-row">
                <button type="button" class="btn btn-primary" id="timer-start">Start study session</button>
                <button type="button" class="btn btn-secondary" id="timer-pause" hidden>Pause</button>
                <button type="button" class="btn btn-secondary" id="timer-resume" hidden>Resume</button>
                <button type="button" class="btn btn-primary" id="timer-end" hidden>End and save</button>
                <button type="button" class="btn btn-secondary" id="timer-discard" hidden>Discard</button>
            </div>
            <div class="help" id="timer-msg" role="status"></div>
        </div>
        <p class="help">Only sessions you record here (or add manually) count as study time.</p>
    </div>

    <div class="card">
        <h3 class="card-title"><?= e(date('l, M j, Y', strtotime($sel))) ?></h3>
        <p class="muted"><?= count($day_sessions) ?> session<?= count($day_sessions) === 1 ? '' : 's' ?> &middot; <?= $day_total ? e(fmt_duration((int)$day_total)) : 'no study recorded' ?></p>
        <?php foreach ($day_sessions as $s): ?>
            <div class="session-item">
                <strong><?= e($s['subject']) ?></strong> <span class="badge badge-gray"><?= e(fmt_duration((int)$s['duration_seconds'])) ?></span>
                <div class="muted"><?= $s['start_time'] ? e(fmt_time($s['start_time']) . ' to ' . fmt_time($s['end_time'])) : 'Manual entry' ?></div>
                <?php if ($s['notes']): ?><div><?= e($s['notes']) ?></div><?php endif; ?>
                <form method="post" class="inline-form" data-confirm="Delete this study session?"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="view" value="<?= e($view) ?>"><input type="hidden" name="date" value="<?= e($date) ?>"><input type="hidden" name="sel" value="<?= e($sel) ?>">
                    <button class="btn-link" type="submit">Delete</button></form>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <details><summary>Add a session manually</summary>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="manual">
                <input type="hidden" name="view" value="<?= e($view) ?>"><input type="hidden" name="date" value="<?= e($date) ?>"><input type="hidden" name="sel" value="<?= e($sel) ?>">
                <div class="form-group"><label for="study_date">Study date</label><input type="date" id="study_date" name="study_date" value="<?= e($sel) ?>" max="<?= e($today) ?>" required></div>
                <div class="form-group"><label for="subject">Subject or topic</label><input type="text" id="subject" name="subject" maxlength="100" required></div>
                <div class="form-row"><div class="form-group"><label for="hours">Hours</label><input type="number" id="hours" name="hours" min="0" max="24" value="0"></div>
                    <div class="form-group"><label for="minutes">Minutes</label><input type="number" id="minutes" name="minutes" min="0" max="59" value="30"></div></div>
                <div class="form-group"><label for="notes">Notes (optional)</label><input type="text" id="notes" name="notes" maxlength="500"></div>
                <button class="btn btn-primary btn-sm" type="submit">Add session</button>
            </form></details>
    </div>

    <div class="card" id="export-box" data-url="<?= e(url('actions/export_data.php')) ?>">
        <h3 class="card-title">Export as picture</h3>
        <div class="btn-row">
            <button type="button" class="btn btn-secondary btn-sm" data-export-period="week" data-date="<?= e($date) ?>"><?= icon('image', 16) ?> Weekly</button>
            <button type="button" class="btn btn-secondary btn-sm" data-export-period="month" data-date="<?= e($date) ?>"><?= icon('image', 16) ?> Monthly</button>
            <button type="button" class="btn btn-secondary btn-sm" data-export-period="year" data-date="<?= e($date) ?>"><?= icon('image', 16) ?> Yearly</button>
        </div>
        <p class="help">Saves a 1096 x 1096 PNG picture of your calendar for the date you are viewing, with your username in the bottom-right corner. It uses your current light or dark theme.</p>
    </div>
</aside>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
