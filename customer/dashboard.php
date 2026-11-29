<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';
$u = require_role('customer');
$pdo = db();

// Balance = sum of the points ledger
$st = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM point_transactions WHERE user_id = ?');
$st->execute([$u['id']]);
$balance = (int)$st->fetchColumn();

// Next reward goal: rewards are sorted by cost, so the first one the customer cannot afford yet is the nearest goal
$rewards = $pdo->query('SELECT name, points_cost FROM rewards WHERE is_active = 1 AND stock > 0 ORDER BY points_cost')->fetchAll();
$goal = null;
$redeemable = 0;
foreach ($rewards as $r) {
    if ((int)$r['points_cost'] <= $balance) {
        $redeemable++;
    } elseif ($goal === null) {
        $goal = $r;
    }
}
$progress = $goal ? min(100, (int)floor($balance / (int)$goal['points_cost'] * 100)) : 100;

// Five most recent ledger rows
$st = $pdo->prepare(
    "SELECT t.type, t.points, t.created_at, b.product_name, r.name AS reward_name
     FROM point_transactions t
     LEFT JOIN product_codes pc ON pc.id = t.code_id
     LEFT JOIN code_batches b   ON b.id = pc.batch_id
     LEFT JOIN redemptions rd   ON rd.id = t.redemption_id
     LEFT JOIN rewards r        ON r.id = rd.reward_id
     WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 5"
);
$st->execute([$u['id']]);
$recent = $st->fetchAll();

$first = explode(' ', trim($u['name']))[0];

$pageTitle = 'My dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4">Hello, <?= e($first) ?></h1>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="ticket" aria-label="Points balance">
      <div class="ticket-top">
        <div class="ticket-label">Points balance</div>
        <div class="ticket-points"><?= $balance ?><small>points</small></div>
        <div class="text-muted">
          <?php if ($balance === 0): ?>
            Enter the code inside your next box to earn your first points.
          <?php elseif ($redeemable > 0): ?>
            You can redeem <?= $redeemable ?> reward<?= $redeemable === 1 ? '' : 's' ?> right now.
          <?php elseif ($goal): ?>
            Keep collecting: your first reward is within reach.
          <?php endif; ?>
        </div>
      </div>
      <div class="ticket-tear"></div>
      <div class="ticket-bottom">
        <?php if ($goal): ?>
          <div class="fw-semibold">
            <?= (int)$goal['points_cost'] - $balance ?> more points to get <?= e($goal['name']) ?>
          </div>
          <div class="goal-bar" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100"
               aria-label="Progress to <?= e($goal['name']) ?>">
            <span style="width: <?= $progress ?>%"></span>
          </div>
        <?php elseif ($rewards): ?>
          <div class="fw-semibold">You have enough points for every reward in stock.</div>
        <?php else: ?>
          <div class="fw-semibold">No rewards are in stock right now.</div>
          <div class="text-muted">Check back soon.</div>
        <?php endif; ?>
      </div>
    </section>

    <div class="d-flex flex-wrap gap-2 mt-4">
      <a class="btn btn-primary btn-lg" href="<?= url('customer/claim.php') ?>">Claim points</a>
      <a class="btn btn-outline-secondary btn-lg" href="<?= url('customer/rewards.php') ?>">See rewards</a>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-body pb-2 d-flex justify-content-between align-items-baseline">
        <h2 class="h5 mb-0">Recent activity</h2>
        <a class="small" href="<?= url('customer/history.php') ?>">View all</a>
      </div>
      <?php if ($recent): ?>
        <ul class="activity">
          <?php foreach ($recent as $r): ?>
            <li>
              <span class="act-icon <?= $r['type'] === 'earn' ? 'earn' : 'redeem' ?>"><?= ui_icon($r['type'] === 'earn' ? 'arrow-up' : 'gift', 18) ?></span>
              <div class="act-text">
                <?= $r['type'] === 'earn'
                    ? 'Claimed ' . ($r['product_name'] ? e($r['product_name']) : 'a code')
                    : 'Redeemed ' . e($r['reward_name'] ?? 'a reward') ?>
                <span class="when"><?= e(date('j M, H:i', (int)strtotime((string)$r['created_at']))) ?></span>
              </div>
              <span class="pts <?= $r['points'] > 0 ? 'plus' : 'minus' ?>">
                <?= $r['points'] > 0 ? '+' : '' ?><?= (int)$r['points'] ?>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="card-body pt-0 text-muted">
          Nothing here yet. Claim a code from your product box and it will show up here.
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>