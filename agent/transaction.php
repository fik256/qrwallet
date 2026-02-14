<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('agent');

$agent_id = $_SESSION['user_id'];
$school_id = $_SESSION['school_id'];

// Get agent float
$agent_data = $conn->query("SELECT float_balance FROM agents WHERE user_id = $agent_id")->fetch_assoc();
$float = $agent_data['float_balance'];

$message = '';
$transaction_type = $_GET['type'] ?? '';
$prefilled_qr = $_GET['qr'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    $qr_input = $_POST['qr_input'];
    $amount = floatval($_POST['amount']);
    $agent_pin = $_POST['agent_pin'];
    $student_pin = $_POST['student_pin'] ?? '';

    // Verify agent PIN
    if (!verifyPin($agent_id, $agent_pin)) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid agent PIN.</div>';
    } else {
        // Get student ID from QR
        $student_id = getStudentIdFromQR($qr_input);
        
        // Also try QRW code
        if (!$student_id && strtoupper(substr($qr_input, 0, 3)) === 'QRW') {
            $user = getUserByCode(strtoupper($qr_input));
            if ($user && $user['school_id'] == $school_id && $user['role'] == 'student') {
                $student_id = $user['id'];
            }
        }
        
        if (!$student_id) {
            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid or inactive QR code.</div>';
        } else {
            // Verify student belongs to same school
            $school_check = $conn->query("SELECT school_id FROM users WHERE id = $student_id")->fetch_assoc();
            if ($school_check['school_id'] != $school_id) {
                $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Student not from your school.</div>';
            } else {
                // Process based on type
                if ($type == 'cashout') {
                    // Verify student PIN for withdrawal
                    if (!verifyPin($student_id, $student_pin)) {
                        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid student PIN.</div>';
                    } else {
                        $fee = $amount * WITHDRAWAL_FEE_PERCENT;
                        $total_deduct = $amount + $fee;

                        $student_balance = getWalletBalance($student_id);
                        if ($student_balance < $total_deduct) {
                            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Insufficient student balance.</div>';
                        } else {
                            $conn->begin_transaction();
                            try {
                                updateWalletBalance($student_id, $total_deduct, 'subtract');
                                $conn->query("UPDATE agents SET float_balance = float_balance + $amount WHERE user_id = $agent_id");
                                $school_admin_id = $conn->query("SELECT id FROM users WHERE school_id = $school_id AND role = 'school_admin' LIMIT 1")->fetch_assoc()['id'];
                                updateWalletBalance($school_admin_id, $fee, 'add');
                                $ref = generateReference();
                                logTransaction('cashout', $amount, $fee, $student_id, $agent_id, $school_admin_id, null, $ref);
                                $conn->commit();
                                $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Withdrawal successful. Student received UGX ' . number_format($amount, 0) . '. Fee: UGX ' . number_format($fee, 0) . '</div>';
                                $agent_data = $conn->query("SELECT float_balance FROM agents WHERE user_id = $agent_id")->fetch_assoc();
                                $float = $agent_data['float_balance'];
                            } catch (Exception $e) {
                                $conn->rollback();
                                $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Transaction failed: ' . $e->getMessage() . '</div>';
                            }
                        }
                    }
                } elseif ($type == 'cashin') {
                    if ($float < $amount) {
                        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Insufficient float. Please request more float.</div>';
                    } else {
                        $conn->begin_transaction();
                        try {
                            updateWalletBalance($student_id, $amount, 'add');
                            $conn->query("UPDATE agents SET float_balance = float_balance - $amount WHERE user_id = $agent_id");
                            $ref = generateReference();
                            logTransaction('cashin', $amount, 0, $student_id, $agent_id, null, null, $ref);
                            $conn->commit();
                            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Cash-in successful. Student credited UGX ' . number_format($amount, 0) . '.</div>';
                            $agent_data = $conn->query("SELECT float_balance FROM agents WHERE user_id = $agent_id")->fetch_assoc();
                            $float = $agent_data['float_balance'];
                        } catch (Exception $e) {
                            $conn->rollback();
                            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Transaction failed.</div>';
                        }
                    }
                } elseif ($type == 'payment') {
                    if (!verifyPin($student_id, $student_pin)) {
                        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid student PIN.</div>';
                    } else {
                        $student_balance = getWalletBalance($student_id);
                        if ($student_balance < $amount) {
                            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Insufficient student balance.</div>';
                        } else {
                            $conn->begin_transaction();
                            try {
                                updateWalletBalance($student_id, $amount, 'subtract');
                                $conn->query("UPDATE agents SET float_balance = float_balance + $amount WHERE user_id = $agent_id");
                                $ref = generateReference();
                                logTransaction('payment', $amount, 0, $student_id, $agent_id, null, null, $ref);
                                $conn->commit();
                                $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Payment successful. Student paid UGX ' . number_format($amount, 0) . '.</div>';
                                $agent_data = $conn->query("SELECT float_balance FROM agents WHERE user_id = $agent_id")->fetch_assoc();
                                $float = $agent_data['float_balance'];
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
}

// Set icon and title based on type
$type_config = [
    'cashin' => ['icon' => 'icon-arrow-down-circle', 'title' => 'Cash In', 'color' => 'success'],
    'cashout' => ['icon' => 'icon-arrow-up-circle', 'title' => 'Cash Out', 'color' => 'danger'],
    'payment' => ['icon' => 'icon-shopping-cart', 'title' => 'Payment', 'color' => 'primary']
];

$config = $type_config[$transaction_type] ?? ['icon' => 'icon-banknote', 'title' => 'Transaction', 'color' => 'primary'];

$page_title = $config['title'] . ' Transaction - QR WALLET';
$navbar_title = 'QR WALLET - Agent (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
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
            <i class="<?= $config['icon'] ?>"></i>
            <?= $config['title'] ?>
        </h1>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card qr-stat-card stat-primary qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-coins"></i> Your Float Balance</h5>
                        <p class="h2">UGX <?= number_format($float, 0) ?></p>
                        <p class="mb-0">Available cash float</p>
                    </div>
                </div>
            </div>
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
                            <input type="hidden" name="type" value="<?= $transaction_type ?>">
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-qr-code"></i> Student QR Code / QRW Code
                                </label>
                                <input type="text" name="qr_input" id="qr_input" class="form-control qr-input" 
                                       placeholder="Scan QR code or enter QRW code" 
                                       value="<?= htmlspecialchars($prefilled_qr) ?>" required>
                                <small class="text-muted">Camera will auto-fill, or type QR string / QRW code manually</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="1" name="amount" class="form-control qr-input" placeholder="Enter amount" required>
                            </div>
                            
                            <?php if ($transaction_type == 'cashout' || $transaction_type == 'payment'): ?>
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-lock"></i> Student PIN
                                </label>
                                <input type="password" name="student_pin" class="form-control qr-input" maxlength="4" placeholder="4-digit PIN" required>
                                <?php if ($transaction_type == 'cashout'): ?>
                                <small class="text-muted">
                                    <i class="icon-info"></i> Note: <?= WITHDRAWAL_FEE_PERCENT*100 ?>% fee will be applied to withdrawals
                                </small>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-key"></i> Your Agent PIN
                                </label>
                                <input type="password" name="agent_pin" class="form-control qr-input" maxlength="4" placeholder="Your 4-digit PIN" required>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-<?= $config['color'] ?> btn-lg">
                                    <i class="icon-check"></i> Process Transaction
                                </button>
                                <a href="scan_qr.php" class="btn qr-btn-secondary">
                                    <i class="icon-scan"></i> Scan Another QR
                                </a>
                                <a href="dashboard.php" class="btn qr-btn-secondary">
                                    <i class="icon-x"></i> Cancel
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
