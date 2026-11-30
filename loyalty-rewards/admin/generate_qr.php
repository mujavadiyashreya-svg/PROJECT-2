<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$error     = '';
$success   = '';
$newCodes  = [];

// ── Code generator function ──────────────────────────────────
function generateCode(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no ambiguous O,0,I,1
    $raw   = '';
    for ($i = 0; $i < 12; $i++) {
        $raw .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return substr($raw, 0, 3) . '-' . substr($raw, 3, 3) . '-' . substr($raw, 6, 6);
}

// ── Handle generation form ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $productName  = trim($_POST['product_name'] ?? '');
    $pointsValue  = (int)($_POST['points_value'] ?? 0);
    $quantity     = min((int)($_POST['quantity'] ?? 0), 500); // cap at 500

    if (empty($productName) || $pointsValue <= 0 || $quantity <= 0) {
        $error = 'Please fill all fields with valid values.';
    } else {
        $stmt     = $pdo->prepare("
            INSERT IGNORE INTO box_codes (code, product_name, points_value)
            VALUES (?, ?, ?)
        ");
        $inserted = 0;
        $attempts = 0;

        while ($inserted < $quantity && $attempts < $quantity * 3) {
            $code = generateCode();
            $stmt->execute([$code, $productName, $pointsValue]);
            if ($stmt->rowCount() > 0) {
                $newCodes[] = $code;
                $inserted++;
            }
            $attempts++;
        }

        $success = "Successfully generated {$inserted} codes for
                    <strong>{$productName}</strong>
                    ({$pointsValue} points each).";
    }
}

// ── Fetch all codes with filters ─────────────────────────────
$filter = $_GET['filter'] ?? 'all';
$where  = match($filter) {
    'redeemed'   => 'WHERE is_redeemed = 1',
    'unredeemed' => 'WHERE is_redeemed = 0',
    default      => ''
};

$allCodes = $pdo->query("
    SELECT bc.*,
           c.name  AS customer_name,
           c.email AS customer_email
    FROM   box_codes bc
    LEFT   JOIN customers c ON bc.redeemed_by = c.id
    {$where}
    ORDER  BY bc.created_at DESC
    LIMIT  200
")->fetchAll();

$totalAll        = $pdo->query("SELECT COUNT(*) FROM box_codes")->fetchColumn();
$totalRedeemed   = $pdo->query("SELECT COUNT(*) FROM box_codes WHERE is_redeemed = 1")->fetchColumn();
$totalUnredeemed = $totalAll - $totalRedeemed;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Codes | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<?php include 'partials/navbar.php'; ?>

<div class="admin-wrapper">
    <?php include 'partials/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1>🔑 Code Management</h1>
        </div>

        <?php if ($error):   ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <!-- Generation Form -->
        <div class="table-card" style="margin-bottom:28px;">
            <h2>Generate New Batch of Codes</h2>
            <form method="POST" style="display:grid; grid-template-columns:1fr 1fr 1fr auto; gap:16px; align-items:end;">
                <div class="form-group" style="margin:0;">
                    <label>Product Name</label>
                    <input type="text" name="product_name"
                           placeholder="e.g. Product Box A"
                           value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Points Per Code</label>
                    <input type="number" name="points_value" min="1" max="10000"
                           placeholder="e.g. 50"
                           value="<?= htmlspecialchars($_POST['points_value'] ?? '') ?>" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Quantity (max 500)</label>
                    <input type="number" name="quantity" min="1" max="500"
                           placeholder="e.g. 100"
                           value="<?= htmlspecialchars($_POST['quantity'] ?? '') ?>" required>
                </div>
                <button type="submit" name="generate" class="btn btn-primary" style="height:42px;">
                    Generate Codes
                </button>
            </form>
        </div>

        <!-- Newly Generated Codes -->
        <?php if (!empty($newCodes)): ?>
        <div class="table-card" style="margin-bottom:28px;">
            <h2>✅ Newly Generated Codes — Print and Insert into Boxes</h2>
            <div class="code-grid">
                <?php foreach ($newCodes as $c): ?>
                    <div class="code-pill">
                        <code><?= $c ?></code>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?data=<?=
                            urlencode('http://localhost/loyalty-rewards/scan.php?code=' . $c)
                        ?>&size=80x80" alt="QR">
                    </div>
                <?php endforeach; ?>
            </div>
            <button onclick="window.print()" class="btn btn-secondary btn-sm" style="margin-top:16px;">
                🖨️ Print This Page
            </button>
        </div>
        <?php endif; ?>

        <!-- Filter Tabs + Codes Table -->
        <div class="table-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
                <h2 style="margin:0;">All Codes</h2>
                <div class="filter-tabs">
                    <a href="?filter=all"
                       class="filter-tab <?= $filter === 'all'        ? 'active' : '' ?>">
                        All (<?= $totalAll ?>)
                    </a>
                    <a href="?filter=unredeemed"
                       class="filter-tab <?= $filter === 'unredeemed' ? 'active' : '' ?>">
                        Available (<?= $totalUnredeemed ?>)
                    </a>
                    <a href="?filter=redeemed"
                       class="filter-tab <?= $filter === 'redeemed'   ? 'active' : '' ?>">
                        Used (<?= $totalRedeemed ?>)
                    </a>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Points</th>
                        <th>Status</th>
                        <th>Redeemed By</th>
                        <th>Redeemed At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allCodes)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#888;padding:32px;">
                            No codes found.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($allCodes as $row): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($row['code']) ?></code></td>
                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                        <td><?= $row['points_value'] ?> pts</td>
                        <td>
                            <?php if ($row['is_redeemed']): ?>
                                <span class="badge badge-red">Used</span>
                            <?php else: ?>
                                <span class="badge badge-green">Available</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $row['customer_name']
                                ? htmlspecialchars($row['customer_name'])
                                : '<span style="color:#ccc">—</span>' ?>
                        </td>
                        <td style="font-size:12px;color:#888;">
                            <?= $row['redeemed_at']
                                ? date('d M Y, h:i A', strtotime($row['redeemed_at']))
                                : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

</body>
</html>