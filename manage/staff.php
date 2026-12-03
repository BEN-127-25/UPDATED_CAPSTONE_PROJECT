<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('owner'); $uid = (int)$u['id']; $props = scope_properties($u);
function save_assignments(int $staffId, array $propIds, array $perms, bool $needApproval, array $ownerProps): void {
    $propIds = array_values(array_intersect($propIds, array_keys($ownerProps)));   // only the owner's own properties
    q('DELETE FROM property_staff WHERE staff_user_id=? AND property_id IN (' . in_clause(array_keys($ownerProps)) . ')', array_merge([$staffId], array_keys($ownerProps)));
    foreach ($propIds as $pid) { q('INSERT INTO property_staff (property_id, staff_user_id) VALUES (?,?)', [$pid, $staffId]); $psid = (int)db()->lastInsertId();
        $cols = array_keys(PERMS); $vals = array_map(fn($c) => in_array($c, $perms, true) ? 1 : 0, $cols);
        q('INSERT INTO staff_permissions (property_staff_id, ' . implode(',', $cols) . ', announcements_need_approval) VALUES (?,' . implode(',', array_fill(0, count($cols), '?')) . ',?)', array_merge([$psid], $vals, [$needApproval ? 1 : 0])); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $perms = array_values(array_intersect((array)($_POST['perms'] ?? []), array_keys(PERMS))); $pids = array_map('intval', (array)($_POST['props'] ?? [])); $need = !empty($_POST['need_approval']);
    if ($act === 'create') {
        $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $phone = trim($_POST['phone'] ?? ''); $pass = (string)($_POST['password'] ?? ''); $err = [];
        if (mb_strlen($name) < 2) $err[] = 'Enter the staff member\'s name.'; if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.'; if (strlen($pass) < 8) $err[] = 'Password must be at least 8 characters.';
        if (!$err && q('SELECT 1 FROM users WHERE email=?', [$email])->fetchColumn()) $err[] = 'That email is already registered.'; if (!array_intersect($pids, array_keys($props))) $err[] = 'Assign at least one of your properties.';
        if ($err) flash('error', $err[0]);
        else { q("INSERT INTO users (role, full_name, email, phone, password_hash, status, created_by_owner_id) VALUES ('staff',?,?,?,?, 'active', ?)", [$name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT), $uid]); $sid = (int)db()->lastInsertId();
            save_assignments($sid, $pids, $perms, $need, $props); log_activity($uid, 'staff_created', "staff $sid"); flash('success', 'Staff account created. Share the email and password with them privately.'); }
    } else {
        $sid = (int)($_POST['id'] ?? 0); $own = q("SELECT 1 FROM users WHERE id=? AND role='staff' AND created_by_owner_id=?", [$sid, $uid])->fetchColumn(); if (!$own) { http_response_code(403); exit('Not your staff member.'); }
        if ($act === 'update') { save_assignments($sid, $pids, $perms, $need, $props); flash('success', 'Staff assignments and permissions saved.'); }
        elseif ($act === 'toggle') { q("UPDATE users SET status=IF(status='active','deactivated','active') WHERE id=? AND status IN ('active','deactivated')", [$sid]); flash('success', 'Staff account updated.'); }
        elseif ($act === 'password') { $pw = (string)($_POST['password'] ?? ''); if (strlen($pw) < 8) flash('error', 'Password must be at least 8 characters.'); else { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $sid]); flash('success', 'Password reset.'); } }
        log_activity($uid, 'staff_' . $act, "staff $sid");
    }
    redirect('manage/staff.php');
}
$staff = q("SELECT * FROM users WHERE role='staff' AND created_by_owner_id=? ORDER BY full_name", [$uid])->fetchAll();
$form = function (array $sel, array $perm, bool $need, string $act, ?int $id = null) use ($props) { ?>
<form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><?= $id ? '<input type="hidden" name="id" value="' . $id . '">' : '' ?>
<p><strong>Assigned properties</strong></p><div class="checks"><?php foreach ($props as $pid => $n) echo '<label><input type="checkbox" name="props[]" value="' . $pid . '"' . (in_array($pid, $sel, true) ? ' checked' : '') . '>' . e($n) . '</label>'; ?></div>
<p class="mt"><strong>Permissions</strong> <span class="hint">Staff can always view their properties, update room tasks, and send payment reminders.</span></p><div class="checks"><?php foreach (PERMS as $k => $l) echo '<label><input type="checkbox" name="perms[]" value="' . $k . '"' . (in_array($k, $perm, true) ? ' checked' : '') . '>' . e($l) . '</label>'; ?><label><input type="checkbox" name="need_approval" value="1" <?= $need ? 'checked' : '' ?>>Staff announcements need my approval</label></div>
<div class="form-actions"><button class="btn btn-glow btn-sm"><?= $act === 'create' ? 'Create staff account' : 'Save changes' ?></button></div></form>
<?php };
dash_header($u, 'Staff', 'manage/staff.php'); ?>
<div class="card white"><h3>Add staff</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="cols-2"><div class="field"><label>Full name</label><input class="input" name="full_name" required></div><div class="field"><label>Email</label><input class="input" type="email" name="email" required></div><div class="field"><label>Mobile (optional)</label><input class="input" name="phone"></div><div class="field"><label>Temporary password</label><input class="input" type="password" name="password" required autocomplete="new-password"></div></div>
<?php ob_start(); $form([], ['can_edit_rooms', 'can_update_maintenance'], true, 'create'); $html = ob_get_clean(); echo preg_replace('~^<form[^>]*>.*?<p><strong>Assigned~s', '<p><strong>Assigned', $html, 1) ; ?></div>
<?php foreach ($staff as $s): $assigned = array_map('intval', q('SELECT property_id FROM property_staff WHERE staff_user_id=?', [$s['id']])->fetchAll(PDO::FETCH_COLUMN));
    $row = $assigned ? q('SELECT sp.* FROM property_staff ps JOIN staff_permissions sp ON sp.property_staff_id=ps.id WHERE ps.staff_user_id=? LIMIT 1', [$s['id']])->fetch() : null; $perm = $row ? array_keys(array_filter(array_intersect_key($row, PERMS))) : []; ?>
<div class="card white"><div class="row between"><h3><?= e($s['full_name']) ?></h3><?= status_chip($s['status']) ?></div><p class="muted"><?= e($s['email']) ?> &middot; last sign-in <?= e($s['last_login_at'] ?? 'never') ?></p>
<?php $form($assigned, $perm, !$row || (bool)$row['announcements_need_approval'], 'update', (int)$s['id']); ?>
<form method="post" class="row mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-white btn-sm" name="action" value="toggle"><?= $s['status'] === 'active' ? 'Deactivate account' : 'Activate account' ?></button><input class="input" type="password" name="password" placeholder="New password" style="max-width:200px" autocomplete="new-password"><button class="btn btn-white btn-sm" name="action" value="password">Reset password</button></form>
<?php $act = q("SELECT action, detail, created_at FROM activity_logs WHERE user_id=? ORDER BY id DESC LIMIT 5", [$s['id']])->fetchAll(); if ($act): ?><p class="hint mt">Recent activity: <?= e(implode(' | ', array_map(fn($a) => substr($a['created_at'], 5, 11) . ' ' . $a['action'], $act))) ?></p><?php endif; ?></div>
<?php endforeach; if (!$staff) echo '<p class="muted">No staff yet.</p>'; dash_footer();
