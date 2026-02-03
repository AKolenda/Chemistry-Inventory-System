<?php
require_once "../../database/admin-helper.php";

require_once "../../database/database-helper.php";

// Set proper JSON header before any output
header('Content-Type: application/json');

try {
    check_admin_privileges();
    $user = htmlspecialchars($_SESSION['username']);

    if (!isset($_GET['session'])) {
        throw new Exception('No session ID provided');
    }

    $helper = new DatabaseHelper();
    $session_id = intval($_GET['session']);

    // Get session data
    $report_data = $helper->get_reconciliation_report_data($session_id);

    if (empty($report_data)) {
        throw new Exception('No data found for this session');
    }

    // Format the response
    echo json_encode([
        'success' => true,
        'session' => [
            'id' => $session_id,
            'lab' => $report_data[0]['lab'],
            'started_by' => $report_data[0]['started_by'],
            'start_time' => $report_data[0]['start_time'],
            'completed_by' => $report_data[0]['completed_by'],
            'completed_time' => $report_data[0]['completed_time'],
            'status' => $report_data[0]['status']
        ],
        'items' => array_map(function ($item) {
            return [
                'id' => $item['id'],
                'chemical_name' => $item['chemical_name'],
                'barcode' => $item['barcode'],
                'cas_number' => $item['cas_number'],
                'quantity' => [
                    'value' => $item['quantity'],
                    'unit' => $item['quantity_unit'] ?? 'g'
                ],
                'bottle_size' => [
                    'value' => $item['bottle_size'],
                    'unit' => $item['bottle_size_unit'] ?? 'ml'
                ],
                'status' => $item['item_status'],
                'action_date' => $item['action_date']
            ];
        }, $report_data)
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
