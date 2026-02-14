<?php
require_once 'config.php';
require_once 'includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_id = trim($_POST['login_id']);
    $password = $_POST['password'];

    // Check if login_id is a QRW code, numeric student ID, or email
    if (strtoupper(substr($login_id, 0, 3)) === 'QRW' && strlen($login_id) === 10) {
        // Login by QRW user code
        $upper_code = strtoupper($login_id);
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_code = ?");
        $stmt->bind_param("s", $upper_code);
    } elseif (ctype_digit($login_id)) {
        // Login by user ID (for students who share school email)
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $login_id);
    } else {
        // Login by email (for admins, agents, parents)
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $login_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            if ($row['status'] == 'active') {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['school_id'] = $row['school_id'];
                $_SESSION['name'] = $row['name'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Your account is disabled. Contact admin.';
            }
        } else {
            $error = 'Invalid password.';
        }
    } else {
        $error = 'No user found with that ID or email.';
    }
}
?>
<?php $page_title = 'QR WALLET - Login'; ?>
<?php include 'includes/header.php'; ?>

<div class="min-vh-100 d-flex align-items-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card qr-card shadow-lg qr-fade-in">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                <i class="icon-wallet" style="font-size: 3rem; color: var(--qr-primary);"></i>
                            </div>
                            <h2 class="fw-bold mb-2" style="color: var(--qr-primary);">QR WALLET</h2>
                            <p class="text-muted mb-0">Secure School Payment System</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert qr-alert qr-alert-danger mb-4"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label qr-label">
                                    <i class="icon-user"></i> Email or Student ID
                                </label>
                <input type="text" name="login_id" class="form-control qr-input" placeholder="Enter QRW code, email, or ID number" required autofocus>
                                <small class="text-muted">Use your QRW code (e.g., QRW1234567), email, or numeric ID.</small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label qr-label">
                                    <i class="icon-lock"></i> Password
                                </label>
                                <input type="password" name="password" class="form-control qr-input" placeholder="Enter your password" required>
                            </div>
                            
                            <button type="submit" class="btn qr-btn-primary w-100 py-3">
                                <i class="icon-log-in"></i> Sign In
                            </button>
                        </form>
                        
                        <div class="mt-4 text-center">
                            <small class="text-muted">
                                <i class="icon-shield-check"></i> Secure login powered by QR WALLET
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <p class="text-white">
                        <small>&copy; <?= date('Y') ?> QR WALLET. All rights reserved.</small>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
