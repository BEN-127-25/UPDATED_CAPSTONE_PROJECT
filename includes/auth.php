<?php
require_once __DIR__ . '/helpers.php';

function current_user(): ?array {
    start_session();
    if (empty($_SESSION['uid'])) return null;
    static $u = null;
    if ($u === null) {
        $st = db()->prepare('SELECT id, role, full_name, email, phone, status FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
        if ($u && $u['status'] !== 'active') { logout_user(); return null; }   // suspended mid-session = out
    }
    return $u;
}
// Server-side guard. Call at the top of every protected page and action.
function require_role(string ...$roles): array {
    $u = current_user();
    if (!$u) { flash('error', 'Please sign in to continue.'); redirect('login.php'); }
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('You do not have access to this page.'); }
    return $u;
}
function login_user(array $u): void {
    start_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['last_seen'] = time();
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);
    log_activity((int)$u['id'], 'login');
}
function logout_user(): void {
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']); }
    session_destroy();
}
// Rate limit: 5 failed attempts per email / 20 per IP in 15 minutes.
function too_many_attempts(string $email): bool {
    $st = db()->prepare('SELECT SUM(email = ?) AS e, COUNT(*) AS i FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    $r = $st->fetch();
    $st2 = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $st2->execute([$email]);
    return (int)$st2->fetchColumn() >= 5 || (int)($r['i'] ?? 0) >= 20;
}
function record_failed_attempt(string $email): void {
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?,?)')->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
}
