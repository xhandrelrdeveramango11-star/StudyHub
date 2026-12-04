<?php
// Study calendar maths. All calculations happen here in PHP so they are easy to test.

function study_level(int $seconds): int {                 // 0 = none, 1..4 = intensity
    if ($seconds <= 0) return 0;
    $m = $seconds / 60;
    if ($m < STUDY_LEVEL_MINUTES[0]) return 1;
    if ($m < STUDY_LEVEL_MINUTES[1]) return 2;
    if ($m < STUDY_LEVEL_MINUTES[2]) return 3;
    return 4;
}
function add_days(string $date, int $n): string { return date('Y-m-d', strtotime($date . sprintf(' %+d days', $n))); }
function week_start_of(string $date): string {            // Monday of that week (WEEK_STARTS_ON = 1)
    $back = ((int)date('N', strtotime($date)) - WEEK_STARTS_ON + 7) % 7;
    return add_days($date, -$back);
}

// [date => ['seconds' => n, 'count' => n]] for a date range.
function study_daily_totals(PDO $pdo, int $uid, string $from, string $to): array {
    $st = $pdo->prepare('SELECT study_date, SUM(duration_seconds) AS s, COUNT(*) AS n FROM study_sessions
        WHERE user_id = ? AND study_date BETWEEN ? AND ? GROUP BY study_date');
    $st->execute([$uid, $from, $to]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[$r['study_date']] = ['seconds' => (int)$r['s'], 'count' => (int)$r['n']];
    return $out;
}
function study_all_dates(PDO $pdo, int $uid): array {
    $st = $pdo->prepare('SELECT DISTINCT study_date FROM study_sessions WHERE user_id = ? ORDER BY study_date');
    $st->execute([$uid]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}
// $dates must be sorted ascending. A streak = consecutive days with at least one saved session.
// The current streak stays alive if the last study day is today or yesterday.
function streak_stats(array $dates, string $today): array {
    $longest = 0; $run = 0; $prev = null;
    foreach ($dates as $d) {
        $run = ($prev !== null && add_days($prev, 1) === $d) ? $run + 1 : 1;
        if ($run > $longest) $longest = $run;
        $prev = $d;
    }
    $last = $dates ? end($dates) : null;
    $current = ($last !== null && ($last === $today || $last === add_days($today, -1))) ? $run : 0;
    return ['current' => $current, 'longest' => $longest, 'last' => $last];
}
// Totals for [from, to] taken from a daily-totals array.
function period_stats(array $totals, string $from, string $to): array {
    $sec = 0; $sessions = 0; $days = []; $best = ['date' => null, 'seconds' => 0];
    foreach ($totals as $d => $t) {
        if ($d < $from || $d > $to) continue;
        $sec += $t['seconds']; $sessions += $t['count']; $days[] = $d;
        if ($t['seconds'] > $best['seconds']) $best = ['date' => $d, 'seconds' => $t['seconds']];
    }
    sort($days);
    $streak = streak_stats($days, '0000-00-00');
    return [
        'seconds' => $sec, 'sessions' => $sessions, 'active_days' => count($days),
        'avg_session' => $sessions ? intdiv($sec, $sessions) : 0,
        'best' => $best, 'longest_streak' => $streak['longest'],
    ];
}
function subject_breakdown(PDO $pdo, int $uid, string $from, string $to): array {
    $st = $pdo->prepare('SELECT subject, SUM(duration_seconds) AS s, COUNT(*) AS n FROM study_sessions
        WHERE user_id = ? AND study_date BETWEEN ? AND ? GROUP BY subject ORDER BY s DESC LIMIT 10');
    $st->execute([$uid, $from, $to]);
    return $st->fetchAll();
}
function sessions_on(PDO $pdo, int $uid, string $date): array {
    $st = $pdo->prepare('SELECT * FROM study_sessions WHERE user_id = ? AND study_date = ? ORDER BY start_time IS NULL, start_time, id');
    $st->execute([$uid, $date]);
    return $st->fetchAll();
}
// Resolve a period (week|month|year) around a date into [from, to, label].
function period_range(string $period, string $date): array {
    if ($period === 'week') {
        $from = week_start_of($date); $to = add_days($from, 6);
        return [$from, $to, date('M j', strtotime($from)) . ' - ' . date('M j, Y', strtotime($to))];
    }
    if ($period === 'year') {
        $y = date('Y', strtotime($date));
        return ["$y-01-01", "$y-12-31", $y];
    }
    $from = date('Y-m-01', strtotime($date));
    return [$from, date('Y-m-t', strtotime($from)), date('F Y', strtotime($from))];
}
