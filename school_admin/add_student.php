<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$message = '';
$error = '';

// Get school email to auto-fill
$school_email = getSchoolEmail($school_id);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    // Use the email from form (editable, pre-filled with school email)
    $email = trim($_POST['email'] ?? $school_email);
    
    // Basic validation
    if (empty($name)) {
        $error = 'Student name is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Default password and PIN
        $password = hashPassword('Student@123');
        $pin = hashPassword('1234');
        
        $conn->begin_transaction();
        try {
            // Generate unique QRW code
            $user_code = generateUserCode();
            
            // Insert user as student
            $stmt = $conn->prepare("INSERT INTO users (school_id, name, email, password, pin, role, user_code) VALUES (?, ?, ?, ?, ?, 'student', ?)");
            $stmt->bind_param("isssss", $school_id, $name, $email, $password, $pin, $user_code);
            $stmt->execute();
            $student_id = $stmt->insert_id;
            
            // Create wallet
            $wallet_stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, account_type) VALUES (?, 0, 'student')");
            $wallet_stmt->bind_param("i", $student_id);
            $wallet_stmt->execute();
            
            // Generate QR code
            $qr_string = generateStudentQR($student_id);
            
            // Create QR code image
            $qr_success = createQRCodeImage($student_id, $qr_string, 'student');
            
            $conn->commit();
            
            if ($qr_success) {
                $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Student added successfully! QR code generated.<br><strong>Student QRW Code: ' . $user_code . '</strong><br><small>The student uses this QRW code and password <code>Student@123</code> to log in.</small></div>';
            } else {
                $message = '<div class="alert qr-alert qr-alert-warning"><i class="icon-alert-triangle"></i> Student added but QR generation failed. Please enable GD library in PHP and restart Apache.<br><strong>Student QRW Code: ' . $user_code . '</strong></div>';
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error adding student: ' . $e->getMessage();
        }
    }
}

$page_title = 'Add Student - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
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
            <i class="icon-user-plus"></i>
            Add New Student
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
                        <i class="icon-user-round"></i> Student Information
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Full Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       placeholder="Enter student's full name" required 
                                       value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Student Email
                                </label>
                                <input type="email" name="email" class="form-control qr-input" 
                                       value="<?= htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : $school_email) ?>">
                                <small class="text-muted">Pre-filled with school email. You can change it if the student has a personal email.</small>
                            </div>
                            
                            <div class="alert qr-alert qr-alert-info mb-4">
                                <i class="icon-info"></i>
                                <strong>Default Credentials:</strong><br>
                                Password: <code>Student@123</code><br>
                                PIN: <code>1234</code><br>
                                <small class="text-muted">Student must change these after first login</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-plus-circle"></i> Add Student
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
