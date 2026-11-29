
<?php
require_once __DIR__ . '/../includes/auth.php';
$u = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $name   = trim((string)($_POST['name'] ?? ''));
    $desc   = trim((string)($_POST['description'] ?? ''));
    $cost   = (int)($_POST['points_cost'] ?? 0);
    $stock  = (int)($_POST['stock'] ?? -1);
    $active = isset($_POST['is_active']) ? 1 : 0;

    $err = [];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $err[] = 'Name must be 2 to 120 characters.';
    }

    if ($cost < 1 || $cost > 100000) {
        $err[] = 'Points cost must be between 1 and 100,000.';
    }

    if ($stock < 0 || $stock > 100000) {
        $err[] = 'Stock must be between 0 and 100,000.';
    }

    if ($err) {
        flash('danger', implode(' ', $err));
    } elseif (($_POST['action'] ?? '') === 'create') {
        db()->prepare(
            'INSERT INTO rewards (name, description, points_cost, stock, is_active)
             VALUES (?,?,?,?,?)'
        )->execute([$name, $desc, $cost, $stock, $active]);

        flash('success', 'Reward added.');
    } elseif (($_POST['action'] ?? '') === 'update') {
        db()->prepare(
            'UPDATE rewards
             SET name=?, description=?, points_cost=?, stock=?, is_active=?
             WHERE id=?'
        )->execute([
            $name,
            $desc,
            $cost,
            $stock,
            $active,
            (int)($_POST['reward_id'] ?? 0)
        ]);

        flash('success', 'Reward updated.');
    }

    redirect('admin/rewards.php');
}

$rewards = db()->query(
    'SELECT * FROM rewards ORDER BY is_active DESC, points_cost'
)->fetchAll();

$totalRewards = count($rewards);
$activeRewards = 0;
$inactiveRewards = 0;
$totalStock = 0;

foreach ($rewards as $reward) {
    if ((int)$reward['is_active'] === 1) {
        $activeRewards++;
    } else {
        $inactiveRewards++;
    }

    $totalStock += (int)$reward['stock'];
}

$pageTitle = 'Manage Rewards';
require __DIR__ . '/../includes/header.php';
?>

<div class="rewards-page">

    <div class="rewards-heading">
        <div>
            <div class="rewards-eyebrow">INVENTORY &amp; CATALOGUE</div>
            <h2>Reward management</h2>
            <p>Manage customer rewards, point costs and available stock.</p>
        </div>

        <div class="rewards-heading-icon" aria-hidden="true">
    🎁
