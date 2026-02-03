<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // Ensure the user has super admin privileges
$user = htmlspecialchars($_SESSION['username']); // Get the logged-in username

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['userId'])) {
    $userId = intval($_POST['userId']);
    $username = isset($_POST['username']) ? htmlspecialchars($_POST['username']) : null;
    $password = isset($_POST['password']) ? $_POST['password'] : null;
    $confirmPassword = isset($_POST['confirmPassword']) ? $_POST['confirmPassword'] : null;
    $adminLevel = isset($_POST['adminLevel']) ? intval($_POST['adminLevel']) : 1;

    require_once "../../database/database-helper.php";
    $helper = new DatabaseHelper();

    // Get current user data
    $currentUserData = $helper->pull_user_data_id($userId);

    // Check if user is editing their own account
    $isEditingSelf = ($user === $currentUserData['username']);
    $isChangingUsername = ($username !== $currentUserData['username']);

    // Validate input
    $passwordsMatch = true;
    $isChangingPassword = false;

    // Only validate passwords if user is trying to change them
    if (!empty($password) || !empty($confirmPassword)) {
        $isChangingPassword = true;
        $passwordsMatch = ($password === $confirmPassword);
    }

    if (!$username) {
        $_SESSION['error'] = "Username cannot be empty.";
        $_SESSION['message_type'] = 'error';
        header("Location: ./editUser.php?userId=" . $userId);
        exit();
    }

    if ($isChangingPassword && !$passwordsMatch) {
        $_SESSION['error'] = "Passwords do not match.";
        $_SESSION['message_type'] = 'error';
        header("Location: ./editUser.php?userId=" . $userId);
        exit();
    }

    // Update user data
    if ($passwordsMatch) {
        if ($isChangingPassword) {
            // Update username, password, and admin level
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $helper->update_user_data($userId, $username, $hashedPassword, $adminLevel);
        } else {
            // Update username and admin level, keep existing password
            $helper->update_user_data($userId, $username, $currentUserData['password'], $adminLevel);
        }

        $helper->disconnect_database();

        $_SESSION['message'] = "USER UPDATED SUCCESSFULLY";
        $_SESSION['message_type'] = 'success';

        // If user changed their own username, destroy session and redirect to login
        if ($isEditingSelf && $isChangingUsername) {
            session_destroy();
            header("Location: ../admin/admin.php");
        } else {
            header("Location: ../landing/landing.php");
        }
        exit();
    }
} else {
    header("Location: ../landing/landingLogic.php");
    exit();
}
