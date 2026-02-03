<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

check_login_privileges();

$labSpace = $_GET['lab_space'] ?? '';
$room = $_GET['room'] ?? '';

// Log the request parameters for debugging
error_log("GET cabinets request - Lab space: $labSpace, Room: $room");

try {
    if (empty($room)) {
        echo json_encode([]);
        exit;
    }

    $helper = new DatabaseHelper();
    $cabinets = $helper->get_cabinets_for_room($room);

    echo json_encode($cabinets);
} catch (Exception $e) {
    error_log("Error in get_cabinets.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
