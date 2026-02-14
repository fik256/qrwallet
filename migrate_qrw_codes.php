<?php
/**
 * Migration Script: Generate QRW codes for all existing users
 * Run this once after adding the user_code column to the users table.
 * Visit: http://localhost/qrwallet/migrate_qrw_codes.php
 */
require_once 'config.php';
require_once 'includes/functions.php';

echo "<h2>QR WALLET - QRW Code Migration</h2>";

// Step 1: Check if user_code column exists, if not add it
$col_check = $conn->query("SHOW COLUMNS FROM users LIKE 'user_code'");
if ($col_check->num_rows == 0) {
    $conn->query("ALTER TABLE `users` ADD COLUMN `user_code` VARCHAR(10) NULL AFTER `id`");
    echo "<p>✅ Added user_code column to users table.</p>";
    
    // Add unique index
    $conn->query("ALTER TABLE `users` ADD UNIQUE INDEX `idx_user_code` (`user_code`)");
    echo "<p>✅ Added unique index on user_code.</p>";
} else {
    echo "<p>ℹ️ user_code column already exists.</p>";
}

// Step 2: Generate QRW codes for all users that don't have one
$users = $conn->query("SELECT id FROM users WHERE user_code IS NULL OR user_code = ''");
$count = 0;

while ($user = $users->fetch_assoc()) {
    $code = generateUserCode($conn);
    $stmt = $conn->prepare("UPDATE users SET user_code = ? WHERE id = ?");
    $stmt->bind_param("si", $code, $user['id']);
    $stmt->execute();
    $count++;
}

echo "<p>✅ Generated QRW codes for $count users.</p>";
echo "<p><strong>Migration complete!</strong> You can now delete this file.</p>";
echo "<p><a href='login.php'>Go to Login</a></p>";
?>
