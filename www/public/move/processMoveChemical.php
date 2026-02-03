<?php
require_once "../../database/admin-helper.php";
check_login_privileges();
$user = htmlspecialchars($_SESSION['username']);

require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['move_submit'])) {
    $chemical_id = intval($_POST['parentId']);
    $lab_space = $_POST['lab_space'];
    $room = $_POST['room'];
    $shelf = $_POST['shelf'];
    $cabinet = $_POST['cabinet'];

    // First, create or get the location ID
    $locationData = [
        'lab_space' => $lab_space,
        'room' => $room,
        'shelf' => $shelf,
        'cabinet' => $cabinet
    ];

    $location_id = $helper->add_location($locationData);
    $location_id = intval($location_id);
    // Move the chemical
    $success = $helper->move_chemical($chemical_id, $location_id, $user);

    if ($success) {
        $_SESSION['message'] = "Chemical successfully moved to new location.";
        $_SESSION['message_type'] = "success";  // Add this line

        // Refresh search results if there was a previous search
        if (isset($_SESSION['last_search_query'])) {
            $lastSearch = $_SESSION['last_search_query'];

            // Determine which search type to perform based on last search
            if (!empty($lastSearch['chemicalName'])) {
                if ($lastSearch['lab'] === "All") {
                    $_SESSION['results'] = $helper->pull_chemicals_by_name_all_labs($lastSearch['chemicalName']);
                } else {
                    $_SESSION['results'] = $helper->pull_chemicals_by_name_and_lab($lastSearch['chemicalName'], $lastSearch['lab']);
                }
            } elseif (!empty($lastSearch['casNumber'])) {
                if ($lastSearch['lab'] === "All") {
                    $_SESSION['results'] = $helper->pull_chemicals_by_cas_and_all_labs($lastSearch['casNumber']);
                } else {
                    $_SESSION['results'] = $helper->pull_chemicals_by_cas_and_lab($lastSearch['casNumber'], $lastSearch['lab']);
                }
            } elseif (!empty($lastSearch['barcode'])) {
                if ($lastSearch['lab'] === "All") {
                    $_SESSION['results'] = $helper->pull_chemicals_by_barcode_all_labs($lastSearch['barcode']);
                } else {
                    $_SESSION['results'] = $helper->pull_chemicals_by_barcode_and_lab_id($lastSearch['barcode'], $lastSearch['lab']);
                }
            }
        }

        // Clear the search results from session after successful move
        unset($_SESSION['results']);
        unset($_SESSION['last_search_query']);
    } else {
        $_SESSION['message'] = "Error moving chemical. Please try again.";
        $_SESSION['message_type'] = "error";    // Add this line
    }

    header("Location: ../landing/landing.php?moved=success");
    exit;
}

$_SESSION['message'] = "Invalid request.";
$_SESSION['message_type'] = "error";
header("Location: ../landing/landing.php");
exit;
