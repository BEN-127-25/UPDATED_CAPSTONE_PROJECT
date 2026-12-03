<?php
require_once __DIR__ . '/includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Sign-out link: show a one-click confirm so logout cannot be triggered by a third-party image/link (CSRF).
    $u = current_user(); if (!$u) redirect('login.php');
    auth_header('Sign out', 'See you next time.'); ?>
    <p class="muted">Sign out of <?= e($u['email']) ?>?</p>
    <form method="post" class="form-actions"><?= csrf_field() ?><button class="btn btn-glow">Sign out</button><a class="btn btn-white" href="<?= url(ROLE_HOME[$u['role']]) ?>">Stay signed in</a></form>
    <?php auth_footer(); exit;
}
csrf_check(); $u = current_user(); if ($u) log_activity((int)$u['id'], 'logout'); logout_user();
start_session(); flash('success', 'You have been signed out.'); redirect('login.php');
