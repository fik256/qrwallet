<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $outlet_name = trim($_POST['outlet_name']);
    
    if (empty($name) || empty($email) || empty($outlet_name)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $error = 'Email already exists.';
        } else {
            $password = hashPassword('Agent@123');
            $pin = hashPassword('1234');
            
            $conn->begin_transaction();
            try {
                // Generate unique QRW code
                $user_code = generateUserCode();
                
                // Insert user as agent
                $stmt = $conn->prepare("INSERT INTO users (school_id, name, email, password, pin, role, user_code) VALUES (?, ?, ?, ?, ?, 'agent', ?)");
                $stmt->bind_param("isssss", $school_id, $name, $email, $password, $pin, $user_code);
                $stmt->execute();
                $user_id = $stmt->insert_id;
                
                // Create agent record
                $agent_stmt = $conn->prepare("INSERT INTO agents (user_id, outlet_name, float_balance, commission_earned, school_id) VALUES (?, ?, 0, 0, ?)");
                $agent_stmt->bind_param("isi", $user_id, $outlet_name, $school_id);
                $agent_stmt->execute();
                
                // Generate QR code for agent
                $qr_string = generateUserQR($user_id);
                $qr_success = createQRCodeImage($user_id, $qr_string, 'agent');
                
                $conn->commit();
                
                if ($qr_success) {
                    $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Agent added successfully! QR code generated.<br><strong>Agent QRW Code: ' . $user_code . '</strong></div>';
                } else {
                    $message = '<div class="alert qr-alert qr-alert-warning"><i class="icon-alert-triangle"></i> Agent added but QR generation failed. Please enable GD library in PHP.<br><strong>Agent QRW Code: ' . $user_code . '</strong></div>';
                }
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error adding agent: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Add Agent - QR WALLET';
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
            Add New Agent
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
                        <i class="icon-user-check"></i> Agent Information
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Full Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       placeholder="Enter agent's full name" required 
                                       value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Email Address
                                </label>
                                <input type="email" name="email" class="form-control qr-input" 
                                       placeholder="agent@example.com" required 
                                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-store"></i> Outlet Name
                                </label>
                                <input type="text" name="outlet_name" class="form-control qr-input" 
                                       placeholder="e.g., Main Canteen, Bursar Office" required 
                                       value="<?= isset($_POST['outlet_name']) ? htmlspecialchars($_POST['outlet_name']) : '' ?>">
                                <small class="text-muted">The location where this agent will operate</small>
                            </div>
                            
                            <div class="alert qr-alert qr-alert-info mb-4">
                                <i class="icon-info"></i>
                                <strong>Default Credentials:</strong><br>
                                Password: <code>Agent@123</code><br>
                                PIN: <code>1234</code><br>
                                <small class="text-muted">Agent must change these after first login</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-plus-circle"></i> Add Agent
                                </button>
                                <a href="manage_agents.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Agents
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
