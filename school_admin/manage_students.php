<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// Handle search
$search = $_GET['search'] ?? '';
$students = $conn->prepare("
    SELECT u.*, w.balance, q.qr_string, q.status as card_status
    FROM users u
    LEFT JOIN wallets w ON u.id = w.user_id
    LEFT JOIN qr_codes q ON u.id = q.student_id AND q.status = 'active'
    WHERE u.role = 'student' AND u.school_id = ?
    AND (u.name LIKE ? OR u.email LIKE ?)
    ORDER BY u.id DESC
");
$search_param = "%$search%";
$students->bind_param("iss", $school_id, $search_param, $search_param);
$students->execute();
$result = $students->get_result();

$total_students = $result->num_rows;

$page_title = 'Manage Students - QR WALLET';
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
    <div class="container-fluid">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-users"></i>
            Manage Students
        </h1>
        
        <?php if($message): ?>
            <div class="alert qr-alert qr-alert-info qr-fade-in">
                <i class="icon-info"></i> <?= $message ?>
            </div>
        <?php endif; ?>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <a href="add_student.php" class="btn qr-btn-success">
                    <i class="icon-user-plus"></i> Add New Student
                </a>
            </div>
            <div class="col-md-6">
                <form method="get" class="d-flex gap-2">
                    <input type="text" name="search" placeholder="Search by name or email" 
                           value="<?= htmlspecialchars($search) ?>" class="form-control qr-input">
                    <button type="submit" class="btn qr-btn-primary">
                        <i class="icon-search"></i> Search
                    </button>
                    <?php if($search): ?>
                        <a href="manage_students.php" class="btn qr-btn-secondary">
                            <i class="icon-x"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <div class="card qr-card qr-fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="icon-list"></i> Students List</span>
                <span class="badge qr-badge qr-badge-info"><?= $total_students ?> Students</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table qr-table mb-0">
                        <thead>
                            <tr>
                                <th><i class="icon-hash"></i> QRW Code</th>
                                <th><i class="icon-user"></i> Name</th>
                                <th><i class="icon-mail"></i> Email</th>
                                <th><i class="icon-wallet"></i> Balance</th>
                                <th><i class="icon-credit-card"></i> Card Status</th>
                                <th><i class="icon-qr-code"></i> QR Code</th>
                                <th><i class="icon-settings"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($result->num_rows == 0): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="icon-inbox" style="font-size: 3rem;"></i><br>
                                        No students found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $result->data_seek(0); ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($row['user_code'] ?? 'N/A') ?></code></td>
                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><strong class="text-success">UGX <?= number_format($row['balance'] ?? 0, 0) ?></strong></td>
                                    <td>
                                        <?php if($row['card_status'] == 'active'): ?>
                                            <span class="badge qr-badge qr-badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge qr-badge qr-badge-secondary">No Card</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($row['qr_string']): ?>
                                            <a href="view_qr.php?student_id=<?= $row['id'] ?>" class="btn btn-sm qr-btn-primary">
                                                <i class="icon-qr-code"></i> View
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">No QR</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_student.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary" title="Edit">
                                                <i class="icon-edit"></i>
                                            </a>
                                            <?php if($row['card_status'] == 'active'): ?>
                                                <a href="disable_card.php?student_id=<?= $row['id'] ?>" class="btn btn-outline-warning" 
                                                   onclick="return confirm('Disable this student card?')" title="Disable Card">
                                                    <i class="icon-shield-off"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="reset_student_pin.php?id=<?= $row['id'] ?>" class="btn btn-outline-info" title="Reset PIN">
                                                <i class="icon-key"></i>
                                            </a>
                                            <a href="delete_student.php?id=<?= $row['id'] ?>" class="btn btn-outline-danger" title="Delete Student">
                                                <i class="icon-trash-2"></i>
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

<?php include '../includes/footer.php'; ?>
