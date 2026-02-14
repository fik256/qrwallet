<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

// Get counts
$schools_count = $conn->query("SELECT COUNT(*) FROM schools")->fetch_row()[0];
$users_count = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$transactions_count = $conn->query("SELECT COUNT(*) FROM transactions")->fetch_row()[0];

$page_title = 'System Admin Dashboard - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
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
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-shield"></i>
            System Administration
        </h1>
        
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card qr-stat-card stat-primary qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-school"></i> Schools</h5>
                        <p class="h2"><?= $schools_count ?></p>
                        <p class="mb-0">Total schools</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card qr-stat-card stat-success qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-users"></i> Total Users</h5>
                        <p class="h2"><?= $users_count ?></p>
                        <p class="mb-0">All users in system</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-activity"></i> Transactions</h5>
                        <p class="h2"><?= $transactions_count ?></p>
                        <p class="mb-0">Total processed</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-zap"></i> Quick Actions
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="scan_qr.php" class="btn qr-btn-success">
                                <i class="icon-scan"></i> Scan QR / Deposit / Withdraw
                            </a>
                            <a href="manage_schools.php" class="btn qr-btn-primary">
                                <i class="icon-school"></i> Manage Schools
                            </a>
                            <a href="manage_users.php" class="btn qr-btn-primary">
                                <i class="icon-users"></i> Manage Users
                            </a>
                            <a href="float_management.php" class="btn qr-btn-secondary">
                                <i class="icon-coins"></i> Float Management
                            </a>
                            <a href="reports.php" class="btn qr-btn-secondary">
                                <i class="icon-bar-chart"></i> View Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-info"></i> System Information
                    </div>
                    <div class="card-body">
                        <p><strong>Administrator:</strong> <?= htmlspecialchars($_SESSION['name']) ?></p>
                        <p><strong>Role:</strong> System Administrator</p>
                        <p><strong>Access Level:</strong> Full Access</p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge qr-badge qr-badge-success">Active</span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>