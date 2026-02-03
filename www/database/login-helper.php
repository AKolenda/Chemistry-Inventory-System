<?php

require_once "database-helper.php";

function verify_username_password($userName, $password) {
    $helper = new DatabaseHelper();
    $userData = $helper->pull_user_data($userName);

    if ($userData && isset($userData['password'])) {
        if (password_verify($password, $userData['password'])) {
            $helper->disconnect_database();
            return $userData;
        }
    }

    $helper->disconnect_database();
    return false;
}
