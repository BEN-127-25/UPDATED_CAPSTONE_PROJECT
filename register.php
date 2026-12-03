<?php
require_once __DIR__ . '/includes/layout.php';
if ($u = current_user()) redirect(ROLE_HOME[$u['role']]);
$v = ['role' => 'tenant', 'full_name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['role' => $_POST['role'] ?? 'tenant', 'full_name' => trim($_POST['full_name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'phone' => trim($_POST['phone'] ?? '')];
    $pass = (string)($_POST['password'] ?? ''); $err = [];
    if (!in_array($v['role'], ['tenant', 'owner'], true)) $err[] = 'Choose whether you are a tenant or a property owner.';   // staff are created by owners; admin by setup
    if (mb_strlen($v['full_name']) < 2 || mb_strlen($v['full_name']) > 120) $err[] = 'Enter your full name.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    if ($v['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $v['phone'])) $err[] = 'Enter a valid phone number or leave it blank.';
    if (strlen($pass) < 8) $err[] = 'Use a password with at least 8 characters.';
    if ($pass !== (string)($_POST['password2'] ?? '')) $err[] = 'The two passwords do not match.';
    if (!$err) {
        $dup = db()->prepare('SELECT 1 FROM users WHERE email = ?'); $dup->execute([$v['email']]);
        if ($dup->fetchColumn()) $err[] = 'An account with this email already exists.';
    }
    if ($err) { foreach ($err as $m) flash('error', $m); }
    else {
        $status = $v['role'] === 'owner' ? 'pending' : 'active';   // owners need administrator approval
        db()->prepare('INSERT INTO users (role, full_name, email, phone, password_hash, status) VALUES (?,?,?,?,?,?)')
            ->execute([$v['role'], $v['full_name'], $v['email'], $v['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT), $status]);
        log_activity((int)db()->lastInsertId(), 'register', $v['role']);
        flash('success', $status === 'pending' ? 'Account created. An administrator must approve it before you can sign in.' : 'Account created. You can sign in now.');
        redirect('login.php');
    }
}
auth_header('Create account', 'Tenants can search and reserve. Owners list and manage their rentals.'); ?>
<form method="post" novalidate><?= csrf_field() ?>
  <div class="field"><label>I am a</label><div class="seg">
    <label><input type="radio" name="role" value="tenant" <?= $v['role'] === 'tenant' ? 'checked' : '' ?>>Tenant</label>
    <label><input type="radio" name="role" value="owner" <?= $v['role'] === 'owner' ? 'checked' : '' ?>>Property owner</label></div>
    <p class="hint">Staff accounts are created by property owners.</p></div>
  <div class="field"><label for="full_name">Full name</label><input class="input" id="full_name" name="full_name" value="<?= e($v['full_name']) ?>" required></div>
  <div class="field"><label for="email">Email</label><input class="input" id="email" name="email" type="email" value="<?= e($v['email']) ?>" required></div>
  <div class="field"><label for="phone">Mobile number (optional)</label><input class="input" id="phone" name="phone" value="<?= e($v['phone']) ?>"></div>
  <div class="field"><label for="password">Password</label><input class="input" id="password" name="password" type="password" required autocomplete="new-password"><p class="hint">At least 8 characters.</p></div>
  <div class="field"><label for="password2">Confirm password</label><input class="input" id="password2" name="password2" type="password" required autocomplete="new-password"></div>
  <div class="form-actions"><button class="btn btn-glow">Create account</button><a href="<?= url('login.php') ?>" class="muted">I already have an account</a></div>
</form>
<?php auth_footer();
