<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
check_login_privileges();
$user = htmlspecialchars($_SESSION['username']);

$parentId = $_POST['parentId'] ?? '';
if (empty($parentId)) {
    $_SESSION['message'] = "Error deleting material, clear the search and try again";
    $_SESSION['message_type'] = "fail";
    header("Location: ../landing/landing.php");
    exit();
}

$helper = new DatabaseHelper();
$result = $helper->delete_chemical($parentId, $user);

if ($result['success']) {
    $_SESSION['message'] = "Chemical successfully deleted.";
    $_SESSION['message_type'] = "success";

    // If we have the last search query in session, use the chemical details to refresh search
    if (isset($_SESSION['last_search_query'])) {
        $lastSearch = $_SESSION['last_search_query'];
        $chemical = $result['chemical']; // Get deleted chemical details

        // Determine which search type to perform based on original search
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
    } else {
        // If no previous search, clear results
        unset($_SESSION['results']);
    }
} else {
    $_SESSION['message'] = "Error deleting chemical: " . $result['message'];
    $_SESSION['message_type'] = "error";
}

header("Location: ../landing/landingLogic.php");
exit;
