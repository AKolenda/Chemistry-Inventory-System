<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges();

require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();

$exclude_id = isset($_GET['exclude']) ? intval($_GET['exclude']) : 0;
$locations = $helper->get_available_locations($exclude_id);

header('Content-Type: application/json');
echo json_encode($locations);
exit;
