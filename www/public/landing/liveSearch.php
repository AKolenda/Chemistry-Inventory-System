<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
require_once "../../utils/SearchSanitizer.php";

check_login_privileges();
header('Content-Type: application/json');

if (!isset($_GET['query'])) {
    $results = $databaseHelper->pull_all_chemicals();
    echo json_encode($results);
    exit;
}

$query = $_GET['query'];
$searchType = $_GET['type'] ?? 'chemicalName';
$lab = $_GET['lab'] ?? 'All';

// Create location filters from GET parameters, only include non-empty values
$locationFilters = array_filter([
    'room' => $_GET['room'] ?? '',
    'cabinet' => $_GET['cabinet'] ?? '',
    'shelf' => $_GET['shelf'] ?? ''
], function ($value) {
    return trim($value) !== '';
});

// If there's a cached result and it's still valid, return it
if (
    isset($_SESSION['search_cache']) &&
    $_SESSION['search_cache']['query'] === $query &&
    $_SESSION['search_cache']['type'] === $searchType &&
    $_SESSION['search_cache']['lab'] === $lab &&
    $_SESSION['search_cache']['location_filters'] === $locationFilters &&
    (time() - ($_SESSION['search_cache']['timestamp'] / 1000) < 300)
) { // 5 minute cache

    echo json_encode($_SESSION['search_cache']['results']);
    exit;
}

// Perform the search based on the type and filters
try {
    $helper = new DatabaseHelper();

    // If query is empty and no location filters, return all chemicals
    if (empty($query) && empty($locationFilters)) {
        $results = $helper->pull_all_chemicals();
    } else {
        // Apply any non-empty filters
        switch ($searchType) {
            case 'chemicalName':
                $results = $helper->search_chemicals_with_filters($query, '', '', $locationFilters);
                break;
            case 'casNumber':
                $results = $helper->search_chemicals_with_filters('', SearchSanitizer::cleanCAS($query), '', $locationFilters);
                break;
            case 'barcode':
                $results = $helper->search_chemicals_with_filters('', '', SearchSanitizer::cleanBarcode($query), $locationFilters);
                break;
                // Location field searches
            case 'room':
            case 'cabinet':
            case 'shelf':
                $results = $helper->search_chemicals_with_filters('', '', '', $locationFilters);
                break;
            default:
                $results = $helper->pull_all_chemicals();
        }
    }

    echo json_encode($results);
} catch (Exception $e) {
    error_log("Search error: " . $e->getMessage());
    echo json_encode(['error' => 'Search failed']);
}
