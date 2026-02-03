<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

check_login_privileges();

$labSpace = $_GET['lab_space'] ?? '';
$room = $_GET['room'] ?? '';
$cabinet = $_GET['cabinet'] ?? '';

// Log the request parameters for debugging
error_log("GET shelves request - Lab space: $labSpace, Room: $room, Cabinet: $cabinet");

try {
    if (empty($room) || empty($cabinet)) {
        echo json_encode([]);
        exit;
    }

    $helper = new DatabaseHelper();
    $shelves = $helper->get_shelves_for_cabinet($room, $cabinet);

    echo json_encode($shelves);
} catch (Exception $e) {
    error_log("Error in get_shelves.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
