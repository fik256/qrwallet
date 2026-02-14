<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('agent');

$agent_id = $_SESSION['user_id'];
$agent = $conn->query("SELECT * FROM agents WHERE user_id = $agent_id")->fetch_assoc();

// Get today's transactions
$today = date('Y-m-d');
$tx_today = $conn->query("
    SELECT COUNT(*) as count, SUM(amount) as total 
    FROM transactions 
    WHERE agent_id = $agent_id AND DATE(timestamp) = '$today'
")->fetch_assoc();

$page_title = 'Agent Dashboard - QR WALLET';
$navbar_title = 'QR WALLET - Agent (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
    ['url' => 'transaction.php?type=cashin', 'label' => 'Cash In', 'icon' => 'icon-arrow-down-circle'],
    ['url' => 'transaction.php?type=cashout', 'label' => 'Cash Out', 'icon' => 'icon-arrow-up-circle'],
    ['url' => 'transaction.php?type=payment', 'label' => 'Payment', 'icon' => 'icon-shopping-cart'],
    ['url' => 'float_request.php', 'label' => 'Request Float', 'icon' => 'icon-coins'],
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
            <i class="icon-user-check"></i>
            Welcome, <?= htmlspecialchars($_SESSION['name']) ?>
        </h1>
        
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card qr-stat-card stat-primary qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-coins"></i> Your Float Balance</h5>
                        <p class="h2">UGX <?= number_format($agent['float_balance'], 0) ?></p>
                        <p class="mb-0">Available cash float</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card qr-stat-card stat-success qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-activity"></i> Today's Transactions</h5>
                        <p class="h2"><?= $tx_today['count'] ?? 0 ?></p>
                        <p class="mb-0">Total: UGX <?= number_format($tx_today['total'] ?? 0, 0) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-trending-up"></i> Commission Earned</h5>
                        <p class="h2">UGX <?= number_format($agent['commission_earned'], 0) ?></p>
                        <p class="mb-0">Total commission</p>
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
                                <i class="icon-scan"></i> Scan QR Code
                            </a>
                            <a href="transaction.php?type=cashin" class="btn qr-btn-success">
                                <i class="icon-arrow-down-circle"></i> Cash In
                            </a>
                            <a href="transaction.php?type=cashout" class="btn btn-danger">
                                <i class="icon-arrow-up-circle"></i> Cash Out
                            </a>
                            <a href="transaction.php?type=payment" class="btn qr-btn-primary">
                                <i class="icon-shopping-cart"></i> Process Payment
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-info"></i> Agent Information
                    </div>
                    <div class="card-body">
                        <p><strong>Outlet:</strong> <?= htmlspecialchars($agent['outlet_name'] ?? 'N/A') ?></p>
                        <p><strong>Role:</strong> Agent</p>
                        <?php
                        // Check if agent has QR code
                        $agent_qr = $conn->query("SELECT qr_string FROM qr_codes WHERE student_id = $agent_id AND status = 'active'")->fetch_assoc();
                        if ($agent_qr && file_exists('../qrcodes/agent_' . $agent_id . '.png')):
                        ?>
                        <div class="qr-code-container mb-3">
                            <img src="../qrcodes/agent_<?= $agent_id ?>.png" width="120" height="120" alt="Agent QR Code" class="mb-2">
                            <p class="text-muted mb-0"><small><i class="icon-qr-code"></i> Your Agent QR Code</small></p>
                        </div>
                        <?php endif; ?>
                        <p class="mb-0">
                            <a href="float_request.php" class="btn qr-btn-secondary">
                                <i class="icon-coins"></i> Request More Float
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>