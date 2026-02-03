<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check
$helper = new DatabaseHelper();
$active_sessions = $helper->get_active_reconciliation_sessions();
$reconciliation_history = $helper->get_reconciliation_history();

// Only process new session creation if no session parameter is present
if (isset($_GET['lab']) && !empty($_GET['lab']) && !isset($_GET['session'])) {
    try {
        // Check for existing sessions first
        foreach ($active_sessions as $session) {
            if ($session['lab'] === $_GET['lab']) {
                // Instead of showing error, redirect to the existing session
                header("Location: ./reconcile.php?lab=" . urlencode($_GET['lab']) . "&session=" . urlencode($session['id']));
                exit;
            }
        }

        // No existing session found, create new one
        $session_id = $helper->start_reconciliation_session($_GET['lab'], $user);
        if (!$session_id) {
            $_SESSION['error'] = "Failed to start reconciliation session.";
            header("Location: ./reconcile.php");
            exit;
        }

        header("Location: ./reconcile.php?lab=" . urlencode($_GET['lab']) . "&session=" . $session_id);
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error starting reconciliation: " . $e->getMessage();
        header("Location: ./reconcile.php");
        exit;
    }
}

// If there's a session parameter, verify it exists and is active
if (isset($_GET['session'])) {
    $session_exists = false;
    foreach ($active_sessions as $session) {
        if ($session['id'] == $_GET['session']) {
            $session_exists = true;
            break;
        }
    }

    if (!$session_exists) {
        $_SESSION['error'] = "Invalid or expired session.";
        header("Location: ./reconcile.php");
        exit;
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'get_chemical') {
    header('Content-Type: application/json');
    if (!isset($_GET['barcode'])) {
        echo json_encode(['success' => false, 'message' => 'No barcode provided']);
        exit;
    }

    $helper = new DatabaseHelper();
    $chemical = $helper->get_chemical_by_barcode($_GET['barcode']);

    if (!$chemical) {
        echo json_encode(['success' => false, 'message' => 'Chemical not found']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'chemical' => [
            'id' => $chemical['id'],
            'chemical_name' => $chemical['chemical_name'],
            'barcode' => $chemical['barcode'],
            'cas_number' => $chemical['cas_number'],
            'quantity' => $chemical['quantity'],
            'quantity_unit' => $chemical['quantity_unit'],
            'bottle_size' => $chemical['bottle_size'],
            'bottle_size_unit' => $chemical['bottle_size_unit']
        ]
    ]);
    exit;
}

$labs = $helper->get_distinct_lab_spaces();

// Display any error messages at the top of the page
if (isset($_SESSION['error'])) {
    echo '<div class="error-message">' . htmlspecialchars($_SESSION['error']) . '</div>';
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reconciliation</title>
    <link href="../css/output.css" rel="stylesheet">
    <script src="./reconcile.js" type="module" defer></script>
</head>

<body class="bg-gray-50 min-h-screen">
    <?php include '../navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8">
        <!-- Start Reconciliation Section -->
        <?php if (!isset($_GET['lab']) && !isset($_GET['session'])): ?>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 border border-gray-100 dark:border-gray-700 mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-6 dark:text-gray-200">Start New Reconciliation</h2>
                <form id="labSelectionForm" method="GET" class="space-y-6">
                    <div class="space-y-2">
                        <label for="lab" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Select Lab Space</label>
                        <select name="lab" id="lab" required
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm ">
                            <option class="dark:text-black" value="">Select a lab...</option>
                            <?php foreach ($labs as $lab): ?>
                                <option class="dark:text-black" value="<?= htmlspecialchars($lab) ?>"><?= htmlspecialchars($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit"
                        class="w-full bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 
                            focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 
                            transition-all duration-200 cursor-pointer">
                        Start Reconciliation
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (!isset($_GET['lab']) && !empty($active_sessions)): ?>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 border border-gray-100 dark:border-gray-700 mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-6 dark:text-gray-200">Active Reconciliation Sessions</h2>
                <div class="space-y-4">
                    <?php foreach ($active_sessions as $session): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg shadow-sm border border-gray-200 dark:border-gray-600">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Lab: <?= htmlspecialchars($session['lab']) ?></h3>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                <div>Started by: <?= htmlspecialchars($session['started_by']) ?></div>
                                <div>Started: <?= htmlspecialchars(date('M j, Y g:ia', strtotime($session['start_time']))) ?></div>
                            </div>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Remaining items: <?= htmlspecialchars($session['remaining_items']) ?></p>
                            <a href="?lab=<?= urlencode($session['lab']) ?>&session=<?= urlencode($session['id']) ?>"
                                class="mt-4 inline-block bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 
                                    focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all duration-200">
                                Continue Session
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-8 bg-yellow-50 dark:bg-yellow-700 p-4 rounded-lg border border-yellow-200 dark:border-yellow-600">
                    <h3 class="text-lg font-semibold text-yellow-800 dark:text-yellow-200 ">Reconciliation Information</h3>
                    <p class="mt-2 text-sm text-yellow-700 dark:text-yellow-100">Only one lab can be reconciled at a time.</p>
                    <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-100">For data integrity and accuracy, please wait until the current reconciliation is complete before starting another.</p>
                </div>
            </div>
        <?php elseif (!isset($_GET['lab'])): ?>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 border border-gray-100 dark:border-gray-700 mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-6 dark:text-gray-200">Reconciliation History</h2>
                <div class="space-y-4">
                    <?php foreach ($reconciliation_history as $session): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg shadow-sm border border-gray-200 dark:border-gray-600">
                            <div class="flex justify-between items-center">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Lab: <?= htmlspecialchars($session['lab']) ?></h3>
                                <span class="text-sm font-medium <?= htmlspecialchars($session['status']) === 'completed' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' ?>">
                                    <?= htmlspecialchars(ucfirst($session['status'])) ?>
                                </span>
                            </div>
                            <div class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                                <p><strong>Started by:</strong> <?= htmlspecialchars($session['started_by']) ?></p>
                                <p><strong>Start:</strong> <?= htmlspecialchars(date('M j, Y g:ia', strtotime($session['start_time']))) ?></p>
                                <?php if ($session['completed_time']): ?>
                                    <p><strong>Completed:</strong> <?= htmlspecialchars(date('M j, Y g:ia', strtotime($session['completed_time']))) ?></p>
                                    <p><strong>Completed by:</strong> <?= htmlspecialchars($session['completed_by']) ?></p>
                                <?php endif; ?>
                                <?php if ($session['missing_items_count'] > 0): ?>
                                    <div class="mt-2">
                                        <p><strong>Missing Items:</strong> <?= htmlspecialchars($session['missing_items_count']) ?></p>
                                        <p class="text-sm text-gray-600 dark:text-gray-400"><?= htmlspecialchars($session['missing_items']) ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($session['status'] === 'completed'): ?>
                                    <a href="generateReport.php?session=<?= $session['id'] ?>"
                                        class="w-full text-center mt-4 inline-block bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 
                                            focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all duration-200 cursor-pointer"
                                        target="_blank">
                                        Download Report
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-100 dark:border-gray-700">
                <div class="p-4 sm:p-8 border-b border-gray-200 dark:border-gray-600">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center">
                        <div>
                            <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-200 mb-2 sm:mb-0">Reconciling Lab: <?= htmlspecialchars($_GET['lab']) ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Barcode Scanner Section -->
                <div class="p-4 sm:p-8 space-y-4 sm:space-y-6">
                    <div class="max-w-xl mx-auto">
                        <div class="relative">
                            <input type="text" id="barcodeScanner"
                                placeholder="Scan or enter barcode..." autofocus
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 
                                    focus:ring-2 focus:ring-blue-500 focus:border-blue-500 
                                    shadow-sm text-lg pr-12">
                            <div class="absolute right-3 top-1/2 transform -translate-y-1/2 animate-scan">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-6 h-6 text-gray-400 ">
                                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Status Messages -->
                    <div id="scanStatus" class="hidden max-w-xl mx-auto mt-4">
                        <div class="flex items-center p-4 rounded-lg">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"></svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"></p>
                            </div>
                        </div>
                    </div>

                    <div id="scanFeedback" class="max-w-xl mx-auto mt-4 hidden">
                        <div class="rounded-lg p-4 flex items-center animate-pulse-fast">
                            <div class="flex-shrink-0 mr-3">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"></svg>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium"></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-4 text-sm">
                        <p class="text-gray-600 dark:text-gray-400">
                            <span class="font-medium">Note:</span> Multiple users may be reconciling simultaneously.
                            Items might be removed by others during your session.
                        </p>
                    </div>

                    <!-- Missing Item Dialog -->
                    <div id="missingDialog" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full"
                        data-session-id="<?= htmlspecialchars($_GET['session'] ?? '') ?>">
                        <div class="relative top-20 mx-auto max-w-md bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8">
                            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-200 mb-4">Mark Item as Missing</h3>
                            <div class="space-y-4">
                                <div class="chemical-details text-sm text-gray-600 dark:text-gray-400"></div>
                                <div class="space-y-2">
                                    <label for="missingQuantity" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Quantity Missing
                                    </label>
                                    <input type="number" id="missingQuantity" min="1"
                                        class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div class="flex space-x-3">
                                    <button id="confirmMissing"
                                        class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                                        Confirm Missing
                                    </button>
                                    <button id="cancelMissing"
                                        class="flex-1 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-700 transition-colors">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="chemicals-list">
                        <div class="w-full max-w-full overflow-x-auto">
                            <div id="chemicals-container" class="divide-y divide-gray-200 overflow-x-auto rounded-lg border border-gray-200 bg-white w-full">
                                <!-- Chemical list will be rendered by JavaScript -->
                            </div>
                        </div>
                    </div>

                    <div class="action-buttons flex flex-col sm:flex-row gap-3 sm:space-x-4"
                        data-session-id="<?= htmlspecialchars($_GET['session'] ?? '') ?>">
                        <button id="finishReconciliation"
                            class="bg-green-600 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-green-700 transition-colors cursor-pointer"
                            data-session-id="<?= htmlspecialchars($_GET['session'] ?? '') ?>">
                            Finish Reconciliation
                        </button>
                        <button id="cancelReconciliation"
                            class="bg-red-600 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-red-700 transition-colors cursor-pointer">
                            Cancel Reconciliation
                        </button>
                        <?php if (isset($_GET['session'])): ?>
                            <a href="generateReport.php?session=<?= htmlspecialchars($_GET['session']) ?>"
                                class="bg-indigo-600 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-indigo-700 transition-colors text-center"
                                target="_blank">
                                Download Report
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Confirmation Dialogs -->
                    <div id="finishDialog" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 backdrop-blur-sm overflow-y-auto h-full w-full z-50 flex items-center justify-center">
                        <div class="relative mx-auto max-w-md bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8 m-4">
                            <h3 class="text-xl font-bold text-gray-900 dark:text-gray-200 mb-4">Complete Reconciliation</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">
                                Are you sure you want to complete this reconciliation session? This action cannot be undone.
                            </p>
                            <div class="flex space-x-4">
                                <button id="confirmFinish"
                                    class="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                    Complete
                                </button>
                                <button id="cancelFinishDialog"
                                    class="flex-1 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 
                                           px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-700 transition-colors">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="cancelDialog" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 backdrop-blur-sm overflow-y-auto h-full w-full z-50 flex items-center justify-center">
                        <div class="relative mx-auto max-w-md bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8 m-4">
                            <h3 class="text-xl font-bold text-gray-900 dark:text-gray-200 mb-4">Cancel Reconciliation</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">
                                Are you sure you want to cancel this reconciliation session? All progress will be lost.
                            </p>
                            <div class="flex space-x-4">
                                <button id="confirmCancel"
                                    class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                                    Cancel Reconciliation
                                </button>
                                <button id="cancelCancelDialog"
                                    class="flex-1 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 
                                           px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-700 transition-colors">
                                    Keep Session
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>