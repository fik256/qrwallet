<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('parent');

$parent_id = $_SESSION['user_id'];
$message = '';

// Get students for dropdown
$students = $conn->query("
    SELECT u.id, u.name 
    FROM parent_student ps
    JOIN users u ON ps.student_id = u.id
    WHERE ps.parent_id = $parent_id
");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];

    // Verify student belongs to parent
    $check = $conn->query("SELECT * FROM parent_student WHERE parent_id=$parent_id AND student_id=$student_id");
    if ($check->num_rows == 0) {
        $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Unauthorized student.</div>';
    } else {
        $conn->begin_transaction();
        try {
            // Credit student wallet
            updateWalletBalance($student_id, $amount, 'add');
            // Log transaction (type cashin, no agent)
            $ref = generateReference();
            $stmt = $conn->prepare("INSERT INTO transactions (type, amount, student_id, reference) VALUES ('cashin', ?, ?, ?)");
            $stmt->bind_param("dis", $amount, $student_id, $ref);
            $stmt->execute();
            $conn->commit();
            $message = '<div class="alert qr-alert qr-alert-success"><i class="icon-check-circle"></i> Deposited UGX ' . number_format($amount, 0) . ' successfully.</div>';
        } catch (Exception $e) {
            $conn->rollback();
            $message = '<div class="alert qr-alert qr-alert-danger"><i class="icon-alert-circle"></i> Deposit failed.</div>';
        }
    }
}

$page_title = 'Deposit to Student - QR WALLET';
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
            <i class="icon-plus-circle"></i>
            Deposit to Student
        </h1>
        
        <?= $message ?>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card qr-card qr-fade-in">
                    <div class="card-header">
                        <i class="icon-wallet"></i> Deposit Form
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user-round"></i> Select Student
                                </label>
                                <select name="student_id" class="form-select qr-select" required>
                                    <option value="">Choose a student...</option>
                                    <?php $students->data_seek(0); ?>
                                    <?php while($s = $students->fetch_assoc()): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-banknote"></i> Amount (UGX)
                                </label>
                                <input type="number" step="0.01" name="amount" class="form-control qr-input" placeholder="Enter amount" required>
                                <small class="text-muted">Enter the amount you want to deposit</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn qr-btn-success">
                                    <i class="icon-check"></i> Deposit Money
                                </button>
                                <a href="dashboard.php" class="btn qr-btn-secondary">
                                    <i class="icon-x"></i> Cancel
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
