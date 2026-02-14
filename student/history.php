<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];
$transactions = $conn->query("
    SELECT * FROM transactions 
    WHERE student_id = $student_id 
    ORDER BY timestamp DESC
");

$page_title = 'Transaction History - QR WALLET';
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
            <i class="icon-clock"></i>
            Your Transaction History
        </h1>
        
        <div class="row">
            <div class="col-12">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-list"></i> All Transactions
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table qr-table mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="icon-hash"></i> Reference</th>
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
                                            <td class="font-monospace"><?= $tx['reference'] ?></td>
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
                                            <td colspan="5" class="text-center text-muted py-4">
                                                <i class="icon-inbox"></i> No transactions yet
                                            </td>
                                        </tr>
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
    </div>
</div>

<?php include '../includes/footer.php'; ?>
