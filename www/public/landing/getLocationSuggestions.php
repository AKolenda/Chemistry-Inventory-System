<?php
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

// Basic input validation3
$field = $_GET['field'] ?? '';
$value = $_GET['value'] ?? '';
$lab_space = $_GET['lab_space'] ?? null;
$room = $_GET['room'] ?? null;

// Validate field parameter
$allowed_fields = ['room', 'cabinet', 'shelf'];
if (!in_array($field, $allowed_fields)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid field parameter']);
    exit;
}

try {
    $db = new DatabaseHelper();

    // Get suggestions based on field and context
    switch ($field) {
        case 'room':
            // For rooms, just get distinct rooms matching the search
            $suggestions = $db->get_distinct_rooms($value);
            break;

        case 'cabinet':
            // For cabinets, get cabinets for the selected room
            if ($room) {
                $suggestions = $db->get_cabinets_for_room($room);
            } else {
                $suggestions = [];
            }
            break;

        case 'shelf':
            // For shelves, get shelves for the selected room and cabinet
            if ($room && $lab_space) { // Using lab_space param for cabinet here
                $suggestions = $db->get_shelves_for_cabinet($room, $lab_space);
            } else {
                $suggestions = [];
            }
            break;

        default:
            $suggestions = [];
    }

    // Filter suggestions if search value is provided
    if ($value !== '') {
        $suggestions = array_filter($suggestions, function ($suggestion) use ($value) {
            return stripos($suggestion, $value) !== false;
        });
    }

    // Limit to 15 suggestions
    $suggestions = array_slice(array_values($suggestions), 0, 15);

    echo json_encode($suggestions);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
    error_log($e->getMessage());
}
