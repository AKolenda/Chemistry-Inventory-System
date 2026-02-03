<?php
date_default_timezone_set("America/Edmonton"); // timezone setting

// this file is entrypoint for admin.php
// yes i'll keep all the comments here, not for you. But for me


require_once "../../database/login-helper.php";

// session_start();
session_start([
    'cookie_lifetime' => 86400, // 1 day
]);




if ($_SERVER['REQUEST_METHOD'] === "GET") { // First login / came here via redirect because login failed
    // redirect back to login page
    require "views/admin.view.php";
} else if ($_SERVER['REQUEST_METHOD'] === "POST") { // came here via supposed 'login' by pressing submit

    $userData = verify_username_password(htmlspecialchars($_POST['userName']), htmlspecialchars($_POST['password'])); // validate user's username and password
    if (isset($userData['adminLevel']) && !empty($userData['adminLevel'])) { // checking if user has adminlevel assigned, aka do they exist in DB
        $_SESSION['adminLevel'] = $userData['adminLevel']; // setting token that they are indeed validated for the session
        $_SESSION['username'] = $userData['username']; // setting the username in session.

        // unset($_SESSION['username']); // unsetting username (this was used to refill the username forum when user didn't put in a valid password)
        // Format the date in a more readable way: "Jan 15, 2024 3:45 PM"
        setcookie("last_access", date("M j, Y g:i A"), strtotime("+30 days"), "/"); // setting a cookie for last login, day,m,year etc..
        header("Location: ../landing/landingLogic.php");
        exit();
    } else { // there was an error logging in because username and password didn't match
        $error_message = "Invalid Username or Password"; // setting an error message for the user if they didn't login properly
        require "views/admin.view.php"; // redirect back 
    }
}
