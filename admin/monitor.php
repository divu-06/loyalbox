
<?php
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('admin');

const CLAIMS_ALERT_24H = 10;
const BAD_ATTEMPTS_ALERT = 5;

// Fulfil a pending redemption
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'fulfil') {
    csrf_verify();

    $st = db()->prepare(
        "UPDATE redemptions
         SET status = 'fulfilled'
         WHERE id = ? AND status = 'pending'"
    );

    $st->execute([(int)($_POST['redemption_id'] ?? 0)]);

    flash(
        $st->rowCount() ? 'success' : 'warning',
        $st->rowCount() ? 'Marked as fulfilled.' : 'No change made.'
    );

    redirect('admin/monitor.php');
}

// Latest 50 claimed codes
$claims = db()->query(
    "SELECT pc.claimed_at, u.name, u.email,
            b.product_name, b.points_value, pc.claimed_ip
     FROM product_codes pc
     JOIN users u ON u.id = pc.claimed_by
     JOIN code_batches b ON b.id = pc.batch_id
     WHERE pc.status = 'claimed'
     ORDER BY pc.claimed_at DESC
     LIMIT 50"
)->fetchAll();

// Latest 50 redemptions
$reds = db()->query(
    "SELECT rd.id, rd.created_at, u.name, u.email,
            r.name AS reward, rd.points_spent, rd.status
     FROM redemptions rd
     JOIN users u ON u.id = rd.user_id
     JOIN rewards r ON r.id = rd.reward_id
     ORDER BY rd.id DESC
     LIMIT 50"
)->fetchAll();

// Users with unusually high claims in the last 24 hours
$heavy = db()->prepare(
    "SELECT u.name, u.email, COUNT(*) AS c
     FROM product_codes pc
     JOIN users u ON u.id = pc.claimed_by
     WHERE pc.claimed_at > (NOW() - INTERVAL 24 HOUR)
     GROUP BY u.id
     HAVING c >= ?
     ORDER BY c DESC"
);

$heavy->execute([CLAIMS_ALERT_24H]);
$heavy = $heavy->fetchAll();

// IPs with unusually high failed claim attempts
$badIps = db()->prepare(
    "SELECT ip, COUNT(*) AS c
     FROM login_attempts
     WHERE attempt_type = 'claim'
       AND attempted_at > (NOW() - INTERVAL 24 HOUR)
     GROUP BY ip
     HAVING c >= ?
     ORDER BY c DESC"
);

$badIps->execute([BAD_ATTEMPTS_ALERT]);
$badIps = $badIps->fetchAll();

// Summary counts for the latest 50 redemptions
$totalRedemptions = count($reds);
$pendingRedemptions = 0;
$fulfilledRedemptions = 0;
$totalPointsSpent = 0;

foreach ($reds as $redemption) {
    $totalPointsSpent += (int)$redemption['points_spent'];

    if ($redemption['status'] === 'pending') {
        $pendingRedemptions++;
    } elseif ($redemption['status'] === 'fulfilled') {
        $fulfilledRedemptions++;
    }
}

$totalAlerts = count($heavy) + count($badIps);

$pageTitle = 'Monitor';
require __DIR__ . '/../includes/header.php';
?>

