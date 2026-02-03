<?php

require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // Ensure the user has super admin privileges
$user = htmlspecialchars($_SESSION['username']); // Get the logged-in username

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['userId'])) {
    $userId = intval($_POST['userId']);

    require_once "../../database/database-helper.php";
    $helper = new DatabaseHelper();

    try {
        if ($helper->delete_user($userId)) {
            $_SESSION['message'] = "User successfully deleted";
            $_SESSION['message_type'] = 'success';
            header("Location: ../landing/landing.php");
        } else {
            $_SESSION['message'] = "User not found or could not be deleted";
            $_SESSION['message_type'] = 'error';
            header("Location: ./editAdmin.php");
        }
    } catch (Exception $e) {
        $_SESSION['message'] = "Error deleting user: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
        header("Location: ./editAdmin.php");
    }

    $helper->disconnect_database();
    exit;
} else {
    header("Location: ./editAdmin.php");
    exit;
}
