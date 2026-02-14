<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$agent_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'];

// Verify agent belongs to this school
$agent = $conn->query("
    SELECT u.*, a.outlet_name 
    FROM users u 
    JOIN agents a ON u.id = a.user_id 
    WHERE u.id = $agent_id AND u.school_id = $school_id AND u.role='agent'
")->fetch_assoc();

if (!$agent) {
    $_SESSION['message'] = 'Agent not found or unauthorized.';
    header('Location: manage_agents.php');
    exit;
}

// Handle confirmation
if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    $conn->begin_transaction();
    try {
        $conn->query("DELETE FROM agents WHERE user_id = $agent_id");
        $conn->query("DELETE FROM wallets WHERE user_id = $agent_id");
        $conn->query("DELETE FROM qr_codes WHERE student_id = $agent_id");
        $conn->query("DELETE FROM float_requests WHERE requester_id = $agent_id");
        $conn->query("DELETE FROM users WHERE id = $agent_id");
        $conn->commit();
        
        // Remove QR code image
        $file = __DIR__ . '/../qrcodes/agent_' . $agent_id . '.png';
        if (file_exists($file)) unlink($file);
        
        $_SESSION['message'] = 'Agent "' . htmlspecialchars($agent['name']) . '" deleted successfully.';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = 'Error deleting agent.';
    }
    header('Location: manage_agents.php');
    exit;
}

$page_title = 'Delete Agent - QR WALLET';
$navbar_title = 'QR WALLET - School Admin (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'manage_agents.php', 'label' => 'Agents', 'icon' => 'icon-user-check'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-trash-2"></i>
            Delete Agent
        </h1>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header bg-danger text-white">
                        <i class="icon-alert-triangle"></i> Confirm Deletion
                    </div>
                    <div class="card-body">
                        <div class="alert qr-alert qr-alert-danger mb-4">
                            <i class="icon-alert-triangle"></i> <strong>Warning:</strong> This will permanently delete the agent and all associated data.
                        </div>
                        
                        <div class="mb-4">
                            <p><strong>Name:</strong> <?= htmlspecialchars($agent['name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($agent['email']) ?></p>
                            <p><strong>Outlet:</strong> <?= htmlspecialchars($agent['outlet_name']) ?></p>
                            <p class="mb-0"><strong>QRW Code:</strong> <?= htmlspecialchars($agent['user_code'] ?? 'N/A') ?></p>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="?id=<?= $agent_id ?>&confirm=yes" class="btn btn-danger btn-lg">
                                <i class="icon-trash-2"></i> Yes, Delete Agent
                            </a>
                            <a href="manage_agents.php" class="btn qr-btn-secondary">
                                <i class="icon-arrow-left"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
