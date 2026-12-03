<?php
// One-time setup: creates the first administrator. Disabled automatically once an admin exists. Delete this file afterwards.
require_once __DIR__ . '/includes/layout.php';
$has = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if ($has > 0) { http_response_code(403); exit('Setup is already complete. Delete setup.php from the project folder.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pass = (string)($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) flash('error', 'Enter a name, a valid email and a password of at least 10 characters.');
    else {
        db()->prepare("INSERT INTO users (role, full_name, email, password_hash, status) VALUES ('admin',?,?,?, 'active')")
            ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('success', 'Administrator created. Delete setup.php, then sign in.'); redirect('login.php');
    }
}
auth_header('First-time setup', 'Create the administrator account.'); ?>
<form method="post"><?= csrf_field() ?>
  <div class="field"><label>Full name</label><input class="input" name="full_name" required></div>
  <div class="field"><label>Email</label><input class="input" name="email" type="email" required></div>
  <div class="field"><label>Password</label><input class="input" name="password" type="password" required><p class="hint">At least 10 characters.</p></div>
  <div class="form-actions"><button class="btn btn-glow">Create administrator</button></div>
</form>
<?php auth_footer();
