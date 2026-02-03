<?php
require_once __DIR__ . "/../database/database-helper.php";

/**
 * Check if any lab has an active reconciliation session
 * 
 * @return bool True if any lab has an active reconciliation
 */
function anyLabUnderReconciliation() {
    $helper = new DatabaseHelper();
    $active_sessions = $helper->get_active_reconciliation_sessions();
    return !empty($active_sessions);
}

/**
 * Check if a specific lab has an active reconciliation session
 * 
 * @param string $labSpace The lab space to check
 * @return mixed False if no reconciliation, or array with session data
 */
function isLabUnderReconciliation($labSpace) {
    if (empty($labSpace)) return false;

    $helper = new DatabaseHelper();
    $active_sessions = $helper->get_active_reconciliation_sessions();

    if (empty($active_sessions)) {
        return false;
    }

    foreach ($active_sessions as $session) {
        if ($session['lab'] === $labSpace) {
            return [
                'under_reconciliation' => true,
                'session' => $session
            ];
        }
    }

    return false;
}

/**
 * Block access to inventory modification pages during reconciliation
 * 
 * @param string $redirectPath Path to redirect to if blocked
 */
function blockDuringReconciliation($redirectPath = "../landing/landing.php") {
    if (anyLabUnderReconciliation()) {
        $_SESSION['message'] = "Chemical inventory modifications are disabled while reconciliation is in progress.";
        $_SESSION['message_type'] = "error";
        header("Location: " . $redirectPath);
        exit;
    }
}
