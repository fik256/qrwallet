<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$student_id = $_GET['student_id'] ?? 0;
$school_id = $_SESSION['school_id'];

// Verify student belongs to this school
$student = $conn->query("
    SELECT u.*, w.balance, q.qr_string, q.status as qr_status
    FROM users u
    LEFT JOIN wallets w ON u.id = w.user_id
    LEFT JOIN qr_codes q ON u.id = q.student_id AND q.status = 'active'
    WHERE u.id = $student_id AND u.school_id = $school_id AND u.role = 'student'
")->fetch_assoc();

if (!$student) {
    die('Student not found or access denied');
}

$qr_file = '../qrcodes/student_' . $student_id . '.png';
$qr_exists = file_exists($qr_file);

$page_title = 'Student QR Code - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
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
            <i class="icon-qr-code"></i>
            Student QR Code
        </h1>
        
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-user-round"></i> Student Information
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-6">
                                <p class="text-muted mb-1"><small><i class="icon-hash"></i> Student ID</small></p>
                                <p class="mb-0"><strong><?= $student['id'] ?></strong></p>
                            </div>
                            <div class="col-6">
                                <p class="text-muted mb-1"><small><i class="icon-user"></i> Name</small></p>
                                <p class="mb-0"><strong><?= htmlspecialchars($student['name']) ?></strong></p>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-6">
                                <p class="text-muted mb-1"><small><i class="icon-mail"></i> Email</small></p>
                                <p class="mb-0"><?= htmlspecialchars($student['email']) ?></p>
                            </div>
                            <div class="col-6">
                                <p class="text-muted mb-1"><small><i class="icon-wallet"></i> Balance</small></p>
                                <p class="mb-0 text-success"><strong>UGX <?= number_format($student['balance'] ?? 0, 0) ?></strong></p>
                            </div>
                        </div>
                        
                        <?php if ($qr_exists && $student['qr_status'] == 'active'): ?>
                            <div class="qr-code-container">
                                <p class="text-muted mb-3"><i class="icon-qr-code"></i> Student QR Code</p>
                                <img src="<?= $qr_file ?>?<?= time() ?>" alt="QR Code" class="img-fluid" style="max-width: 300px;">
                                <p class="mt-3 mb-0">
                                    <span class="badge qr-badge qr-badge-success">
                                        <i class="icon-check-circle"></i> Active
                                    </span>
                                </p>
                            </div>
                            
                            <div class="mt-4">
                                <p class="text-muted mb-2"><small><i class="icon-key"></i> QR Code ID</small></p>
                                <code style="font-size: 0.9rem; background: var(--qr-gray-100); padding: 0.5rem 1rem; border-radius: var(--qr-radius-md); display: block;">
                                    <?= htmlspecialchars($student['qr_string']) ?>
                                </code>
                            </div>
                        <?php else: ?>
                            <div class="alert qr-alert qr-alert-warning">
                                <i class="icon-alert-triangle"></i>
                                No active QR code found for this student.
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2 mt-4">
                            <?php if ($qr_exists && $student['qr_status'] == 'active'): ?>
                                <button onclick="window.print()" class="btn qr-btn-primary">
                                    <i class="icon-printer"></i> Print QR Code
                                </button>
                            <?php endif; ?>
                            <a href="manage_students.php" class="btn qr-btn-secondary">
                                <i class="icon-arrow-left"></i> Back to Students
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    .qr-code-container, .qr-code-container * {
        visibility: visible;
    }
    .qr-code-container {
        position: absolute;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
    }
}
</style>

<?php include '../includes/footer.php'; ?>
