<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id'];
$t = q('SELECT t.*, p.status AS pstatus, p.period_month FROM payment_transactions t JOIN payments p ON p.id=t.payment_id JOIN room_occupants o ON o.id=p.occupant_id WHERE t.reference_no=? AND o.tenant_id=?', [$_GET['ref'] ?? '', $uid])->fetch();
if (!$t) { flash('error', 'Payment not found.'); redirect('tenant/stay.php?tab=payments'); }
// Coming back from PayMongo never marks anything as paid. Only the verified webhook does.
if (!empty($_GET['cancel']) && $t['status'] === 'pending') { q("UPDATE payment_transactions SET status='failed' WHERE id=? AND status='pending'", [$t['id']]); q("UPDATE payments SET status='failed' WHERE id=? AND status IN ('pending','overdue')", [$t['payment_id']]); $t['status'] = 'failed'; }
$paid = $t['status'] === 'paid'; $wait = !$paid && $t['status'] === 'pending';
dash_header($u, 'Payment', 'tenant/stay.php'); if ($wait) echo '<meta http-equiv="refresh" content="6">'; ?>
<div class="card white" style="max-width:560px"><h3><?= $paid ? 'Payment confirmed' : ($wait ? 'Waiting for confirmation' : 'Payment not completed') ?></h3>
<p class="muted">Reference <?= e($t['reference_no']) ?> &middot; <?= peso($t['amount']) ?> &middot; rent for <?= e(date('F Y', strtotime($t['period_month']))) ?></p>
<p class="mt"><?= $paid ? 'PayMongo confirmed your payment.' : ($wait ? 'This page checks again every few seconds. Your bill changes to Paid only after PayMongo confirms the payment.' : 'No money was taken for this attempt. You can try again from your payments page.') ?></p>
<p class="mt"><a class="btn btn-glow" href="<?= url('tenant/stay.php?tab=payments') ?>">Back to payments</a></p></div>
<?php dash_footer();