<div class="monitor-page">

    <!-- Page heading -->
    <div class="monitor-heading">
        <div>
            <div class="monitor-eyebrow">ADMINISTRATION / OVERVIEW</div>
            <h3>System Monitoring</h3>
            <p>Track customer activity, reward fulfilment and unusual behaviour.</p>
        </div>

        <div class="monitor-heading-icon" aria-hidden="true">
            📊
        </div>
    </div>

    <!-- KPI cards -->
    <div class="monitor-stats">

        <div class="monitor-stat-card">
            <div class="monitor-stat-top">
                <span>Total redemptions</span>
                <span class="monitor-stat-icon">🎁</span>
            </div>
            <div class="monitor-stat-value"><?= $totalRedemptions ?></div>
            <div class="monitor-stat-note">Latest 50 records</div>
        </div>

        <div class="monitor-stat-card">
            <div class="monitor-stat-top">
                <span>Pending fulfilment</span>
                <span class="monitor-stat-icon">⏳</span>
            </div>
            <div class="monitor-stat-value"><?= $pendingRedemptions ?></div>
            <div class="monitor-stat-note">Awaiting admin action</div>
        </div>

        <div class="monitor-stat-card">
            <div class="monitor-stat-top">
                <span>Fulfilled</span>
                <span class="monitor-stat-icon">✓</span>
            </div>
            <div class="monitor-stat-value"><?= $fulfilledRedemptions ?></div>
            <div class="monitor-stat-note">Latest 50 records</div>
        </div>

        <div class="monitor-stat-card">
            <div class="monitor-stat-top">
                <span>Security alerts</span>
                <span class="monitor-stat-icon">🛡️</span>
            </div>
            <div class="monitor-stat-value"><?= $totalAlerts ?></div>
            <div class="monitor-stat-note">Detected in last 24 hours</div>
        </div>

    </div>

    <!-- Security alerts -->
    <section class="monitor-panel monitor-alert-panel">

        <div class="monitor-panel-heading">
            <div>
                <div class="monitor-section-label">SECURITY</div>
                <h5>Unusual activity</h5>
                <p>Activity that crossed the configured alert thresholds.</p>
            </div>

            <span class="monitor-alert-count <?= $totalAlerts ? 'has-alerts' : 'all-clear' ?>">
                <?= $totalAlerts ?> <?= $totalAlerts === 1 ? 'alert' : 'alerts' ?>
            </span>
        </div>

        <?php if (!$heavy && !$badIps): ?>

            <div class="monitor-all-clear">
                <div class="monitor-clear-icon">✓</div>
                <div>
                    <strong>No unusual activity detected</strong>
                    <p>There are no activity alerts for the last 24 hours.</p>
                </div>
            </div>

        <?php else: ?>

            <div class="monitor-alert-list">

                <?php foreach ($heavy as $h): ?>
                    <div class="monitor-alert-item">
                        <div class="monitor-alert-icon">⚠️</div>
                        <div class="monitor-alert-content">
                            <strong>High code-claim activity</strong>
                            <div>
                                <?= e($h['name']) ?>
                                <span class="monitor-muted">(<?= e($h['email']) ?>)</span>
                            </div>
                        </div>
                        <div class="monitor-alert-number">
                            <?= (int)$h['c'] ?>
                            <small>claims</small>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($badIps as $b): ?>
                    <div class="monitor-alert-item">
                        <div class="monitor-alert-icon">🚫</div>
                        <div class="monitor-alert-content">
                            <strong>Repeated failed claim attempts</strong>
                            <div>
                                IP address:
                                <span class="monitor-ip"><?= e($b['ip']) ?></span>
                            </div>
                        </div>
                        <div class="monitor-alert-number">
                            <?= (int)$b['c'] ?>
                            <small>attempts</small>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="monitor-thresholds">
            <span>Alert thresholds</span>
            <span><?= CLAIMS_ALERT_24H ?>+ claims per user</span>
            <span><?= BAD_ATTEMPTS_ALERT ?>+ failed attempts per IP</span>
            <span>Time window: 24 hours</span>
        </div>

    </section>

    <!-- Redemptions -->
    <section class="monitor-panel">

        <div class="monitor-panel-heading">
            <div>
                <div class="monitor-section-label">REWARD MANAGEMENT</div>
                <h5>Redemption activity</h5>
                <p>Review customer reward requests and update fulfilment status.</p>
            </div>

            <span class="monitor-record-count">
                <?= $totalRedemptions ?> records
            </span>
        </div>

        <?php if ($reds): ?>

            <div class="monitor-table-wrap">
                <table class="monitor-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Reward</th>
                            <th class="text-end">Points</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($reds as $r): ?>
                            <tr>
                                <td>
                                    <span class="monitor-date">
                                        <?= e($r['created_at']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="monitor-customer">
                                        <?= e($r['name']) ?>
                                    </div>
                                    <div class="monitor-muted">
                                        <?= e($r['email']) ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="monitor-reward">
                                        🎁 <?= e($r['reward']) ?>
                                    </div>
                                </td>

                                <td class="text-end">
                                    <span class="monitor-points">
                                        <?= number_format((int)$r['points_spent']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <span class="monitor-status pending">
                                            <span></span> Pending
                                        </span>
                                    <?php else: ?>
                                        <span class="monitor-status fulfilled">
                                            <span></span> <?= e(ucfirst($r['status'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-end">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <form method="post" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="fulfil">
                                            <input type="hidden" name="redemption_id" value="<?= (int)$r['id'] ?>">

                                            <button type="submit" class="monitor-fulfil-btn">
                                                ✓ Mark fulfilled
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="monitor-completed">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="monitor-empty-state">
                <div>🎁</div>
                <strong>No redemptions yet</strong>
                <p>Customer reward requests will appear here.</p>
            </div>

        <?php endif; ?>

        <div class="monitor-panel-footer">
            Showing the latest 50 redemption records.
        </div>

    </section>

    <!-- Claimed codes -->
    <section class="monitor-panel">

        <div class="monitor-panel-heading">
            <div>
                <div class="monitor-section-label">PRODUCT ACTIVITY</div>
                <h5>Claimed codes</h5>
                <p>Review successful product-code claims by customers.</p>
            </div>

            <span class="monitor-record-count">
                <?= count($claims) ?> records
            </span>
        </div>

        <?php if ($claims): ?>

            <div class="monitor-table-wrap">
                <table class="monitor-table">
                    <thead>
                        <tr>
                            <th>Claimed at</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th class="text-end">Points</th>
                            <th>IP address</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($claims as $c): ?>
                            <tr>
                                <td>
                                    <span class="monitor-date">
                                        <?= e($c['claimed_at']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="monitor-customer">
                                        <?= e($c['name']) ?>
                                    </div>
                                    <div class="monitor-muted">
                                        <?= e($c['email']) ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="monitor-product">
                                        <?= e($c['product_name']) ?>
                                    </div>
                                </td>

                                <td class="text-end">
                                    <span class="monitor-points">
                                        +<?= number_format((int)$c['points_value']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="monitor-ip">
                                        <?= e($c['claimed_ip']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="monitor-empty-state">
                <div>🏷️</div>
                <strong>No claimed codes yet</strong>
                <p>Successful customer claims will appear here.</p>
            </div>

        <?php endif; ?>

        <div class="monitor-panel-footer">
            Showing the latest 50 claimed codes.
        </div>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
