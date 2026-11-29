
<?php
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $id = (int)($_POST['user_id'] ?? 0);
    $block = ($_POST['action'] ?? '') === 'block' ? 1 : 0;

    // Only customer accounts can be blocked from this page.
    $st = db()->prepare(
        "UPDATE users SET is_blocked = ?
         WHERE id = ? AND role = 'customer'"
    );
    $st->execute([$block, $id]);

    if ($st->rowCount()) {
        flash('success', $block ? 'Customer blocked.' : 'Customer unblocked.');
    } else {
        flash('warning', 'No change made.');
    }

    redirect('admin/customers.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$like = '%' . $q . '%';

$st = db()->prepare(
    "SELECT u.id, u.name, u.email, u.is_blocked, u.created_at,
            COALESCE(SUM(t.points), 0) AS balance,
            COALESCE(SUM(CASE WHEN t.type = 'earn' THEN t.points END), 0) AS earned,
            COUNT(CASE WHEN t.type = 'earn' THEN 1 END) AS claims
     FROM users u
     LEFT JOIN point_transactions t ON t.user_id = u.id
     WHERE u.role = 'customer'
       AND (u.name LIKE ? OR u.email LIKE ?)
     GROUP BY u.id
     ORDER BY u.id DESC
     LIMIT 200"
);

$st->execute([$like, $like]);
$rows = $st->fetchAll();

// Summary values reflect the current search results.
$totalCustomers = count($rows);
$activeCustomers = 0;
$blockedCustomers = 0;
$totalBalance = 0;
$totalClaims = 0;

foreach ($rows as $customer) {
    if ($customer['is_blocked']) {
        $blockedCustomers++;
    } else {
        $activeCustomers++;
    }

    $totalBalance += (int)$customer['balance'];
    $totalClaims += (int)$customer['claims'];
}

$pageTitle = 'Customers';
require __DIR__ . '/../includes/header.php';
?>

<div class="customers-page">

    <!-- Page heading -->
    <div class="customers-heading">
        <div>
            <span class="customers-eyebrow">CUSTOMER MANAGEMENT</span>
            <h1>Customers</h1>
            <p>View customer accounts, monitor points and manage access.</p>
        </div>

        <div class="customers-total">
            <span class="customers-total-dot"></span>
            <?= $totalCustomers ?> customers found
        </div>
    </div>

    <!-- Summary cards -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="customer-stat">
                <div class="customer-stat-top">
                    <span>Total customers</span>
                    <span class="customer-stat-icon icon-ink">👥</span>
                </div>
                <div class="customer-stat-value">
                    <?= $totalCustomers ?>
                </div>
                <div class="customer-stat-note">Matching accounts</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="customer-stat">
                <div class="customer-stat-top">
                    <span>Active</span>
                    <span class="customer-stat-icon icon-leaf">✓</span>
                </div>
                <div class="customer-stat-value text-success">
                    <?= $activeCustomers ?>
                </div>
                <div class="customer-stat-note">Can access their accounts</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="customer-stat">
                <div class="customer-stat-top">
                    <span>Blocked</span>
                    <span class="customer-stat-icon icon-red">⊘</span>
                </div>
                <div class="customer-stat-value text-danger">
                    <?= $blockedCustomers ?>
                </div>
                <div class="customer-stat-note">Access currently restricted</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="customer-stat">
                <div class="customer-stat-top">
                    <span>Points balance</span>
                    <span class="customer-stat-icon icon-tape">★</span>
                </div>
                <div class="customer-stat-value">
                    <?= number_format($totalBalance) ?>
                </div>
                <div class="customer-stat-note">
                    <?= number_format($totalClaims) ?> successful claims
                </div>
            </div>
        </div>

    </div>

    <!-- Customer list -->
    <div class="customers-list-card">

        <div class="customers-list-heading">
            <div>
                <h2>Customer directory</h2>
                <p>Search and manage registered customer accounts.</p>
            </div>

            <span class="customers-count-badge">
                <?= $totalCustomers ?> results
            </span>
        </div>

        <!-- Search -->
        <form method="get" class="customers-search">
            <div class="customers-search-field">
                <span aria-hidden="true">⌕</span>
                <input
                    type="search"
                    name="q"
                    class="form-control"
                    placeholder="Search by customer name or email..."
                    value="<?= e($q) ?>"
                    aria-label="Search customers by name or email"
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <?php if ($q !== ''): ?>
                <a href="<?= e(url('admin/customers.php')) ?>"
                   class="btn btn-outline-secondary">
                    Clear
                </a>
            <?php endif; ?>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table customers-table align-middle mb-0">

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th class="text-end">Balance</th>
                        <th class="text-end">Earned</th>
                        <th class="text-end">Claims</th>
                        <th>Status</th>
                        <th class="text-end">Account action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <?php
                            $isBlocked = (bool)$r['is_blocked'];
                            $initial = strtoupper(substr((string)$r['name'], 0, 1));
                        ?>

                        <tr>
                            <td>
                                <div class="customer-identity">
                                    <div class="customer-avatar">
                                        <?= e($initial) ?>
                                    </div>

                                    <div class="customer-details">
                                        <strong><?= e($r['name']) ?></strong>
                                        <span><?= e($r['email']) ?></span>
                                        <small>
                                            Customer #<?= (int)$r['id'] ?>
                                            <?php if ($r['created_at']): ?>
                                                · Joined <?= e(date('d M Y', strtotime((string)$r['created_at']))) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            </td>

                            <td class="text-end">
                                <strong class="customer-number">
                                    <?= number_format((int)$r['balance']) ?>
                                </strong>
                            </td>

                            <td class="text-end">
                                <span class="customer-earned">
                                    +<?= number_format((int)$r['earned']) ?>
                                </span>
                            </td>

                            <td class="text-end">
                                <span class="customer-claims">
                                    <?= number_format((int)$r['claims']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($isBlocked): ?>
                                    <span class="customer-status blocked">
                                        <span></span> Blocked
                                    </span>
                                <?php else: ?>
                                    <span class="customer-status active">
                                        <span></span> Active
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="text-end">
                                <form
                                    method="post"
                                    class="m-0 d-inline-block"
                                    onsubmit="return confirm('Are you sure you want to <?= $isBlocked ? 'unblock' : 'block' ?> this customer?');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="user_id"
                                        value="<?= (int)$r['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="<?= $isBlocked ? 'unblock' : 'block' ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm <?= $isBlocked ? 'btn-outline-success' : 'btn-outline-danger' ?> customer-action"
                                    >
                                        <?= $isBlocked ? 'Unblock' : 'Block' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="6">
                                <div class="customers-empty">
                                    <div class="customers-empty-icon">⌕</div>
                                    <h3>No customers found</h3>
                                    <p>
                                        <?php if ($q !== ''): ?>
                                            No customers matched "<?= e($q) ?>".
                                            Try another name or email.
                                        <?php else: ?>
                                            Registered customers will appear here.
                                        <?php endif; ?>
                                    </p>

                                    <?php if ($q !== ''): ?>
                                        <a href="<?= e(url('admin/customers.php')) ?>"
                                           class="btn btn-outline-primary btn-sm">
                                            View all customers
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="customers-list-footer">
            <span>Showing up to 200 matching customer accounts.</span>
            <span>Points are calculated from the transaction ledger.</span>
        </div>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
