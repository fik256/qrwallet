<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$user_id = $_GET['id'] ?? 0;
$message = '';

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
if (!$user) {
    die('User not found');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = $_POST['password'] ? hashPassword($_POST['password']) : $user['password'];
    $new_pin = $_POST['pin'] ? password_hash($_POST['pin'], PASSWORD_DEFAULT) : $user['pin'];

    $stmt = $conn->prepare("UPDATE users SET password = ?, pin = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_password, $new_pin, $user_id);
    if ($stmt->execute()) {
        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Credentials updated successfully.</div>';
        $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
    } else {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error updating credentials.</div>';
    }
}

$page_title = 'Reset Credentials - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'manage_users.php', 'label' => 'Users', 'icon' => 'icon-users'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-key"></i>
            Reset Credentials
        </h1>
        
        <?= $message ?>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-user-round"></i> <?= htmlspecialchars($user['name']) ?>
                        <span class="badge qr-badge qr-badge-info ms-2"><?= ucfirst(str_replace('_', ' ', $user['role'])) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="alert qr-alert qr-alert-warning mb-4">
                            <i class="icon-alert-triangle"></i> <strong>Caution:</strong> Leave fields blank to keep current values.
                        </div>
                        
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-lock"></i> New Password
                                </label>
                                <input type="password" name="password" class="form-control qr-input" placeholder="Leave blank to keep current">
                            </div>
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-key"></i> New PIN (4 digits)
                                </label>
                                <input type="password" name="pin" class="form-control qr-input" maxlength="4" placeholder="Leave blank to keep current">
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-primary">
                                    <i class="icon-save"></i> Update Credentials
                                </button>
                                <a href="manage_users.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Users
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
