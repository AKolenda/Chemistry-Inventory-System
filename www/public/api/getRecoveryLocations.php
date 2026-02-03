<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);

header('Content-Type: application/json');

try {
    $helper = new DatabaseHelper();
    $locations = $helper->get_all_locations_for_recovery();

    echo json_encode([
        'success' => true,
        'locations' => $locations
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
