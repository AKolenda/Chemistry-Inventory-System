<?php
require_once "../../database/admin-helper.php";
check_login_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

try {
    $session_id = $_GET['session'] ?? null;
    $user = $_SESSION['username'] ?? '';

    if (!$session_id || !$user) {
        throw new Exception('Missing session ID or user');
    }

    $helper = new DatabaseHelper();

    // Verify ownership before proceeding
    $ownership = $helper->check_session_ownership($session_id, $user);
    if (!$ownership['success'] && !$ownership['isAdmin']) {
        throw new Exception('Only the person who started this reconciliation can finish it');
    }

    $helper->complete_reconciliation_session($session_id, $user);

    echo json_encode([
        'success' => true,
        'message' => 'Reconciliation completed successfully'
    ]);
} catch (Exception $e) {
    error_log("Error completing reconciliation: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
