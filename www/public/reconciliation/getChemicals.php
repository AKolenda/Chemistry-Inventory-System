<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

check_admin_privileges();
$helper = new DatabaseHelper();

if (isset($_GET['lab']) && !empty($_GET['lab'])) {
    try {
        // Updated to explicitly include shelf info in the query
        $chemicals = $helper->get_chemicals_for_reconciliation($_GET['lab']);

        // Debug output to check if shelf data is present
        error_log("Fetched chemicals: " . print_r($chemicals, true));

        echo json_encode([
            'success' => true,
            'chemicals' => $chemicals
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Missing lab parameter'
    ]);
}
