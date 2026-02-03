<?php
session_start();
require_once "../../database/admin-helper.php";
check_login_privileges();

$data = json_decode(file_get_contents('php://input'), true);

if ($data) {
    // Store search results
    $_SESSION['search_cache'] = [
        'results' => $data['results'],
        'timestamp' => $data['timestamp'],
        'query' => $data['query'],
        'type' => $data['type'],
        'lab' => $data['lab']
    ];

    // Store last search parameters for form persistence
    $_SESSION['last_search_query'] = [
        'type' => $data['type'],
        'value' => $data['query'],
        'lab' => $data['lab']
    ];

    // Store specific field values
    switch ($data['type']) {
        case 'chemicalName':
            $_SESSION['last_search_query']['chemicalName'] = $data['query'];
            break;
        case 'barcode':
            $_SESSION['last_search_query']['barcode'] = $data['query'];
            break;
        case 'casNumber':
            $_SESSION['last_search_query']['casNumber'] = $data['query'];
            break;
    }

    // Store results for display
    $_SESSION['results'] = $data['results'];
}

header('Content-Type: application/json');
echo json_encode(['success' => true]);
