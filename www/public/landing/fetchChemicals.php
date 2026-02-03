<?php
require_once "../../database/admin-helper.php";
check_login_privileges();

require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();

header('Content-Type: application/json');

try {
    // Get search parameters
    $chemicalName = isset($_GET['chemical_name']) ? $_GET['chemical_name'] : '';
    $casNumber = isset($_GET['cas_number']) ? $_GET['cas_number'] : '';
    $barcode = isset($_GET['barcode']) ? $_GET['barcode'] : '';

    // Get location filters
    $locationFilters = [
        'room' => isset($_GET['room']) ? $_GET['room'] : '',
        'cabinet' => isset($_GET['cabinet']) ? $_GET['cabinet'] : '',
        'shelf' => isset($_GET['shelf']) ? $_GET['shelf'] : ''
    ];

    // Store search parameters in session for remembering the search
    $_SESSION['last_search_query'] = [
        'chemical_name' => $chemicalName,
        'cas_number' => $casNumber,
        'barcode' => $barcode,
        'room' => $locationFilters['room'],
        'cabinet' => $locationFilters['cabinet'],
        'shelf' => $locationFilters['shelf']
    ];

    // Create combined search with all parameters
    $chemicals = $helper->search_chemicals_with_combined_filters(
        $chemicalName,
        $casNumber,
        $barcode,
        $locationFilters
    );

    // Store results in session
    $_SESSION['results'] = $chemicals;

    // Return JSON response
    echo json_encode($chemicals);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
