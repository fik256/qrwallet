<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$user_id = $_GET['id'] ?? 0;
$message = '';
$error = '';

// Fetch user data
$user = $conn->query("
    SELECT u.*, s.name as school_name 
    FROM users u 
    LEFT JOIN schools s ON u.school_id = s.id 
    WHERE u.id = $user_id
")->fetch_assoc();

if (!$user) {
    die('User not found');
}

// Get all schools for dropdown
$schools = $conn->query("SELECT id, name FROM schools WHERE status='active' ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $school_id = $_POST['school_id'] ?: null;
    $status = $_POST['status'];

    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, school_id=?, status=? WHERE id=?");
        $stmt->bind_param("sssisi", $name, $email, $role, $school_id, $status, $user_id);
        if ($stmt->execute()) {
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> User updated successfully.</div>';
            // Refresh data
            $user = $conn->query("SELECT u.*, s.name as school_name FROM users u LEFT JOIN schools s ON u.school_id = s.id WHERE u.id = $user_id")->fetch_assoc();
        } else {
            $error = 'Error updating user.';
        }
    }
}

$page_title = 'Edit User - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'manage_users.php', 'label' => 'Users', 'icon' => 'icon-users'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-edit"></i>
            Edit User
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
                        <i class="icon-user-round"></i> <?= htmlspecialchars($user['name']) ?>
                        <span class="badge qr-badge qr-badge-info ms-2"><?= htmlspecialchars($user['user_code'] ?? 'N/A') ?></span>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-hash"></i> QRW Code
                                </label>
                                <input type="text" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($user['user_code'] ?? 'N/A') ?>" readonly disabled>
                                <small class="text-muted">QRW codes cannot be changed</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Full Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Email Address
                                </label>
                                <input type="email" name="email" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-shield"></i> Role
                                </label>
                                <select name="role" class="form-select qr-select">
                                    <option value="system_admin" <?= $user['role']=='system_admin'?'selected':'' ?>>System Admin</option>
                                    <option value="school_admin" <?= $user['role']=='school_admin'?'selected':'' ?>>School Admin</option>
                                    <option value="agent" <?= $user['role']=='agent'?'selected':'' ?>>Agent</option>
                                    <option value="student" <?= $user['role']=='student'?'selected':'' ?>>Student</option>
                                    <option value="parent" <?= $user['role']=='parent'?'selected':'' ?>>Parent</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-school"></i> School
                                </label>
                                <select name="school_id" class="form-select qr-select">
                                    <option value="">No School (System Admin)</option>
                                    <?php $schools->data_seek(0); ?>
                                    <?php while($s = $schools->fetch_assoc()): ?>
                                    <option value="<?= $s['id'] ?>" <?= $user['school_id']==$s['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($s['name']) ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-activity"></i> Status
                                </label>
                                <select name="status" class="form-select qr-select">
                                    <option value="active" <?= $user['status']=='active'?'selected':'' ?>>Active</option>
                                    <option value="disabled" <?= $user['status']=='disabled'?'selected':'' ?>>Disabled</option>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-check"></i> Update User
                                </button>
                                <a href="manage_users.php" class="btn qr-btn-secondary">
                                    <i class="icon-arrow-left"></i> Back to Users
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
