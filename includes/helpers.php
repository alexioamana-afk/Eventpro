<?php
require_once __DIR__ . '/database.php';

/* ── Session ─────────────────────────────────── */
function ses(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function loggedIn(): bool {
    ses(); return !empty($_SESSION['uid']);
}

function guard(): void {
    if (!loggedIn()) { header('Location: index.php'); exit; }
}

function me(): ?array {
    if (!loggedIn()) return null;
    static $u = null;
    if ($u) return $u;
    $s = db()->prepare('SELECT * FROM users WHERE id=?');
    $s->execute([$_SESSION['uid']]);
    return $u = $s->fetch();
}

function doLogin(string $email, string $pass): bool {
    ses();
    $s = db()->prepare('SELECT * FROM users WHERE email=?');
    $s->execute([trim($email)]);
    $u = $s->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid']  = $u['id'];
        $_SESSION['name'] = $u['full_name'];
        return true;
    }
    return false;
}

function doLogout(): void {
    ses(); session_destroy();
    header('Location: index.php'); exit;
}

/* ── Flash messages ──────────────────────────── */
function flash(string $key, string $msg = ''): string {
    ses();
    if ($msg !== '') { $_SESSION['flash'][$key] = $msg; return ''; }
    $v = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $v;
}

/* ── Utilities ───────────────────────────────── */
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(implode('', array_map(fn($p) => $p[0] ?? '', array_slice($parts, 0, 2))));
}

function fdate(string $dt, string $fmt = 'D j M Y, g:i A'): string {
    return date($fmt, strtotime($dt));
}

function slugify(string $s): string {
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $s), '-'));
}

function moneyFmt(float $v): string {
    return $v > 0 ? number_format($v, 0) . ' XAF' : 'Free';
}

function statusBadge(string $s): string {
    $map = [
        'upcoming'  => ['label'=>'Upcoming',  'cls'=>'badge-upcoming'],
        'ongoing'   => ['label'=>'Ongoing',   'cls'=>'badge-ongoing'],
        'completed' => ['label'=>'Completed', 'cls'=>'badge-completed'],
        'cancelled' => ['label'=>'Cancelled', 'cls'=>'badge-cancelled'],
        'pending'   => ['label'=>'Pending',   'cls'=>'badge-pending'],
        'confirmed' => ['label'=>'Confirmed', 'cls'=>'badge-confirmed'],
        'standard'  => ['label'=>'Standard',  'cls'=>'badge-standard'],
        'vip'       => ['label'=>'VIP',       'cls'=>'badge-vip'],
        'student'   => ['label'=>'Student',   'cls'=>'badge-student'],
    ];
    $d = $map[$s] ?? ['label'=>ucfirst($s),'cls'=>'badge-default'];
    return '<span class="badge '.$d['cls'].'">'.h($d['label']).'</span>';
}

function csrfToken(): string {
    ses();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf" value="'.h(csrfToken()).'">';
}

function csrfCheck(): void {
    ses();
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(403); die('Invalid CSRF token.');
    }
}
