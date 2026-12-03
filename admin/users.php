<?php
require_once __DIR__ . '/../includes/layout.php';
$u = require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0); $to = $_POST['to'] ?? '';
    $allowed = ['active', 'suspended', 'deactivated'];
    $t = db()->prepare("SELECT id, role, status FROM users WHERE id=?"); $t->execute([$id]); $target = $t->fetch();
    if (!$target || $target['role'] === 'admin' || !in_array($to, $allowed, true)) flash('error', 'That change is not allowed.');
    else {
        db()->prepare('UPDATE users SET status=? WHERE id=?')->execute([$to, $id]);
        log_activity((int)$u['id'], 'account_status', "user $id -> $to"); flash('success', 'Account updated.');
    }
    redirect('admin/users.php' . (isset($_GET['role']) ? '?role=' . urlencode($_GET['role']) : ''));
}
$role = $_GET['role'] ?? ''; $roles = ['tenant', 'owner', 'staff'];
$sql = "SELECT id, role, full_name, email, phone, status, created_at FROM users WHERE role<>'admin'"; $args = [];
if (in_array($role, $roles, true)) { $sql .= ' AND role=?'; $args[] = $role; }
$st = db()->prepare($sql . ' ORDER BY (status="pending") DESC, created_at DESC LIMIT 200'); $st->execute($args); $rows = $st->fetchAll();
$cls = ['active' => 'ok', 'pending' => 'warn', 'suspended' => 'bad', 'deactivated' => ''];
dash_header($u, 'Accounts', 'admin/users.php'); ?>
<div class="toolbar"><a class="btn btn-sm <?= $role === '' ? 'btn-glow' : 'btn-white' ?>" href="?">All</a>
<?php foreach ($roles as $r): ?><a class="btn btn-sm <?= $role === $r ? 'btn-glow' : 'btn-white' ?>" href="?role=<?= $r ?>"><?= e(ROLE_LABEL[$r]) ?></a><?php endforeach; ?></div>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e(ROLE_LABEL[$r['role']]) ?></td>
<td><span class="chip <?= $cls[$r['status']] ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td>
<td><form method="post" style="display:flex;gap:.4rem"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<?php if ($r['status'] !== 'active'): ?><button class="btn btn-sm btn-glow" name="to" value="active"><?= $r['status'] === 'pending' ? 'Approve' : 'Activate' ?></button><?php endif; ?>
<?php if ($r['status'] === 'active'): ?><button class="btn btn-sm btn-white" name="to" value="suspended">Suspend</button><?php endif; ?>
<?php if ($r['status'] !== 'deactivated' && $r['status'] !== 'pending'): ?><button class="btn btn-sm btn-white" name="to" value="deactivated">Deactivate</button><?php endif; ?></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No accounts found.</td></tr><?php endif; ?></tbody></table></div>
<?php dash_footer();
