<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

check_login_privileges();

if (!isset($_GET['term']) || empty($_GET['term'])) {
    echo json_encode([]);
    exit;
}

$term = $_GET['term'];

try {
    $helper = new DatabaseHelper();

    // First, determine if this looks like a CAS number search
    // Improve CAS number pattern matching to catch partial and full CAS numbers
    if (preg_match('/^\d+-\d+-\d+$/', $term) || strpos($term, '-') !== false || preg_match('/^\d+$/', $term)) {
        // This looks like a CAS number format (contains dashes or just numbers that might be part of CAS)
        $results = $helper->pull_chemicals_by_cas_and_all_labs($term);

        if (!empty($results)) {
            echo json_encode($results);
            exit;
        }
    }

    // If we're here, it's either not a CAS number or no results were found
    // Try barcode search if input is numeric
    if (is_numeric($term)) {
        $results = $helper->pull_chemicals_by_barcode_all_labs($term);

        if (!empty($results)) {
            echo json_encode($results);
            exit;
        }
    }

    // Finally, default to name search
    $results = $helper->pull_chemicals_by_name_all_labs($term);

    echo json_encode($results);
} catch (Exception $e) {
    http_response_code(500);
    error_log("Search error: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
