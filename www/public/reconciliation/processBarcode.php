<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);

$data = json_decode(file_get_contents('php://input'), true);
$lab = $_GET['lab'] ?? '';

if (!$data || !isset($data['barcode']) || !$lab) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$helper = new DatabaseHelper();
$item = $helper->process_barcode_scan($data['barcode'], $lab);

if ($item) {
    echo json_encode(['success' => true, 'item' => $item]);
} else {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
}
