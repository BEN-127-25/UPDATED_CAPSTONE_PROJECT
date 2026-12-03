<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_role('tenant', 'owner', 'staff', 'admin'); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$uid]); redirect('notifications.php'); }
$rows = q('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 60', [$uid])->fetchAll();
dash_header($u, 'Notifications', 'notifications.php'); ?>
<form method="post" class="toolbar"><?= csrf_field() ?><button class="btn btn-white btn-sm">Mark all as read</button></form>
<div class="table-wrap"><table><tbody><?php foreach ($rows as $n): ?><tr><td><?= $n['is_read'] ? '' : '<span class="chip">New</span>' ?></td><td style="white-space:normal"><?= e($n['message']) ?><?= $n['link'] ? ' <a href="' . e(url($n['link'])) . '" style="text-decoration:underline">Open</a>' : '' ?></td><td class="muted"><?= e(substr($n['created_at'], 0, 16)) ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td class="muted">No notifications.</td></tr>'; ?></tbody></table></div>
<?php dash_footer();
