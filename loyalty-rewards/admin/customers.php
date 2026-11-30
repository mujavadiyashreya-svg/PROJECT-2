<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ── Search ───────────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');
if ($search) {
    $stmt = $pdo->prepare("
        SELECT id, name, email, total_points, created_at
        FROM   customers
        WHERE  name LIKE ? OR email LIKE ?
        ORDER  BY total_points DESC
    ");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("
        SELECT id, name, email, total_points, created_at
        FROM   customers
        ORDER  BY total_points DESC
    ");
}
$customers = $stmt->fetchAll();

// ── Selected customer detail ──────────────────────────────────
$selectedCustomer   = null;
$customerCodes      = [];
$customerRedemptions = [];

if (isset($_GET['view'])) {
    $viewId = (int)$_GET['view'];

    $selectedCustomer = $pdo->prepare("
        SELECT * FROM customers WHERE id = ?
    ");
    $selectedCustomer->execute([$viewId]);
    $selectedCustomer = $selectedCustomer->fetch();

    if ($selectedCustomer) {
        $customerCodes = $pdo->prepare("
            SELECT code, product_name, points_value, redeemed_at
            FROM   box_codes
            WHERE  redeemed_by = ?
            ORDER  BY redeemed_at DESC
        ");
        $customerCodes->execute([$viewId]);
        $customerCodes = $customerCodes->fetchAll();

        $customerRedemptions = $pdo->prepare("
            SELECT r.name AS reward_name, rd.points_spent, rd.status, rd.redeemed_at
            FROM   redemptions rd
            JOIN   rewards r ON rd.reward_id = r.id
            WHERE  rd.customer_id = ?
            ORDER  BY rd.redeemed_at DESC
        ");
        $customerRedemptions->execute([$viewId]);
        $customerRedemptions = $customerRedemptions->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<?php include 'partials/navbar.php'; ?>

<div class="admin-wrapper">
    <?php include 'partials/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1>👥 Customer Management</h1>
        </div>

        <?php if ($selectedCustomer): ?>
        <!-- ── Customer Detail View ── -->
        <a href="customers.php" class="back-link">← Back to all customers</a>

        <div class="table-card" style="margin-bottom:20px;">
            <div style="display:flex; gap:24px; align-items:center; flex-wrap:wrap;">
                <div class="customer-avatar">
                    <?= strtoupper(substr($selectedCustomer['name'], 0, 1)) ?>
                </div>
                <div>
                    <div style="font-size:20px;font-weight:700;">
                        <?= htmlspecialchars($selectedCustomer['name']) ?>
                    </div>
                    <div style="color:#666;font-size:14px; margin-top:4px;">
                        <?= htmlspecialchars($selectedCustomer['email']) ?>
                    </div>
                    <div style="margin-top:8px;">
                        <span class="badge badge-blue" style="font-size:14px;padding:6px 14px;">
                            ⭐ <?= number_format($selectedCustomer['total_points']) ?> points
                        </span>
                        &nbsp;
                        <span style="font-size:13px;color:#888;">
                            Member since <?= date('d M Y', strtotime($selectedCustomer['created_at'])) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-two-col">
            <div class="table-card">
                <h2>📦 Code Submissions (<?= count($customerCodes) ?>)</h2>
                <table>
                    <thead>
                        <tr><th>Code</th><th>Product</th><th>Points</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customerCodes)): ?>
                        <tr><td colspan="4" style="text-align:center;color:#888;">None yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($customerCodes as $row): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($row['code']) ?></code></td>
                            <td><?= htmlspecialchars($row['product_name']) ?></td>
                            <td><span class="badge badge-green">+<?= $row['points_value'] ?></span></td>
                            <td style="font-size:12px;color:#888;">
                                <?= date('d M Y', strtotime($row['redeemed_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-card">
                <h2>🎁 Reward Redemptions (<?= count($customerRedemptions) ?>)</h2>
                <table>
                    <thead>
                        <tr><th>Reward</th><th>Points</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customerRedemptions)): ?>
                        <tr><td colspan="4" style="text-align:center;color:#888;">None yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($customerRedemptions as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['reward_name']) ?></td>
                            <td><span class="badge badge-red">-<?= $row['points_spent'] ?></span></td>
                            <td>
                                <?php $bc = match($row['status']) {
                                    'completed' => 'badge-green',
                                    'pending'   => 'badge-yellow',
                                    default     => 'badge-red'
                                }; ?>
                                <span class="badge <?= $bc ?>"><?= ucfirst($row['status']) ?></span>
                            </td>
                            <td style="font-size:12px;color:#888;">
                                <?= date('d M Y', strtotime($row['redeemed_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php else: ?>
        <!-- ── Customer List ── -->
        <div class="table-card">
            <div style="display:flex;justify-content:space-between;align-items:center;
                        margin-bottom:16px;flex-wrap:wrap;gap:10px;">
                <h2 style="margin:0;">All Customers (<?= count($customers) ?>)</h2>
                <form method="GET" style="display:flex;gap:8px;">
                    <input type="text" name="search" placeholder="Search name or email..."
                           value="<?= htmlspecialchars($search) ?>"
                           style="padding:8px 12px;border:1.5px solid #ddd;border-radius:8px;font-size:14px;">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    <?php if ($search): ?>
                        <a href="customers.php" class="btn btn-secondary btn-sm">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Points</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#888;padding:32px;">
                            No customers found.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($customers as $i => $c): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="customer-avatar-sm">
                                    <?= strtoupper(substr($c['name'], 0, 1)) ?>
                                </div>
                                <?= htmlspecialchars($c['name']) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                        <td><span class="badge badge-blue"><?= number_format($c['total_points']) ?> pts</span></td>
                        <td style="font-size:12px;color:#888;">
                            <?= date('d M Y', strtotime($c['created_at'])) ?>
                        </td>
                        <td>
                            <a href="?view=<?= $c['id'] ?>" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

    </main>
</div>

</body>
</html>