<?php
require_once __DIR__ . '/auth.php';

function head_tags(string $title): void { ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Serif&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<meta name="csrf" content="<?= e(csrf_token()) ?>"><meta name="base" content="<?= e(BASE_URL) ?>">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>"></head>
<?php }
function icons_script(): void { ?>
<script src="https://unpkg.com/lucide@0.383.0/dist/umd/lucide.min.js"></script><script>lucide.createIcons();</script><script src="<?= url('assets/js/app.js') ?>"></script>
<?php }
function render_flashes(): void { foreach (flashes() as [$t, $m]) echo '<div class="flash ' . e($t) . '">' . e($m) . '</div>'; }

// Public pages (landing). $hero pages place the header over the sky.
function public_header(string $title, bool $solid = false): void {
    head_tags($title); $u = current_user(); ?>
<body><header class="site-header<?= $solid ? ' solid' : '' ?>"><div class="container">
  <a class="brand" href="<?= url() ?>"><?= e(APP_NAME) ?></a>
  <nav class="nav-pill"><a href="<?= url() ?>">Home</a><a href="<?= url('browse.php') ?>">Browse rentals</a><a href="<?= url() ?>#features">Features</a><a href="<?= url() ?>#tenants">For tenants</a><a href="<?= url() ?>#owners">For owners</a></nav>
  <div class="header-actions">
    <?php if ($u): ?><a href="<?= url(ROLE_HOME[$u['role']]) ?>" class="btn btn-white">My dashboard</a>
    <?php else: ?><a href="<?= url('login.php') ?>">Sign in</a><a href="<?= url('register.php') ?>" class="btn btn-white">Create account</a><?php endif; ?>
  </div></div></header>
<?php }
function public_footer(): void { ?>
<footer class="site-footer"><div class="container">
  <div class="footer-cols">
    <div style="max-width:300px"><div class="brand" style="color:var(--blue-deep)"><?= e(APP_NAME) ?></div><p class="muted" style="font-size:.8rem;margin-top:.5rem">Affordable boarding houses, dormitories, apartments and rental rooms in Minglanilla, Cebu.</p></div>
    <div><h4>Tenants</h4><ul><li>Find and compare rentals</li><li>Match score</li><li>Reserve and pay online</li></ul></div>
    <div><h4>Owners</h4><ul><li>Listings and rooms</li><li>Reservations</li><li>Staff and payments</li></ul></div>
  </div>
  <div class="footer-bottom"><span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></span><span>Sample listings are labeled as demonstration data.</span></div>
  <div class="wordmark" aria-hidden="true">minglanilla</div>
</div></footer>
<?php icons_script(); ?></body></html>
<?php }

function auth_header(string $heading, string $sub): void { head_tags($heading); ?>
<body><div class="auth-wrap">
  <aside class="auth-side"><a class="brand" href="<?= url() ?>"><?= e(APP_NAME) ?></a>
    <div><h2>A smarter way to find a room in Minglanilla.</h2><p style="margin-top:1rem;max-width:36ch;opacity:.92"><?= e($sub) ?></p></div><span style="font-size:.78rem;opacity:.85">Minglanilla, Cebu</span></aside>
  <main class="auth-main"><div class="auth-box"><h1><?= e($heading) ?></h1><?php render_flashes(); ?>
<?php }
function auth_footer(): void { ?></div></main></div></body></html><?php }

// Dashboard shell shared by all four roles.
function dash_nav(string $role): array {
    $nav = ['tenant' => [['Dashboard','tenant/index.php','layout-dashboard'],['Find rentals','browse.php','search'],['Favorites','tenant/favorites.php','heart'],['Compare','tenant/compare.php','columns-2'],['Preferences','tenant/preferences.php','sliders-horizontal'],['Reservations','tenant/reservations.php','calendar-check'],['My stay','tenant/stay.php','home'],['Notifications','notifications.php','bell']],
            'owner'  => [['Dashboard','owner/index.php','layout-dashboard'],['Properties','manage/properties.php','building-2'],['Rooms','manage/rooms.php','door-open'],['Reservations','manage/reservations.php','calendar-check'],['Tenants','manage/tenants.php','users'],['Payments','manage/payments.php','wallet'],['Maintenance','manage/maintenance.php','wrench'],['Announcements','manage/announcements.php','megaphone'],['Tasks','manage/tasks.php','list-checks'],['Reports','manage/reports.php','bar-chart-3'],['Staff','manage/staff.php','user-cog'],['Notifications','notifications.php','bell']],
            'staff'  => [['Dashboard','staff/index.php','layout-dashboard'],['Rooms','manage/rooms.php','door-open'],['Reservations','manage/reservations.php','calendar-check'],['Tenants','manage/tenants.php','users'],['Payments','manage/payments.php','wallet'],['Maintenance','manage/maintenance.php','wrench'],['Announcements','manage/announcements.php','megaphone'],['Tasks','manage/tasks.php','list-checks'],['Notifications','notifications.php','bell']],
            'admin'  => [['Dashboard','admin/index.php','layout-dashboard'],['Accounts','admin/users.php','users'],['Activity log','admin/activity.php','scroll-text'],['Notifications','notifications.php','bell']]];
    return $nav[$role];
}
function dash_header(array $u, string $title, string $active): void {
    head_tags($title); ?>
<body><div class="dash"><aside class="sidebar"><a class="brand" href="<?= url() ?>"><?= e(APP_NAME) ?></a>
  <nav><?php foreach (dash_nav($u['role']) as [$label, $path, $icon]): ?>
    <a href="<?= url($path) ?>" class="<?= $active === $path ? 'active' : '' ?>"><i data-lucide="<?= e($icon) ?>"></i><?= e($label) ?></a>
  <?php endforeach; ?></nav><div class="spacer"></div>
  <nav><a href="<?= url('logout.php') ?>"><i data-lucide="log-out"></i>Sign out</a></nav></aside>
  <div class="dash-main"><div class="topbar"><span class="pill"><?= e(ROLE_LABEL[$u['role']]) ?></span>
    <div class="who"><span><?= e($u['full_name']) ?></span><span class="avatar"><?= e(strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span></div></div>
  <div class="page-title"><h1><?= e($title) ?></h1></div><?php render_flashes(); ?>
<?php }
function dash_footer(): void { ?></div></div><?php icons_script(); ?></body></html><?php }

// Pages shared by guests and tenants (browse, property): tenants get the dashboard shell, guests the public shell.
function shell_header(string $title, string $active = ''): ?array {
    $u = current_user();
    if ($u && $u['role'] === 'tenant') { dash_header($u, $title, $active); return $u; }
    public_header($title, true); echo '<main class="container page-pad"><div class="page-title"><h1>' . e($title) . '</h1></div>'; render_flashes(); return $u;
}
function shell_footer(): void { $u = current_user(); if ($u && $u['role'] === 'tenant') dash_footer(); else { echo '</main>'; public_footer(); } }
