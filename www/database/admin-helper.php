<?php
// level 3 = highest admin level
// level 2 = manager level, cannot add other admins or delete items
// level 1 = employee, can only view elements

session_start();
date_default_timezone_set("America/Edmonton");

if (!isset($_SESSION['adminLevel']) || empty($_SESSION['adminLevel'])) {
    header("Location: ../landing/landingLogic.php");
    exit();
}

function set_current_user_for_triggers() {
    require_once(__DIR__ . "/database-helper.php");
    $helper = new DatabaseHelper();
    if (isset($_SESSION['username'])) {
        $user_data = $helper->pull_user_data($_SESSION['username']);
        if ($user_data) {
            $helper->set_current_user_trigger($user_data['id']);
            return true;
        }
    }
    return false;
}

function check_super_admin_privileges() {
    if (intval($_SESSION['adminLevel']) < 3) {
        $_SESSION['message'] = "User does not have sufficient privileges to execute a modification.";
        header("Location: ../landing/landingLogic.php");
        exit();
    }
    set_current_user_for_triggers();
}

function check_admin_privileges() {
    if (intval($_SESSION['adminLevel']) < 2) {
        $_SESSION['message'] = "User does not have sufficient privileges to execute a modification.";
        header("Location: ../landing/landingLogic.php");
        exit();
    }
    set_current_user_for_triggers();
}

function check_login_privileges() {
    if (intval($_SESSION['adminLevel']) < 1) {
        header("Location: ../admin/admin.php");
        exit();
    }
    set_current_user_for_triggers();
}

function return_admin_level_higher_than_one() { // what this function does, it hides form elements based on what rank the user is
    return intval(htmlspecialchars($_SESSION['adminLevel'])) <= 1 ? 'hidden' : '';
}

function return_admin_level_higher_than_one_bool() { // what this function does, it hides form elements based on what rank the user is
    return intval(htmlspecialchars($_SESSION['adminLevel'])) <= 1 ? false : true;
}

function return_admin_level_higher_than_two() { // what this function does, it hides form elements based on what rank the user is
    return intval(htmlspecialchars($_SESSION['adminLevel'])) <= 2 ? 'hidden' : '';
}


function return_admin_level_higher_than_two_bool() { // what this function does, it hides form elements based on what rank the user is
    return intval(htmlspecialchars($_SESSION['adminLevel'])) <= 2 ? false : true;
}

function return_admin_level_higher_than_three() { // what this function does, it hides form elements based on what rank the user is
    return intval(htmlspecialchars($_SESSION['adminLevel'])) < 3 ? 'hidden' : '';
}

function return_admin_level_higher_than_three_bool() { // what this function does, it hides form elements based on what rank the user is
    return intval(htmlspecialchars($_SESSION['adminLevel'])) < 3 ? false : true;
}
