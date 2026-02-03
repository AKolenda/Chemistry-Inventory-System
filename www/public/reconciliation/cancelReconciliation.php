<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
check_login_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

header('Content-Type: application/json');

try {
    $session_id = $_GET['session'] ?? null;
    $user = $_SESSION['username'] ?? '';

    if (!$session_id || !$user) {
        throw new Exception('Missing session ID or user');
    }

    $helper = new DatabaseHelper();
    $helper->cancel_reconciliation_session($session_id, $user);

    // Clear any stored search results since we might have modified the inventory
    unset($_SESSION['results']);
    unset($_SESSION['last_search_query']);

    echo json_encode([
        'success' => true,
        'message' => 'Reconciliation cancelled successfully'
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
