<?php
require_once __DIR__ . '/../includes/functions.php';
$u = manage_user(); $props = scope_properties($u); $pid = (int)($_GET['pid'] ?? array_key_first($props) ?? 0);
if ($props && !isset($props[$pid])) { http_response_code(403); exit('You do not have access to this property.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $pid = (int)($_POST['pid'] ?? 0); require_perm($u, $pid, 'can_edit_rooms'); $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $rid = (int)($_POST['room_id'] ?? 0); $no = trim($_POST['room_number'] ?? ''); $rt = $_POST['room_type'] ?? ''; $cap = (int)($_POST['capacity'] ?? 0); $price = num($_POST['monthly_price'] ?? ''); $st = $_POST['status'] ?? 'available'; $err = [];
        if ($no === '' || mb_strlen($no) > 20) $err[] = 'Enter a room number.'; if (!isset(ROOM_TYPES[$rt])) $err[] = 'Choose a room type.'; if ($cap < 1 || $cap > 20) $err[] = 'Capacity must be 1 to 20.'; if ($price === null || $price < 0) $err[] = 'Enter the monthly price.'; if (!in_array($st, ['available', 'occupied', 'maintenance', 'unavailable'], true)) $err[] = 'Invalid status.';
        if (!$err && $rid) { $own = q('SELECT 1 FROM rooms WHERE id=? AND property_id=?', [$rid, $pid])->fetchColumn(); if (!$own) { http_response_code(403); exit('Room not in this property.'); }
            $occ = (int)q("SELECT COUNT(*) FROM room_occupants WHERE room_id=? AND status='active'", [$rid])->fetchColumn(); if ($cap < $occ) $err[] = "This room has $occ active tenant(s); capacity cannot be lower."; }
        $dup = q('SELECT id FROM rooms WHERE property_id=? AND room_number=?', [$pid, $no])->fetchColumn(); if ($dup && (int)$dup !== $rid) $err[] = 'That room number already exists in this property.';
        if ($err) flash('error', $err[0]);
        else { if ($rid) q('UPDATE rooms SET room_number=?, room_type=?, capacity=?, monthly_price=?, status=? WHERE id=?', [$no, $rt, $cap, $price, $st, $rid]); else q('INSERT INTO rooms (property_id, room_number, room_type, capacity, monthly_price, status) VALUES (?,?,?,?,?,?)', [$pid, $no, $rt, $cap, $price, $st === 'occupied' ? 'available' : $st]);
            if ($rid) sync_room_status($rid); flash('success', 'Room saved.'); }
    }
    redirect('manage/rooms.php?pid=' . $pid);
}
dash_header($u, 'Rooms', 'manage/rooms.php'); if (!$props) { no_properties_notice(); dash_footer(); exit; } prop_picker($props, $pid, 'rooms');
$canEdit = can_do($u, $pid, 'can_edit_rooms'); $rooms = property_rooms($pid); $editR = null; foreach ($rooms as $r) if ((int)($_GET['edit'] ?? 0) === (int)$r['id']) $editR = $r;
$tenants = q("SELECT o.room_id, u.full_name FROM room_occupants o JOIN users u ON u.id=o.tenant_id JOIN rooms r ON r.id=o.room_id WHERE r.property_id=? AND o.status='active'", [$pid])->fetchAll(); $tn = []; foreach ($tenants as $t) $tn[$t['room_id']][] = $t['full_name'];
$cnt = array_count_values(array_column($rooms, 'status')); ?>
<div class="kpis"><div class="kpi"><b><?= count($rooms) ?></b><span>Rooms</span></div><div class="kpi"><b><?= $cnt['available'] ?? 0 ?></b><span>Available</span></div><div class="kpi"><b><?= $cnt['occupied'] ?? 0 ?></b><span>Occupied</span></div><div class="kpi"><b><?= ($cnt['maintenance'] ?? 0) + ($cnt['unavailable'] ?? 0) ?></b><span>Maintenance or unavailable</span></div></div>
<div class="card white"><h3>Occupancy overview</h3><div class="roomgrid"><?php foreach ($rooms as $r): ?><div class="roomtile <?= $r['status'] === 'occupied' ? 'occ' : '' ?>"><strong>Room <?= e($r['room_number']) ?></strong><br><?= status_chip($r['status']) ?><br><span class="muted"><?= (int)$r['capacity'] - max(0, (int)$r['free_slots']) ?>/<?= (int)$r['capacity'] ?> filled</span></div><?php endforeach; if (!$rooms) echo '<p class="muted">No rooms yet.</p>'; ?></div></div>
<?php if ($canEdit): $x = $editR ?: ['id' => 0, 'room_number' => '', 'room_type' => 'single', 'capacity' => 1, 'monthly_price' => '', 'status' => 'available']; ?>
<form method="post" class="card white"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="pid" value="<?= $pid ?>"><input type="hidden" name="room_id" value="<?= (int)$x['id'] ?>"><h3><?= $x['id'] ? 'Edit room' : 'Add a room' ?></h3>
<div class="cols-3"><div class="field"><label>Room number</label><input class="input" name="room_number" value="<?= e($x['room_number']) ?>" required></div><div class="field"><label>Room type</label><select class="input" name="room_type"><?php foreach (ROOM_TYPES as $k => $l) echo '<option value="' . $k . '"' . ($x['room_type'] === $k ? ' selected' : '') . '>' . e($l) . '</option>'; ?></select></div>
<div class="field"><label>Capacity</label><input class="input" type="number" min="1" max="20" name="capacity" value="<?= (int)$x['capacity'] ?>"></div><div class="field"><label>Monthly price (PHP)</label><input class="input" type="number" min="0" step="0.01" name="monthly_price" value="<?= e($x['monthly_price']) ?>" required></div>
<div class="field"><label>Status</label><select class="input" name="status"><?php foreach (['available', 'occupied', 'maintenance', 'unavailable'] as $s) echo '<option value="' . $s . '"' . ($x['status'] === $s ? ' selected' : '') . '>' . ucfirst($s) . '</option>'; ?></select></div></div>
<div class="form-actions"><button class="btn btn-glow">Save room</button><?php if ($x['id']): ?><a class="btn btn-white" href="?pid=<?= $pid ?>">Cancel</a><?php endif; ?></div></form><?php endif; ?>
<div class="table-wrap"><table><thead><tr><th>Room</th><th>Type</th><th>Capacity</th><th>Price</th><th>Status</th><th>Tenants</th><th></th></tr></thead><tbody><?php foreach ($rooms as $r): ?><tr><td><?= e($r['room_number']) ?></td><td><?= e(ROOM_TYPES[$r['room_type']]) ?></td><td><?= (int)$r['capacity'] ?></td><td><?= peso($r['monthly_price']) ?></td><td><?= status_chip($r['status']) ?></td><td><?= e(implode(', ', $tn[$r['id']] ?? [])) ?></td><td><?= $canEdit ? '<a class="btn btn-white btn-sm" href="?pid=' . $pid . '&edit=' . (int)$r['id'] . '">Edit</a>' : '' ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php dash_footer();
