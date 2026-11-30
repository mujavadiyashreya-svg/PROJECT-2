<?php
session_start();
require_once 'config/db.php';

// --- Auth guard ---
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];

// --- Fetch customer info + points ---
$meStmt = $pdo->prepare("
    SELECT id, name, email, total_points, created_at 
    FROM   customers 
    WHERE  id = ?
");
$meStmt->execute([$customerId]);
$me = $meStmt->fetch();

// --- Fetch code submission history ---
$codesStmt = $pdo->prepare("
    SELECT code, product_name, points_value, redeemed_at
    FROM   box_codes
    WHERE  redeemed_by = ?
    ORDER  BY redeemed_at DESC
");
$codesStmt->execute([$customerId]);
$codesHistory = $codesStmt->fetchAll();

// --- Fetch reward redemption history ---
$rewardsStmt = $pdo->prepare("
    SELECT r.name        AS reward_name,
           rd.points_spent,
           rd.status,
           rd.redeemed_at
    FROM   redemptions rd
    JOIN   rewards     r  ON rd.reward_id = r.id
    WHERE  rd.customer_id = ?
    ORDER  BY rd.redeemed_at DESC
");
$rewardsStmt->execute([$customerId]);
$rewardsHistory = $rewardsStmt->fetchAll();

// --- Total points earned from codes ---
$totalEarnedStmt = $pdo->prepare("
    SELECT COALESCE(SUM(points_value), 0)
    FROM   box_codes
    WHERE  redeemed_by = ?
");
$totalEarnedStmt->execute([$customerId]);
$totalEarned = $totalEarnedStmt->fetchColumn();

// --- Total points spent on rewards ---
$totalSpentStmt = $pdo->prepare("
    SELECT COALESCE(SUM(points_spent), 0)
    FROM   redemptions
    WHERE  customer_id = ? AND status != 'cancelled'
");
$totalSpentStmt->execute([$customerId]);
$totalSpent = $totalSpentStmt->fetchColumn();

// --- Count of codes submitted ---
$codesCountStmt = $pdo->prepare("
    SELECT COUNT(*) FROM box_codes WHERE redeemed_by = ?
");
$codesCountStmt->execute([$customerId]);
$codesCount = $codesCountStmt->fetchColumn();

// --- Count of rewards claimed ---
$rewardsCountStmt = $pdo->prepare("
    SELECT COUNT(*) FROM redemptions 
    WHERE  customer_id = ? AND status != 'cancelled'
");
$rewardsCountStmt->execute([$customerId]);
$rewardsCount = $rewardsCountStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Loyalty Rewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-brand">🏭 Loyalty<span>Rewards</span></div>
    <ul class="navbar-nav">
        <li><a href="dashboard.php" class="active">Dashboard</a></li>
        <li><a href="scan.php">Submit Code</a></li>
        <li><a href="rewards.php">Rewards</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>

<div class="page-wrapper">

    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <div>
            <h1>👋 Welcome back, <?= htmlspecialchars($me['name']) ?>!</h1>
            <p>Member since <?= date('F Y', strtotime($me['created_at'])) ?>
               &nbsp;·&nbsp; <?= htmlspecialchars($me['email']) ?></p>
        </div>
        <div class="banner-points">
            <div class="banner-points-value"><?= number_format($me['total_points']) ?></div>
            <div class="banner-points-label">Available Points</div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-value"><?= $codesCount ?></div>
            <div class="stat-label">Codes Submitted</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⭐</div>
            <div class="stat-value"><?= number_format($totalEarned) ?></div>
            <div class="stat-label">Total Points Earned</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🎁</div>
            <div class="stat-value"><?= $rewardsCount ?></div>
            <div class="stat-label">Rewards Claimed</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💸</div>
            <div class="stat-value"><?= number_format($totalSpent) ?></div>
            <div class="stat-label">Points Spent</div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="scan.php" class="action-card">
            <div class="action-icon">📷</div>
            <div class="action-label">Submit a Code</div>
            <div class="action-desc">Enter the code from inside your box</div>
        </a>
        <a href="rewards.php" class="action-card">
            <div class="action-icon">🎁</div>
            <div class="action-label">Browse Rewards</div>
            <div class="action-desc">Spend your points on great rewards</div>
        </a>
    </div>

    <!-- Code Submission History -->
    <div class="table-card">
        <h2>📦 Code Submission History</h2>
        <?php if (empty($codesHistory)): ?>
            <div class="empty-state">
                <div>📭</div>
                <p>No codes submitted yet.</p>
                <a href="scan.php" class="btn btn-primary btn-sm">Submit Your First Code</a>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Code</th>
                    <th>Product</th>
                    <th>Points Earned</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($codesHistory as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><code><?= htmlspecialchars($row['code']) ?></code></td>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><span class="badge badge-green">+<?= $row['points_value'] ?> pts</span></td>
                    <td><?= date('d M Y, h:i A', strtotime($row['redeemed_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Reward Redemption History -->
    <div class="table-card">
        <h2>🎁 Reward Redemption History</h2>
        <?php if (empty($rewardsHistory)): ?>
            <div class="empty-state">
                <div>🎀</div>
                <p>You haven't claimed any rewards yet.</p>
                <a href="rewards.php" class="btn btn-success btn-sm">Browse Rewards</a>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Reward</th>
                    <th>Points Spent</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rewardsHistory as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($row['reward_name']) ?></td>
                    <td><span class="badge badge-red">-<?= $row['points_spent'] ?> pts</span></td>
                    <td>
                        <?php
                        $badgeClass = match($row['status']) {
                            'completed'  => 'badge-green',
                            'pending'    => 'badge-yellow',
                            'cancelled'  => 'badge-red',
                            default      => 'badge-blue'
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?>">
                            <?= ucfirst($row['status']) ?>
                        </span>
                    </td>
                    <td><?= date('d M Y, h:i A', strtotime($row['redeemed_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>
</body>
</html>