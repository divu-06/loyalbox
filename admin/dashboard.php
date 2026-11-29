<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';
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

// Claims per day for the last 7 days. The calendar comes from the database clock,
// so the day buckets always match the dates stored in claimed_at.
$today = (string)db()->query('SELECT CURDATE()')->fetchColumn();
$perDay = db()->query(
    "SELECT DATE(claimed_at) AS d, COUNT(*) AS c FROM product_codes
     WHERE status = 'claimed' AND claimed_at >= (CURDATE() - INTERVAL 6 DAY)
     GROUP BY DATE(claimed_at)"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$days = [];
$base = new DateTimeImmutable($today);
for ($i = 6; $i >= 0; $i--) {
    $d = $base->modify("-$i day");
    $days[] = ['label' => $d->format('D'), 'count' => (int)($perDay[$d->format('Y-m-d')] ?? 0)];
}
$maxDay = max(1, max(array_column($days, 'count')));
$weekTotal = array_sum(array_column($days, 'count'));
$chartSummary = implode(', ', array_map(fn($x) => $x['label'] . ' ' . $x['count'], $days));

// Width of one segment of the code status bar, as a percentage with one decimal
function share_pct(int $n, int $total): string {
    return $total > 0 ? number_format($n / $total * 100, 1, '.', '') : '0';
}

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Dashboard</h1>
    <p class="text-muted mb-0">How your rewards programme is doing.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="<?= url('admin/generate.php') ?>"><?= ui_icon('package', 18) ?>Generate codes</a>
    <a class="btn btn-outline-secondary" href="<?= url('admin/customers.php') ?>"><?= ui_icon('users', 18) ?>Customers</a>
    <a class="btn btn-outline-secondary" href="<?= url('admin/rewards.php') ?>"><?= ui_icon('gift', 18) ?>Rewards</a>
    <a class="btn btn-outline-secondary" href="<?= url('admin/monitor.php') ?>"><?= ui_icon('activity', 18) ?>Monitor</a>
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
      <div class="kpi-head"><span class="kpi-icon leaf"><?= ui_icon('users', 20) ?></span><h2>Customers</h2></div>
      <div class="figure-num"><?= (int)$s['customers'] ?></div>
      <div class="figure-label">registered customers</div>
      <div class="mt-3 small <?= (int)$s['blocked'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">
        <?= (int)$s['blocked'] ?> blocked
      </div>
    </div></div>
  </div>

  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="kpi-head"><span class="kpi-icon tape"><?= ui_icon('star', 20) ?></span><h2>Points</h2></div>
      <div class="figure-num"><?= $inBalances ?></div>
      <div class="figure-label">points in customer balances</div>
      <div class="mt-3 small text-muted"><?= (int)$s['pts_earned'] ?> earned, <?= (int)$s['pts_redeemed'] ?> redeemed</div>
    </div></div>
  </div>

  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="kpi-head"><span class="kpi-icon ink"><?= ui_icon('clock', 20) ?></span><h2>Redemptions</h2></div>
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

  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <div class="d-flex justify-content-between align-items-baseline mb-3">
        <h2 class="h6 mb-0">Product codes</h2>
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
      <p class="small text-muted mt-3 mb-0">
        <?php if ($codesTotal === 0): ?>
          No codes yet. Generate a batch to start.
        <?php else: ?>
          <?= share_pct((int)$s['codes_claimed'], $codesTotal) ?>% of generated codes have been claimed.
        <?php endif; ?>
      </p>
    </div></div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body">
      <div class="d-flex justify-content-between align-items-baseline mb-3">
        <h2 class="h6 mb-0">Claims, last 7 days</h2>
        <span class="small text-muted"><?= $weekTotal ?> in total</span>
      </div>
      <div class="bars" role="img" aria-label="Claims per day: <?= e($chartSummary) ?>">
        <?php foreach ($days as $d): ?>
          <div class="bar-col">
            <span class="bar-val"><?= $d['count'] > 0 ? $d['count'] : '' ?></span>
            <span class="bar-track"><span class="bar<?= $d['count'] === 0 ? ' zero' : '' ?>"
                  style="height: <?= $d['count'] > 0 ? round($d['count'] / $maxDay * 100) : 0 ?>%"></span></span>
            <span class="bar-day"><?= e($d['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>