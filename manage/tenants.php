<?php
require_once __DIR__ . '/../includes/functions.php';
$u = manage_user(); $uid = (int)$u['id']; $ids = managed_property_ids($u); refresh_overdue();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $oid = (int)($_POST['id'] ?? 0);
    $o = q('SELECT o.*, r.property_id, u.full_name FROM room_occupants o JOIN rooms r ON r.id=o.room_id JOIN users u ON u.id=o.tenant_id WHERE o.id=? AND o.status=\'active\'', [$oid])->fetch();
    if (!$o || !in_array((int)$o['property_id'], $ids, true)) { http_response_code(403); exit('Not allowed.'); } require_perm($u, (int)$o['property_id'], 'can_edit_tenants');
    $act = $_POST['action'] ?? '';
    if ($act === 'moveout') { q("UPDATE room_occupants SET status='moved_out', move_out_date=CURDATE() WHERE id=?", [$oid]); sync_room_status((int)$o['room_id']); notify((int)$o['tenant_id'], 'Your move-out has been recorded.', null); log_activity($uid, 'moveout', "occupant $oid"); flash('success', $o['full_name'] . ' marked as moved out. Any unpaid balance stays on record.'); }
    if ($act === 'terms') { q('UPDATE rental_agreements SET terms=? WHERE occupant_id=?', [trim($_POST['terms'] ?? '') ?: null, $oid]); flash('success', 'Agreement terms updated.'); }
    redirect('manage/tenants.php');
}
$hist = ($_GET['view'] ?? '') === 'history'; $rows = [];
if ($ids) $rows = q('SELECT o.*, r.room_number, r.property_id, p.name AS pname, u.full_name, u.email, u.phone, ra.monthly_rent, ra.terms, ra.end_date,
  (SELECT COALESCE(SUM(pay.amount_due-pay.amount_paid),0) FROM payments pay WHERE pay.occupant_id=o.id AND pay.status<>\'paid\') AS balance,
  (SELECT COUNT(*) FROM payments pay WHERE pay.occupant_id=o.id AND pay.status=\'overdue\') AS overdue
  FROM room_occupants o JOIN rooms r ON r.id=o.room_id JOIN properties p ON p.id=r.property_id JOIN users u ON u.id=o.tenant_id LEFT JOIN rental_agreements ra ON ra.occupant_id=o.id
  WHERE r.property_id IN (' . in_clause($ids) . ') AND o.status=? ORDER BY p.name, r.room_number', array_merge($ids, [$hist ? 'moved_out' : 'active']))->fetchAll();
dash_header($u, 'Tenants', 'manage/tenants.php'); ?>
<div class="toolbar"><a class="btn btn-sm <?= $hist ? 'btn-white' : 'btn-glow' ?>" href="?">Active tenants</a><a class="btn btn-sm <?= $hist ? 'btn-glow' : 'btn-white' ?>" href="?view=history">Rental history</a></div>
<div class="table-wrap"><table><thead><tr><th>Tenant</th><th>Property</th><th>Room</th><th>Move-in</th><?= $hist ? '<th>Move-out</th>' : '<th>Agreement ends</th>' ?><th>Rent</th><th>Balance</th><th>Contact</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $edit = can_do($u, (int)$r['property_id'], 'can_edit_tenants'); ?><tr><td><?= e($r['full_name']) ?><?= $r['overdue'] ? ' <span class="chip bad">Overdue</span>' : '' ?></td><td><?= e($r['pname']) ?></td><td><?= e($r['room_number']) ?></td><td><?= e($r['move_in_date']) ?></td><td><?= e($hist ? ($r['move_out_date'] ?? '') : ($r['end_date'] ?? '')) ?></td><td><?= peso($r['monthly_rent']) ?></td><td><?= peso($r['balance']) ?></td>
<td><?= $edit ? e($r['phone'] ?? '') . '<br><span class="muted">' . e($r['email']) . '</span>' : '<span class="muted">Restricted</span>' ?></td>
<td><?php if (!$hist && $edit): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-white btn-sm" name="action" value="moveout" onclick="return confirm('Record move-out for <?= e($r['full_name']) ?>?')">Record move-out</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="9" class="muted">No tenants to show.</td></tr>'; ?></tbody></table></div>
<?php dash_footer();
