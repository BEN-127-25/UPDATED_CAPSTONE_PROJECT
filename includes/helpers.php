<?php
require_once __DIR__ . '/db.php';

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
        session_start();
    }
    if (!empty($_SESSION['uid'])) {                       // idle timeout
        if (time() - ($_SESSION['last_seen'] ?? 0) > SESSION_TIMEOUT) { logout_user(); start_session(); }
        else { $_SESSION['last_seen'] = time(); }
    }
}
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function peso($n): string { return '₱' . number_format((float)$n, 2); }

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    start_session();
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Your session expired. Go back, refresh the page and try again.'); }
}

function flash(string $type, string $msg): void { start_session(); $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { start_session(); $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function log_activity(?int $uid, string $action, ?string $detail = null): void {
    db()->prepare('INSERT INTO activity_logs (user_id, action, detail, ip) VALUES (?,?,?,?)')
        ->execute([$uid, $action, $detail, $_SERVER['REMOTE_ADDR'] ?? null]);
}

const ROLE_HOME = ['tenant' => 'tenant/index.php', 'owner' => 'owner/index.php', 'staff' => 'staff/index.php', 'admin' => 'admin/index.php'];
const ROLE_LABEL = ['tenant' => 'Tenant', 'owner' => 'Property owner', 'staff' => 'Property staff', 'admin' => 'Administrator'];
