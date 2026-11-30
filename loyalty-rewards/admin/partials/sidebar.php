<aside class="admin-sidebar">
    <ul class="sidebar-nav">
        <li>
            <a href="dashboard.php"
               class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                📊 Dashboard
            </a>
        </li>
        <li>
            <a href="generate_qr.php"
               class="<?= basename($_SERVER['PHP_SELF']) === 'generate_qr.php' ? 'active' : '' ?>">
                🔑 Code Management
            </a>
        </li>
        <li>
            <a href="customers.php"
               class="<?= basename($_SERVER['PHP_SELF']) === 'customers.php' ? 'active' : '' ?>">
                👥 Customers
            </a>
        </li>
        <li>
            <a href="rewards.php"
               class="<?= basename($_SERVER['PHP_SELF']) === 'rewards.php' ? 'active' : '' ?>">
                🎁 Rewards
            </a>
        </li>
    </ul>
</aside>