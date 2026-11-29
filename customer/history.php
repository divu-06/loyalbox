<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';
$u = require_role('customer');

// Totals over the whole ledger (the list below shows only the latest 100 rows)
$st = db()->prepare(
    "SELECT COALESCE(SUM(CASE WHEN type='earn' THEN points END), 0) AS earned,
            COALESCE(-SUM(CASE WHEN type='redeem' THEN points END), 0) AS spent
     FROM point_transactions WHERE user_id = ?"
);
$st->execute([$u['id']]);
$tot = $st->fetch();
$earned = (int)$tot['earned'];
$spent = (int)$tot['spent'];

$st = db()->prepare(
    "SELECT t.type, t.points, t.created_at, b.product_name, r.name AS reward_name, rd.status
     FROM point_transactions t
     LEFT JOIN product_codes pc ON pc.id = t.code_id
     LEFT JOIN code_batches b   ON b.id = pc.batch_id
     LEFT JOIN redemptions rd   ON rd.id = t.redemption_id
     LEFT JOIN rewards r        ON r.id = rd.reward_id
     WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 100"
);
$st->execute([$u['id']]);
$rows = $st->fetchAll();

$pageTitle = 'History';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4">Transaction history</h1>

<div class="row g-3 mb-4">
  <div class="col-4"><div class="card stat-chip"><div class="card-body py-3">
    <div class="text-muted small">Earned</div><div class="figure text-success">+<?= $earned ?></div></div></div></div>
  <div class="col-4"><div class="card stat-chip"><div class="card-body py-3">
    <div class="text-muted small">Redeemed</div><div class="figure text-danger">-<?= $spent ?></div></div></div></div>
  <div class="col-4"><div class="card stat-chip"><div class="card-body py-3">
    <div class="text-muted small">Balance</div><div class="figure"><?= $earned - $spent ?></div></div></div></div>
</div>

<div class="card">
  <?php if ($rows): ?>
    <ul class="activity">
      <?php foreach ($rows as $r): $isEarn = $r['type'] === 'earn'; ?>
        <li>
          <span class="act-icon <?= $isEarn ? 'earn' : 'redeem' ?>"><?= ui_icon($isEarn ? 'arrow-up' : 'gift', 18) ?></span>
          <div class="act-text">
            <?= $isEarn
                ? 'Claimed ' . ($r['product_name'] ? e($r['product_name']) : 'a code')
                : 'Redeemed ' . e($r['reward_name'] ?? 'a reward') ?>
            <?php if (!$isEarn && $r['status']): ?>
              <span class="badge text-bg-<?= $r['status'] === 'fulfilled' ? 'success' : 'warning' ?> ms-1"><?= e($r['status']) ?></span>
            <?php endif; ?>
            <span class="when"><?= e(date('j M Y, H:i', (int)strtotime((string)$r['created_at']))) ?></span>
          </div>
          <span class="pts <?= $r['points'] > 0 ? 'plus' : 'minus' ?>"><?= $r['points'] > 0 ? '+' : '' ?><?= (int)$r['points'] ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="card-body text-muted">No activity yet. Claim the code from your next product box to earn your first points.</div>
  <?php endif; ?>
</div>
<p class="small text-muted mt-2">Showing your latest 100 transactions.</p>
<a class="d-inline-block mt-2" href="<?= url('customer/dashboard.php') ?>">Back to dashboard</a>
<?php require __DIR__ . '/../includes/footer.php'; ?>