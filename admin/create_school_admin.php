<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$school_id = $_GET['school_id'] ?? 0;
$message = '';
$error = '';

// Verify school exists
$school = $conn->query("SELECT * FROM schools WHERE id = $school_id")->fetch_assoc();
if (!$school) {
    die('School not found');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $pin = $_POST['pin'];

    if (empty($name) || empty($email) || empty($password) || empty($pin)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($pin) != 4 || !ctype_digit($pin)) {
        $error = 'PIN must be exactly 4 digits.';
    } else {
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $error = 'Email already exists.';
        } else {
            $hashed_password = hashPassword($password);
            $hashed_pin = hashPassword($pin);
            
            $conn->begin_transaction();
            try {
                // Generate unique QRW code
                $user_code = generateUserCode();
                
                $stmt = $conn->prepare("INSERT INTO users (school_id, name, email, password, pin, role, user_code) VALUES (?, ?, ?, ?, ?, 'school_admin', ?)");
                $stmt->bind_param("isssss", $school_id, $name, $email, $hashed_password, $hashed_pin, $user_code);
                $stmt->execute();
                $admin_id = $stmt->insert_id;
                
                // Create wallet for school admin
                $wallet_stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, account_type) VALUES (?, 0, 'school')");
                $wallet_stmt->bind_param("i", $admin_id);
                $wallet_stmt->execute();
                
                // Generate QR code for school admin
                $qr_string = generateUserQR($admin_id);
                $qr_success = createQRCodeImage($admin_id, $qr_string, 'school_admin');
                
                $conn->commit();
                if ($qr_success) {
                    $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> School admin created successfully! QR code generated.<br><strong>Admin QRW Code: ' . $user_code . '</strong></div>';
                } else {
                    $message = '<div class="alert qr-alert qr-alert-warning"><i class="icon-alert-triangle"></i> School admin created but QR generation failed. Please enable GD library.<br><strong>Admin QRW Code: ' . $user_code . '</strong></div>';
                }
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error creating admin: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Create School Admin - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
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
            <i class="icon-user-plus"></i>
            Create School Admin
        </h1>
        
        <div class="alert qr-alert qr-alert-info mb-4">
            <i class="icon-school"></i>
            <strong>School:</strong> <?= htmlspecialchars($school['name']) ?>
        </div>
        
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
                        <i class="icon-user-cog"></i> Admin Account Details
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Full Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       placeholder="Enter admin's full name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Email Address
                                </label>
                                <input type="email" name="email" class="form-control qr-input" 
                                       placeholder="admin@example.com" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-lock"></i> Password
                                </label>
                                <input type="password" name="password" class="form-control qr-input" 
                                       placeholder="Enter secure password" required minlength="6">
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-key"></i> PIN (4 digits)
                                </label>
                                <input type="password" name="pin" class="form-control qr-input" 
                                       placeholder="Enter 4-digit PIN" required maxlength="4" pattern="\d{4}">
                                <small class="text-muted">Must be exactly 4 digits</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-user-plus"></i> Create Admin
                                </button>
                                <a href="manage_schools.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Schools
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
