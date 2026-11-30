<?php
session_start();
$loggedIn = isset($_SESSION['customer_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty Rewards | Earn Points, Win Rewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ── Hero ── */
        .hero {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            color: #fff;
            padding: 80px 20px;
            text-align: center;
        }
        .hero-badge {
            display: inline-block;
            background: rgba(79,70,229,0.3);
            border: 1px solid #818cf8;
            color: #818cf8;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 24px;
            letter-spacing: 1px;
        }
        .hero h1 {
            font-size: 52px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 20px;
        }
        .hero h1 span { color: #818cf8; }
        .hero p {
            font-size: 18px;
            color: #94a3b8;
            max-width: 540px;
            margin: 0 auto 36px;
            line-height: 1.6;
        }
        .hero-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid #818cf8;
            color: #818cf8;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-outline:hover {
            background: #818cf8;
            color: #fff;
            text-decoration: none;
        }
        .btn-hero {
            padding: 14px 32px;
            font-size: 16px;
        }

        /* ── How it works ── */
        .section { padding: 72px 20px; }
        .section-title {
            text-align: center;
            font-size: 32px;
            font-weight: 800;
            color: #1a1a2e;
            margin-bottom: 12px;
        }
        .section-sub {
            text-align: center;
            color: #666;
            font-size: 16px;
            margin-bottom: 48px;
        }
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            max-width: 900px;
            margin: 0 auto;
        }
        .step-card {
            background: #fff;
            border-radius: 16px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
            position: relative;
        }
        .step-number {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            background: #4f46e5;
            color: #fff;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            font-size: 13px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .step-icon  { font-size: 40px; margin-bottom: 14px; }
        .step-title { font-weight: 700; font-size: 16px; margin-bottom: 8px; color: #1a1a2e; }
        .step-desc  { font-size: 14px; color: #666; line-height: 1.6; }

        /* ── Rewards preview ── */
        .rewards-section { background: #f8fafc; }

        /* ── Stats section ── */
        .stats-section {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            padding: 60px 20px;
            text-align: center;
        }
        .stats-row {
            display: flex;
            justify-content: center;
            gap: 60px;
            flex-wrap: wrap;
            max-width: 700px;
            margin: 0 auto;
        }
        .stats-row .s-val   { font-size: 48px; font-weight: 800; }
        .stats-row .s-label { font-size: 14px; color: rgba(255,255,255,0.7); margin-top: 4px; }

        /* ── CTA ── */
        .cta-section {
            padding: 80px 20px;
            text-align: center;
            background: #fff;
        }
        .cta-section h2 { font-size: 32px; font-weight: 800; color: #1a1a2e; margin-bottom: 12px; }
        .cta-section p  { color: #666; font-size: 16px; margin-bottom: 32px; }

        /* ── Footer ── */
        footer {
            background: #1a1a2e;
            color: #94a3b8;
            text-align: center;
            padding: 24px;
            font-size: 13px;
        }
        footer a { color: #818cf8; }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-brand">🏭 Loyalty<span>Rewards</span></div>
    <ul class="navbar-nav">
        <?php if ($loggedIn): ?>
            <li><a href="dashboard.php">My Dashboard</a></li>
            <li><a href="scan.php">Submit Code</a></li>
            <li><a href="rewards.php">Rewards</a></li>
            <li><a href="logout.php">Logout</a></li>
        <?php else: ?>
            <li><a href="login.php">Login</a></li>
            <li><a href="register.php">Register</a></li>
            <li><a href="admin/login.php">Admin</a></li>
        <?php endif; ?>
    </ul>
</nav>

<!-- Hero -->
<section class="hero">
    <div class="hero-badge">🏭 FACTORY LOYALTY PROGRAM</div>
    <h1>Buy Products.<br>Earn <span>Points</span>.<br>Win Rewards.</h1>
    <p>
        Every box you purchase contains a unique code.
        Submit it to earn points and redeem them for
        exclusive rewards from the factory.
    </p>
    <div class="hero-buttons">
        <?php if ($loggedIn): ?>
            <a href="scan.php"     class="btn btn-primary  btn-hero">📦 Submit a Code</a>
            <a href="rewards.php"  class="btn-outline       btn-hero">🎁 Browse Rewards</a>
        <?php else: ?>
            <a href="register.php" class="btn btn-primary  btn-hero">Get Started Free</a>
            <a href="login.php"    class="btn-outline       btn-hero">I Have an Account</a>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works -->
<section class="section">
    <h2 class="section-title">How It Works</h2>
    <p class="section-sub">Three simple steps to start earning rewards</p>
    <div class="steps-grid">
        <div class="step-card">
            <div class="step-number">1</div>
            <div class="step-icon">📦</div>
            <div class="step-title">Buy a Product</div>
            <div class="step-desc">
                Purchase any of our factory products.
                Every box contains a unique loyalty code printed inside.
            </div>
        </div>
        <div class="step-card">
            <div class="step-number">2</div>
            <div class="step-icon">📱</div>
            <div class="step-title">Submit Your Code</div>
            <div class="step-desc">
                Scan the QR code on the box or type the
                code manually on this website to instantly earn points.
            </div>
        </div>
        <div class="step-card">
            <div class="step-number">3</div>
            <div class="step-icon">🎁</div>
            <div class="step-title">Redeem Rewards</div>
            <div class="step-desc">
                Use your accumulated points to claim
                free products, discounts, merchandise and more.
            </div>
        </div>
        <div class="step-card">
            <div class="step-number">4</div>
            <div class="step-icon">🔄</div>
            <div class="step-title">Keep Earning</div>
            <div class="step-desc">
                Every purchase adds more points.
                The more you buy, the bigger your rewards.
            </div>
        </div>
    </div>
</section>

<!-- Live Stats -->
<?php
$totalCustomers = $pdo ?? null;
try {
    require_once 'config/db.php';
    $statCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $statCodes     = $pdo->query("SELECT COUNT(*) FROM box_codes WHERE is_redeemed = 1")->fetchColumn();
    $statPoints    = $pdo->query("SELECT COALESCE(SUM(points_value),0) FROM box_codes WHERE is_redeemed = 1")->fetchColumn();
} catch (Exception $e) {
    $statCustomers = 0; $statCodes = 0; $statPoints = 0;
}
?>
<section class="stats-section">
    <div class="stats-row">
        <div>
            <div class="s-val"><?= number_format($statCustomers) ?></div>
            <div class="s-label">Members Joined</div>
        </div>
        <div>
            <div class="s-val"><?= number_format($statCodes) ?></div>
            <div class="s-label">Codes Redeemed</div>
        </div>
        <div>
            <div class="s-val"><?= number_format($statPoints) ?></div>
            <div class="s-label">Points Issued</div>
        </div>
    </div>
</section>

<!-- Sample Rewards -->
<section class="section rewards-section">
    <h2 class="section-title">Sample Rewards</h2>
    <p class="section-sub">Here's what you can earn with your points</p>
    <div class="rewards-grid" style="max-width:900px; margin:0 auto;">
        <?php
        try {
            $sampleRewards = $pdo->query("
                SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_cost ASC LIMIT 4
            ")->fetchAll();
            foreach ($sampleRewards as $reward):
        ?>
        <div class="reward-card">
            <div style="font-size:32px;">🎁</div>
            <h3><?= htmlspecialchars($reward['name']) ?></h3>
            <p><?= htmlspecialchars($reward['description']) ?></p>
            <div class="reward-points"><?= number_format($reward['points_cost']) ?> pts</div>
            <a href="<?= $loggedIn ? 'rewards.php' : 'register.php' ?>"
               class="btn btn-success btn-full">
                <?= $loggedIn ? 'Redeem Now' : 'Join to Redeem' ?>
            </a>
        </div>
        <?php endforeach; } catch(Exception $e) {} ?>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <h2>Ready to Start Earning?</h2>
    <p>Create your free account in seconds. No credit card required.</p>
    <?php if ($loggedIn): ?>
        <a href="scan.php" class="btn btn-primary btn-hero">Submit Your Next Code</a>
    <?php else: ?>
        <a href="register.php" class="btn btn-primary btn-hero">Create Free Account</a>
    <?php endif; ?>
</section>

<!-- Footer -->
<footer>
    <p>🏭 LoyaltyRewards &copy; <?= date('Y') ?> &nbsp;|&nbsp;
       <a href="admin/login.php">Admin Panel</a> &nbsp;|&nbsp;
       Built with PHP + MySQL
    </p>
</footer>

</body>
</html>