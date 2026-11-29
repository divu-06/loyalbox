
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';

$u = require_role('customer');

// Selected transaction filter
$filter = $_GET['filter'] ?? 'all';

if (!in_array($filter, ['all', 'earn', 'redeem'], true)) {
    $filter = 'all';
}

// Calculate totals from the complete points ledger
$st = db()->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN type = 'earn' THEN points ELSE 0 END), 0) AS earned,
        COALESCE(-SUM(CASE WHEN type = 'redeem' THEN points ELSE 0 END), 0) AS spent
     FROM point_transactions
     WHERE user_id = ?"
);

$st->execute([$u['id']]);
$tot = $st->fetch();

$earned = (int) $tot['earned'];
$spent = (int) $tot['spent'];
$balance = $earned - $spent;

// Apply the selected filter to the transaction list
$where = '';

if ($filter === 'earn') {
    $where = " AND t.type = 'earn'";
} elseif ($filter === 'redeem') {
    $where = " AND t.type = 'redeem'";
}

// Retrieve the latest 100 matching transactions
$sql =
    "SELECT
        t.type,
        t.points,
        t.created_at,
        b.product_name,
        r.name AS reward_name,
        rd.status
     FROM point_transactions t
     LEFT JOIN product_codes pc ON pc.id = t.code_id
     LEFT JOIN code_batches b ON b.id = pc.batch_id
     LEFT JOIN redemptions rd ON rd.id = t.redemption_id
     LEFT JOIN rewards r ON r.id = rd.reward_id
     WHERE t.user_id = ?" . $where . "
     ORDER BY t.id DESC
     LIMIT 100";

$st = db()->prepare($sql);
$st->execute([$u['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Transaction History';

require __DIR__ . '/../includes/header.php';

$filters = [
    'all' => 'All activity',
    'earn' => 'Points earned',
    'redeem' => 'Redeemed',
];

?>

<div class="history-page">

    <div class="history-heading mb-4">
        <div>
            <div class="small text-success fw-bold text-uppercase mb-2">
                Your rewards activity
            </div>
            <h1 class="h2 fw-bold mb-2">Transaction history</h1>
            <p class="text-muted mb-0">
                Keep track of every point you earn and every reward you redeem.
            </p>
        </div>
    </div>

    <!-- Points summary -->
    <div class="row g-3 mb-4">

        <div class="col-12 col-md-4">
            <div class="card history-stat h-100">
                <div class="card-body p-4">
                    <div class="history-stat-label">
                        <span class="history-stat-icon earned-icon">
                            <?= ui_icon('arrow-up', 18) ?>
                        </span>
                        Total earned
                    </div>

                    <div class="history-stat-value text-success">
                        +<?= number_format($earned) ?>
                    </div>

                    <div class="small text-muted">
                        Points collected
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card history-stat h-100">
                <div class="card-body p-4">
                    <div class="history-stat-label">
                        <span class="history-stat-icon redeemed-icon">
                            <?= ui_icon('gift', 18) ?>
                        </span>
                        Total redeemed
                    </div>

                    <div class="history-stat-value text-danger">
                        -<?= number_format($spent) ?>
                    </div>

                    <div class="small text-muted">
                        Points spent on rewards
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card history-stat history-balance h-100">
                <div class="card-body p-4">
                    <div class="history-stat-label">
                        <span class="history-stat-icon balance-icon">
                            <?= ui_icon('star', 18) ?>
                        </span>
                        Available balance
                    </div>

                    <div class="history-stat-value">
                        <?= number_format($balance) ?>
                    </div>

                    <div class="small text-muted">
                        Points ready to use
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Transaction list -->
    <div class="card history-list-card">

        <div class="history-list-header">
            <div>
                <h2 class="h5 fw-bold mb-1">Your activity</h2>
                <p class="small text-muted mb-0">
                    Your latest rewards transactions
                </p>
            </div>

            <span class="history-total">
                <?= count($rows) ?> transactions
            </span>
        </div>

        <!-- Transaction filters -->
        <div class="history-filters">

            <?php foreach ($filters as $key => $label): ?>

                <a
                    href="<?= e(url('customer/history.php')) ?>?filter=<?= e($key) ?>"
                    class="history-filter <?= $filter === $key ? 'active' : '' ?>"
                    <?= $filter === $key ? 'aria-current="page"' : '' ?>
                >
                    <?= e($label) ?>
                </a>

            <?php endforeach; ?>

        </div>

        <?php if ($rows): ?>

            <ul class="activity history-activity">

                <?php foreach ($rows as $r): ?>

                    <?php
                        $isEarn = $r['type'] === 'earn';

                        $description = $isEarn
                            ? 'Claimed ' . ($r['product_name'] ? e($r['product_name']) : 'a product code')
                            : 'Redeemed ' . e($r['reward_name'] ?? 'a reward');

                        $date = strtotime((string) $r['created_at']);
                    ?>

                    <li>

                        <span class="act-icon <?= $isEarn ? 'earn' : 'redeem' ?>">
                            <?= ui_icon($isEarn ? 'arrow-up' : 'gift', 18) ?>
                        </span>

                        <div class="act-text">

                            <div class="history-description">
                                <?= $description ?>

                                <?php if (!$isEarn && $r['status']): ?>

                                    <span class="badge history-status <?= $r['status'] === 'fulfilled' ? 'fulfilled' : 'pending' ?>">
                                        <?= e(ucfirst($r['status'])) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                            <span class="when">
                                <?= e($date ? date('j M Y, H:i', $date) : 'Date unavailable') ?>
                            </span>

                        </div>

                        <span class="pts <?= (int) $r['points'] > 0 ? 'plus' : 'minus' ?>">
                            <?= (int) $r['points'] > 0 ? '+' : '' ?><?= number_format((int) $r['points']) ?>
                        </span>

                    </li>

                <?php endforeach; ?>

            </ul>

        <?php else: ?>

            <div class="history-empty">

                <div class="history-empty-icon">
                    <?= ui_icon($filter === 'redeem' ? 'gift' : 'arrow-up', 28) ?>
                </div>

                <h3 class="h5 fw-bold mt-3 mb-2">
                    <?= $filter === 'all'
                        ? 'No activity yet'
                        : ($filter === 'earn' ? 'No points earned yet' : 'No rewards redeemed yet') ?>
                </h3>

                <p class="text-muted mb-3">
                    <?= $filter === 'redeem'
                        ? 'Your redeemed rewards will appear here.'
                        : 'Claim a product code to start collecting points.' ?>
                </p>

                <?php if ($filter !== 'redeem'): ?>
                    <a class="btn btn-success" href="<?= e(url('customer/claim.php')) ?>">
                        Claim points
                    </a>
                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">

        <span class="small text-muted">
            Showing up to 100 latest matching transactions.
        </span>

        <a class="history-back-link" href="<?= e(url('customer/dashboard.php')) ?>">
            ← Back to dashboard
        </a>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
