<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

// Date filter
$from_date = $_GET['from'] ?? date('Y-m-01');
$to_date = $_GET['to'] ?? date('Y-m-d');

$transactions = $conn->prepare("
    SELECT t.*, 
           s.name as student_name, 
           a.name as agent_name, 
           sa.name as school_admin_name,
           sys.name as system_admin_name
    FROM transactions t
    LEFT JOIN users s ON t.student_id = s.id
    LEFT JOIN users a ON t.agent_id = a.id
    LEFT JOIN users sa ON t.school_admin_id = sa.id
    LEFT JOIN users sys ON t.system_admin_id = sys.id
    WHERE DATE(t.timestamp) BETWEEN ? AND ?
    ORDER BY t.timestamp DESC
");
$transactions->bind_param("ss", $from_date, $to_date);
$transactions->execute();
$result = $transactions->get_result();

// Summary stats
$stats = $conn->query("
    SELECT 
        SUM(CASE WHEN type='cashout' THEN amount ELSE 0 END) as total_withdrawals,
        SUM(CASE WHEN type='cashout' THEN fee ELSE 0 END) as total_fees,
        SUM(CASE WHEN type='cashin' THEN amount ELSE 0 END) as total_deposits,
        SUM(CASE WHEN type='payment' THEN amount ELSE 0 END) as total_payments,
        COUNT(*) as total_transactions
    FROM transactions
    WHERE DATE(timestamp) BETWEEN '$from_date' AND '$to_date'
")->fetch_assoc();

$page_title = 'System Reports - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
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
            <i class="icon-bar-chart"></i>
            Transaction Reports
        </h1>
        
        <div class="card qr-card mb-4 qr-fade-in">
            <div class="card-body">
                <form method="get" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label qr-label">
                            <i class="icon-calendar"></i> From Date
                        </label>
                        <input type="date" name="from" value="<?= $from_date ?>" class="form-control qr-input">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label qr-label">
                            <i class="icon-calendar"></i> To Date
                        </label>
                        <input type="date" name="to" value="<?= $to_date ?>" class="form-control qr-input">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn qr-btn-primary w-100">
                            <i class="icon-filter"></i> Apply Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-activity"></i> Total Transactions</h5>
                        <p class="h2"><?= $stats['total_transactions'] ?? 0 ?></p>
                        <p class="mb-0">In selected period</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card qr-stat-card stat-success qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-arrow-down-circle"></i> Total Deposits</h5>
                        <p class="h2">UGX <?= number_format($stats['total_deposits'] ?? 0, 0) ?></p>
                        <p class="mb-0">Cash In</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card qr-stat-card stat-warning qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-arrow-up-circle"></i> Total Withdrawals</h5>
                        <p class="h2">UGX <?= number_format($stats['total_withdrawals'] ?? 0, 0) ?></p>
                        <p class="mb-0">Cash Out</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card qr-stat-card stat-danger qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-percent"></i> Total Fees</h5>
                        <p class="h2">UGX <?= number_format($stats['total_fees'] ?? 0, 0) ?></p>
                        <p class="mb-0">Fees Collected</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-list"></i> Transaction Details
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table qr-table mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="icon-hash"></i> Ref</th>
                                        <th><i class="icon-tag"></i> Type</th>
                                        <th><i class="icon-banknote"></i> Amount</th>
                                        <th><i class="icon-percent"></i> Fee</th>
                                        <th><i class="icon-user-round"></i> Student</th>
                                        <th><i class="icon-user-check"></i> Agent</th>
                                        <th><i class="icon-shield"></i> School Admin</th>
                                        <th><i class="icon-shield"></i> System Admin</th>
                                        <th><i class="icon-calendar"></i> Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result->num_rows > 0): ?>
                                        <?php while($tx = $result->fetch_assoc()): ?>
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
                                                <?php elseif($tx['type'] == 'float_transfer'): ?>
                                                    <span class="badge qr-badge qr-badge-warning">
                                                        <i class="icon-coins"></i> Float
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge qr-badge qr-badge-info">
                                                        <i class="icon-shopping-cart"></i> Payment
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-semibold">UGX <?= number_format($tx['amount'], 0) ?></td>
                                            <td class="text-muted">UGX <?= number_format($tx['fee'], 0) ?></td>
                                            <td><?= htmlspecialchars($tx['student_name'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($tx['agent_name'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($tx['school_admin_name'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($tx['system_admin_name'] ?? '-') ?></td>
                                            <td class="text-muted"><?= date('M d, Y h:i A', strtotime($tx['timestamp'])) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted py-4">
                                                <i class="icon-inbox"></i> No transactions found for the selected period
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
