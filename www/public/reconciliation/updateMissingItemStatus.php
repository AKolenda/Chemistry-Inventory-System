<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);
header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['id'])) {
        throw new Exception('Missing required data');
    }

    $id = intval($data['id']);

    // Get the database helper
    $helper = new DatabaseHelper();

    // Use the helper method instead of direct database operations
    $success = $helper->update_missing_item_status($id, $user);

    if (!$success) {
        throw new Exception('Failed to update missing item status');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Missing item status updated successfully'
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
