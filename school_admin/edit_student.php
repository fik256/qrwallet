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
    die('Student not found');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email'] ?? '');

    if (empty($name)) {
        $error = 'Student name is required.';
    } else {
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $email, $student_id);
        if ($stmt->execute()) {
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Student updated successfully.</div>';
            // Refresh student data
            $student = $conn->query("SELECT * FROM users WHERE id = $student_id")->fetch_assoc();
        } else {
            $error = 'Error updating student.';
        }
    }
}

$page_title = 'Edit Student - QR WALLET';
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
            <i class="icon-edit"></i>
            Edit Student
        </h1>
        
        <?php if ($error): ?>
            <div class="alert qr-alert qr-alert-danger qr-fade-in">
                <i class="icon-alert-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <?= $message ?>
        <?php endif; ?>
        
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-user-round"></i> Student: <?= htmlspecialchars($student['name']) ?>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-hash"></i> QRW Code
                                </label>
                                <input type="text" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($student['user_code'] ?? 'N/A') ?>" readonly disabled>
                                <small class="text-muted">This is the student's login QRW code</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Full Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($student['name']) ?>" required>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Email
                                </label>
                                <input type="email" name="email" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($student['email']) ?>">
                                <small class="text-muted">Student's email address (editable)</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-check"></i> Update Student
                                </button>
                                <a href="manage_students.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Students
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
