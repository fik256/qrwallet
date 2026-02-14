<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$school_id = $_SESSION['school_id'];
$agents = $conn->query("
    SELECT a.*, u.name, u.email, u.status
    FROM agents a
    JOIN users u ON a.user_id = u.id
    WHERE a.school_id = $school_id
    ORDER BY a.id DESC
");

$total_agents = $agents->num_rows;

$page_title = 'Manage Agents - QR WALLET';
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
            <i class="icon-user-check"></i>
            Manage Agents
        </h1>
        
        <div class="mb-4">
            <a href="add_agent.php" class="btn qr-btn-success">
                <i class="icon-user-plus"></i> Add New Agent
            </a>
        </div>
        
        <div class="card qr-card qr-fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="icon-list"></i> Agents List</span>
                <span class="badge qr-badge qr-badge-info"><?= $total_agents ?> Agents</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table qr-table mb-0">
                        <thead>
                            <tr>
                                <th><i class="icon-hash"></i> ID</th>
                                <th><i class="icon-user"></i> Name</th>
                                <th><i class="icon-mail"></i> Email</th>
                                <th><i class="icon-store"></i> Outlet</th>
                                <th><i class="icon-coins"></i> Float Balance</th>
                                <th><i class="icon-trending-up"></i> Commission</th>
                                <th><i class="icon-activity"></i> Status</th>
                                <th><i class="icon-settings"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($agents->num_rows == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="icon-inbox" style="font-size: 3rem;"></i><br>
                                        No agents found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $agents->data_seek(0); ?>
                                <?php while($row = $agents->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['user_id'] ?></td>
                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><?= htmlspecialchars($row['outlet_name']) ?></td>
                                    <td><strong class="text-primary">UGX <?= number_format($row['float_balance'], 0) ?></strong></td>
                                    <td><strong class="text-success">UGX <?= number_format($row['commission_earned'], 0) ?></strong></td>
                                    <td>
                                        <?php if($row['status'] == 'active'): ?>
                                            <span class="badge qr-badge qr-badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge qr-badge qr-badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_agent.php?id=<?= $row['user_id'] ?>" class="btn btn-outline-primary" title="Edit">
                                                <i class="icon-edit"></i>
                                            </a>
                                            <a href="reset_agent_pin.php?id=<?= $row['user_id'] ?>" class="btn btn-outline-info" title="Reset PIN">
                                                <i class="icon-key"></i>
                                            </a>
                                            <a href="toggle_agent.php?id=<?= $row['user_id'] ?>&status=<?= $row['status'] ?>" 
                                               class="btn btn-outline-secondary" title="Toggle Status">
                                                <i class="icon-power"></i>
                                            </a>
                                            <a href="delete_agent.php?id=<?= $row['user_id'] ?>" class="btn btn-outline-danger" title="Delete Agent">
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
