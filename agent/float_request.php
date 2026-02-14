<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('agent');

$agent_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $stmt = $conn->prepare("INSERT INTO float_requests (requester_id, requester_role, amount) VALUES (?, 'agent', ?)");
    $stmt->bind_param("id", $agent_id, $amount);
    if ($stmt->execute()) {
        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Float request sent to school admin successfully.</div>';
    } else {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error sending request. Please try again.</div>';
    }
}

// Get previous requests
$requests = $conn->query("SELECT * FROM float_requests WHERE requester_id = $agent_id AND requester_role='agent' ORDER BY request_date DESC");

$page_title = 'Request Float - QR WALLET';
$navbar_title = 'QR WALLET - Agent (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'transaction.php?type=cashin', 'label' => 'Cash In', 'icon' => 'icon-arrow-down-circle'],
    ['url' => 'transaction.php?type=cashout', 'label' => 'Cash Out', 'icon' => 'icon-arrow-up-circle'],
    ['url' => 'transaction.php?type=payment', 'label' => 'Payment', 'icon' => 'icon-shopping-cart'],
    ['url' => 'float_request.php', 'label' => 'Request Float', 'icon' => 'icon-coins'],
    ['url' => 'history.php', 'label' => 'History', 'icon' => 'icon-clock'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-coins"></i>
            Request Float
        </h1>
        
        <?= $message ?>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-plus-circle"></i> New Float Request
                    </div>
                    <div class="card-body">
                        <div class="alert qr-alert qr-alert-info mb-4">
                            <i class="icon-info"></i> Request additional cash float from your school admin to continue processing transactions.
                        </div>
                        
                        <form method="post">
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="0.01" name="amount" class="form-control qr-input" placeholder="Enter amount needed" required>
                                <small class="text-muted">Enter the float amount you need</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-primary">
                                    <i class="icon-send"></i> Submit Request
                                </button>
                                <a href="dashboard.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-clock"></i> Request History
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table qr-table mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="icon-banknote"></i> Amount</th>
                                        <th><i class="icon-calendar"></i> Date</th>
                                        <th><i class="icon-info"></i> Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($requests->num_rows > 0): ?>
                                        <?php while($req = $requests->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-semibold">UGX <?= number_format($req['amount'], 0) ?></td>
                                            <td class="text-muted"><?= date('M d, Y', strtotime($req['request_date'])) ?></td>
                                            <td>
                                                <?php if($req['status'] == 'approved'): ?>
                                                    <span class="badge qr-badge qr-badge-success">
                                                        <i class="icon-check"></i> Approved
                                                    </span>
                                                <?php elseif($req['status'] == 'rejected'): ?>
                                                    <span class="badge qr-badge qr-badge-danger">
                                                        <i class="icon-x"></i> Rejected
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge qr-badge qr-badge-warning">
                                                        <i class="icon-clock"></i> Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                <i class="icon-inbox"></i> No float requests yet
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
