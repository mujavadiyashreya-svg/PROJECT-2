<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];

// --- Get customer points ---
$meStmt = $pdo->prepare("SELECT name, total_points FROM customers WHERE id = ?");
$meStmt->execute([$customerId]);
$me = $meStmt->fetch();

// --- Get all active rewards ---
$rewardsStmt = $pdo->query("
    SELECT * FROM rewards 
    WHERE  is_active = 1 
    ORDER  BY points_cost ASC
");
$rewards = $rewardsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards | Loyalty Rewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand">🏭 Loyalty<span>Rewards</span></div>
    <ul class="navbar-nav">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="scan.php">Submit Code</a></li>
        <li><a href="rewards.php" class="active">Rewards</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>

<div class="page-wrapper">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <h1 class="page-title" style="margin-bottom:0;">🎁 Rewards Catalogue</h1>
        <div class="points-pill">⭐ <?= number_format($me['total_points']) ?> points available</div>
    </div>

    <?php if (empty($rewards)): ?>
        <div class="table-card" style="text-align:center; padding:60px; color:#888;">
            <div style="font-size:48px; margin-bottom:16px;">🎀</div>
            <p>No rewards available right now. Check back soon!</p>
        </div>
    <?php else: ?>
    <div class="rewards-grid">
        <?php foreach ($rewards as $reward): ?>
        <?php
            $canAfford  = $me['total_points'] >= $reward['points_cost'];
            $inStock    = $reward['stock'] > 0;
            $available  = $canAfford && $inStock;
        ?>
        <div class="reward-card <?= !$available ? 'reward-card-disabled' : '' ?>">
            <div style="font-size:36px;">
                <?php
                // Icon based on reward name keywords
                $name = strtolower($reward['name']);
                if     (str_contains($name, 'box'))      echo '📦';
                elseif (str_contains($name, 'discount')) echo '🏷️';
                elseif (str_contains($name, 'shirt'))    echo '👕';
                elseif (str_contains($name, 'support'))  echo '🎧';
                elseif (str_contains($name, 'double'))   echo '⚡';
                else                                     echo '🎁';
                ?>
            </div>
            <h3><?= htmlspecialchars($reward['name']) ?></h3>
            <p><?= htmlspecialchars($reward['description']) ?></p>

            <div class="reward-points"><?= number_format($reward['points_cost']) ?> pts</div>

            <div class="reward-stock">
                <?php if ($reward['stock'] >= 999): ?>
                    ♾️ Unlimited stock
                <?php else: ?>
                    📦 <?= $reward['stock'] ?> left in stock
                <?php endif; ?>
            </div>

            <?php if (!$inStock): ?>
                <button class="btn btn-secondary btn-full" disabled>Out of Stock</button>
            <?php elseif (!$canAfford): ?>
                <button class="btn btn-secondary btn-full" disabled>
                    Need <?= number_format($reward['points_cost'] - $me['total_points']) ?> more pts
                </button>
            <?php else: ?>
                <a href="redeem.php?reward_id=<?= $reward['id'] ?>"
                   class="btn btn-success btn-full">
                    Redeem Now
                </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

</body>
</html>