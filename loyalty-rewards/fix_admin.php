<?php
require_once 'config/db.php';

$newPassword = 'admin123';
$hash = password_hash($newPassword, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE username = 'admin'");
$stmt->execute([$hash]);

echo "✅ Done! Admin password reset to: <strong>admin123</strong>";
echo "<br><br>Hash used: " . $hash;
echo "<br><br><a href='admin/login.php'>Go to Admin Login</a>";
?>