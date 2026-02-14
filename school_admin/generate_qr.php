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

// Verify student belongs to this school
$check = $conn->prepare("SELECT id FROM users WHERE id = ? AND school_id = ? AND role = 'student'");
$check->bind_param("ii", $student_id, $school_id);
$check->execute();
$check->store_result();

if ($check->num_rows == 0) {
    $_SESSION['message'] = 'Unauthorized or student not found.';
    header('Location: manage_students.php');
    exit;
}

// Deactivate any existing active QR codes
$conn->query("UPDATE qr_codes SET status = 'disabled', disabled_at = NOW() WHERE student_id = $student_id AND status = 'active'");

// Generate new QR code
$qr_string = generateStudentQR($student_id);
if ($qr_string) {
    // Create QR code image using safe function
    $qr_success = createQRCodeImage($student_id, $qr_string, 'student');
    if ($qr_success) {
        $_SESSION['message'] = 'QR code generated successfully.';
    } else {
        $_SESSION['message'] = 'QR record created but image generation failed. Enable GD library in PHP.';
    }
} else {
    $_SESSION['message'] = 'Failed to generate QR code.';
}

header('Location: manage_students.php');
exit;
