<?php
require_once "../../database/database-helper.php";
header('Content-Type: application/json');

try {
    $helper = new DatabaseHelper();
    $field = $_GET['field'] ?? '';
    $value = trim($_GET['value'] ?? '');
    $room = trim($_GET['room'] ?? '');
    $cabinet = trim($_GET['cabinet'] ?? '');

    // Validate field parameter
    $allowed_fields = ['lab_space', 'room', 'cabinet', 'shelf'];  // Added 'lab_space'
    if (!in_array($field, $allowed_fields)) {
        throw new Exception('Invalid field parameter');
    }

    // Use different parameters based on what we're looking up
    $suggestions = match ($field) {
        'lab_space' => $helper->get_location_suggestions_edit_add('lab_space', $value),
        'cabinet' => $helper->get_location_suggestions_edit_add('cabinet', $value, null, $room),
        'shelf' => $helper->get_location_suggestions_edit_add('shelf', $value, $cabinet, $room),
        default => $helper->get_location_suggestions_edit_add($field, $value)
    };

    echo json_encode($suggestions);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
