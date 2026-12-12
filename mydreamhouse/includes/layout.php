<?php
function sidebar_menu(string $role): array {
    $menu = ['dashboard.php' => ['Processes', '•']];
    if ($role === 'admin') {
        $menu += [
            'admin/manage.php?e=customers' => ['Customers', '01'],
            'admin/manage.php?e=builders' => ['Builders', '02'],
            'admin/manage.php?e=agencies' => ['Agencies', '03'],
            'inquiries.php' => ['Inquiries', '04'],
            'manage/properties.php' => ['Properties', '05'],
            'manage/units.php' => ['Individual properties', '06'],
            'manage/documents.php' => ['Property documents', '07'],
            'manage/photos.php' => ['Property photos', '08'],
        ];
    } elseif ($role === 'builder') {
        $menu += [
            'manage/properties.php' => ['Properties', '01'],
            'manage/units.php' => ['Individual properties', '02'],
            'manage/documents.php' => ['Property documents', '03'],
            'manage/photos.php' => ['Property photos', '04'],
        ];
    } elseif ($role === 'agency' || $role === 'customer') {
        $menu += ['inquiries.php' => ['Inquiries', '01']];
    }
    if ($role !== 'admin') $menu += ['profile.php' => ['My details', '•']];
    return $menu;
}

function page_start(string $title, bool $sidebar = false, string $bodyClass = ''): void {
    $u = user();
    if ($sidebar && $u) $bodyClass = trim($bodyClass . ' role-' . $u['role']);
    $theme = (str_contains($bodyClass, 'login-page') || str_contains($bodyClass, 'register-page')) ? 'dark' : 'light';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    ?><!doctype html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<header class="topbar"><div class="topbar-in">
  <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e(APP_NAME) ?>"><span class="brand-mark" aria-hidden="true"><img src="<?= asset('images/mydreamhouse-mark.svg') ?>" alt=""></span><span class="brand-name">MyDream<span>House</span></span></a>
  <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="primary-navigation">☰</button>
  <nav class="nav" id="primary-navigation">
    <a class="nav-properties" href="<?= url('properties.php') ?>">Properties</a>
    <a class="compare-nav" href="<?= url('compare.php') ?>" data-compare-nav hidden>Compare <span data-compare-count>0</span></a>
    <?php if ($u): ?>
      <a href="<?= url('dashboard.php') ?>">Processes</a>
      <span class="chip"><?= e($u['name']) ?><small><?= e(ROLES[$u['role']]['label']) ?></small></span>
      <form method="post" action="<?= url('logout.php') ?>" class="nav-logout"><?= csrf_field() ?><button class="btn sm ghost" type="submit">Log out</button></form>
    <?php else: ?><a class="btn sm ghost nav-login" href="<?= url('login.php') ?>">Log in</a><a class="btn sm primary" href="<?= url('register.php') ?>">Register</a><?php endif; ?>
  </nav>
</div></header>
<?php if ($sidebar && $u): ?>
<div class="app"><aside class="side" aria-label="Processes">
  <div class="side-label">Management</div>
  <button class="side-toggle" type="button" aria-expanded="false" aria-controls="management-navigation"><span>Management menu</span><span aria-hidden="true">⌄</span></button>
  <nav class="side-links" id="management-navigation" aria-label="Management navigation">
    <?php foreach (sidebar_menu($u['role']) as $path => [$label, $icon]): $base = strtok($path, '?'); $query = strpos($path, '?') !== false ? substr($path, strpos($path, '?') + 1) : ''; $active = strpos($uri, $base) !== false && ($base !== 'admin/manage.php' || strpos($uri, 'e=' . explode('=', $query)[1]) !== false); ?>
      <a href="<?= url($path) ?>" class="<?= $active ? 'active' : '' ?>"><span class="ico"><?= e($icon) ?></span><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</aside><main class="main">
<?php else: ?><main class="page"><?php endif;
    foreach (take_flashes() as [$type, $msg]) echo '<div class="flash ' . e($type) . '" role="status">' . e($msg) . '</div>';
}

function page_end(bool $sidebar = false): void {
    echo $sidebar ? '</main></div>' : '</main>';
    ?><div class="scroll-progress" data-scroll-progress aria-hidden="true"><span></span></div><script src="<?= asset('js/app.js') ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body></html><?php
}
