<?php
// Include auth.php BEFORE this file.
$u = current_user();
$flash = get_flash();
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isAdmin = $u && $u['role'] === 'admin';

// file name => [label, link]; chosen by role so "Rewards" and "Dashboard" never clash
$nav = $isAdmin
    ? [
        'dashboard.php' => ['Dashboard', 'admin/dashboard.php'],
        'generate.php'  => ['Codes', 'admin/generate.php'],
        'customers.php' => ['Customers', 'admin/customers.php'],
        'rewards.php'   => ['Rewards', 'admin/rewards.php'],
        'monitor.php'   => ['Monitor', 'admin/monitor.php'],
    ]
    : [
        'dashboard.php' => ['Dashboard', 'customer/dashboard.php'],
        'claim.php'     => ['Claim', 'customer/claim.php'],
        'rewards.php'   => ['Rewards', 'customer/rewards.php'],
        'history.php'   => ['History', 'customer/history.php'],
    ];
$cssVersion = (int)@filemtime(__DIR__ . '/../assets/style.css');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1E2229">
  <title><?= e($pageTitle ?? 'LoyalBox') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Figtree:wght@400..700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= url('assets/style.css') ?>?v=<?= $cssVersion ?>" rel="stylesheet">
</head>
<body>
<header class="site-header">
  <nav class="navbar navbar-expand-md navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="<?= url('index.php') ?>">
        <svg width="28" height="28" viewBox="0 0 32 32" aria-hidden="true">
          <path d="M16 3 4 9v14l12 6 12-6V9z" fill="#F5B700"/>
          <path d="M16 3 4 9l12 6 12-6z" fill="#FFD84D"/>
          <path d="M16 15v14M10 6l12 6" stroke="#1E2229" stroke-width="2" fill="none"/>
        </svg>
        <span>LoyalBox</span>
      </a>
      <?php if ($u): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
          <ul class="navbar-nav me-auto ms-md-3 mt-2 mt-md-0">
            <?php foreach ($nav as $file => [$label, $link]): ?>
              <li class="nav-item">
                <a class="nav-link<?= $current === $file ? ' active' : '' ?>"
                   href="<?= url($link) ?>"<?= $current === $file ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="user-area d-flex align-items-center gap-2 mt-3 mt-md-0">
            <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
            <span class="user-name"><?= e($u['name']) ?></span>
            <form method="post" action="<?= url('logout.php') ?>" class="m-0 ms-1">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-light">Log out</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-sm btn-outline-light" href="<?= url('login.php') ?>">Log in</a>
          <a class="btn btn-sm btn-warning" href="<?= url('register.php') ?>">Register</a>
        </div>
      <?php endif; ?>
    </div>
  </nav>
</header>
<main class="container page">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endif; ?>