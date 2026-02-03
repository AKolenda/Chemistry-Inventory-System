<?php
// Make sure errors don't output to the browser
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Import required files
require_once "../../database/admin-helper.php";
check_login_privileges();
require_once "../../database/database-helper.php";

// Set the content type to JSON
header('Content-Type: application/json');

try {
    $helper = new DatabaseHelper();

    // Use the new method from DatabaseHelper instead of direct SQL
    $hazardsByChemical = $helper->get_all_chemical_hazards_grouped();

    echo json_encode([
        'success' => true,
        'hazardsByChemical' => $hazardsByChemical
    ]);
} catch (Exception $e) {
    // Log the error server-side instead of showing it to the client
    error_log("Error in getAllChemicalHazards.php: " . $e->getMessage());

    // Return a proper JSON error response
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching hazard data'
    ]);
}
