<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);

header('Content-Type: application/json');

try {
    // Parse input data
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['id']) || !is_numeric($data['id'])) {
        throw new Exception('Missing or invalid missing item ID');
    }

    $missingId = intval($data['id']);
    $locationId = isset($data['locationId']) ? intval($data['locationId']) : null;

    $helper = new DatabaseHelper();

    // Call recovery method with optional location parameter
    $result = $helper->recover_missing_item($missingId, $user, $locationId);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Item successfully recovered and returned to inventory.',
            'item' => $result
        ]);
    } else {
        throw new Exception('Failed to recover item');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
