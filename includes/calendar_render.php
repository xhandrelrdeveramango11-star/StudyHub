<?php
// Draws the calendar views. Used by the Study Calendar page AND the printable report.

function cal_url(string $view, string $date, ?string $sel = null): string {
    $q = ['view' => $view, 'date' => $date];
    if ($sel) $q['sel'] = $sel;
    return url('student/study-calendar.php?' . http_build_query($q));
}

// A month grid (Monday first). $opts: link (bool), sel (date), mini (bool).
function render_month_grid(int $year, int $month, array $totals, array $opts = []): string {
    $link = $opts['link'] ?? false; $sel = $opts['sel'] ?? null; $mini = $opts['mini'] ?? false;
    $first = sprintf('%04d-%02d-01', $year, $month);
    $last = date('Y-m-t', strtotime($first));
    $cur = week_start_of($first);
    $end = add_days(week_start_of($last), 6);
    $today = date('Y-m-d');
    $names = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    ob_start();
    echo '<div class="cal-grid' . ($mini ? ' cal-mini' : '') . '">';
    foreach ($names as $n) echo '<div class="cal-dow">' . ($mini ? $n[0] : $n) . '</div>';
    while ($cur <= $end) {
        $in = $cur >= $first && $cur <= $last;
        $sec = $in ? ($totals[$cur]['seconds'] ?? 0) : 0;
        $lv = study_level($sec);
        $cls = 'cal-cell lv' . $lv . ($in ? '' : ' out') . ($cur === $today ? ' is-today' : '') . ($cur === $sel ? ' is-sel' : '');
        $title = date('D, M j', strtotime($cur)) . ': ' . ($sec ? fmt_duration($sec) : 'no study');
        $inner = '<span class="d">' . (int)date('j', strtotime($cur)) . '</span>' . (!$mini && $sec ? '<span class="t">' . e(fmt_duration($sec)) . '</span>' : '');
        if ($link && $in) echo '<a class="' . $cls . '" href="' . e(cal_url('month', $first, $cur)) . '" title="' . e($title) . '">' . $inner . '</a>';
        else echo '<div class="' . $cls . '" title="' . e($title) . '">' . ($in ? $inner : '') . '</div>';
        $cur = add_days($cur, 1);
    }
    echo '</div>';
    return ob_get_clean();
}

// Seven rows with a bar for each day.
function render_week_list(string $monday, array $totals, array $opts = []): string {
    $link = $opts['link'] ?? false; $sel = $opts['sel'] ?? null;
    $max = 1;
    for ($i = 0; $i < 7; $i++) $max = max($max, $totals[add_days($monday, $i)]['seconds'] ?? 0);
    ob_start();
    echo '<div class="week-list">';
    for ($i = 0; $i < 7; $i++) {
        $d = add_days($monday, $i);
        $sec = $totals[$d]['seconds'] ?? 0;
        $lv = study_level($sec);
        $pct = $sec ? max(4, (int)round($sec / $max * 100)) : 0;
        $row = '<span class="wk-day">' . e(date('D j', strtotime($d))) . '</span>'
             . '<span class="wk-bar"><span class="wk-fill lv' . $lv . '" style="width:' . $pct . '%"></span></span>'
             . '<span class="wk-time">' . ($sec ? e(fmt_duration($sec)) : '-') . '</span>';
        $cls = 'wk-row' . ($d === $sel ? ' is-sel' : '');
        echo $link ? '<a class="' . $cls . '" href="' . e(cal_url('week', $monday, $d)) . '">' . $row . '</a>' : '<div class="' . $cls . '">' . $row . '</div>';
    }
    echo '</div>';
    return ob_get_clean();
}

// Twelve small month grids (heatmap) for the year.
function render_year_overview(int $year, array $totals, bool $link = true): string {
    ob_start();
    echo '<div class="year-grid">';
    for ($m = 1; $m <= 12; $m++) {
        $first = sprintf('%04d-%02d-01', $year, $m);
        $ms = period_stats($totals, $first, date('Y-m-t', strtotime($first)));
        echo '<div class="year-month"><div class="year-month-head">';
        echo $link ? '<a href="' . e(cal_url('month', $first)) . '">' . e(date('F', strtotime($first))) . '</a>' : '<strong>' . e(date('F', strtotime($first))) . '</strong>';
        echo '<span class="muted">' . ($ms['seconds'] ? e(fmt_duration($ms['seconds'])) : '-') . '</span></div>';
        echo render_month_grid($year, $m, $totals, ['mini' => true]);
        echo '</div>';
    }
    echo '</div>';
    return ob_get_clean();
}
function render_legend(): string {
    return '<div class="cal-legend"><span>Less</span><i class="cal-cell lv0"></i><i class="cal-cell lv1"></i><i class="cal-cell lv2"></i><i class="cal-cell lv3"></i><i class="cal-cell lv4"></i><span>More</span>'
         . '<span class="muted">(under ' . STUDY_LEVEL_MINUTES[0] . 'm, ' . STUDY_LEVEL_MINUTES[1] . 'm, ' . STUDY_LEVEL_MINUTES[2] . 'm, over)</span></div>';
}
