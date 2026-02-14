<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$school_admin_id = $_SESSION['user_id'];
$message = '';
$transaction_type = $_GET['type'] ?? '';
$target_user_id = $_GET['user_id'] ?? 0;

// Get school admin float
$school_float = getWalletBalance($school_admin_id);

// Get target user info if provided
$target_user = null;
if ($target_user_id) {
    $target_user = $conn->query("
        SELECT u.*, w.balance
        FROM users u 
        LEFT JOIN wallets w ON u.id = w.user_id
        WHERE u.id = $target_user_id AND u.school_id = $school_id
    ")->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    $qr_input = $_POST['qr_input'];
    $amount = floatval($_POST['amount']);
    $admin_pin = $_POST['admin_pin'];
    $student_pin = $_POST['student_pin'] ?? '';

    // Verify school admin PIN
    if (!verifyPin($school_admin_id, $admin_pin)) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid admin PIN.</div>';
    } elseif ($amount <= 0) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Amount must be greater than zero.</div>';
    } else {
        // Get user ID from QR string
        $target_id = getUserIdFromQR($qr_input);
        
        // Also try QRW code
        if (!$target_id && strtoupper(substr($qr_input, 0, 3)) === 'QRW') {
            $user = getUserByCode(strtoupper($qr_input));
            if ($user && $user['school_id'] == $school_id) {
                $target_id = $user['id'];
            }
        }
        
        // Also try numeric ID
        if (!$target_id && ctype_digit($qr_input)) {
            $check = $conn->query("SELECT id FROM users WHERE id = $qr_input AND school_id = $school_id")->fetch_assoc();
            if ($check) $target_id = $check['id'];
        }
        
        if (!$target_id) {
            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> User not found or does not belong to this school.</div>';
        } else {
            if ($type == 'cashin') {
                // School admin deposits to user - debit school float
                if ($school_float < $amount) {
                    $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Insufficient school float.</div>';
                } else {
                    $conn->begin_transaction();
                    try {
                        updateWalletBalance($target_id, $amount, 'add');
                        updateWalletBalance($school_admin_id, $amount, 'subtract');
                        $ref = generateReference();
                        logTransaction('cashin', $amount, 0, $target_id, null, $school_admin_id, null, $ref);
                        $conn->commit();
                        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Deposited UGX ' . number_format($amount, 0) . ' successfully.</div>';
                        $school_float = getWalletBalance($school_admin_id);
                    } catch (Exception $e) {
                        $conn->rollback();
                        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Transaction failed.</div>';
                    }
                }
            } elseif ($type == 'cashout') {
                // School admin withdraws from user
                if (!verifyPin($target_id, $student_pin)) {
                    $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid user PIN.</div>';
                } else {
                    $fee = $amount * WITHDRAWAL_FEE_PERCENT;
                    $total_deduct = $amount + $fee;
                    $user_balance = getWalletBalance($target_id);
                    
                    if ($user_balance < $total_deduct) {
                        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Insufficient balance. Current: UGX ' . number_format($user_balance, 0) . '</div>';
                    } else {
                        $conn->begin_transaction();
                        try {
                            updateWalletBalance($target_id, $total_deduct, 'subtract');
                            updateWalletBalance($school_admin_id, $amount, 'add');
                            $ref = generateReference();
                            logTransaction('cashout', $amount, $fee, $target_id, null, $school_admin_id, null, $ref);
                            $conn->commit();
                            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Withdrew UGX ' . number_format($amount, 0) . '. Fee: UGX ' . number_format($fee, 0) . '</div>';
                            $school_float = getWalletBalance($school_admin_id);
                        } catch (Exception $e) {
                            $conn->rollback();
                            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Transaction failed.</div>';
                        }
                    }
                }
            } else {
                $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid transaction type.</div>';
            }
        }
    }
}

$type_config = [
    'cashin' => ['icon' => 'icon-arrow-down-circle', 'title' => 'Deposit', 'color' => 'success'],
    'cashout' => ['icon' => 'icon-arrow-up-circle', 'title' => 'Withdraw', 'color' => 'danger']
];
$config = $type_config[$transaction_type] ?? ['icon' => 'icon-banknote', 'title' => 'Transaction', 'color' => 'primary'];

$page_title = $config['title'] . ' - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
    ['url' => 'manage_students.php', 'label' => 'Students', 'icon' => 'icon-users'],
    ['url' => 'manage_agents.php', 'label' => 'Agents', 'icon' => 'icon-user-check'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="<?= $config['icon'] ?>"></i>
            <?= $config['title'] ?>
        </h1>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-wallet"></i> School Float</h5>
                        <p class="h2">UGX <?= number_format($school_float, 0) ?></p>
                        <p class="mb-0">Available balance</p>
                    </div>
                </div>
            </div>
            <?php if ($target_user): ?>
            <div class="col-md-4">
                <div class="card qr-stat-card stat-success qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-user"></i> <?= htmlspecialchars($target_user['name']) ?></h5>
                        <p class="h2">UGX <?= number_format($target_user['balance'] ?? 0, 0) ?></p>
                        <p class="mb-0"><?= ucfirst($target_user['role']) ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <?= $message ?>
        
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- Camera Scanner -->
                <div class="card qr-card qr-fade-in mb-4">
                    <div class="card-header">
                        <i class="icon-camera"></i> Scan QR Code with Camera
                    </div>
                    <div class="card-body">
                        <div id="qr-reader" class="qr-scanner-wrapper"></div>
                        <div class="d-flex gap-2 mt-3">
                            <button id="start-scanner-btn" class="btn qr-btn-primary flex-fill">
                                <i class="icon-camera"></i> Open Camera
                            </button>
                            <button id="stop-scanner-btn" class="btn qr-btn-secondary flex-fill" style="display:none;">
                                <i class="icon-x"></i> Stop Camera
                            </button>
                        </div>
                        <div id="scanner-result" class="scanner-result-box" style="display:none;"></div>
                    </div>
                </div>
            
                <!-- Transaction Form -->
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="<?= $config['icon'] ?>"></i> Process <?= $config['title'] ?>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="type" value="<?= htmlspecialchars($transaction_type) ?>">
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-qr-code"></i> QR Code / QRW Code / User ID
                                </label>
                                <input type="text" name="qr_input" id="qr_input" class="form-control qr-input" 
                                       placeholder="Scan QR code or enter QRW code" 
                                       value="<?= $target_user_id ? $target_user_id : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="1" name="amount" class="form-control qr-input" placeholder="Enter amount" required>
                                <?php if ($transaction_type == 'cashout'): ?>
                                <small class="text-muted"><i class="icon-info"></i> <?= WITHDRAWAL_FEE_PERCENT*100 ?>% fee applies to withdrawals</small>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($transaction_type == 'cashout'): ?>
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-lock"></i> User PIN
                                </label>
                                <input type="password" name="student_pin" class="form-control qr-input" maxlength="4" placeholder="4-digit PIN" required>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-key"></i> Your Admin PIN
                                </label>
                                <input type="password" name="admin_pin" class="form-control qr-input" maxlength="4" placeholder="Your 4-digit PIN" required>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-<?= $config['color'] ?> btn-lg">
                                    <i class="icon-check"></i> Process <?= $config['title'] ?>
                                </button>
                                <a href="scan_qr.php" class="btn qr-btn-secondary">
                                    <i class="icon-scan"></i> Scan Another QR
                                </a>
                                <a href="dashboard.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/qr_scanner.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    initQRScanner('qr_input');
});
</script>

<?php include '../includes/footer.php'; ?>
