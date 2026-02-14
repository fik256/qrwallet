<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$message = '';
$error = '';

// Handle add school
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_school'])) {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $email = trim($_POST['contact_email']);

    if (empty($name) || empty($address) || empty($email)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $stmt = $conn->prepare("INSERT INTO schools (name, address, contact_email) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $address, $email);
        if ($stmt->execute()) {
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> School added successfully.</div>';
        } else {
            $error = 'Error adding school.';
        }
    }
}

// Fetch all schools
$schools = $conn->query("SELECT * FROM schools ORDER BY id DESC");

$page_title = 'Manage Schools - QR WALLET';
$navbar_title = 'QR WALLET - System Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'manage_schools.php', 'label' => 'Schools', 'icon' => 'icon-school'],
    ['url' => 'manage_users.php', 'label' => 'Users', 'icon' => 'icon-users'],
    ['url' => 'float_management.php', 'label' => 'Float', 'icon' => 'icon-coins'],
    ['url' => 'reports.php', 'label' => 'Reports', 'icon' => 'icon-bar-chart'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container-fluid">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-school"></i>
            Manage Schools
        </h1>
        
        <?php if ($error): ?>
            <div class="alert qr-alert qr-alert-danger qr-fade-in">
                <i class="icon-alert-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <?= $message ?>
        <?php endif; ?>
        
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-plus-circle"></i> Add New School
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-school"></i> School Name
                                </label>
                                <input type="text" name="name" class="form-control qr-input" 
                                       placeholder="Enter school name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-map-pin"></i> Address
                                </label>
                                <textarea name="address" class="form-control qr-input" 
                                          rows="3" placeholder="Enter school address" required></textarea>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-mail"></i> Contact Email
                                </label>
                                <input type="email" name="contact_email" class="form-control qr-input" 
                                       placeholder="contact@school.com" required>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="add_school" class="btn qr-btn-success">
                                    <i class="icon-plus"></i> Add School
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="icon-list"></i> Existing Schools</span>
                        <span class="badge qr-badge qr-badge-info"><?= $schools->num_rows ?> Schools</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table qr-table mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="icon-hash"></i> ID</th>
                                        <th><i class="icon-school"></i> Name</th>
                                        <th><i class="icon-map-pin"></i> Address</th>
                                        <th><i class="icon-mail"></i> Contact</th>
                                        <th><i class="icon-activity"></i> Status</th>
                                        <th><i class="icon-settings"></i> Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($schools->num_rows == 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted">
                                                <i class="icon-inbox" style="font-size: 3rem;"></i><br>
                                                No schools found
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php while($school = $schools->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $school['id'] ?></td>
                                            <td><strong><?= htmlspecialchars($school['name']) ?></strong></td>
                                            <td><?= htmlspecialchars($school['address']) ?></td>
                                            <td><?= htmlspecialchars($school['contact_email']) ?></td>
                                            <td>
                                                <?php if($school['status'] == 'active'): ?>
                                                    <span class="badge qr-badge qr-badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge qr-badge qr-badge-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="create_school_admin.php?school_id=<?= $school['id'] ?>" 
                                                       class="btn btn-outline-success" title="Create Admin">
                                                        <i class="icon-user-plus"></i>
                                                    </a>
                                                    <a href="edit_school.php?id=<?= $school['id'] ?>" 
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="icon-edit"></i>
                                                    </a>
                                                    <a href="toggle_school.php?id=<?= $school['id'] ?>&status=<?= $school['status'] ?>" 
                                                       class="btn btn-outline-secondary" title="Toggle Status">
                                                        <i class="icon-power"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
