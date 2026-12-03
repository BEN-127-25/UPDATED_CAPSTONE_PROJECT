<?php
require_once __DIR__ . '/../includes/layout.php';
$u = require_role('admin');
$c = ['tenant' => 0, 'owner' => 0, 'staff' => 0]; foreach (db()->query("SELECT role, COUNT(*) n FROM users WHERE role<>'admin' GROUP BY role") as $r) $c[$r['role']] = (int)$r['n'];
$pending = (int)db()->query("SELECT COUNT(*) FROM users WHERE status='pending'")->fetchColumn();
dash_header($u, 'Dashboard', 'admin/index.php'); ?>
<div class="kpis">
  <div class="kpi"><b><?= $c['tenant'] ?></b><span>Tenants</span></div><div class="kpi"><b><?= $c['owner'] ?></b><span>Property owners</span></div>
  <div class="kpi"><b><?= $c['staff'] ?></b><span>Property staff</span></div><div class="kpi"><b><?= $pending ?></b><span>Awaiting approval</span></div>
</div>
<div class="card white"><h3>Account management</h3><p>You manage accounts and platform security only. Listings, reservations, payments and room assignments belong to owners and staff.</p>
<p class="mt"><a class="btn btn-glow" href="<?= url('admin/users.php') ?>">Open accounts</a> <a class="btn btn-white" href="<?= url('seed.php') ?>">Load sample data</a></p></div>
<?php dash_footer();
