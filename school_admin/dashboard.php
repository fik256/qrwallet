<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$school_admin_id = $_SESSION['user_id'];

// Get counts
$students_count = $conn->query("SELECT COUNT(*) FROM users WHERE school_id = $school_id AND role='student'")->fetch_row()[0];
$agents_count = $conn->query("SELECT COUNT(*) FROM agents WHERE school_id = $school_id")->fetch_row()[0];
$transactions_today = $conn->query("
    SELECT COUNT(*) FROM transactions 
    WHERE (student_id IN (SELECT id FROM users WHERE school_id = $school_id) 
           OR agent_id IN (SELECT id FROM users WHERE school_id = $school_id))
    AND DATE(timestamp) = CURDATE()
")->fetch_row()[0];

// Get school float balance
$school_float = getWalletBalance($school_admin_id);

$page_title = 'School Admin Dashboard - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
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
            <i class="icon-school"></i>
            School Dashboard
        </h1>
        
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card qr-stat-card stat-primary qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-users"></i> Students</h5>
                        <p class="h2"><?= $students_count ?></p>
                        <p class="mb-0">Total enrolled</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card qr-stat-card stat-success qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-user-check"></i> Agents</h5>
                        <p class="h2"><?= $agents_count ?></p>
                        <p class="mb-0">Active agents</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card qr-stat-card stat-warning qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-activity"></i> Today's Transactions</h5>
                        <p class="h2"><?= $transactions_today ?></p>
                        <p class="mb-0">Transactions processed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-coins"></i> School Float</h5>
                        <p class="h2">UGX <?= number_format($school_float, 0) ?></p>
                        <p class="mb-0">Available balance</p>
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
                            <a href="manage_students.php" class="btn qr-btn-primary">
                                <i class="icon-users"></i> Manage Students
                            </a>
                            <a href="manage_agents.php" class="btn qr-btn-primary">
                                <i class="icon-user-check"></i> Manage Agents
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
                        <i class="icon-info"></i> School Information
                    </div>
                    <div class="card-body">
                        <p><strong>Administrator:</strong> <?= htmlspecialchars($_SESSION['name']) ?></p>
                        <p><strong>Total Students:</strong> <?= $students_count ?></p>
                        <p><strong>Total Agents:</strong> <?= $agents_count ?></p>
                        <?php
                        // Check if school admin has QR code
                        $admin_qr = $conn->query("SELECT qr_string FROM qr_codes WHERE student_id = $school_admin_id AND status = 'active'")->fetch_assoc();
                        if ($admin_qr && file_exists('../qrcodes/school_admin_' . $school_admin_id . '.png')):
                        ?>
                        <div class="qr-code-container mb-3">
                            <img src="../qrcodes/school_admin_<?= $school_admin_id ?>.png" width="120" height="120" alt="Admin QR Code" class="mb-2">
                            <p class="text-muted mb-0"><small><i class="icon-qr-code"></i> Your Admin QR Code</small></p>
                        </div>
                        <?php endif; ?>
                        <p class="mb-0">
                            <a href="float_requests.php" class="btn qr-btn-secondary">
                                <i class="icon-coins"></i> Manage Float Requests
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>