<?php
require_once __DIR__ . '/../includes/auth.php';
$u = require_role('admin');

$s = db()->query(
    "SELECT
      (SELECT COUNT(*) FROM users WHERE role='customer') AS customers,
      (SELECT COUNT(*) FROM users WHERE role='customer' AND is_blocked=1) AS blocked,
      (SELECT COUNT(*) FROM product_codes) AS codes_total,
      (SELECT COUNT(*) FROM product_codes WHERE status='unused') AS codes_unused,
      (SELECT COUNT(*) FROM product_codes WHERE status='claimed') AS codes_claimed,
      (SELECT COUNT(*) FROM product_codes WHERE status='void') AS codes_void,
      (SELECT COALESCE(SUM(points),0) FROM point_transactions WHERE type='earn') AS pts_earned,
      (SELECT COALESCE(-SUM(points),0) FROM point_transactions WHERE type='redeem') AS pts_redeemed,
      (SELECT COUNT(*) FROM redemptions) AS redemptions,
      (SELECT COUNT(*) FROM redemptions WHERE status='pending') AS pending"
)->fetch();
$lowStock = db()->query('SELECT name, stock FROM rewards WHERE is_active = 1 AND stock <= 3 ORDER BY stock')->fetchAll();

$codesTotal = (int)$s['codes_total'];
$inBalances = (int)$s['pts_earned'] - (int)$s['pts_redeemed'];

// Width of one segment of the code status bar, as a percentage with one decimal
function share_pct(int $n, int $total): string {
    return $total > 0 ? number_format($n / $total * 100, 1, '.', '') : '0';
}

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="h3 mb-0">Dashboard</h1>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="<?= url('admin/generate.php') ?>">Generate codes</a>
    <a class="btn btn-outline-secondary" href="<?= url('admin/customers.php') ?>">Customers</a>
    <a class="btn btn-outline-secondary" href="<?= url('admin/rewards.php') ?>">Rewards</a>
    <a class="btn btn-outline-secondary" href="<?= url('admin/monitor.php') ?>">Monitor</a>
  </div>
</div>

<?php if ($lowStock): ?>
  <div class="alert alert-warning" role="alert">
    <strong>Low stock:</strong>
    <?php foreach ($lowStock as $l): ?>
      <span class="ms-2"><?= e($l['name']) ?> (<?= (int)$l['stock'] ?> left)</span>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-muted mb-3">Customers</h2>
      <div class="figure-num"><?= (int)$s['customers'] ?></div>
      <div class="figure-label">registered customers</div>
      <div class="mt-3 small <?= (int)$s['blocked'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">
        <?= (int)$s['blocked'] ?> blocked
      </div>
    </div></div>
  </div>

  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-muted mb-3">Points</h2>
      <div class="figure-num"><?= $inBalances ?></div>
      <div class="figure-label">points in customer balances</div>
      <div class="mt-3 small text-muted">
        <?= (int)$s['pts_earned'] ?> earned, <?= (int)$s['pts_redeemed'] ?> redeemed
      </div>
    </div></div>
  </div>

  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-muted mb-3">Redemptions</h2>
      <div class="figure-num"><?= (int)$s['pending'] ?></div>
      <div class="figure-label">waiting to be fulfilled</div>
      <div class="mt-3 small">
        <span class="text-muted"><?= (int)$s['redemptions'] ?> in total.</span>
        <?php if ((int)$s['pending'] > 0): ?>
          <a href="<?= url('admin/monitor.php') ?>">Review pending</a>
        <?php endif; ?>
      </div>
    </div></div>
  </div>

  <div class="col-12">
    <div class="card"><div class="card-body">
      <div class="d-flex justify-content-between align-items-baseline mb-3">
        <h2 class="h6 text-muted mb-0">Product codes</h2>
        <span class="small text-muted"><?= $codesTotal ?> generated</span>
      </div>
      <div class="codebar" role="img"
           aria-label="<?= (int)$s['codes_claimed'] ?> claimed, <?= (int)$s['codes_unused'] ?> unused, <?= (int)$s['codes_void'] ?> void">
        <span class="seg-claimed" style="width: <?= share_pct((int)$s['codes_claimed'], $codesTotal) ?>%"></span>
        <span class="seg-unused" style="width: <?= share_pct((int)$s['codes_unused'], $codesTotal) ?>%"></span>
        <span class="seg-void" style="width: <?= share_pct((int)$s['codes_void'], $codesTotal) ?>%"></span>
      </div>
      <ul class="legend">
        <li><i class="seg-claimed"></i>Claimed <strong><?= (int)$s['codes_claimed'] ?></strong></li>
        <li><i class="seg-unused"></i>Unused <strong><?= (int)$s['codes_unused'] ?></strong></li>
        <li><i class="seg-void"></i>Void <strong><?= (int)$s['codes_void'] ?></strong></li>
      </ul>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>