<?php
require_once __DIR__ . '/includes/layout.php';
if ($u = current_user()) redirect(ROLE_HOME[$u['role']]);
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? '')); $pass = (string)($_POST['password'] ?? '');
    if (too_many_attempts($email)) { flash('error', 'Too many failed attempts. Wait 15 minutes and try again.'); }
    else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?'); $st->execute([$email]); $row = $st->fetch();
        $valid = $row && password_verify($pass, $row['password_hash']);
        if (!$valid) { record_failed_attempt($email); flash('error', 'Email or password is incorrect.'); }
        elseif ($row['status'] === 'pending') flash('info', 'Your account is waiting for administrator approval. You can sign in once it is approved.');
        elseif ($row['status'] !== 'active') flash('error', 'This account is not active. Contact the administrator.');
        else { login_user($row); redirect(ROLE_HOME[$row['role']]); }
    }
}
auth_header('Sign in', 'Search, compare and reserve affordable rooms, then manage your stay in one place.'); ?>
<form method="post" novalidate><?= csrf_field() ?>
  <div class="field"><label for="email">Email</label><input class="input" id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="username"></div>
  <div class="field"><label for="password">Password</label><input class="input" id="password" name="password" type="password" required autocomplete="current-password"></div>
  <div class="form-actions"><button class="btn btn-glow">Sign in</button><a href="<?= url('register.php') ?>" class="muted">Create an account</a></div>
</form>
<?php auth_footer();
