<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$system_admin_id = $_SESSION['user_id'];
$message = '';
$transaction_type = $_GET['type'] ?? '';
$target_user_id = $_GET['user_id'] ?? 0;

// Get target user info if provided
$target_user = null;
if ($target_user_id) {
    $target_user = $conn->query("
        SELECT u.*, w.balance, s.name as school_name
        FROM users u 
        LEFT JOIN wallets w ON u.id = w.user_id
        LEFT JOIN schools s ON u.school_id = s.id
        WHERE u.id = $target_user_id
    ")->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    $user_id_input = $_POST['user_id'];
    $amount = floatval($_POST['amount']);
    
    if ($amount <= 0) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Amount must be greater than zero.</div>';
    } else {
        // Find user by ID, QRW code, or QR string
        $target_id = null;
        
        // Try QRW code first
        if (strtoupper(substr($user_id_input, 0, 3)) === 'QRW') {
            $user = getUserByCode(strtoupper($user_id_input));
            if ($user) $target_id = $user['id'];
        }
        
        // Try numeric ID
        if (!$target_id && ctype_digit($user_id_input)) {
            $check = $conn->query("SELECT id FROM users WHERE id = $user_id_input")->fetch_assoc();
            if ($check) $target_id = $check['id'];
        }
        
        // Try QR string
        if (!$target_id) {
            $target_id = getUserIdFromQR($user_id_input);
        }
        
        if (!$target_id) {
            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> User not found. Check the ID, QRW code, or QR string.</div>';
        } else {
            // Check if wallet exists, create if not
            $wallet_check = $conn->query("SELECT id FROM wallets WHERE user_id = $target_id");
            if ($wallet_check->num_rows == 0) {
                $user_role = $conn->query("SELECT role FROM users WHERE id = $target_id")->fetch_assoc()['role'];
                $acct_type = ($user_role == 'student') ? 'student' : (($user_role == 'school_admin') ? 'school' : 'student');
                $conn->query("INSERT INTO wallets (user_id, balance, account_type) VALUES ($target_id, 0, '$acct_type')");
            }
            
            $conn->begin_transaction();
            try {
                if ($type == 'deposit') {
                    // System admin deposits to user account (unlimited float)
                    updateWalletBalance($target_id, $amount, 'add');
                    $ref = generateReference();
                    logTransaction('cashin', $amount, 0, $target_id, null, null, $system_admin_id, $ref);
                    
                    // Also update agent float if target is agent
                    $agent_check = $conn->query("SELECT id FROM agents WHERE user_id = $target_id")->fetch_assoc();
                    if ($agent_check) {
                        $conn->query("UPDATE agents SET float_balance = float_balance + $amount WHERE user_id = $target_id");
                    }
                    
                    $conn->commit();
                    $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Deposited UGX ' . number_format($amount, 0) . ' successfully.</div>';
                } elseif ($type == 'withdraw') {
                    // System admin withdraws from user account
                    $balance = getWalletBalance($target_id);
                    if ($balance < $amount) {
                        $conn->rollback();
                        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Insufficient balance. Current balance: UGX ' . number_format($balance, 0) . '</div>';
                    } else {
                        updateWalletBalance($target_id, $amount, 'subtract');
                        $ref = generateReference();
                        logTransaction('cashout', $amount, 0, $target_id, null, null, $system_admin_id, $ref);
                        
                        // Also update agent float if target is agent
                        $agent_check = $conn->query("SELECT id FROM agents WHERE user_id = $target_id")->fetch_assoc();
                        if ($agent_check) {
                            $new_float = max(0, $agent_check['float_balance'] ?? 0);
                            $conn->query("UPDATE agents SET float_balance = GREATEST(0, float_balance - $amount) WHERE user_id = $target_id");
                        }
                        
                        $conn->commit();
                        $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Withdrew UGX ' . number_format($amount, 0) . ' successfully.</div>';
                    }
                } else {
                    $conn->rollback();
                    $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Invalid transaction type.</div>';
                }
                
                // Refresh target user data
                if ($target_user_id) {
                    $target_user = $conn->query("
                        SELECT u.*, w.balance, s.name as school_name
                        FROM users u 
                        LEFT JOIN wallets w ON u.id = w.user_id
                        LEFT JOIN schools s ON u.school_id = s.id
                        WHERE u.id = $target_user_id
                    ")->fetch_assoc();
                }
            } catch (Exception $e) {
                $conn->rollback();
                $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Transaction failed: ' . $e->getMessage() . '</div>';
            }
        }
    }
}

$type_config = [
    'deposit' => ['icon' => 'icon-arrow-down-circle', 'title' => 'Deposit', 'color' => 'success'],
    'withdraw' => ['icon' => 'icon-arrow-up-circle', 'title' => 'Withdraw', 'color' => 'danger']
];
$config = $type_config[$transaction_type] ?? ['icon' => 'icon-banknote', 'title' => 'Transaction', 'color' => 'primary'];

$page_title = $config['title'] . ' - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
    ['url' => 'transaction.php', 'label' => 'Transaction', 'icon' => 'icon-banknote'],
    ['url' => 'manage_schools.php', 'label' => 'Schools', 'icon' => 'icon-school'],
    ['url' => 'manage_users.php', 'label' => 'Users', 'icon' => 'icon-users'],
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
        
        <?= $message ?>
        
        <?php if ($target_user): ?>
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card qr-stat-card stat-info qr-fade-in">
                    <div class="card-body">
                        <h5><i class="icon-user"></i> <?= htmlspecialchars($target_user['name']) ?></h5>
                        <p class="h2">UGX <?= number_format($target_user['balance'] ?? 0, 0) ?></p>
                        <p class="mb-0"><?= ucfirst(str_replace('_', ' ', $target_user['role'])) ?> — <?= htmlspecialchars($target_user['school_name'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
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
                                    <i class="icon-user"></i> User ID / QRW Code / QR String
                                </label>
                                <input type="text" name="user_id" id="qr_input" class="form-control qr-input" 
                                       placeholder="Enter QRW code, numeric ID, or scan QR code" 
                                       value="<?= $target_user ? $target_user_id : '' ?>" required>
                                <small class="text-muted">Enter QRW code (e.g., QRW1234567), numeric ID, or QR string</small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="1" name="amount" class="form-control qr-input" placeholder="Enter amount" required>
                            </div>
                            
                            <div class="alert qr-alert qr-alert-info mb-4">
                                <i class="icon-info"></i> <strong>System Admin:</strong> No PIN required. Transactions are logged for audit.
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
