
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/codes.php';

$u = require_role('admin');

// Prevent spreadsheet formula injection in CSV exports.
function csv_safe(string $s): string {
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
}

$errors = [];
$product = '';
$points = 10;
$qty = 50;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (($_POST['action'] ?? '') === 'void_batch') {
        $st = db()->prepare(
            "UPDATE product_codes
             SET status='void'
             WHERE batch_id = ? AND status = 'unused'"
        );

        $st->execute([(int)($_POST['batch_id'] ?? 0)]);

        flash(
            'success',
            $st->rowCount() . ' unused codes voided. Already claimed codes are unaffected.'
        );

        redirect('admin/generate.php');
    }

    $product = trim((string)($_POST['product_name'] ?? ''));
    $points = (int)($_POST['points_value'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 0);

    if (mb_strlen($product) < 2 || mb_strlen($product) > 120) {
        $errors[] = 'Product name must be 2 to 120 characters.';
    }

    if ($points < 1 || $points > 10000) {
        $errors[] = 'Points must be between 1 and 10,000.';
    }

    if ($qty < 1 || $qty > 1000) {
        $errors[] = 'Quantity must be between 1 and 1,000 per batch.';
    }

    if (!$errors) {
        $pdo = db();
        $plain = [];

        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                'INSERT INTO code_batches
                 (product_name, points_value, quantity, created_by)
                 VALUES (?,?,?,?)'
            )->execute([$product, $points, $qty, $u['id']]);

            $batchId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare(
                'INSERT INTO product_codes (batch_id, code_hash) VALUES (?, ?)'
            );

            for ($i = 0; $i < $qty; $i++) {
                $code = generate_code();
                $ins->execute([$batchId, hash_code($code)]);
                $plain[] = $code;
            }

            $pdo->commit();

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Could not generate codes. Nothing was saved.';
        }

        if (!$errors) {
            header('Content-Type: text/csv; charset=utf-8');
            header(
                'Content-Disposition: attachment; filename="batch-' .
                $batchId . '-codes.csv"'
            );
            header('Cache-Control: no-store');

            $out = fopen('php://output', 'w');

            fputcsv(
                $out,
                ['batch_id', 'product', 'points', 'code'],
                ',',
                '"',
                ''
            );

            foreach ($plain as $c) {
                fputcsv(
                    $out,
                    [$batchId, csv_safe($product), $points, $c],
                    ',',
                    '"',
                    ''
                );
            }

            fclose($out);
            exit;
        }
    }
}

// Recent 20 batches.
$batches = db()->query(
    "SELECT b.id, b.product_name, b.points_value, b.quantity, b.created_at,
            COALESCE(SUM(c.status='unused'),0) AS unused,
            COALESCE(SUM(c.status='claimed'),0) AS claimed,
            COALESCE(SUM(c.status='void'),0) AS voided
     FROM code_batches b
     LEFT JOIN product_codes c ON c.batch_id = b.id
     GROUP BY b.id
     ORDER BY b.id DESC
     LIMIT 20"
)->fetchAll();

// Summary numbers are for the displayed recent batches.
$totalBatches = count($batches);
$totalCodes = 0;
$totalUnused = 0;
$totalClaimed = 0;
$totalVoided = 0;

foreach ($batches as $batch) {
    $totalCodes += (int)$batch['quantity'];
    $totalUnused += (int)$batch['unused'];
    $totalClaimed += (int)$batch['claimed'];
    $totalVoided += (int)$batch['voided'];
}

$pageTitle = 'Generate Codes';
require __DIR__ . '/../includes/header.php';
?>

