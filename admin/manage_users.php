<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$message = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

// Handle user status toggle
if (isset($_GET['toggle'])) {
    $user_id = $_GET['toggle'];
    $current_status = $_GET['status'];
    $new_status = ($current_status == 'active') ? 'disabled' : 'active';
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $user_id);
    if ($stmt->execute()) {
        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> User status updated.</div>';
    } else {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error updating user.</div>';
    }
}

// Fetch all users with school info
$users = $conn->query("
    SELECT u.*, s.name as school_name 
    FROM users u 
    LEFT JOIN schools s ON u.school_id = s.id 
    ORDER BY u.id DESC
");

$page_title = 'Manage Users - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
    ['url' => 'manage_schools.php', 'label' => 'Schools', 'icon' => 'icon-school'],
    ['url' => 'manage_users.php', 'label' => 'Users', 'icon' => 'icon-users'],
    ['url' => 'float_management.php', 'label' => 'Float', 'icon' => 'icon-coins'],
    ['url' => 'reports.php', 'label' => 'Reports', 'icon' => 'icon-bar-chart'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container-fluid">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-users"></i>
            Manage Users
        </h1>
        
        <?= $message ?>
        
        <div class="card qr-card qr-fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="icon-list"></i> All Users</span>
                <span class="badge qr-badge qr-badge-info"><?= $users->num_rows ?> Users</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table qr-table mb-0">
                        <thead>
                            <tr>
                                <th><i class="icon-hash"></i> QRW Code</th>
                                <th><i class="icon-user"></i> Name</th>
                                <th><i class="icon-mail"></i> Email</th>
                                <th><i class="icon-shield"></i> Role</th>
                                <th><i class="icon-school"></i> School</th>
                                <th><i class="icon-activity"></i> Status</th>
                                <th><i class="icon-calendar"></i> Created</th>
                                <th><i class="icon-settings"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users->num_rows == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="icon-inbox"></i> No users found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php while($row = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($row['user_code'] ?? 'N/A') ?></code></td>
                                    <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td>
                                        <?php
                                        $role_badges = [
                                            'system_admin' => 'qr-badge-danger',
                                            'school_admin' => 'qr-badge-warning',
                                            'agent' => 'qr-badge-info',
                                            'student' => 'qr-badge-success',
                                            'parent' => 'qr-badge-secondary'
                                        ];
                                        $badge_class = $role_badges[$row['role']] ?? 'qr-badge-secondary';
                                        ?>
                                        <span class="badge qr-badge <?= $badge_class ?>">
                                            <?= ucfirst(str_replace('_', ' ', $row['role'])) ?>
                                        </span>
                                    </td>
                                    <td><?= $row['school_name'] ?? 'N/A' ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'active'): ?>
                                            <span class="badge qr-badge qr-badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge qr-badge qr-badge-danger">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_user.php?id=<?= $row['id'] ?>" 
                                               class="btn btn-outline-primary" title="Edit User">
                                                <i class="icon-edit"></i>
                                            </a>
                                            <a href="?toggle=<?= $row['id'] ?>&status=<?= $row['status'] ?>" 
                                               class="btn btn-outline-warning" title="Toggle Status">
                                                <i class="icon-power"></i>
                                            </a>
                                            <a href="reset_credentials.php?id=<?= $row['id'] ?>" 
                                               class="btn btn-outline-info" title="Reset Password/PIN">
                                                <i class="icon-key"></i>
                                            </a>
                                            <a href="delete_user.php?id=<?= $row['id'] ?>" 
                                               class="btn btn-outline-danger" title="Delete User">
                                                <i class="icon-trash-2"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="dashboard.php" class="btn qr-btn-secondary">
                <i class="icon-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
