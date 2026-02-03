<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

try {
    check_admin_privileges();
    $helper = new DatabaseHelper();
    $active_sessions = $helper->get_active_reconciliation_sessions();

    echo json_encode([
        'success' => true,
        'active_sessions' => $active_sessions
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
