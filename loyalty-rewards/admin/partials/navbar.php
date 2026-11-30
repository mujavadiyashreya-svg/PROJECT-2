<nav class="navbar">
    <div class="navbar-brand">🏭 Loyalty<span>Rewards</span> <span class="admin-badge">ADMIN</span></div>
    <div style="display:flex;align-items:center;gap:16px;">
        <span style="color:#94a3b8;font-size:14px;">
            👤 <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
        </span>
        <a href="../logout.php" style="color:#f87171;font-size:14px;">← Customer Site</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>