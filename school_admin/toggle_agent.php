<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('school_admin');

$agent_id = $_GET['id'] ?? 0;
$current_status = $_GET['status'] ?? 'active';
$school_id = $_SESSION['school_id'];

// Verify agent belongs to school
$check = $conn->query("SELECT id FROM users WHERE id = $agent_id AND school_id = $school_id AND role='agent'");
if ($check->num_rows == 0) {
    die('Unauthorized');
}

$new_status = ($current_status == 'active') ? 'disabled' : 'active';
$stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new_status, $agent_id);
$stmt->execute();

header('Location: manage_agents.php');
exit;