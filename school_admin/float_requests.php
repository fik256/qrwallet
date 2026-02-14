<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$school_admin_id = $_SESSION['user_id'];
$message = '';

// Handle approving/denying agent float requests
if (isset($_GET['action']) && isset($_GET['request_id'])) {
    $action = $_GET['action'];
    $request_id = $_GET['request_id'];

    $req = $conn->query("SELECT * FROM float_requests WHERE id = $request_id")->fetch_assoc();
    if ($req && $req['status'] == 'pending') {
        if ($action == 'approve') {
            $amount = $req['amount'];
            // Check if school admin has enough float
            $school_float = getWalletBalance($school_admin_id);
            if ($school_float >= $amount) {
                $conn->begin_transaction();
                try {
                    // Deduct from school admin wallet
                    updateWalletBalance($school_admin_id, $amount, 'subtract');
                    // Add to agent float
                    $conn->query("UPDATE agents SET float_balance = float_balance + $amount WHERE user_id = " . $req['requester_id']);
                    // Update request
                    $conn->query("UPDATE float_requests SET status='approved', approved_amount=$amount, approver_id=$school_admin_id, approval_date=NOW() WHERE id=$request_id");
                    // Log transaction
                    $ref = generateReference();
                    logTransaction('float_transfer', $amount, 0, null, $req['requester_id'], $school_admin_id, null, $ref);
                    $conn->commit();
                    $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Float request approved.</div>';
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error approving request.</div>';
                }
            } else {
                $message = '<div class="alert qr-alert qr-alert-warning"><i class="icon-alert-triangle"></i> Insufficient school float.</div>';
            }
        } elseif ($action == 'deny') {
            $conn->query("UPDATE float_requests SET status='denied', approver_id=$school_admin_id, approval_date=NOW() WHERE id=$request_id");
            $message = '<div class="alert qr-alert qr-alert-info"><i class="icon-info"></i> Request denied.</div>';
        }
    }
}

// Handle sending float request to system admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_float'])) {
    $amount = $_POST['amount'];
    $stmt = $conn->prepare("INSERT INTO float_requests (requester_id, requester_role, amount) VALUES (?, 'school_admin', ?)");
    $stmt->bind_param("id", $school_admin_id, $amount);
    if ($stmt->execute()) {
        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Float request sent to system admin.</div>';
    } else {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Error sending request.</div>';
    }
}

// Get pending agent requests
$agent_requests = $conn->query("
    SELECT fr.*, u.name as agent_name 
    FROM float_requests fr
    JOIN users u ON fr.requester_id = u.id
    WHERE fr.requester_role = 'agent' AND fr.status = 'pending'
");

// Get school admin's pending requests to system
$my_requests = $conn->query("SELECT * FROM float_requests WHERE requester_id = $school_admin_id AND requester_role = 'school_admin' ORDER BY request_date DESC");

// Get school float balance
$school_float = getWalletBalance($school_admin_id);

$page_title = 'Float Management - QR WALLET';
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
            <i class="icon-coins"></i>
            Float Management
        </h1>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-wallet"></i> School Float Balance</h5>
                        <p class="h2">UGX <?= number_format($school_float, 0) ?></p>
                        <p class="mb-0">Available balance</p>
                    </div>
                </div>
            </div>
        </div>
        
        <?= $message ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-send"></i> Request Float from System Admin
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="1" name="amount" class="form-control qr-input" placeholder="Enter amount" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" name="request_float" class="btn qr-btn-primary">
                                    <i class="icon-send"></i> Send Request
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card qr-card mt-4 qr-fade-in">
                    <div class="card-header">
                        <i class="icon-clock"></i> Your Pending Requests
                    </div>
                    <div class="card-body">
                        <?php if($my_requests->num_rows == 0): ?>
                            <div class="text-center text-muted py-3">
                                <i class="icon-inbox" style="font-size: 2rem;"></i>
                                <p class="mt-2 mb-0">No pending requests</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table qr-table mb-0">
                                    <thead>
                                        <tr>
                                            <th><i class="icon-banknote"></i> Amount</th>
                                            <th><i class="icon-calendar"></i> Date</th>
                                            <th><i class="icon-activity"></i> Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($req = $my_requests->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-semibold">UGX <?= number_format($req['amount'], 0) ?></td>
                                            <td class="text-muted"><?= date('M d, Y', strtotime($req['request_date'])) ?></td>
                                            <td>
                                                <?php if($req['status'] == 'pending'): ?>
                                                    <span class="badge qr-badge qr-badge-warning">Pending</span>
                                                <?php elseif($req['status'] == 'approved'): ?>
                                                    <span class="badge qr-badge qr-badge-success">Approved</span>
                                                <?php else: ?>
                                                    <span class="badge qr-badge qr-badge-danger">Denied</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-user-check"></i> Agent Float Requests
                    </div>
                    <div class="card-body">
                        <?php if($agent_requests->num_rows == 0): ?>
                            <div class="text-center text-muted py-3">
                                <i class="icon-inbox" style="font-size: 2rem;"></i>
                                <p class="mt-2 mb-0">No pending agent requests</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table qr-table mb-0">
                                    <thead>
                                        <tr>
                                            <th><i class="icon-user"></i> Agent</th>
                                            <th><i class="icon-banknote"></i> Amount</th>
                                            <th><i class="icon-calendar"></i> Date</th>
                                            <th><i class="icon-settings"></i> Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($req = $agent_requests->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($req['agent_name']) ?></td>
                                            <td class="fw-semibold">UGX <?= number_format($req['amount'], 0) ?></td>
                                            <td class="text-muted"><?= date('M d, Y', strtotime($req['request_date'])) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?action=approve&request_id=<?= $req['id'] ?>" class="btn btn-outline-success" title="Approve">
                                                        <i class="icon-check"></i>
                                                    </a>
                                                    <a href="?action=deny&request_id=<?= $req['id'] ?>" class="btn btn-outline-danger" title="Deny">
                                                        <i class="icon-x"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