</div>
    </div>

    <!-- Overview -->
    <div class="rewards-stats">

        <div class="reward-stat-card">
            <div class="reward-stat-top">
                <span>Total rewards</span>
                <span class="reward-stat-icon">🎁</span>
            </div>
            <div class="reward-stat-value"><?= $totalRewards ?></div>
            <div class="reward-stat-note">Rewards in catalogue</div>
        </div>

        <div class="reward-stat-card">
            <div class="reward-stat-top">
                <span>Active rewards</span>
                <span class="reward-stat-icon">✓</span>
            </div>
            <div class="reward-stat-value"><?= $activeRewards ?></div>
            <div class="reward-stat-note">Available to customers</div>
        </div>

        <div class="reward-stat-card">
            <div class="reward-stat-top">
                <span>Inactive rewards</span>
                <span class="reward-stat-icon">◷</span>
            </div>
            <div class="reward-stat-value"><?= $inactiveRewards ?></div>
            <div class="reward-stat-note">Currently unavailable</div>
        </div>

        <div class="reward-stat-card">
            <div class="reward-stat-top">
                <span>Total stock</span>
                <span class="reward-stat-icon">▤</span>
            </div>
            <div class="reward-stat-value"><?= number_format($totalStock) ?></div>
            <div class="reward-stat-note">Units across all rewards</div>
        </div>

    </div>

    <!-- Add reward -->
    <section class="reward-panel reward-add-panel">

        <div class="reward-panel-heading">
            <div>
                <span class="reward-section-label">NEW ITEM</span>
                <h3>Add a reward</h3>
                <p>Create a new reward for your customers to redeem.</p>
            </div>
            <div class="reward-add-symbol">+</div>
        </div>

        <form method="post" class="reward-create-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="reward-form-grid">

                <div class="reward-field reward-field-name">
                    <label for="newRewardName">Reward name</label>
                    <input
                        id="newRewardName"
                        class="form-control"
                        name="name"
                        placeholder="e.g. Branded T-shirt"
                        minlength="2"
                        maxlength="120"
                        required
                    >
                </div>

                <div class="reward-field reward-field-description">
                    <label for="newRewardDescription">Description</label>
                    <input
                        id="newRewardDescription"
                        class="form-control"
                        name="description"
                        placeholder="Describe what the customer receives"
                    >
                </div>

                <div class="reward-field">
                    <label for="newRewardPoints">Points cost</label>
                    <div class="reward-input-unit">
                        <input
                            id="newRewardPoints"
                            class="form-control"
                            type="number"
                            name="points_cost"
                            min="1"
                            max="100000"
                            placeholder="100"
                            required
                        >
                        <span>PTS</span>
                    </div>
                </div>

                <div class="reward-field">
                    <label for="newRewardStock">Available stock</label>
                    <input
                        id="newRewardStock"
                        class="form-control"
                        type="number"
                        name="stock"
                        min="0"
                        max="100000"
                        placeholder="50"
                        required
                    >
                </div>

            </div>

            <div class="reward-create-footer">
                <label class="reward-toggle">
                    <input type="checkbox" name="is_active" checked>
                    <span class="reward-toggle-ui"></span>
                    <span>Make reward active</span>
                </label>

                <button type="submit" class="btn reward-primary-btn">
                    <span>＋</span> Add reward
                </button>
            </div>
        </form>

    </section>

    <!-- Existing rewards -->
    <section class="reward-panel reward-existing-panel">

        <div class="reward-panel-heading reward-existing-heading">
            <div>
                <span class="reward-section-label">YOUR CATALOGUE</span>
                <h3>Existing rewards</h3>
                <p>Edit reward information and manage availability.</p>
            </div>

            <span class="reward-count"><?= $totalRewards ?> items</span>
        </div>

        <?php if (!$rewards): ?>

            <div class="reward-empty-state">
                <div class="reward-empty-icon">🎁</div>
                <h4>No rewards yet</h4>
                <p>Add your first reward using the form above.</p>
            </div>

        <?php else: ?>

            <div class="reward-list">

                <?php foreach ($rewards as $r): ?>
                    <?php
                    $isActive = (int)$r['is_active'] === 1;
                    $stock = (int)$r['stock'];
                    ?>

                    <form method="post" class="reward-item">
                        <?= csrf_field() ?>

                        <input type="hidden" name="action" value="update">
                        <input
                            type="hidden"
                            name="reward_id"
                            value="<?= (int)$r['id'] ?>"
                        >

                        <div class="reward-item-top">
                            <div class="reward-item-identity">
                                <div class="reward-item-symbol">🎁</div>
                                <div>
                                    <div class="reward-item-title">
                                        <?= e($r['name']) ?>
                                    </div>
                                    <div class="reward-item-id">
                                        REWARD #<?= (int)$r['id'] ?>
                                    </div>
                                </div>
                            </div>

                            <span class="reward-status <?= $isActive ? 'is-active' : 'is-inactive' ?>">
                                <span></span>
                                <?= $isActive ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>

                        <div class="reward-item-fields">

                            <div class="reward-field">
                                <label>Reward name</label>
                                <input
                                    class="form-control"
                                    name="name"
                                    value="<?= e($r['name']) ?>"
                                    minlength="2"
                                    maxlength="120"
                                    required
                                >
                            </div>

                            <div class="reward-field">
                                <label>Description</label>
                                <input
                                    class="form-control"
                                    name="description"
                                    value="<?= e($r['description']) ?>"
                                >
                            </div>

                            <div class="reward-field">
                                <label>Points cost</label>
                                <div class="reward-input-unit">
                                    <input
                                        class="form-control"
                                        type="number"
                                        name="points_cost"
                                        min="1"
                                        max="100000"
                                        value="<?= (int)$r['points_cost'] ?>"
                                        required
                                    >
                                    <span>PTS</span>
                                </div>
                            </div>

                            <div class="reward-field">
                                <label>Stock</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="stock"
                                    min="0"
                                    max="100000"
                                    value="<?= $stock ?>"
                                    required
                                >
                            </div>

                        </div>

                        <div class="reward-item-footer">

                            <label class="reward-toggle">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    <?= $isActive ? 'checked' : '' ?>
                                >
                                <span class="reward-toggle-ui"></span>
                                <span>Available to customers</span>
                            </label>

                            <div class="reward-item-actions">
                                <span class="reward-stock-note">
                                    <?= $stock === 0 ? 'Out of stock' : number_format($stock) . ' units available' ?>
                                </span>

                                <button type="submit" class="btn reward-save-btn">
                                    Save changes
                                </button>
                            </div>

                        </div>
                    </form>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="reward-history-note">
            <span>ⓘ</span>
            Changing a reward's points cost never alters past redemptions.
            Each redemption stores the points actually spent.
        </div>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
