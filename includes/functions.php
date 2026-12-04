<?php
// Small helper functions used everywhere. Keep names simple.

function e($value): string {                       // escape text before printing (stops XSS)
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post_str(string $key): string { return trim((string)($_POST[$key] ?? '')); }
function get_int(string $key, int $default = 0): int {
    return isset($_GET[$key]) && ctype_digit((string)$_GET[$key]) ? (int)$_GET[$key] : $default;
}

// ----- flash messages (shown once after a redirect) -----
function flash(string $type, string $message): void { $_SESSION['flash'][] = [$type, $message]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

// ----- validation -----
function valid_gmail(string $email): bool {
    $email = strtolower($email);
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && substr($email, -strlen(EMAIL_DOMAIN)) === EMAIL_DOMAIN;
}
function nickname_error(string $nick): ?string {
    $len = mb_strlen($nick);
    if ($len < NICKNAME_MIN || $len > NICKNAME_MAX) {
        return 'Nickname must be ' . NICKNAME_MIN . ' to ' . NICKNAME_MAX . ' characters.';
    }
    if (!preg_match(NICKNAME_PATTERN, $nick)) {
        return 'Nickname can only use letters, numbers, underscore and dot.';
    }
    return null;
}
function valid_age($v): bool { return ctype_digit((string)$v) && (int)$v >= AGE_MIN && (int)$v <= AGE_MAX; }
function valid_date(string $d): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}
function like_escape(string $s): string { return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s); }

// ----- formatting -----
function fmt_duration(int $s): string {
    if ($s < 60) return $s . 's';
    $m = intdiv($s, 60); $h = intdiv($m, 60); $m %= 60;
    return $h > 0 ? $h . 'h ' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . 'm' : $m . 'm';
}
function fmt_hours(int $s): string { return number_format($s / 3600, 1); }
function fmt_date(?string $d): string { return $d ? date('M j, Y', strtotime($d)) : '-'; }
function fmt_datetime(?string $d): string { return $d ? date('M j, Y g:i A', strtotime($d)) : '-'; }
function fmt_time(?string $t): string { return $t ? date('g:i A', strtotime($t)) : ''; }
function excerpt(string $text, int $len): string {
    return mb_strimwidth(trim(preg_replace('/\s+/', ' ', $text)), 0, $len, '...');
}
function user_type_label(array $u): string { return ($u['user_type'] ?? '') === 'teacher' ? 'Teacher' : 'Student'; }

// ----- images -----
function avatar_url(?string $path): string {
    return $path ? url($path) : url('assets/img/default-avatar.svg');
}
function avatar_img(?string $path, string $class = 'avatar avatar-sm'): string {
    return '<img class="' . e($class) . '" src="' . e(avatar_url($path)) . '" alt="" loading="lazy">';
}
function post_image_url(int $post_id): string { return url('serve_image.php?post=' . $post_id); }

// ----- icons (simple inline SVG, so no icon library is needed) -----
function icon(string $name, int $size = 20): string {
    static $p = [
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'explore' => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'plus' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'settings' => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'sun' => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'flag' => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
        'chevron' => '<polyline points="15 18 9 12 15 6"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'help' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'x' => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'alert' => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    ];
    $body = $p[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

// ----- pagination -----
function paginate(int $total, int $per, int $page): array {
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}
function pager(int $page, int $pages, array $params = []): string {
    if ($pages <= 1) return '';
    $self = strtok($_SERVER['REQUEST_URI'], '?');
    $out = '<nav class="pager" aria-label="Pages">';
    if ($page > 1) $out .= '<a class="btn btn-secondary btn-sm" href="' . e($self . '?' . http_build_query($params + ['page' => $page - 1])) . '">Previous</a>';
    $out .= '<span class="muted">Page ' . $page . ' of ' . $pages . '</span>';
    if ($page < $pages) $out .= '<a class="btn btn-secondary btn-sm" href="' . e($self . '?' . http_build_query($params + ['page' => $page + 1])) . '">Next</a>';
    return $out . '</nav>';
}

// ----- warnings per calendar month -----
function month_bounds(?string $ref = null): array {
    $t = $ref ? strtotime($ref) : time();
    $start = date('Y-m-01 00:00:00', $t);
    $end = date('Y-m-01 00:00:00', strtotime('+1 month', strtotime($start)));
    return [$start, $end];
}
function monthly_warning_count(PDO $pdo, int $user_id, ?string $ref = null): int {
    [$start, $end] = month_bounds($ref);
    $st = $pdo->prepare('SELECT COUNT(*) FROM warnings WHERE user_id = ? AND created_at >= ? AND created_at < ?');
    $st->execute([$user_id, $start, $end]);
    return (int)$st->fetchColumn();
}

// ----- notifications and moderation log -----
function notify(PDO $pdo, int $user_id, string $type, string $message, ?string $link = null): void {
    $st = $pdo->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $st->execute([$user_id, $type, mb_substr($message, 0, 255), $link]);
}
function log_action(PDO $pdo, int $admin_id, string $action, ?int $target_user, ?string $type, ?int $target_id, string $reason = ''): void {
    $st = $pdo->prepare('INSERT INTO moderation_logs (admin_id, action, target_user_id, target_type, target_id, reason) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$admin_id, $action, $target_user, $type, $target_id, $reason]);
}

// ----- JSON replies for fetch() endpoints -----
function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ----- greeting and active status -----
function greeting(): string {
    $h = (int)date('G');
    return $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
}
// "Active now" / "Last active ..." text for a profile, or '' when the person hides it (or the column is missing).
function active_status_text(array $u): string {
    if (!array_key_exists('show_active_status', $u) || !$u['show_active_status'] || empty($u['last_active_at'])) return '';
    $ago = time() - strtotime($u['last_active_at']);
    if ($ago <= 300) return 'Active now';
    return 'Last active ' . date('M j, g:i A', strtotime($u['last_active_at']));
}

// ----- StudyHub ID (public_id) -----
function has_column(PDO $pdo, string $table, string $col): bool {      // false until the matching sql/update file is imported
    static $cache = [];
    $k = $table . '.' . $col;
    if (!isset($cache[$k])) {
        try { $st = $pdo->prepare('SHOW COLUMNS FROM `' . $table . '` LIKE ?'); $st->execute([$col]); $cache[$k] = (bool)$st->fetch(); }
        catch (PDOException $e) { $cache[$k] = false; }
    }
    return $cache[$k];
}
// "sh-ab12cd" or "AB12CD" becomes "SH-AB12CD"; anything that is not an ID gives null.
function normalize_public_id(string $s): ?string {
    $s = strtoupper(trim($s));
    if (preg_match('/^[A-Z0-9]{' . PUBLIC_ID_LENGTH . '}$/', $s)) $s = PUBLIC_ID_PREFIX . $s;
    return preg_match('/^' . preg_quote(PUBLIC_ID_PREFIX, '/') . '[A-Z0-9]{' . PUBLIC_ID_LENGTH . '}$/', $s) ? $s : null;
}
function generate_public_id(PDO $pdo): string {
    $chk = $pdo->prepare('SELECT 1 FROM users WHERE public_id = ?');
    for ($i = 0; $i < 20; $i++) {
        $code = '';
        for ($j = 0; $j < PUBLIC_ID_LENGTH; $j++) $code .= PUBLIC_ID_ALPHABET[random_int(0, strlen(PUBLIC_ID_ALPHABET) - 1)];
        $id = PUBLIC_ID_PREFIX . $code;
        $chk->execute([$id]);
        if (!$chk->fetchColumn()) return $id;
    }
    throw new RuntimeException('Could not create a StudyHub ID.');
}
