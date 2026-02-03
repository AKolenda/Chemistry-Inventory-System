<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
header('Content-Type: application/json');

check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'No item ID provided']);
    exit;
}

try {
    $helper = new DatabaseHelper();
    if ($helper->delete_missing_records($data['id'])) {
        echo json_encode(['success' => true, 'message' => 'Item deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete item']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
