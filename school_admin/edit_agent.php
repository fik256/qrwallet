<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$agent_user_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'];

// Verify agent belongs to this school
$agent = $conn->query("
    SELECT u.*, a.outlet_name, a.float_balance 
    FROM users u 
    JOIN agents a ON u.id = a.user_id 
    WHERE u.id = $agent_user_id AND u.school_id = $school_id AND u.role='agent'
")->fetch_assoc();
if (!$agent) {
    die('Agent not found');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $outlet = trim($_POST['outlet']);

    if (empty($name) || empty($email) || empty($outlet)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Update users table
        $stmt1 = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmt1->bind_param("ssi", $name, $email, $agent_user_id);
        // Update agents table
        $stmt2 = $conn->prepare("UPDATE agents SET outlet_name = ? WHERE user_id = ?");
        $stmt2->bind_param("si", $outlet, $agent_user_id);

        if ($stmt1->execute() && $stmt2->execute()) {
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Agent updated successfully.</div>';
            // Refresh
            $agent = $conn->query("SELECT u.*, a.outlet_name, a.float_balance FROM users u JOIN agents a ON u.id = a.user_id WHERE u.id = $agent_user_id")->fetch_assoc();
        } else {
            $error = 'Error updating agent.';
        }
    }
}

$page_title = 'Edit Agent - QR WALLET';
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
            Edit Agent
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
                        <i class="icon-user-check"></i> Agent: <?= htmlspecialchars($agent['name']) ?>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Full Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($agent['name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Email Address
                                </label>
                                <input type="email" name="email" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($agent['email']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-store"></i> Outlet Name
                                </label>
                                <input type="text" name="outlet" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($agent['outlet_name']) ?>" required>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-coins"></i> Current Float Balance
                                </label>
                                <input type="text" class="form-control qr-input" 
                                       value="UGX <?= number_format($agent['float_balance'], 0) ?>" readonly>
                                <small class="text-muted">Float balance cannot be edited directly. Use float management.</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-check"></i> Update Agent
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
