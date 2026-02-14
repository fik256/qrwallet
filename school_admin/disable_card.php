<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$school_id = $_SESSION['school_id'];

if ($student_id <= 0) {
    $_SESSION['message'] = 'Invalid student ID.';
    header('Location: manage_students.php');
    exit;
}

// Verify student belongs to this school and is a student
$check = $conn->prepare("SELECT id FROM users WHERE id = ? AND school_id = ? AND role = 'student'");
$check->bind_param("ii", $student_id, $school_id);
$check->execute();
$check->store_result();

if ($check->num_rows == 0) {
    $_SESSION['message'] = 'Unauthorized or student not found.';
    header('Location: manage_students.php');
    exit;
}

// Begin transaction
$conn->begin_transaction();

try {
    // Get the current active QR code ID (if any)
    $qr_result = $conn->query("SELECT id FROM qr_codes WHERE student_id = $student_id AND status = 'active' LIMIT 1");
    $old_qr_id = null;
    if ($qr_result->num_rows > 0) {
        $old_qr_id = $qr_result->fetch_assoc()['id'];
    }
    
    // Disable all active QR codes for this student
    $disable = $conn->prepare("UPDATE qr_codes SET status = 'disabled', disabled_at = NOW() WHERE student_id = ? AND status = 'active'");
    $disable->bind_param("i", $student_id);
    $disable->execute();
    
    // Generate new QR code
    $new_qr_string = generateStudentQR($student_id);
    if (!$new_qr_string) {
        throw new Exception("Failed to generate new QR code.");
    }
    
    // Create new QR image
    $qr_file = '../qrcodes/student_' . $student_id . '.png';
    QRcode::png($new_qr_string, $qr_file, QR_ECLEVEL_L, 10);
    
    // Log the card disable (if there was an old card)
    if ($old_qr_id) {
        $admin_id = $_SESSION['user_id'];
        $log = $conn->prepare("INSERT INTO card_disable_log (card_id, disabled_by, disabled_by_role, reason) VALUES (?, ?, 'school_admin', 'Lost card replacement')");
        $log->bind_param("ii", $old_qr_id, $admin_id);
        $log->execute();
    }
    
    $conn->commit();
    $_SESSION['message'] = 'Card disabled and new card generated successfully.';
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['message'] = 'Error: ' . $e->getMessage();
}

header('Location: manage_students.php');
exit;