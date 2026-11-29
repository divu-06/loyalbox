<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/redeem.php';
require_once __DIR__ . '/../includes/icons.php';
$u = require_role('customer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $res = redeem_reward((int)$u['id'], (int)($_POST['reward_id'] ?? 0));
    flash($res['ok'] ? 'success' : 'danger', $res['msg']);
    redirect('customer/rewards.php');       // redirect after POST: a refresh can't redeem twice
}

$st = db()->prepare('SELECT COALESCE(SUM(points),0) FROM point_transactions WHERE user_id = ?');
$st->execute([$u['id']]);
$balance = (int)$st->fetchColumn();

$rewards = db()->query('SELECT id, name, description, points_cost, stock FROM rewards WHERE is_active = 1 ORDER BY points_cost')->fetchAll();

$pageTitle = 'Rewards';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Rewards</h1>
    <p class="text-muted mb-0">Spend your points on something from the factory.</p>
  </div>
  <span class="badge text-bg-primary fs-6"><?= ui_icon('star', 16) ?> <?= $balance ?> points</span>
</div>

<div class="row g-4">
<?php foreach ($rewards as $r):
    $cost = (int)$r['points_cost'];
    $stock = (int)$r['stock'];
    $can = $balance >= $cost && $stock > 0;
    $pct = $cost > 0 ? min(100, (int)floor($balance / $cost * 100)) : 100;
    $confirm = 'Redeem ' . $r['name'] . ' for ' . $cost . ' points?';
?>
  <div class="col-sm-6 col-lg-4">
    <article class="reward<?= $can ? '' : ' is-locked' ?>">
      <div class="reward-top">
        <span class="reward-icon"><?= ui_icon('gift', 22) ?></span>
        <span class="reward-cost"><?= $cost ?><small>points</small></span>
      </div>
      <h2 class="reward-name"><?= e($r['name']) ?></h2>
      <p class="reward-desc"><?= e($r['description']) ?></p>

      <div class="reward-foot">
        <?php if ($stock < 1): ?>
          <span class="badge text-bg-secondary">Out of stock</span>
        <?php elseif ($stock <= 3): ?>
          <span class="badge text-bg-warning">Only <?= $stock ?> left</span>
        <?php else: ?>
          <span class="text-muted small"><?= $stock ?> available</span>
        <?php endif; ?>
      </div>

      <?php if ($stock >= 1 && $balance < $cost): ?>
        <div class="small fw-semibold"><?= $cost - $balance ?> more points to unlock</div>
        <div class="goal-bar" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"
             aria-label="Progress towards <?= e($r['name']) ?>"><span style="width: <?= $pct ?>%"></span></div>
      <?php elseif ($can): ?>
        <div class="small fw-semibold text-success mb-2"><?= ui_icon('check', 16) ?> You have enough points</div>
      <?php endif; ?>

      <form method="post" onsubmit="return confirm(<?= e(json_encode($confirm)) ?>);">
        <?= csrf_field() ?>
        <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
        <button class="btn <?= $can ? 'btn-primary' : 'btn-outline-secondary' ?> w-100" <?= $can ? '' : 'disabled' ?>>
          <?= $stock < 1 ? 'Out of stock' : ($can ? 'Redeem' : 'Not enough points') ?>
        </button>
      </form>
    </article>
  </div>
<?php endforeach; ?>
<?php if (!$rewards): ?>
  <div class="col-12"><div class="card"><div class="card-body text-muted">No rewards are available right now. Check back soon.</div></div></div>
<?php endif; ?>
</div>
<a class="d-inline-block mt-4" href="<?= url('customer/dashboard.php') ?>">Back to dashboard</a>
<?php require __DIR__ . '/../includes/footer.php'; ?>