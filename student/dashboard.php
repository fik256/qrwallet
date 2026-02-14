<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];
$balance = getWalletBalance($student_id);

// Get recent transactions
$transactions = $conn->query("
    SELECT * FROM transactions 
    WHERE student_id = $student_id 
    ORDER BY timestamp DESC 
    LIMIT 10
");

// Get QR code
$qr = $conn->query("SELECT qr_string FROM qr_codes WHERE student_id = $student_id AND status='active'")->fetch_assoc();

$page_title = 'Student Dashboard - QR WALLET';
$navbar_title = 'QR WALLET - Student (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'history.php', 'label' => 'History', 'icon' => 'icon-clock'],
    ['url' => 'change_pin.php', 'label' => 'Change PIN', 'icon' => 'icon-key'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-layout-dashboard"></i>
            Dashboard
        </h1>
        
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card qr-stat-card stat-success qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-wallet"></i> Your Balance</h5>
                        <p class="h2">UGX <?= number_format($balance, 0) ?></p>
                        <p class="mb-0">Available to spend</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-qr-code"></i> Your QR Code
                    </div>
                    <div class="card-body">
                        <?php if($qr): ?>
                            <div class="qr-code-container">
                                <img src="../qrcodes/student_<?= $student_id ?>.png" width="150" height="150" alt="QR Code" class="mb-2">
                                <p class="text-muted mb-0">
                                    <i class="icon-scan"></i> Show this at canteen
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="alert qr-alert qr-alert-warning">
                                <i class="icon-alert-triangle"></i> No active QR code. Contact school admin.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-zap"></i> Quick Actions
                    </div>
                    <div class="card-body">
                        <a href="history.php" class="btn qr-btn-primary w-100 mb-2">
                            <i class="icon-clock"></i> View Full History
                        </a>
                        <a href="change_pin.php" class="btn qr-btn-secondary w-100">
                            <i class="icon-key"></i> Change PIN
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-list"></i> Recent Transactions
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table qr-table mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="icon-tag"></i> Type</th>
                                        <th><i class="icon-banknote"></i> Amount</th>
                                        <th><i class="icon-percent"></i> Fee</th>
                                        <th><i class="icon-calendar"></i> Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($transactions->num_rows > 0): ?>
                                        <?php while($tx = $transactions->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <?php if($tx['type'] == 'cashin'): ?>
                                                    <span class="badge qr-badge qr-badge-success">
                                                        <i class="icon-arrow-down-circle"></i> Cash In
                                                    </span>
                                                <?php elseif($tx['type'] == 'cashout'): ?>
                                                    <span class="badge qr-badge qr-badge-danger">
                                                        <i class="icon-arrow-up-circle"></i> Cash Out
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge qr-badge qr-badge-info">
                                                        <i class="icon-shopping-cart"></i> Payment
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-semibold">UGX <?= number_format($tx['amount'], 0) ?></td>
                                            <td class="text-muted">UGX <?= number_format($tx['fee'], 0) ?></td>
                                            <td class="text-muted"><?= date('M d, Y h:i A', strtotime($tx['timestamp'])) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                <i class="icon-inbox"></i> No transactions yet
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>