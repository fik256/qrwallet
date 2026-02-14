<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('parent');

$parent_id = $_SESSION['user_id'];

// Get linked students
$students = $conn->query("
    SELECT u.*, w.balance 
    FROM parent_student ps
    JOIN users u ON ps.student_id = u.id
    LEFT JOIN wallets w ON u.id = w.user_id
    WHERE ps.parent_id = $parent_id
");

$page_title = 'Parent Dashboard - QR WALLET';
$navbar_title = 'QR WALLET - Parent (' . htmlspecialchars($_SESSION['name']) . ')';
$nav_items = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'icon-layout-dashboard'],
    ['url' => 'deposit.php', 'label' => 'Deposit', 'icon' => 'icon-plus-circle'],
    ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-users"></i>
            Your Children
        </h1>
        
        <div class="row g-4">
            <?php $students->data_seek(0); ?>
            <?php while($student = $students->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header d-flex align-items-center gap-2">
                        <i class="icon-user-round"></i>
                        <?= htmlspecialchars($student['name']) ?>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <p class="text-muted mb-1"><small><i class="icon-mail"></i> Email</small></p>
                            <p class="mb-0"><?= htmlspecialchars($student['email']) ?></p>
                        </div>
                        <div class="mb-3">
                            <p class="text-muted mb-1"><small><i class="icon-wallet"></i> Balance</small></p>
                            <p class="h4 text-success mb-0">UGX <?= number_format($student['balance'] ?? 0, 0) ?></p>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="history.php?student_id=<?= $student['id'] ?>" class="btn qr-btn-secondary btn-sm">
                                <i class="icon-clock"></i> View History
                            </a>
                            <a href="deposit.php?student_id=<?= $student['id'] ?>" class="btn qr-btn-success btn-sm">
                                <i class="icon-plus-circle"></i> Deposit Money
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>