<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$id = $_GET['id'] ?? 0;
$current = $_GET['status'] ?? 'active';
$new = ($current == 'active') ? 'inactive' : 'active';

$stmt = $conn->prepare("UPDATE schools SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new, $id);
$stmt->execute();

header('Location: manage_schools.php');
exit;