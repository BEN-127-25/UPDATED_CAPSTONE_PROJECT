<?php
require_once __DIR__ . '/../includes/functions.php';
$u = manage_user(); $uid = (int)$u['id']; $ids = managed_property_ids($u); refresh_overdue();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'generate') {
        if ($u['role'] !== 'owner') { http_response_code(403); exit('Only the owner can generate bills.'); }
        $m = preg_match('/^\d{4}-\d{2}$/', $_POST['month'] ?? '') ? $_POST['month'] : date('Y-m'); $made = 0;
        foreach (q("SELECT o.id, ra.monthly_rent, ra.due_day FROM room_occupants o JOIN rooms r ON r.id=o.room_id JOIN rental_agreements ra ON ra.occupant_id=o.id WHERE o.status='active' AND r.property_id IN (" . in_clause($ids) . ') AND o.move_in_date <= LAST_DAY(?)', array_merge($ids, ["$m-01"]))->fetchAll() as $o) {
            $due = sprintf('%s-%02d', $m, min(28, (int)$o['due_day'])); $made += q('INSERT IGNORE INTO payments (occupant_id, period_month, amount_due, due_date) VALUES (?,?,?,?)', [$o['id'], "$m-01", $o['monthly_rent'], $due])->rowCount(); }
        flash('success', "$made bill(s) created for " . date('F Y', strtotime("$m-01")) . '.'); redirect('manage/payments.php?month=' . $m);
    }
    if ($act === 'cash') {
        $pay = q("SELECT p.*, r.property_id, o.tenant_id FROM payments p JOIN room_occupants o ON o.id=p.occupant_id JOIN rooms r ON r.id=o.room_id WHERE p.id=? AND p.status IN ('pending','overdue','failed')", [(int)($_POST['id'] ?? 0)])->fetch();
        if (!$pay || !in_array((int)$pay['property_id'], $ids, true)) { http_response_code(403); exit('Not allowed.'); } require_perm($u, (int)$pay['property_id'], 'can_record_cash_payments');
        if (q("SELECT 1 FROM payment_transactions WHERE payment_id=? AND status='pending'", [$pay['id']])->fetchColumn() && empty($_POST['confirm_pending'])) { flash('error', 'An online payment is in progress for this bill. Wait for it to finish before recording cash.'); redirect('manage/payments.php'); }
        $proof = null; if (!empty($_FILES['proof']['name'])) { $proof = upload_image($_FILES['proof'], 'proofs'); if (!$proof) { flash('error', 'Proof must be a JPG, PNG or WebP image under 4 MB.'); redirect('manage/payments.php'); } }
        q("UPDATE payments SET amount_paid=amount_due, status='paid', method='cash', recorded_by=?, proof_path=?, paid_at=NOW() WHERE id=?", [$uid, $proof, $pay['id']]);
        notify((int)$pay['tenant_id'], 'Cash payment of ' . peso($pay['amount_due']) . ' recorded for ' . date('F Y', strtotime($pay['period_month'])) . '.', 'tenant/stay.php?tab=payments'); log_activity($uid, 'cash_payment', 'payment ' . $pay['id']); flash('success', 'Cash payment recorded.'); redirect('manage/payments.php');
    }
    if ($act === 'remind') {
        $pay = q("SELECT p.*, r.property_id, o.tenant_id FROM payments p JOIN room_occupants o ON o.id=p.occupant_id JOIN rooms r ON r.id=o.room_id WHERE p.id=? AND p.status IN ('pending','overdue','failed')", [(int)($_POST['id'] ?? 0)])->fetch();
        if (!$pay || !in_array((int)$pay['property_id'], $ids, true)) { http_response_code(403); exit('Not allowed.'); }
        notify((int)$pay['tenant_id'], 'Reminder: rent of ' . peso($pay['amount_due'] - $pay['amount_paid']) . ' for ' . date('F Y', strtotime($pay['period_month'])) . ' is due ' . $pay['due_date'] . '.', 'tenant/stay.php?tab=payments'); flash('success', 'Reminder sent.'); redirect('manage/payments.php');
    }
}
$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m'); $status = $_GET['status'] ?? ''; $rows = []; $k = ['exp' => 0, 'rec' => 0, 'unp' => 0, 'ovd' => 0];
if ($ids) { $sql = 'SELECT p.*, u.full_name, r.room_number, r.property_id, pr.name AS pname, (SELECT status FROM payment_transactions t WHERE t.payment_id=p.id ORDER BY t.id DESC LIMIT 1) AS tx FROM payments p JOIN room_occupants o ON o.id=p.occupant_id JOIN users u ON u.id=o.tenant_id JOIN rooms r ON r.id=o.room_id JOIN properties pr ON pr.id=r.property_id WHERE r.property_id IN (' . in_clause($ids) . ') AND p.period_month=?'; $args = array_merge($ids, ["$month-01"]);
    if (in_array($status, ['pending', 'paid', 'failed', 'overdue'], true)) { $sql .= ' AND p.status=?'; $args[] = $status; } $rows = q($sql . ' ORDER BY pr.name, r.room_number', $args)->fetchAll();
    foreach ($rows as $r) { $k['exp'] += $r['amount_due']; if ($r['status'] === 'paid') $k['rec'] += $r['amount_paid']; else { $k['unp'] += $r['amount_due'] - $r['amount_paid']; if ($r['status'] === 'overdue') $k['ovd'] += $r['amount_due'] - $r['amount_paid']; } } }
