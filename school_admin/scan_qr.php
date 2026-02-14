<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$result_message = '';
$student_data = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $qr_input = trim($_POST['qr_input']);
    
    if (empty($qr_input)) {
        $result_message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Please enter or scan a QR code.</div>';
    } else {
        // Look up user by QR string
        $stmt = $conn->prepare("
            SELECT u.*, w.balance, q.status as qr_status
            FROM qr_codes q
            JOIN users u ON q.student_id = u.id
            LEFT JOIN wallets w ON u.id = w.user_id
            WHERE q.qr_string = ? AND u.school_id = ?
        ");
        $stmt->bind_param("si", $qr_input, $school_id);
        $stmt->execute();
        $student_data = $stmt->get_result()->fetch_assoc();
        
        // Also try QRW code
        if (!$student_data) {
            if (strtoupper(substr($qr_input, 0, 3)) === 'QRW') {
                $user = getUserByCode(strtoupper($qr_input));
                if ($user && $user['school_id'] == $school_id) {
                    $balance = getWalletBalance($user['id']);
                    $student_data = $user;
                    $student_data['balance'] = $balance;
                    $student_data['qr_status'] = 'active';
                }
            }
        }
        
        if (!$student_data) {
            $result_message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-x-circle"></i> QR code not found or does not belong to this school.</div>';
        } elseif (isset($student_data['qr_status']) && $student_data['qr_status'] != 'active') {
            $result_message = '<div class="alert qr-alert qr-alert-warning"><i class="icon-shield-off"></i> This QR code has been disabled.</div>';
        } else {
            $result_message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> User found successfully!</div>';
        }
    }
}

$page_title = 'Scan QR Code - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'scan_qr.php', 'label' => 'Scan QR', 'icon' => 'icon-scan'],
    ['url' => 'manage_students.php', 'label' => 'Students', 'icon' => 'icon-users'],
    ['url' => 'manage_agents.php', 'label' => 'Agents', 'icon' => 'icon-user-check'],
    ['url' => 'float_requests.php', 'label' => 'Float', 'icon' => 'icon-coins'],
    ['url' => 'reports.php', 'label' => 'Reports', 'icon' => 'icon-bar-chart'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-scan"></i>
            Scan QR Code
        </h1>
        
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <!-- Camera Scanner -->
                <div class="card qr-card qr-fade-in mb-4">
                    <div class="card-header">
                        <i class="icon-camera"></i> Camera Scanner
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

                <!-- Manual Entry -->
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-qr-code"></i> Manual Entry
                    </div>
                    <div class="card-body">
                        <form method="post" id="qrScanForm">
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-scan-line"></i> QR Code / QRW Code
                                </label>
                                <input type="text" name="qr_input" id="qr_input" class="form-control qr-input" 
                                       placeholder="Scan QR code or enter QRW code" required autofocus>
                                <small class="text-muted">Camera will auto-fill this field, or enter manually</small>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn qr-btn-primary">
                                    <i class="icon-search"></i> Look Up User
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if ($result_message): ?>
                    <div class="mt-4"><?= $result_message ?></div>
                <?php endif; ?>
                
                <?php if ($student_data && (!isset($student_data['qr_status']) || $student_data['qr_status'] == 'active')): ?>
                    <div class="card qr-card mt-4 qr-fade-in">
                        <div class="card-header bg-success text-white">
                            <i class="icon-user-check"></i> User Information
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-6">
                                    <p class="text-muted mb-1"><small><i class="icon-hash"></i> QRW Code</small></p>
                                    <p class="mb-0"><strong><?= htmlspecialchars($student_data['user_code'] ?? 'N/A') ?></strong></p>
                                </div>
                                <div class="col-6">
                                    <p class="text-muted mb-1"><small><i class="icon-shield"></i> Role</small></p>
                                    <p class="mb-0"><span class="badge qr-badge qr-badge-info"><?= ucfirst($student_data['role']) ?></span></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-12">
                                    <p class="text-muted mb-1"><small><i class="icon-user"></i> Full Name</small></p>
                                    <p class="mb-0"><strong class="h5"><?= htmlspecialchars($student_data['name']) ?></strong></p>
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-12">
                                    <p class="text-muted mb-1"><small><i class="icon-wallet"></i> Current Balance</small></p>
                                    <p class="mb-0"><strong class="h3 text-success">UGX <?= number_format($student_data['balance'] ?? 0, 0) ?></strong></p>
                                </div>
                            </div>
                            
                            <div class="alert qr-alert qr-alert-info mb-4">
                                <i class="icon-info"></i> <strong>Select Transaction:</strong>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="transaction.php?type=cashin&user_id=<?= $student_data['id'] ?>" class="btn qr-btn-success btn-lg">
                                    <i class="icon-arrow-down-circle"></i> Deposit
                                </a>
                                <a href="transaction.php?type=cashout&user_id=<?= $student_data['id'] ?>" class="btn btn-lg" style="background: linear-gradient(135deg, #ef4444, #dc2626); color: white; font-weight: 600;">
                                    <i class="icon-arrow-up-circle"></i> Withdraw
                                </a>
                                <?php if ($student_data['role'] == 'student'): ?>
                                <a href="view_qr.php?student_id=<?= $student_data['id'] ?>" class="btn qr-btn-secondary">
                                    <i class="icon-qr-code"></i> View QR Code
                                </a>
                                <a href="edit_student.php?id=<?= $student_data['id'] ?>" class="btn qr-btn-secondary">
                                    <i class="icon-edit"></i> Edit User
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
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
