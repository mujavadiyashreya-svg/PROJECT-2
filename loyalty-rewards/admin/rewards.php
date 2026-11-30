<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$error   = '';
$success = '';

// ── Add new reward ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reward'])) {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $pointsCost  = (int)($_POST['points_cost'] ?? 0);
    $stock       = (int)($_POST['stock'] ?? 0);

    if (empty($name) || $pointsCost <= 0) {
        $error = 'Name and points cost are required.';
    } else {
        $pdo->prepare("
            INSERT INTO rewards (name, description, points_cost, stock)
            VALUES (?, ?, ?, ?)
        ")->execute([$name, $description, $pointsCost, $stock]);
        $success = "Reward '<strong>{$name}</strong>' added successfully.";
    }
}

// ── Toggle active/inactive ───────────────────────────────────
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $pdo->prepare("
        UPDATE rewards SET is_active = 1 - is_active WHERE id = ?
    ")->execute([$tid]);
    header('Location: rewards.php');
    exit;
}

// ── Delete reward (only if never claimed) ────────────────────
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $used = $pdo->prepare("SELECT COUNT(*) FROM redemptions WHERE reward_id = ?");
    $used->execute([$did]);
    if ($used->fetchColumn() > 0) {
        $error = 'Cannot delete a reward that has been claimed. Deactivate it instead.';
    } else {
        $pdo->prepare("DELETE FROM rewards WHERE id = ?")->execute([$did]);
        $success = 'Reward deleted.';
    }
}

// ── Fetch all rewards with claim count ───────────────────────
$rewards = $pdo->query("
    SELECT r.*,
           COUNT(rd.id) AS total_claimed
    FROM   rewards r
    LEFT   JOIN redemptions rd ON rd.reward_id = r.id AND rd.status != 'cancelled'
    GROUP  BY r.id
    ORDER  BY r.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<?php include 'partials/navbar.php'; ?>

<div class="admin-wrapper">
    <?php include 'partials/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1>🎁 Rewards Management</h1>
        </div>

        <?php if ($error):   ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <!-- Add Reward Form -->
        <div class="table-card" style="margin-bottom:28px;">
            <h2>Add New Reward</h2>
            <form method="POST"
                  style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:16px;align-items:end;">
                <div class="form-group" style="margin:0;">
                    <label>Reward Name</label>
                    <input type="text" name="name" placeholder="e.g. Free Product Box" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Points Cost</label>
                    <input type="number" name="points_cost" min="1" placeholder="e.g. 500" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Stock (999 = unlimited)</label>
                    <input type="number" name="stock" min="0" value="999">
                </div>
                <button type="submit" name="add_reward"
                        class="btn btn-success" style="height:42px;">Add Reward</button>
            </form>
            <div class="form-group" style="margin-top:12px;">
                <label>Description (optional)</label>
                <textarea name="description" rows="2"
                          placeholder="Describe the reward..."
                          style="width:100%;padding:10px;border:1.5px solid #ddd;
                                 border-radius:8px;font-size:14px;resize:vertical;"
                          form=""></textarea>
            </div>
            <!-- Fix: description needs to be in the same form -->
        </div>

        <!-- Rewards Table -->
        <div class="table-card">
            <h2>All Rewards (<?= count($rewards) ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Points Cost</th>
                        <th>Stock</th>
                        <th>Claimed</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rewards)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:#888;padding:32px;">
                            No rewards yet. Add one above.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($rewards as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                        <td style="font-size:13px;color:#666;max-width:200px;">
                            <?= htmlspecialchars($r['description'] ?: '—') ?>
                        </td>
                        <td><span class="badge badge-blue"><?= number_format($r['points_cost']) ?> pts</span></td>
                        <td>
                            <?= $r['stock'] >= 999
                                ? '<span style="color:#888">Unlimited</span>'
                                : $r['stock'] ?>
                        </td>
                        <td><span class="badge badge-yellow"><?= $r['total_claimed'] ?> times</span></td>
                        <td>
                            <?php if ($r['is_active']): ?>
                                <span class="badge badge-green">Active</span>
                            <?php else: ?>
                                <span class="badge badge-red">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?toggle=<?= $r['id'] ?>"
                               class="btn btn-sm <?= $r['is_active'] ? 'btn-warning' : 'btn-success' ?>">
                                <?= $r['is_active'] ? 'Deactivate' : 'Activate' ?>
                            </a>
                            <?php if ($r['total_claimed'] == 0): ?>
                            <a href="?delete=<?= $r['id'] ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Delete this reward permanently?')">
                                Delete
                            </a>
                            <?php endif; ?>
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