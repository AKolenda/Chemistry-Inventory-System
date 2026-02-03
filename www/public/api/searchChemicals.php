<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_login_privileges();
header('Content-Type: application/json');

// Get search term from request
$term = $_GET['term'] ?? '';

if (empty($term)) {
    echo json_encode([]);
    exit;
}

try {
    $helper = new DatabaseHelper();

    // Search for chemicals that match the term
    $chemicals = $helper->search_chemicals_autocomplete($term);

    // Return matching chemicals
    echo json_encode($chemicals);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
