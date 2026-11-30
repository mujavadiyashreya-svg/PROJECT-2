<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ── Overview stats ───────────────────────────────────────────
$totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalCodes     = $pdo->query("SELECT COUNT(*) FROM box_codes")->fetchColumn();
$redeemedCodes  = $pdo->query("SELECT COUNT(*) FROM box_codes WHERE is_redeemed = 1")->fetchColumn();
$totalPoints    = $pdo->query("SELECT COALESCE(SUM(points_value),0) FROM box_codes WHERE is_redeemed = 1")->fetchColumn();
$totalRewards   = $pdo->query("SELECT COUNT(*) FROM redemptions WHERE status != 'cancelled'")->fetchColumn();
$unredeemedCodes = $totalCodes - $redeemedCodes;
$redemptionRate  = $totalCodes > 0 ? round(($redeemedCodes / $totalCodes) * 100, 1) : 0;

// ── Recent code submissions (last 10) ────────────────────────
$recentCodes = $pdo->query("
    SELECT bc.code,
           bc.product_name,
           bc.points_value,
           bc.redeemed_at,
           c.name  AS customer_name,
           c.email AS customer_email
    FROM   box_codes bc
    JOIN   customers c ON bc.redeemed_by = c.id
    ORDER  BY bc.redeemed_at DESC
    LIMIT  10
")->fetchAll();

// ── Recent reward redemptions (last 10) ──────────────────────
$recentRedemptions = $pdo->query("
    SELECT rd.redeemed_at,
           rd.points_spent,
           rd.status,
           c.name  AS customer_name,
           r.name  AS reward_name
    FROM   redemptions rd
    JOIN   customers   c ON rd.customer_id = c.id
    JOIN   rewards     r ON rd.reward_id   = r.id
    ORDER  BY rd.redeemed_at DESC
    LIMIT  10
")->fetchAll();

// ── Points issued per day (last 7 days) ──────────────────────
$pointsChart = $pdo->query("
    SELECT DATE(redeemed_at) AS day,
           SUM(points_value) AS total
    FROM   box_codes
    WHERE  is_redeemed = 1
      AND  redeemed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP  BY DATE(redeemed_at)
    ORDER  BY day ASC
")->fetchAll();

// ── Top 5 customers ──────────────────────────────────────────
$topCustomers = $pdo->query("
    SELECT name, email, total_points
    FROM   customers
    ORDER  BY total_points DESC
    LIMIT  5
")->fetchAll();

// ── Fraud alerts: customers who hit rate limit today ─────────
$fraudAlerts = $pdo->query("
    SELECT c.name, c.email, COUNT(*) AS attempts
    FROM   code_submission_log csl
    JOIN   customers c ON csl.customer_id = c.id
    WHERE  csl.attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP  BY csl.customer_id
    HAVING attempts >= 5
    ORDER  BY attempts DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Loyalty Rewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<?php include 'partials/navbar.php'; ?>

<div class="admin-wrapper">
    <?php include 'partials/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1>📊 Dashboard Overview</h1>
            <span class="admin-date"><?= date('l, d F Y') ?></span>
        </div>

        <!-- Stat Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?= number_format($totalCustomers) ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-value"><?= number_format($totalCodes) ?></div>
                <div class="stat-label">Codes Generated</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?= number_format($redeemedCodes) ?></div>
                <div class="stat-label">Codes Redeemed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-value"><?= $redemptionRate ?>%</div>
                <div class="stat-label">Redemption Rate</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-value"><?= number_format($totalPoints) ?></div>
                <div class="stat-label">Total Points Issued</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎁</div>
                <div class="stat-value"><?= number_format($totalRewards) ?></div>
                <div class="stat-label">Rewards Claimed</div>
            </div>
        </div>

        <!-- Fraud Alerts -->
        <?php if (!empty($fraudAlerts)): ?>
        <div class="fraud-banner">
            <div class="fraud-title">⚠️ Fraud Alerts — Customers who hit daily limit</div>
            <div class="fraud-list">
                <?php foreach ($fraudAlerts as $alert): ?>
                <span class="fraud-item">
                    <?= htmlspecialchars($alert['name']) ?>
                    (<?= htmlspecialchars($alert['email']) ?>)
                    — <?= $alert['attempts'] ?> attempts
                </span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Points Chart (last 7 days) -->
        <div class="table-card">
            <h2>📈 Points Issued — Last 7 Days</h2>
            <?php if (empty($pointsChart)): ?>
                <p style="color:#888; font-size:14px;">No data yet.</p>
            <?php else: ?>
            <div class="chart-wrapper">
                <?php
                $maxVal = max(array_column($pointsChart, 'total')) ?: 1;
                foreach ($pointsChart as $bar):
                    $height = round(($bar['total'] / $maxVal) * 150);
                ?>
                <div class="chart-bar-group">
                    <div class="chart-val"><?= $bar['total'] ?></div>
                    <div class="chart-bar" style="height:<?= $height ?>px;"></div>
                    <div class="chart-label"><?= date('d M', strtotime($bar['day'])) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="admin-two-col">

            <!-- Top Customers -->
            <div class="table-card">
                <h2>🏆 Top Customers</h2>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topCustomers)): ?>
                        <tr><td colspan="3" style="text-align:center;color:#888;">No customers yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($topCustomers as $i => $c): ?>
                        <tr>
                            <td><?= ['🥇','🥈','🥉','4','5'][$i] ?></td>
                            <td>
                                <?= htmlspecialchars($c['name']) ?><br>
                                <small style="color:#888"><?= htmlspecialchars($c['email']) ?></small>
                            </td>
                            <td><span class="badge badge-blue"><?= number_format($c['total_points']) ?> pts</span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Recent Code Submissions -->
            <div class="table-card">
                <h2>🕐 Recent Code Submissions</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Code</th>
                            <th>Points</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentCodes)): ?>
                        <tr><td colspan="4" style="text-align:center;color:#888;">No submissions yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($recentCodes as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['customer_name']) ?></td>
                            <td><code><?= htmlspecialchars($row['code']) ?></code></td>
                            <td><span class="badge badge-green">+<?= $row['points_value'] ?></span></td>
                            <td style="font-size:12px;color:#888">
                                <?= date('d M, h:i A', strtotime($row['redeemed_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div><!-- .admin-two-col -->

    </main>
</div>

</body>
</html>