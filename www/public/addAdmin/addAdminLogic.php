<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // checks if user is SUPER ADMIN.
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['username']) && isset($_POST['password'])) {
    // Handle form submission
    $username = isset($_POST['username']) ? htmlspecialchars($_POST['username']) : null;
    $password = isset($_POST['password']) ? htmlspecialchars($_POST['password']) : null;
    $adminLevel = isset($_POST['adminLevel']) ? intval($_POST['adminLevel']) : 1;

    if ($username && $password) {
        require_once "../../database/database-helper.php";
        $helper = new DatabaseHelper();
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        if ($helper->create_username_password($username, $hashed_password, $adminLevel)) {
            $_SESSION['message'] = "Successfully added user: " . $username;
            $_SESSION['message_type'] = 'success';  // Add this line to specify message type
            header("Location: ../landing/landing.php");
            exit;
        } else {
            $_SESSION['message'] = "Error adding user";
            $_SESSION['message_type'] = 'error';
            header("Location: ../addAdmin/addAdmin.php");
            exit;
        }
        $helper->disconnect_database();
    }
}
