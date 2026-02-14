<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
requireRole('system_admin');

$request_id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

$req = $conn->query("SELECT * FROM float_requests WHERE id = $request_id")->fetch_assoc();
if (!$req || $req['status'] != 'pending') {
    die('Invalid request');
}

if ($action == 'approve') {
    $amount = $req['amount'];
    $system_admin_id = $_SESSION['user_id'];
    $school_admin_id = $req['requester_id'];

    $conn->begin_transaction();
    try {
        // Credit school admin wallet
        updateWalletBalance($school_admin_id, $amount, 'add');
        // Update request
        $conn->query("UPDATE float_requests SET status='approved', approved_amount=$amount, approver_id=$system_admin_id, approval_date=NOW() WHERE id=$request_id");
        // Log transaction
        $ref = generateReference();
        logTransaction('float_transfer', $amount, 0, null, null, $school_admin_id, $system_admin_id, $ref);
        $conn->commit();
        $_SESSION['message'] = 'Float approved.';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = 'Error approving float.';
    }
} elseif ($action == 'deny') {
    $conn->query("UPDATE float_requests SET status='denied', approver_id={$_SESSION['user_id']}, approval_date=NOW() WHERE id=$request_id");
    $_SESSION['message'] = 'Request denied.';
}

header('Location: float_management.php');
exit;