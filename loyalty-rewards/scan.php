<?php
session_start();
require_once 'config/db.php';

// --- Auth guard: must be logged in ---
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

$customerId = $_SESSION['customer_id'];
$error      = '';
$success    = '';
$pointsEarned = 0;

// --- Pre-fill code if coming from QR scan ---
$prefillCode = strtoupper(trim($_GET['code'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));

    // ==========================================
    // VALIDATION 1: Code format check
    // ==========================================
    if (empty($code)) {
        $error = 'Please enter a code.';

    } elseif (!preg_match('/^[A-Z0-9]{3}-[A-Z0-9]{3}-[A-Z0-9]{6}$/', $code)) {
        $error = 'Invalid code format. Code should look like: ABC-DEF-123456';

    } else {

        // ==========================================
        // VALIDATION 2: Rate limit check
        // Max 5 code submissions per customer per 24 hours
        // ==========================================
        $rateStmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM code_submission_log 
            WHERE customer_id = ? 
              AND attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $rateStmt->execute([$customerId]);
        $submissionsToday = $rateStmt->fetchColumn();

        if ($submissionsToday >= 5) {
            $error = 'Daily limit reached. You can submit up to 5 codes per 24 hours. Please try again tomorrow.';

        } else {

            // ==========================================
            // LOG this attempt BEFORE processing
            // (counts even failed attempts to prevent brute force)
            // ==========================================
            $logStmt = $pdo->prepare("
                INSERT INTO code_submission_log (customer_id) VALUES (?)
            ");
            $logStmt->execute([$customerId]);

            // ==========================================
            // VALIDATION 3: Atomic update
            // UPDATE only if code exists AND is not redeemed
            // This is concurrency-safe — no race condition possible
            // ==========================================
            $updateStmt = $pdo->prepare("
                UPDATE box_codes
                SET    is_redeemed = 1,
                       redeemed_by = ?,
                       redeemed_at = NOW()
                WHERE  code        = ?
                  AND  is_redeemed = 0
            ");
            $updateStmt->execute([$customerId, $code]);

            if ($updateStmt->rowCount() === 0) {
                // Update affected 0 rows — figure out why
                $checkStmt = $pdo->prepare("
                    SELECT is_redeemed, redeemed_by 
                    FROM   box_codes 
                    WHERE  code = ?
                ");
                $checkStmt->execute([$code]);
                $existing = $checkStmt->fetch();

                if (!$existing) {
                    $error = 'Code not found. Please check and try again.';
                } elseif ($existing['is_redeemed'] == 1) {
                    if ($existing['redeemed_by'] == $customerId) {
                        $error = 'You have already submitted this code.';
                    } else {
                        $error = 'This code has already been used.';
                    }
                }

            } else {
                // ==========================================
                // SUCCESS: Fetch points value and add to customer
                // ==========================================
                $codeStmt = $pdo->prepare("
                    SELECT points_value, product_name 
                    FROM   box_codes 
                    WHERE  code = ?
                ");
                $codeStmt->execute([$code]);
                $codeData = $codeStmt->fetch();

                $pointsEarned = $codeData['points_value'];
                $productName  = $codeData['product_name'];

                // Add points to customer total
                $pointsStmt = $pdo->prepare("
                    UPDATE customers 
                    SET    total_points = total_points + ? 
                    WHERE  id = ?
                ");
                $pointsStmt->execute([$pointsEarned, $customerId]);

                $success = "Code accepted! You earned <strong>{$pointsEarned} points</strong> for <strong>{$productName}</strong>.";
            }
        }
    }
}

// --- Fetch current points to display ---
$meStmt = $pdo->prepare("SELECT total_points, name FROM customers WHERE id = ?");
$meStmt->execute([$customerId]);
$me = $meStmt->fetch();

// --- Fetch this customer's submission history ---
$historyStmt = $pdo->prepare("
    SELECT bc.code,
           bc.product_name,
           bc.points_value,
           bc.redeemed_at
    FROM   box_codes bc
    WHERE  bc.redeemed_by = ?
    ORDER  BY bc.redeemed_at DESC
    LIMIT  10
");
$historyStmt->execute([$customerId]);
$history = $historyStmt->fetchAll();

// --- How many submissions left today ---
$usedToday = $pdo->prepare("
    SELECT COUNT(*) 
    FROM   code_submission_log 
    WHERE  customer_id = ? 
      AND  attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
");
$usedToday->execute([$customerId]);
$usedCount     = $usedToday->fetchColumn();
$remainingToday = max(0, 5 - $usedCount);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Code | Loyalty Rewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-brand">🏭 Loyalty<span>Rewards</span></div>
    <ul class="navbar-nav">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="scan.php" class="active">Submit Code</a></li>
        <li><a href="rewards.php">Rewards</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>

<div class="page-wrapper">
    <h1 class="page-title">Submit Box Code</h1>

    <!-- Points Banner -->
    <div class="points-banner">
        <span>👋 Hi, <?= htmlspecialchars($me['name']) ?></span>
        <span>⭐ Your Points: <strong><?= number_format($me['total_points']) ?></strong></span>
        <span>📬 Submissions left today: <strong><?= $remainingToday ?> / 5</strong></span>
    </div>

    <!-- Alerts -->
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            ✅ <?= $success ?>
            — your new total is <strong><?= number_format($me['total_points'] + $pointsEarned) ?> points</strong>.
        </div>
    <?php endif; ?>

    <!-- Code Submission Form -->
    <div class="code-box">
        <div style="font-size:48px; margin-bottom:12px;">📦</div>
        <h2>Enter Your Box Code</h2>
        <p>Find the unique code printed inside your product box and enter it below to earn points.</p>

        <form method="POST" action="scan.php">
            <div class="form-group">
                <input
                    type="text"
                    name="code"
                    id="codeInput"
                    maxlength="14"
                    placeholder="ABC-DEF-123456"
                    value="<?= htmlspecialchars($prefillCode ?: ($_POST['code'] ?? '')) ?>"
                    autocomplete="off"
                    spellcheck="false"
                    required
                >
            </div>
            <?php if ($remainingToday <= 0): ?>
                <button class="btn btn-secondary btn-full" disabled>
                    Daily Limit Reached — Try Tomorrow
                </button>
            <?php else: ?>
                <button type="submit" class="btn btn-primary btn-full">
                    Submit Code &amp; Earn Points
                </button>
            <?php endif; ?>
        </form>

        <p style="margin-top:16px; font-size:12px; color:#999;">
            Format: XXX-XXX-XXXXXX &nbsp;|&nbsp; Case insensitive
        </p>
    </div>

    <!-- Submission History -->
    <?php if (!empty($history)): ?>
    <div class="table-card">
        <h2>📋 Your Code History</h2>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Product</th>
                    <th>Points Earned</th>
                    <th>Date Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $row): ?>
                <tr>
                    <td><code><?= htmlspecialchars($row['code']) ?></code></td>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><span class="badge badge-green">+<?= $row['points_value'] ?> pts</span></td>
                    <td><?= date('d M Y, h:i A', strtotime($row['redeemed_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="table-card" style="text-align:center; padding:40px; color:#888;">
        <div style="font-size:40px; margin-bottom:12px;">📭</div>
        <p>No codes submitted yet. Enter your first box code above!</p>
    </div>
    <?php endif; ?>
</div>

<script>
// Auto-format code input as user types: ABC-DEF-123456
document.getElementById('codeInput').addEventListener('input', function () {
    let val = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    if (val.length > 3)  val = val.slice(0, 3)  + '-' + val.slice(3);
    if (val.length > 7)  val = val.slice(0, 7)  + '-' + val.slice(7);
    if (val.length > 14) val = val.slice(0, 14);
    this.value = val;
});
</script>

</body>
</html>