<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$student_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'];

// Verify student belongs to this school
$student = $conn->query("SELECT * FROM users WHERE id = $student_id AND school_id = $school_id AND role='student'")->fetch_assoc();
if (!$student) {
    $_SESSION['message'] = 'Student not found or unauthorized.';
    header('Location: manage_students.php');
    exit;
}

// Handle confirmation
if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    $conn->begin_transaction();
    try {
        $conn->query("DELETE FROM wallets WHERE user_id = $student_id");
        $conn->query("DELETE FROM qr_codes WHERE student_id = $student_id");
        $conn->query("DELETE FROM parent_student WHERE student_id = $student_id");
        $conn->query("DELETE FROM users WHERE id = $student_id");
        $conn->commit();
        
        // Remove QR code image
        $file = __DIR__ . '/../qrcodes/student_' . $student_id . '.png';
        if (file_exists($file)) unlink($file);
        
        $_SESSION['message'] = 'Student "' . htmlspecialchars($student['name']) . '" deleted successfully.';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = 'Error deleting student.';
    }
    header('Location: manage_students.php');
    exit;
}

$page_title = 'Delete Student - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'manage_students.php', 'label' => 'Students', 'icon' => 'icon-users'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-trash-2"></i>
            Delete Student
        </h1>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header bg-danger text-white">
                        <i class="icon-alert-triangle"></i> Confirm Deletion
                    </div>
                    <div class="card-body">
                        <div class="alert qr-alert qr-alert-danger mb-4">
                            <i class="icon-alert-triangle"></i> <strong>Warning:</strong> This will permanently delete the student and all associated data (wallet, QR codes).
                        </div>
                        
                        <div class="mb-4">
                            <p><strong>Name:</strong> <?= htmlspecialchars($student['name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($student['email']) ?></p>
                            <p class="mb-0"><strong>QRW Code:</strong> <?= htmlspecialchars($student['user_code'] ?? 'N/A') ?></p>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="?id=<?= $student_id ?>&confirm=yes" class="btn btn-danger btn-lg">
                                <i class="icon-trash-2"></i> Yes, Delete Student
                            </a>
                            <a href="manage_students.php" class="btn qr-btn-secondary">
                                <i class="icon-arrow-left"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
