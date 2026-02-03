<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
check_login_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check


header('Content-Type: application/json');
check_admin_privileges();

try {
    $helper = new DatabaseHelper();

    $barcode = trim($_POST['barcode'] ?? '');
    $lab = trim($_POST['lab'] ?? '');

    if (empty($barcode) || empty($lab)) {
        throw new Exception('Missing barcode or lab parameter');
    }

    // Get reconciliation item details
    $item = $helper->get_reconciliation_item($barcode, $lab);
    if (!$item) {
        throw new Exception('Item not found in reconciliation list');
    }

    // Remove from reconciliation
    $success = $helper->remove_reconciliation_item($barcode, $lab);
    if (!$success) {
        throw new Exception('Failed to update reconciliation status');
    }

    echo json_encode([
        'success' => true,
        'reconciliation_id' => $item['reconciliation_id'],
        'message' => 'Item found'
    ]);
} catch (Exception $e) {
    error_log("Reconciliation error for barcode $barcode in lab $lab: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
