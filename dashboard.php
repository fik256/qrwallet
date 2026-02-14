<?php
require_once 'config.php';
require_once 'includes/functions.php';
requireLogin();

$role = $_SESSION['role'];

switch ($role) {
    case 'system_admin':
        header('Location: admin/dashboard.php');
        break;
    case 'school_admin':
        header('Location: school_admin/dashboard.php');
        break;
    case 'agent':
        header('Location: agent/dashboard.php');
        break;
    case 'student':
        header('Location: student/dashboard.php');
        break;
    case 'parent':
        header('Location: parent/dashboard.php');
        break;
    default:
        echo 'Invalid role';
        exit;
}
?>