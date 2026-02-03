<?php
require_once "../../database/admin-helper.php";
check_login_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

require_once "../../database/database-helper.php";

header('Content-Type: application/json');

try {
    $session_id = $_GET['session'] ?? null;
    $user = $_SESSION['username'] ?? '';

    if (!$session_id || !$user) {
        throw new Exception('Missing session ID or user');
    }

    $helper = new DatabaseHelper();
    $result = $helper->check_session_ownership($session_id, $user);

    echo json_encode($result);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
