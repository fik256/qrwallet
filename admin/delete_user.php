<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$user_id = $_GET['id'] ?? 0;

// Prevent deleting yourself
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['admin_message'] = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> You cannot delete your own account.</div>';
    header('Location: manage_users.php');
    exit;
}

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
if (!$user) {
    $_SESSION['admin_message'] = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> User not found.</div>';
    header('Location: manage_users.php');
    exit;
}

// Handle confirmation
if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    $conn->begin_transaction();
    try {
        // Delete related records
        $conn->query("DELETE FROM wallets WHERE user_id = $user_id");
        $conn->query("DELETE FROM qr_codes WHERE student_id = $user_id");
        $conn->query("DELETE FROM agents WHERE user_id = $user_id");
        $conn->query("DELETE FROM parent_student WHERE parent_id = $user_id OR student_id = $user_id");
        $conn->query("DELETE FROM float_requests WHERE requester_id = $user_id");
        // Delete user
        $conn->query("DELETE FROM users WHERE id = $user_id");
        $conn->commit();
        
        // Remove QR code image files
        $patterns = ['student_', 'agent_', 'school_admin_', 'user_'];
        foreach ($patterns as $prefix) {
            $file = __DIR__ . '/../qrcodes/' . $prefix . $user_id . '.png';
            if (file_exists($file)) unlink($file);
        }
        
        $_SESSION['admin_message'] = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> User "' . htmlspecialchars($user['name']) . '" deleted successfully.</div>';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['admin_message'] = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error deleting user.</div>';
    }
    header('Location: manage_users.php');
    exit;
}

// Show confirmation page
$page_title = 'Delete User - QR WALLET';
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
            <i class="icon-trash-2"></i>
            Delete User
        </h1>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header bg-danger text-white">
                        <i class="icon-alert-triangle"></i> Confirm Deletion
                    </div>
                    <div class="card-body">
                        <div class="alert qr-alert qr-alert-danger mb-4">
                            <i class="icon-alert-triangle"></i> <strong>Warning:</strong> This action cannot be undone! All associated data (wallet, QR codes, transactions references) will be permanently deleted.
                        </div>
                        
                        <div class="mb-4">
                            <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                            <p><strong>Role:</strong> <?= ucfirst(str_replace('_', ' ', $user['role'])) ?></p>
                            <p><strong>QRW Code:</strong> <?= htmlspecialchars($user['user_code'] ?? 'N/A') ?></p>
                            <p class="mb-0"><strong>Status:</strong> <?= ucfirst($user['status']) ?></p>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="?id=<?= $user_id ?>&confirm=yes" class="btn btn-danger btn-lg">
                                <i class="icon-trash-2"></i> Yes, Delete This User
                            </a>
                            <a href="manage_users.php" class="btn qr-btn-secondary">
                                <i class="icon-arrow-left"></i> Cancel, Go Back
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
