<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);
header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['action'])) {
        throw new Exception('Invalid request data');
    }

    $user = $_SESSION['username'];
    $session_id = (int)($_GET['session'] ?? $data['session'] ?? null);
    if (!$session_id) {
        throw new Exception('Session ID is required');
    }

    $helper = new DatabaseHelper();
    $items = $data['items'];
    $action = $data['action'];

    // Process the items first
    if ($action === 'mark_missing') {
        foreach ($items as $item) {
            if (empty($item['barcode']) || !isset($item['quantity'])) {
                throw new Exception('Invalid item data');
            }
            $helper->mark_item_missing($item['barcode'], $item['quantity'], $user, $session_id);
        }
    } elseif ($action === 'delete') {
        foreach ($items as $item) {
            if (empty($item['barcode'])) {
                throw new Exception('Invalid item data');
            }
            $helper->delete_item($item['barcode'], $user, $session_id);
        }
    } else {
        throw new Exception('Invalid action specified');
    }

    // Complete the reconciliation session
    $helper->complete_reconciliation_session($session_id, $user);
    // Clear the search results from session after successful move
    unset($_SESSION['results']);
    unset($_SESSION['last_search_query']);

    echo json_encode([
        'success' => true,
        'message' => 'Reconciliation completed successfully',
        'reportUrl' => "./generateReport.php?session=" . $session_id
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
