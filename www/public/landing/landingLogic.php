<?php
// This file handles the logic to pull the materials before moving to the landing HTML page
// This file also handles the case where if a user clicks on a chemical and goes back a page that it repopulates the pages with the correct info
// Every file also verifies if a user is authenticated to be on a page

ob_start();
// instantiating admin helper class that allows us to check admin privileges
require_once "../../database/admin-helper.php";
check_login_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

// CLEARING OUT PREVIOUS SEARCH RESULTS
unset($_SESSION['results']);
// unset($_SESSION['labs']);

// save the labID into session if a user selected a lab
// if its 'all' don't save

// instantiating database-helper.
require_once "../../database/database-helper.php";
$databaseHelper = new DatabaseHelper();

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === "GET") {
    // Get form data or restore from session
    $chemicalName = $_REQUEST['chemicalName'] ?? '';
    $casNumber = $_REQUEST['casNumber'] ?? '';
    $barCode = $_REQUEST['barcode'] ?? '';
    $room = $_REQUEST['room'] ?? '';
    $cabinet = $_REQUEST['cabinet'] ?? '';
    $shelf = $_REQUEST['shelf'] ?? '';

    // Store all search parameters
    $_SESSION['last_search_query'] = [
        'chemicalName' => $chemicalName,
        'casNumber' => $casNumber,
        'barcode' => $barCode,
        'room' => $room,
        'cabinet' => $cabinet,
        'shelf' => $shelf
    ];

    // Create location filters array
    $locationFilters = array_filter([
        'room' => $room,
        'cabinet' => $cabinet,
        'shelf' => $shelf
    ]);

    // Perform search
    if (empty($chemicalName) && empty($casNumber) && empty($barCode) && empty($locationFilters)) {
        $results = $databaseHelper->pull_all_chemicals();
    } else {
        $results = $databaseHelper->search_chemicals_with_filters(
            $chemicalName,
            $casNumber,
            $barCode,
            $locationFilters
        );
    }

    $_SESSION['results'] = $results;

    header("Location: ./landing.php");
    exit();
}

ob_end_flush();
