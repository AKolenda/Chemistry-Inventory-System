<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

check_login_privileges();

$labSpace = $_GET['lab_space'] ?? '';

try {
    if (empty($labSpace)) {
        echo json_encode([]);
        exit;
    }

    $helper = new DatabaseHelper();
    $rooms = $helper->get_rooms_by_lab_space($labSpace);

    echo json_encode($rooms);
} catch (Exception $e) {
    error_log("Error in get_rooms.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
