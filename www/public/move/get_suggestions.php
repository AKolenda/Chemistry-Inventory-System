<?php
require_once "../../database/admin-helper.php";
check_login_privileges();

require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();

$field = $_GET['field'] ?? '';
$value = $_GET['value'] ?? '';
$lab_space = $_GET['lab_space'] ?? '';
$room = $_GET['room'] ?? '';

$suggestions = $helper->get_location_suggestions($field, $value, $lab_space, $room);

header('Content-Type: application/json');
echo json_encode($suggestions);
