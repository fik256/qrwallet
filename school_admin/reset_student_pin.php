<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$student_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'];

// Verify student belongs to school
$check = $conn->query("SELECT id FROM users WHERE id = $student_id AND school_id = $school_id AND role='student'");
if ($check->num_rows == 0) {
    die('Unauthorized');
}

// Reset PIN to default '1234' (hashed)
$default_pin = password_hash('1234', PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET pin = ? WHERE id = ?");
$stmt->bind_param("si", $default_pin, $student_id);
$stmt->execute();

$_SESSION['message'] = 'Student PIN reset to 1234.';
header('Location: manage_students.php');
exit;