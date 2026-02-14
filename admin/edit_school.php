<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$id = $_GET['id'] ?? 0;
$message = '';
$error = '';

// Fetch school data
$school = $conn->query("SELECT * FROM schools WHERE id = $id")->fetch_assoc();
if (!$school) {
    die('School not found');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $email = trim($_POST['contact_email']);
    $status = $_POST['status'];

    if (empty($name) || empty($address) || empty($email)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $stmt = $conn->prepare("UPDATE schools SET name=?, address=?, contact_email=?, status=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $address, $email, $status, $id);
        if ($stmt->execute()) {
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> School updated successfully.</div>';
            // Refresh data
            $school = $conn->query("SELECT * FROM schools WHERE id = $id")->fetch_assoc();
        } else {
            $error = 'Error updating school.';
        }
    }
}

$page_title = 'Edit School - QR WALLET';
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
            <i class="icon-edit"></i>
            Edit School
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
                        <i class="icon-school"></i> School: <?= htmlspecialchars($school['name']) ?>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-school"></i> School Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($school['name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-map-pin"></i> Address
                                </label>
                                <textarea name="address" class="form-control qr-input" 
                                          rows="3" required><?= htmlspecialchars($school['address']) ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Contact Email
                                </label>
                                <input type="email" name="contact_email" class="form-control qr-input" 
                                       value="<?= htmlspecialchars($school['contact_email']) ?>" required>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-activity"></i> Status
                                </label>
                                <select name="status" class="form-select qr-select">
                                    <option value="active" <?= $school['status']=='active'?'selected':'' ?>>Active</option>
                                    <option value="inactive" <?= $school['status']=='inactive'?'selected':'' ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-check"></i> Update School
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
