<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_role('tenant', 'owner', 'staff'); $id = (int)($_GET['id'] ?? 0);
$r = q("SELECT p.*, o.tenant_id, rm.room_number, pr.id AS prop_id, pr.name AS pname, pr.owner_id, t.full_name, (SELECT reference_no FROM payment_transactions x WHERE x.payment_id=p.id AND x.status='paid' ORDER BY x.id DESC LIMIT 1) AS ref
  FROM payments p JOIN room_occupants o ON o.id=p.occupant_id JOIN rooms rm ON rm.id=o.room_id JOIN properties pr ON pr.id=rm.property_id JOIN users t ON t.id=o.tenant_id WHERE p.id=? AND p.status='paid'", [$id])->fetch();
$allowed = $r && (($u['role'] === 'tenant' && (int)$r['tenant_id'] === (int)$u['id']) || ($u['role'] !== 'tenant' && in_array((int)$r['prop_id'], managed_property_ids($u), true)));
if (!$allowed) { http_response_code(404); exit('Receipt not found.'); }
head_tags('Receipt'); ?><body style="padding:2rem;background:var(--paper)"><div class="card white" style="max-width:520px;margin:auto"><div class="brand" style="color:var(--blue-deep)"><?= e(APP_NAME) ?></div><h3 style="margin-top:1rem">Payment receipt</h3>
<ul class="factor-list mt"><li><span>Receipt no.</span><span>R-<?= (int)$r['id'] ?></span></li><li><span>Reference</span><span><?= e($r['ref'] ?? ucfirst((string)$r['method']) . ' payment') ?></span></li><li><span>Tenant</span><span><?= e($r['full_name']) ?></span></li><li><span>Property and room</span><span><?= e($r['pname']) ?>, <?= e($r['room_number']) ?></span></li><li><span>Rent for</span><span><?= e(date('F Y', strtotime($r['period_month']))) ?></span></li><li><span>Method</span><span><?= e(ucfirst((string)$r['method'])) ?></span></li><li><span>Paid on</span><span><?= e((string)$r['paid_at']) ?></span></li><li><strong>Amount paid</strong><strong><?= peso($r['amount_paid']) ?></strong></li></ul>
<p class="mt"><button class="btn btn-glow" onclick="window.print()">Print</button></p></div></body></html>
