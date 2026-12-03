<?php
require_once __DIR__ . '/../includes/functions.php';
$u = manage_user(); $uid = (int)$u['id']; $ids = managed_property_ids($u); $props = scope_properties($u);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'create' && $u['role'] === 'owner') {
        $pid = (int)($_POST['property_id'] ?? 0); $to = (int)($_POST['assigned_to'] ?? 0); $title = trim($_POST['title'] ?? ''); $due = $_POST['due_date'] ?? '';
        if (!in_array($pid, $ids, true) || !q('SELECT 1 FROM property_staff WHERE property_id=? AND staff_user_id=?', [$pid, $to])->fetchColumn() || mb_strlen($title) < 3) flash('error', 'Choose a property, one of its staff, and a task title.');
        else { q('INSERT INTO tasks (property_id, assigned_to, created_by, title, details, due_date) VALUES (?,?,?,?,?,?)', [$pid, $to, $uid, $title, trim($_POST['details'] ?? '') ?: null, preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) ? $due : null]); notify($to, 'New task: ' . $title, 'manage/tasks.php'); flash('success', 'Task assigned.'); }
    } elseif ($act === 'update') {
        $t = q('SELECT * FROM tasks WHERE id=?', [(int)($_POST['id'] ?? 0)])->fetch();
        if (!$t || !in_array((int)$t['property_id'], $ids, true) || ($u['role'] === 'staff' && (int)$t['assigned_to'] !== $uid)) { http_response_code(403); exit('Not allowed.'); }
        $st = $_POST['status'] ?? $t['status']; if (!in_array($st, ['todo', 'in_progress', 'done'], true)) $st = $t['status']; $notes = trim($_POST['notes'] ?? '');
        q('UPDATE tasks SET status=?, notes=? WHERE id=?', [$st, $notes ?: null, $t['id']]);
        if ($u['role'] === 'staff') { $own = (int)q('SELECT owner_id FROM properties WHERE id=?', [$t['property_id']])->fetchColumn(); notify($own, ($st === 'done' ? 'Task completed: ' : 'Task updated: ') . $t['title'] . ($notes ? '. Note: ' . $notes : ''), 'manage/tasks.php'); }
        flash('success', 'Task updated.');
    }
    redirect('manage/tasks.php');
}
$rows = $ids ? q('SELECT t.*, p.name AS pname, s.full_name AS staff FROM tasks t JOIN properties p ON p.id=t.property_id JOIN users s ON s.id=t.assigned_to WHERE t.property_id IN (' . in_clause($ids) . ')' . ($u['role'] === 'staff' ? ' AND t.assigned_to=' . $uid : '') . ' ORDER BY (t.status="done"), t.due_date IS NULL, t.due_date', $ids)->fetchAll() : [];
dash_header($u, 'Tasks', 'manage/tasks.php');
if ($u['role'] === 'owner'): $staffOpts = $ids ? q('SELECT ps.property_id, u.id, u.full_name FROM property_staff ps JOIN users u ON u.id=ps.staff_user_id WHERE ps.property_id IN (' . in_clause($ids) . ') AND u.status="active"', $ids)->fetchAll() : []; ?>
<form method="post" class="card white"><?= csrf_field() ?><input type="hidden" name="action" value="create"><h3>Assign a task</h3><div class="cols-3"><div class="field"><label>Property</label><select class="input" name="property_id"><?php foreach ($props as $id => $n) echo '<option value="' . $id . '">' . e($n) . '</option>'; ?></select></div><div class="field"><label>Staff member</label><select class="input" name="assigned_to"><?php foreach ($staffOpts as $s) echo '<option value="' . (int)$s['id'] . '">' . e($s['full_name']) . ' (property ' . (int)$s['property_id'] . ')</option>'; ?></select></div><div class="field"><label>Due date</label><input class="input" type="date" name="due_date"></div></div>
<div class="field"><label>Task</label><input class="input" name="title" required></div><div class="field"><label>Details</label><textarea class="input" name="details" rows="2"></textarea></div><div class="form-actions"><button class="btn btn-glow">Assign task</button></div></form><?php endif; ?>
<?php foreach ($rows as $t): ?><div class="card white"><div class="row between"><h3><?= e($t['title']) ?></h3><?= status_chip($t['status']) ?></div><p class="muted"><?= e($t['pname']) ?> &middot; <?= e($t['staff']) ?><?= $t['due_date'] ? ' &middot; due ' . e($t['due_date']) : '' ?></p><?php if ($t['details']): ?><p class="mt"><?= nl2br(e($t['details'])) ?></p><?php endif; ?>
<form method="post" class="row mt"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><select class="input" name="status" style="max-width:150px"><?php foreach (['todo' => 'To do', 'in_progress' => 'In progress', 'done' => 'Done'] as $k => $l) echo '<option value="' . $k . '"' . ($t['status'] === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select><input class="input" name="notes" value="<?= e($t['notes'] ?? '') ?>" placeholder="Notes or issues for the owner" style="max-width:340px"><button class="btn btn-glow btn-sm">Save</button></form></div>
<?php endforeach; if (!$rows) echo '<p class="muted">No tasks.</p>'; dash_footer();
