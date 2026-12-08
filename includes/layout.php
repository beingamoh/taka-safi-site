<?php
function render_header(string $title, string $active = ''): void {
    $u = current_user();
    $nav = function (string $key, string $href, string $label) use ($active) {
        return '<a href="' . e(url($href)) . '"' . ($active === $key ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    };
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700;800&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
<script>try{var t=localStorage.getItem('ts-theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="lid" aria-hidden="true"></span><?= e(APP_NAME) ?></a>
    <input type="checkbox" id="menu-toggle" class="menu-toggle" aria-label="Menu">
    <label for="menu-toggle" class="menu-btn">Menu</label>
    <nav class="nav" aria-label="Main">
      <?= $nav('home', 'index.php', 'Home') ?>
      <?= $nav('schedules', 'schedules.php', 'Schedules') ?>
      <?php if ($u && $u['role'] === 'admin'): ?>
        <?= $nav('admin', 'admin/index.php', 'Report queue') ?>
        <?= $nav('admin-schedules', 'admin/schedules.php', 'Manage schedules') ?>
      <?php else: ?>
        <?= $nav('report', 'report.php', 'Report waste') ?>
        <?= $nav('mine', 'my-reports.php', 'My reports') ?>
      <?php endif; ?>
      <button type="button" class="theme-btn" id="theme-btn" aria-label="Switch between light and dark mode" title="Light or dark mode"></button>
      <?php if ($u): ?>
        <span class="who"><?= e($u['name']) ?></span>
        <a href="<?= e(url('logout.php')) ?>">Sign out</a>
      <?php else: ?>
        <?= $nav('login', 'login.php', 'Sign in') ?>
        <a class="cta" href="<?= e(url('register.php')) ?>">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="main" class="wrap">
<div class="toasts" aria-live="polite">
<?php foreach (take_flash() as [$type, $msg]): ?>
  <div class="toast <?= e($type) ?>" role="status"><span><?= e($msg) ?></span><button type="button" class="toast-x" aria-label="Dismiss">&times;</button></div>
<?php endforeach; ?>
</div>
<?php
}

function render_footer(): void { ?>
</main>
<footer class="foot">
  <div class="wrap">
    <p><?= e(APP_NAME) ?> serves London, Kiamunyi, Njoro and Langa in Nakuru County. A Kabarak University diploma project prototype.</p>
  </div>
</footer>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
<?php }
