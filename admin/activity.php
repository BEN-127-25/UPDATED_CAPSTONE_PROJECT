<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('admin');
$rows = q("SELECT a.*, u.full_name, u.role FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.action IN ('login','logout','register','account_status','webhook_bad_signature','webhook_amount_mismatch','staff_created','staff_toggle','staff_password') ORDER BY a.id DESC LIMIT 200")->fetchAll();
dash_header($u, 'Activity log', 'admin/activity.php'); ?>
<p class="muted" style="margin-bottom:1rem">Sign-ins, account changes and security events only. Property operations are not shown here.</p>
<div class="table-wrap"><table><thead><tr><th>When</th><th>User</th><th>Event</th><th>Detail</th><th>IP</th></tr></thead><tbody><?php foreach ($rows as $r) echo '<tr><td>' . e($r['created_at']) . '</td><td>' . e($r['full_name'] ? $r['full_name'] . ' (' . $r['role'] . ')' : 'System') . '</td><td>' . e($r['action']) . '</td><td>' . e((string)$r['detail']) . '</td><td>' . e((string)$r['ip']) . '</td></tr>'; if (!$rows) echo '<tr><td colspan="5" class="muted">No events yet.</td></tr>'; ?></tbody></table></div>
<?php dash_footer();
