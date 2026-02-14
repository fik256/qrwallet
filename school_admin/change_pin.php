<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$admin_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_pin = $_POST['current_pin'];
    $new_pin = $_POST['new_pin'];
    $confirm_pin = $_POST['confirm_pin'];

    if (!verifyPin($admin_id, $current_pin)) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Current PIN is incorrect.</div>';
    } elseif ($new_pin != $confirm_pin) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> New PINs do not match.</div>';
    } elseif (strlen($new_pin) != 4 || !ctype_digit($new_pin)) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> PIN must be 4 digits.</div>';
    } else {
        $new_pin_hash = password_hash($new_pin, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET pin = ? WHERE id = ?");
        $stmt->bind_param("si", $new_pin_hash, $admin_id);
        if ($stmt->execute()) {
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> PIN changed successfully.</div>';
        } else {
            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error changing PIN.</div>';
        }
    }
}

$page_title = 'Change PIN - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'manage_students.php', 'label' => 'Students', 'icon' => 'icon-users'],
    ['url' => 'manage_agents.php', 'label' => 'Agents', 'icon' => 'icon-user-check'],
    ['url' => 'float_requests.php', 'label' => 'Float', 'icon' => 'icon-coins'],
    ['url' => 'reports.php', 'label' => 'Reports', 'icon' => 'icon-bar-chart'],
    ['url' => 'change_pin.php', 'label' => 'Change PIN', 'icon' => 'icon-key'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-key"></i>
            Change Your PIN
        </h1>
        
        <?= $message ?>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-shield"></i> Security Settings
                    </div>
                    <div class="card-body">
                        <div class="alert qr-alert qr-alert-info mb-4">
                            <i class="icon-info"></i> <strong>Important:</strong> Your PIN is used for float transfers and administrative actions. Keep it secure and don't share it with anyone.
                        </div>
                        
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-lock"></i> Current PIN
                                </label>
                                <input type="password" name="current_pin" class="form-control qr-input" maxlength="4" placeholder="Enter current 4-digit PIN" required autofocus>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-key"></i> New PIN
                                </label>
                                <input type="password" name="new_pin" class="form-control qr-input" maxlength="4" placeholder="Enter new 4-digit PIN" required>
                                <small class="text-muted">Must be exactly 4 digits</small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-check-circle"></i> Confirm New PIN
                                </label>
                                <input type="password" name="confirm_pin" class="form-control qr-input" maxlength="4" placeholder="Re-enter new PIN" required>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-primary">
                                    <i class="icon-save"></i> Change PIN
                                </button>
                                <a href="dashboard.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Dashboard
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
