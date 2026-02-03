<?php
require_once "../../database/admin-helper.php";
check_login_privileges();
require_once "../../database/database-helper.php";

header('Content-Type: application/json');

$chemical_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$chemical_id) {
    echo json_encode(['success' => false, 'message' => 'No chemical ID provided']);
    exit;
}

try {
    $helper = new DatabaseHelper();
    $hazards = $helper->get_chemical_whmis_hazards($chemical_id);

    echo json_encode([
        'success' => true,
        'hazards' => $hazards
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
