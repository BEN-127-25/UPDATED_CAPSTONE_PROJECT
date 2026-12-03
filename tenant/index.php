<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id']; refresh_overdue();
$n = fn($sql) => (int)q($sql, [$uid])->fetchColumn();
$pending = $n("SELECT COUNT(*) FROM reservations WHERE tenant_id=? AND status='pending'"); $saved = $n('SELECT COUNT(*) FROM favorites WHERE user_id=?'); $cmp = $n('SELECT COUNT(*) FROM comparison_selections WHERE user_id=?');
$stay = q("SELECT o.id, p.name, r.room_number FROM room_occupants o JOIN rooms r ON r.id=o.room_id JOIN properties p ON p.id=r.property_id WHERE o.tenant_id=? AND o.status='active' LIMIT 1", [$uid])->fetch();
$next = $stay ? q("SELECT * FROM payments WHERE occupant_id=? AND status IN ('pending','overdue','failed') ORDER BY due_date LIMIT 1", [$stay['id']])->fetch() : null;
$pref = tenant_prefs($uid); $hasPref = (bool)array_filter([$pref['budget_max'], $pref['preferred_barangay'], $pref['room_type'], $pref['amenity_ids']]);
dash_header($u, 'Dashboard', 'tenant/index.php'); ?>
<div class="kpis"><div class="kpi"><b><?= $pending ?></b><span>Pending reservations</span></div><div class="kpi"><b><?= $saved ?></b><span>Saved rentals</span></div><div class="kpi"><b><?= $cmp ?></b><span>Selected to compare</span></div><div class="kpi"><b><?= $stay ? 1 : 0 ?></b><span>Active stay</span></div></div>
<?php if ($stay): ?><div class="card white"><h3><?= e($stay['name']) ?>, Room <?= e($stay['room_number']) ?></h3><p><?= $next ? 'Next bill: ' . peso($next['amount_due'] - $next['amount_paid']) . ' due ' . e($next['due_date']) . ' (' . e($next['status']) . ').' : 'You have no unpaid bills.' ?></p><p class="mt"><a class="btn btn-glow" href="<?= url('tenant/stay.php') ?>">Open my rental dashboard</a></p></div><?php endif; ?>
<?php if (!$hasPref): ?><div class="card white"><h3>Get personalized scores</h3><p>Tell the system your budget, preferred area, room type and must-have amenities. Every listing then shows how well it fits you, and why.</p><p class="mt"><a class="btn btn-glow" href="<?= url('tenant/preferences.php') ?>">Set my preferences</a></p></div><?php endif; ?>
<div class="card white"><h3>Find your next place</h3><p>Search by barangay, price or distance to a school, mall or workplace in Minglanilla.</p><p class="mt"><a class="btn btn-glow" href="<?= url('browse.php') ?>">Find rentals</a> <a class="btn btn-white" href="<?= url('tenant/compare.php') ?>">Compare rentals</a></p></div>
<?php dash_footer();