dash_header($u, 'Payments', 'manage/payments.php'); ?>
<div class="kpis"><div class="kpi"><b><?= peso($k['exp']) ?></b><span>Expected for the month</span></div><div class="kpi"><b><?= peso($k['rec']) ?></b><span>Received</span></div><div class="kpi"><b><?= peso($k['unp']) ?></b><span>Unpaid</span></div><div class="kpi"><b><?= peso($k['ovd']) ?></b><span>Overdue</span></div></div>
<form method="get" class="toolbar"><input class="input" type="month" name="month" value="<?= e($month) ?>" style="max-width:190px"><select class="input" name="status" style="max-width:170px"><option value="">All statuses</option><?php foreach (['pending', 'paid', 'failed', 'overdue'] as $s) echo '<option value="' . $s . '"' . ($status === $s ? ' selected' : '') . '>' . ucfirst($s) . '</option>'; ?></select><button class="btn btn-white btn-sm">Filter</button></form>
<?php if ($u['role'] === 'owner'): ?><form method="post" class="toolbar"><?= csrf_field() ?><input type="hidden" name="action" value="generate"><input type="hidden" name="month" value="<?= e($month) ?>"><button class="btn btn-glow btn-sm">Create bills for <?= e(date('F Y', strtotime("$month-01"))) ?></button><span class="hint">Creates a bill for every active tenant who does not have one yet.</span></form><?php endif; ?>
<div class="table-wrap"><table><thead><tr><th>Tenant</th><th>Property</th><th>Room</th><th>Due</th><th>Amount</th><th>Status</th><th>Method</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $cash = can_do($u, (int)$r['property_id'], 'can_record_cash_payments'); ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['pname']) ?></td><td><?= e($r['room_number']) ?></td><td><?= e($r['due_date']) ?></td><td><?= peso($r['amount_due']) ?></td><td><?= status_chip($r['status']) ?></td><td><?= e($r['method'] ? ucfirst($r['method']) . ($r['method'] === 'paymongo' ? ' (verified)' : '') : '') ?></td>
<td><?php if ($r['status'] === 'paid'): ?><a class="btn btn-white btn-sm" target="_blank" href="<?= e(url('receipt.php?id=' . (int)$r['id'])) ?>">Receipt</a><?php else: ?><form method="post" enctype="multipart/form-data" style="display:flex;gap:.3rem;align-items:center"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-white btn-sm" name="action" value="remind">Remind</button>
<?php if ($cash): ?><input type="file" name="proof" accept="image/jpeg,image/png,image/webp" style="max-width:150px;font-size:.7rem"><button class="btn btn-glow btn-sm" name="action" value="cash" onclick="return confirm('Record a full cash payment for this bill?')">Record cash</button><?php endif; ?></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="8" class="muted">No bills for this month.</td></tr>'; ?></tbody></table></div>
<p class="hint mt">Online payments become Paid only after PayMongo's signed confirmation is verified. They cannot be edited here.</p>
<?php dash_footer();
