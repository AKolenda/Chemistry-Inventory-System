<?php
require_once "../../database/database-helper.php";
header('Content-Type: application/json');

$helper = new DatabaseHelper();
$type = $_GET['type'] ?? '';
$lab_space = $_GET['lab_space'] ?? '';
$room = $_GET['room'] ?? '';
$cabinet = $_GET['cabinet'] ?? '';

try {
    switch ($type) {
        case 'rooms':
            $data = $helper->get_rooms_by_lab_space($lab_space);
            break;
        case 'cabinets':
            $data = $helper->get_cabinets_for_room($room);
            break;
        case 'shelves':
            $data = $helper->get_shelves_for_cabinet($room, $cabinet);
            break;
        default:
            throw new Exception('Invalid type specified');
    }
    echo json_encode($data);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