<div class="codes-page">

    <!-- Page heading -->
    <div class="codes-heading">
        <div>
            <div class="codes-eyebrow">PRODUCT AUTHENTICATION</div>
            <h2>Code generation</h2>
            <p>Generate unique product codes and manage your code batches.</p>
        </div>

        <div class="codes-heading-icon" aria-hidden="true">⌁</div>
    </div>

    <!-- Summary -->
    <div class="codes-stats">

        <div class="codes-stat-card">
            <div class="codes-stat-top">
                <span>Recent batches</span>
                <span class="codes-stat-icon">▤</span>
            </div>
            <div class="codes-stat-value"><?= $totalBatches ?></div>
            <div class="codes-stat-note">Latest 20 batches</div>
        </div>

        <div class="codes-stat-card">
            <div class="codes-stat-top">
                <span>Total codes</span>
                <span class="codes-stat-icon">⌗</span>
            </div>
            <div class="codes-stat-value"><?= number_format($totalCodes) ?></div>
            <div class="codes-stat-note">Codes in recent batches</div>
        </div>

        <div class="codes-stat-card">
            <div class="codes-stat-top">
                <span>Claimed codes</span>
                <span class="codes-stat-icon">✓</span>
            </div>
            <div class="codes-stat-value"><?= number_format($totalClaimed) ?></div>
            <div class="codes-stat-note">Successfully redeemed</div>
        </div>

        <div class="codes-stat-card">
            <div class="codes-stat-top">
                <span>Unused codes</span>
                <span class="codes-stat-icon">◷</span>
            </div>
            <div class="codes-stat-value"><?= number_format($totalUnused) ?></div>
            <div class="codes-stat-note">Awaiting customer claims</div>
        </div>

    </div>

    <!-- Generate codes -->
    <section class="codes-panel codes-create-panel">

        <div class="codes-panel-heading">
            <div>
                <span class="codes-section-label">NEW CODE BATCH</span>
                <h3>Generate product codes</h3>
                <p>Create a batch of unique codes for a product.</p>
            </div>

            <div class="codes-create-symbol" aria-hidden="true">＋</div>
        </div>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post">
            <?= csrf_field() ?>

            <div class="codes-form-grid">

                <div class="codes-field codes-product-field">
                    <label for="productName">Product name</label>
                    <input
                        id="productName"
                        class="form-control"
                        name="product_name"
                        value="<?= e($product) ?>"
                        minlength="2"
                        maxlength="120"
                        placeholder="e.g. Premium Product Box"
                        required
                    >
                </div>

                <div class="codes-field">
                    <label for="pointsValue">Points per code</label>
                    <div class="codes-input-unit">
                        <input
                            id="pointsValue"
                            class="form-control"
                            type="number"
                            name="points_value"
                            min="1"
                            max="10000"
                            value="<?= (int)$points ?>"
                            required
                        >
                        <span>PTS</span>
                    </div>
                </div>

                <div class="codes-field">
                    <label for="quantity">Quantity</label>
                    <input
                        id="quantity"
                        class="form-control"
                        type="number"
                        name="quantity"
                        min="1"
                        max="1000"
                        value="<?= (int)$qty ?>"
                        required
                    >
                    <small>Maximum 1,000 codes per batch</small>
                </div>

            </div>

            <div class="codes-create-footer">

                <div class="codes-security-note">
                    <span>🔒</span>
                    <div>
                        <strong>Secure one-time export</strong>
                        <p>Plaintext codes are downloaded once. Only hashes are stored in the database.</p>
                    </div>
                </div>

                <button type="submit" class="btn codes-primary-btn">
                    <span>↓</span> Generate &amp; download CSV
                </button>

            </div>
        </form>

    </section>

    <!-- Batch history -->
    <section class="codes-panel codes-history-panel">

        <div class="codes-panel-heading">
            <div>
                <span class="codes-section-label">BATCH HISTORY</span>
                <h3>Recent batches</h3>
                <p>Monitor code usage and manage unused codes.</p>
            </div>

            <span class="codes-count"><?= $totalBatches ?> batches</span>
        </div>

        <?php if (!$batches): ?>

            <div class="codes-empty-state">
                <div>⌁</div>
                <h4>No batches generated yet</h4>
                <p>Your generated product code batches will appear here.</p>
            </div>

        <?php else: ?>

            <div class="codes-table-wrap">
                <table class="table codes-table align-middle mb-0">

                    <thead>
                        <tr>
                            <th>Batch</th>
                            <th>Product</th>
                            <th>Points</th>
                            <th>Quantity</th>
                            <th>Unused</th>
                            <th>Claimed</th>
                            <th>Voided</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($batches as $b): ?>

                            <tr>
                                <td>
                                    <span class="codes-batch-id">
                                        #<?= (int)$b['id'] ?>
                                    </span>
                                </td>

                                <td>
                                    <strong class="codes-product-name">
                                        <?= e($b['product_name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="codes-points">
                                        <?= (int)$b['points_value'] ?> PTS
                                    </span>
                                </td>

                                <td><?= number_format((int)$b['quantity']) ?></td>

                                <td>
                                    <span class="codes-number-pill unused">
                                        <?= (int)$b['unused'] ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="codes-number-pill claimed">
                                        <?= (int)$b['claimed'] ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="codes-number-pill voided">
                                        <?= (int)$b['voided'] ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ((int)$b['unused'] > 0): ?>

                                        <form
                                            method="post"
                                            class="m-0"
                                            onsubmit="return confirm('Void all unused codes in this batch?');"
                                        >
                                            <?= csrf_field() ?>

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="void_batch"
                                            >

                                            <input
                                                type="hidden"
                                                name="batch_id"
                                                value="<?= (int)$b['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn codes-void-btn"
                                            >
                                                Void unused
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <span class="codes-no-action">—</span>

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php endif; ?>

        <div class="codes-history-footer">
            <span>Showing the latest 20 batches.</span>
            <span><?= number_format($totalVoided) ?> codes voided in these batches</span>
        </div>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
