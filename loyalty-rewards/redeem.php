<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];
$rewardId   = (int)($_GET['reward_id'] ?? 0);
$error      = '';
$success    = '';

if ($rewardId <= 0) {
    header('Location: rewards.php');
    exit;
}

// --- Fetch reward ---
$rewardStmt = $pdo->prepare("
    SELECT * FROM rewards 
    WHERE  id = ? AND is_active = 1
");
$rewardStmt->execute([$rewardId]);
$reward = $rewardStmt->fetch();

if (!$reward) {
    header('Location: rewards.php');
    exit;
}

// --- Fetch customer ---
$meStmt = $pdo->prepare("SELECT name, total_points FROM customers WHERE id = ?");
$meStmt->execute([$customerId]);
$me = $meStmt->fetch();

// --- Handle confirmed redemption ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {

    // Re-fetch fresh data inside transaction to prevent race conditions
    $pdo->beginTransaction();

    try {
        // Lock the customer row
        $freshMe = $pdo->prepare("
            SELECT total_points FROM customers WHERE id = ? FOR UPDATE
        ");
        $freshMe->execute([$customerId]);
        $freshPoints = $freshMe->fetchColumn();

        // Lock the reward row
        $freshReward = $pdo->prepare("
            SELECT stock, points_cost, is_active FROM rewards WHERE id = ? FOR UPDATE
        ");
        $freshReward->execute([$rewardId]);
        $freshRewardData = $freshReward->fetch();

        // --- Validate inside transaction ---
        if (!$freshRewardData['is_active']) {
            throw new Exception('This reward is no longer available.');
        }

        if ($freshRewardData['stock'] <= 0 && $freshRewardData['stock'] != 999) {
            throw new Exception('Sorry, this reward is out of stock.');
        }

        if ($freshPoints < $freshRewardData['points_cost']) {
            throw new Exception('You do not have enough points for this reward.');
        }

        // --- Deduct points ---
        $deductStmt = $pdo->prepare("
            UPDATE customers 
            SET    total_points = total_points - ? 
            WHERE  id = ?
        ");
        $deductStmt->execute([$freshRewardData['points_cost'], $customerId]);

        // --- Reduce stock (only if not unlimited) ---
        if ($freshRewardData['stock'] < 999) {
            $stockStmt = $pdo->prepare("
                UPDATE rewards SET stock = stock - 1 WHERE id = ?
            ");
            $stockStmt->execute([$rewardId]);
        }

        // --- Create redemption record ---
        $redemptionStmt = $pdo->prepare("
            INSERT INTO redemptions (customer_id, reward_id, points_spent, status)
            VALUES (?, ?, ?, 'completed')
        ");
        $redemptionStmt->execute([$customerId, $rewardId, $freshRewardData['points_cost']]);

        $pdo->commit();

        // Refresh customer data for display
        $meStmt->execute([$customerId]);
        $me      = $meStmt->fetch();
        $success = "🎉 Reward claimed successfully! Check your dashboard for details.";

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$canAfford = $me['total_points'] >= $reward['points_cost'];
$inStock   = $reward['stock'] > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redeem Reward | Loyalty Rewards</title>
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
    <div style="max-width:520px; margin:0 auto;">

        <a href="rewards.php" class="back-link">← Back to Rewards</a>
        <h1 class="page-title">Confirm Redemption</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <div style="text-align:center; margin-top:16px;">
                <a href="dashboard.php" class="btn btn-primary">View My Dashboard</a>
                &nbsp;
                <a href="rewards.php" class="btn btn-secondary">Browse More Rewards</a>
            </div>

        <?php else: ?>

        <!-- Reward Summary Card -->
        <div class="confirm-card">
            <div class="confirm-reward-name">🎁 <?= htmlspecialchars($reward['name']) ?></div>
            <p class="confirm-desc"><?= htmlspecialchars($reward['description']) ?></p>

            <div class="confirm-breakdown">
                <div class="breakdown-row">
                    <span>Your current points</span>
                    <span class="breakdown-val">
                        <?= number_format($me['total_points']) ?> pts
                    </span>
                </div>
                <div class="breakdown-row">
                    <span>Cost of this reward</span>
                    <span class="breakdown-val" style="color:#ef4444;">
                        − <?= number_format($reward['points_cost']) ?> pts
                    </span>
                </div>
                <div class="breakdown-row breakdown-total">
                    <span>Points after redemption</span>
                    <span class="breakdown-val" style="color:#10b981;">
                        <?= number_format($me['total_points'] - $reward['points_cost']) ?> pts
                    </span>
                </div>
            </div>

            <?php if (!$inStock): ?>
                <div class="alert alert-error">This reward is out of stock.</div>
            <?php elseif (!$canAfford): ?>
                <div class="alert alert-warning">
                    You need <?= number_format($reward['points_cost'] - $me['total_points']) ?> more points
                    to claim this reward.
                    <br><a href="scan.php">Submit more codes →</a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="confirm" value="1">
                    <button type="submit" class="btn btn-success btn-full"
                            style="margin-bottom:12px;">
                        ✅ Confirm & Claim Reward
                    </button>
                    <a href="rewards.php" class="btn btn-secondary btn-full">Cancel</a>
                </form>
            <?php endif; ?>
        </div>

        <?php endif; ?>
    </div>
</div>

</body>
</html>