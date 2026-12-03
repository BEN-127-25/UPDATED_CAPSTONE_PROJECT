<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('staff'); $uid = (int)$u['id']; refresh_overdue(); $ids = managed_property_ids($u); $in = in_clause($ids);
$n = fn($sql) => $ids ? (int)q($sql, $ids)->fetchColumn() : 0;
$props = $ids ? q("SELECT name, barangay FROM properties WHERE id IN ($in)", $ids)->fetchAll() : [];
$occ = $n("SELECT COUNT(*) FROM rooms WHERE property_id IN ($in) AND status='occupied'"); $av = $n("SELECT COUNT(*) FROM rooms WHERE property_id IN ($in) AND status='available'"); $pend = $n("SELECT COUNT(*) FROM reservations WHERE property_id IN ($in) AND status='pending'");
$base = "FROM payments p JOIN room_occupants o ON o.id=p.occupant_id JOIN rooms r ON r.id=o.room_id WHERE r.property_id IN ($in)";
$up = $n("SELECT COUNT(*) $base AND p.status='pending' AND p.due_date BETWEEN CURDATE() AND (CURDATE() + INTERVAL 7 DAY)"); $unp = $n("SELECT COUNT(*) $base AND p.status IN ('overdue','failed','pending')");
$mnt = $n("SELECT COUNT(*) FROM maintenance_requests m JOIN rooms r ON r.id=m.room_id WHERE r.property_id IN ($in) AND m.status='submitted'");
$tasks = (int)q("SELECT COUNT(*) FROM tasks WHERE assigned_to=? AND status<>'done'", [$uid])->fetchColumn(); $recent = q('SELECT message, created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 6', [$uid])->fetchAll();
dash_header($u, 'Dashboard', 'staff/index.php'); ?>
<div class="kpis"><div class="kpi"><b><?= count($props) ?></b><span>Assigned properties</span></div><div class="kpi"><b><?= $occ ?></b><span>Occupied rooms</span></div><div class="kpi"><b><?= $av ?></b><span>Available rooms</span></div><div class="kpi"><b><?= $pend ?></b><span>Reservations to review</span></div><div class="kpi"><b><?= $up ?></b><span>Payments due in 7 days</span></div><div class="kpi"><b><?= $unp ?></b><span>Unpaid bills</span></div><div class="kpi"><b><?= $mnt ?></b><span>New maintenance requests</span></div><div class="kpi"><b><?= $tasks ?></b><span>My open tasks</span></div></div>
<div class="cols-2" style="align-items:start"><div class="card white"><h3>My properties</h3><ul class="factor-list"><?php foreach ($props as $p) echo '<li><span>' . e($p['name']) . '</span><span class="muted">' . e($p['barangay']) . '</span></li>'; if (!$props) echo '<li class="muted">No properties assigned yet. Your owner assigns them.</li>'; ?></ul></div>
<div class="card white"><h3>Recent activity</h3><ul class="factor-list"><?php foreach ($recent as $r) echo '<li><span>' . e($r['message']) . '</span><span class="muted">' . e(substr($r['created_at'], 5, 11)) . '</span></li>'; if (!$recent) echo '<li class="muted">Nothing yet.</li>'; ?></ul></div></div>
<?php dash_footer();
