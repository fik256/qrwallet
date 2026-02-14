<?php
require_once __DIR__ . '/../config.php';

// Function to hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Function to generate a unique reference
function generateReference() {
    return 'TXN' . time() . rand(100, 999);
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// Function to check role
function requireRole($role) {
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit;
    }
}

// Function to get user details
function getUser($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get wallet balance
function getWalletBalance($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT balance FROM wallets WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['balance'];
    }
    return 0;
}

// Function to update wallet balance (with transaction)
function updateWalletBalance($user_id, $amount, $operation = 'add') {
    global $conn;
    $current = getWalletBalance($user_id);
    $new_balance = ($operation == 'add') ? $current + $amount : $current - $amount;
    $stmt = $conn->prepare("UPDATE wallets SET balance = ? WHERE user_id = ?");
    $stmt->bind_param("di", $new_balance, $user_id);
    return $stmt->execute();
}

// Function to log transaction
function logTransaction($type, $amount, $fee, $student_id, $agent_id, $school_admin_id, $system_admin_id, $reference) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO transactions (type, amount, fee, student_id, agent_id, school_admin_id, system_admin_id, reference) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sddiiiis", $type, $amount, $fee, $student_id, $agent_id, $school_admin_id, $system_admin_id, $reference);
    return $stmt->execute();
}

// Function to verify PIN (for students, agents, school admins)
function verifyPin($user_id, $pin) {
    global $conn;
    $stmt = $conn->prepare("SELECT pin FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return password_verify($pin, $row['pin']);
    }
    return false;
}

// Function to generate QR code for a student
function generateStudentQR($student_id) {
    global $conn;
    // Generate unique string
    $qr_string = uniqid('QR', true) . rand(1000, 9999);
    $stmt = $conn->prepare("INSERT INTO qr_codes (student_id, qr_string) VALUES (?, ?)");
    $stmt->bind_param("is", $student_id, $qr_string);
    if ($stmt->execute()) {
        return $qr_string;
    }
    return false;
}

// Function to generate QR code for any user (school admin, agent, etc.)
// Uses the student_id column to store any user_id
function generateUserQR($user_id) {
    global $conn;
    // Deactivate any existing active QR codes for this user
    $conn->query("UPDATE qr_codes SET status = 'disabled', disabled_at = NOW() WHERE student_id = $user_id AND status = 'active'");
    // Generate unique string
    $qr_string = uniqid('QR', true) . rand(1000, 9999);
    $stmt = $conn->prepare("INSERT INTO qr_codes (student_id, qr_string) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $qr_string);
    if ($stmt->execute()) {
        return $qr_string;
    }
    return false;
}

// Function to create QR code image file for a user
function createQRCodeImage($user_id, $qr_string, $prefix = 'user') {
    // Ensure qrcodes directory exists
    $qr_dir = __DIR__ . '/../qrcodes';
    if (!file_exists($qr_dir)) {
        mkdir($qr_dir, 0777, true);
    }
    
    $qr_file = $qr_dir . '/' . $prefix . '_' . $user_id . '.png';
    
    try {
        if (function_exists('imagecreate')) {
            QRcode::png($qr_string, $qr_file, QR_ECLEVEL_L, 10);
            return true;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

// Function to get student ID from QR string
function getStudentIdFromQR($qr_string) {
    global $conn;
    $stmt = $conn->prepare("SELECT student_id FROM qr_codes WHERE qr_string = ? AND status = 'active'");
    $stmt->bind_param("s", $qr_string);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['student_id'];
    }
    return false;
}

// Function to get user ID from QR string (generic version)
function getUserIdFromQR($qr_string) {
    return getStudentIdFromQR($qr_string); // Same logic, student_id stores user_id
}

// Function to generate a unique QRW user code (QRW + 7 digits)
function generateUserCode($conn_param = null) {
    global $conn;
    $db = $conn_param ?? $conn;
    $max_attempts = 100;
    for ($i = 0; $i < $max_attempts; $i++) {
        $digits = str_pad(mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
        $code = 'QRW' . $digits;
        $check = $db->prepare("SELECT id FROM users WHERE user_code = ?");
        $check->bind_param("s", $code);
        $check->execute();
        $check->store_result();
        if ($check->num_rows == 0) {
            return $code;
        }
    }
    return 'QRW' . substr(time(), -7);
}

// Function to get user by QRW code
function getUserByCode($user_code) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_code = ?");
    $stmt->bind_param("s", $user_code);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Function to get school email for a given school
function getSchoolEmail($school_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT contact_email FROM schools WHERE id = ?");
    $stmt->bind_param("i", $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['contact_email'];
    }
    return '';
}
?>