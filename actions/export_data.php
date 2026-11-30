<?php
// Gives the browser the numbers it needs to draw the calendar picture. Only the logged-in student's own data.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/study_stats.php';
$user = current_user();
if (!$user || $user['role'] !== 'member') json_out(['ok' => false, 'message' => 'Please log in again.'], 401);
$uid = (int)$user['id'];
$period = in_array($_GET['period'] ?? '', ['week', 'month', 'year'], true) ? $_GET['period'] : 'month';
$date = (isset($_GET['date']) && valid_date((string)$_GET['date'])) ? $_GET['date'] : date('Y-m-d');

[$from, $to, $label] = period_range($period, $date);
$totals = study_daily_totals($pdo, $uid, $from, $to);
$stats = period_stats($totals, $from, $to);
$flat = [];
foreach ($totals as $d => $t) $flat[$d] = $t['seconds'];

json_out([
    'ok' => true, 'nickname' => $user['nickname'], 'period' => $period, 'label' => $label,
    'from' => $from, 'to' => $to, 'totals' => (object)$flat, 'today' => date('Y-m-d'), 'generated' => date('M j, Y'),
    'level_minutes' => STUDY_LEVEL_MINUTES,
    'stats' => ['seconds' => $stats['seconds'], 'sessions' => $stats['sessions'], 'active_days' => $stats['active_days'], 'longest_streak' => $stats['longest_streak']],
]);
