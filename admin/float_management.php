<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$message = '';

// Handle float transfer to school admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_float'])) {
    $school_admin_id = $_POST['school_admin_id'];
    $amount = $_POST['amount'];
    $system_admin_id = $_SESSION['user_id'];

    // Check if school admin has wallet
    $wallet_check = $conn->query("SELECT id FROM wallets WHERE user_id = $school_admin_id AND account_type='school'");
    if ($wallet_check->num_rows == 0) {
        // Create wallet if not exists
        $conn->query("INSERT INTO wallets (user_id, balance, account_type) VALUES ($school_admin_id, 0, 'school')");
    }

    $conn->begin_transaction();
    try {
        // Credit school admin wallet
        updateWalletBalance($school_admin_id, $amount, 'add');
        // Log transaction
        $ref = generateReference();
        logTransaction('float_transfer', $amount, 0, null, null, $school_admin_id, $system_admin_id, $ref);
        $conn->commit();
        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Float sent successfully.</div>';
    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Transfer failed.</div>';
    }
}

// Get all school admins
$school_admins = $conn->query("
    SELECT u.id, u.name, u.email, s.name as school_name 
    FROM users u 
    JOIN schools s ON u.school_id = s.id 
    WHERE u.role = 'school_admin'
");

$page_title = 'Float Management - QR WALLET';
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
            <i class="icon-coins"></i>
            Float Management
        </h1>
        
        <?= $message ?>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-send"></i> Send Float to School Admin
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user-check"></i> School Admin
                                </label>
                                <select name="school_admin_id" class="form-select qr-select" required>
                                    <option value="">Select School Admin...</option>
                                    <?php while($sa = $school_admins->fetch_assoc()): ?>
                                    <option value="<?= $sa['id'] ?>">
                                        <?= htmlspecialchars($sa['name']) ?> (<?= $sa['school_name'] ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="1" name="amount" class="form-control qr-input" placeholder="Enter amount" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" name="send_float" class="btn qr-btn-success">
                                    <i class="icon-check"></i> Send Float
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-clock"></i> Pending Float Requests
                    </div>
                    <div class="card-body">
                        <?php
                        $requests = $conn->query("
                            SELECT fr.*, u.name as requester_name 
                            FROM float_requests fr
                            JOIN users u ON fr.requester_id = u.id
                            WHERE fr.status = 'pending' AND fr.requester_role = 'school_admin'
                        ");
                        if ($requests->num_rows == 0): ?>
                            <div class="text-center text-muted py-4">
                                <i class="icon-inbox" style="font-size: 2rem;"></i>
                                <p class="mt-2 mb-0">No pending requests</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table qr-table mb-0">
                                    <thead>
                                        <tr>
                                            <th><i class="icon-user"></i> Requester</th>
                                            <th><i class="icon-banknote"></i> Amount</th>
                                            <th><i class="icon-calendar"></i> Date</th>
                                            <th><i class="icon-settings"></i> Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($req = $requests->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($req['requester_name']) ?></td>
                                            <td class="fw-semibold">UGX <?= number_format($req['amount'], 0) ?></td>
                                            <td class="text-muted"><?= date('M d, Y', strtotime($req['request_date'])) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="approve_float.php?id=<?= $req['id'] ?>&action=approve" class="btn btn-outline-success" title="Approve">
                                                        <i class="icon-check"></i>
                                                    </a>
                                                    <a href="approve_float.php?id=<?= $req['id'] ?>&action=deny" class="btn btn-outline-danger" title="Deny">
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
