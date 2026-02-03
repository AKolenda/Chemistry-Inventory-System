<?php



require_once "../../database/admin-helper.php";
check_login_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

// If we're returning from a chemical detail page and have a previous search
if (isset($_POST['return_search']) && isset($_SESSION['last_search_query'])) {
    // Rerun the previous search
    $_POST = array_merge($_POST, $_SESSION['last_search_query']);
    require_once "./landingLogic.php";
    exit();
}

// New function to check if there's an active reconciliation for the lab
function isLabUnderReconciliation($labSpace) {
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

// this is here because it won't give an error if nothing is returned if NO search matches anything in DB
// REQUIRED
$chemicals = [];

// Restore both search state and location filters
if (isset($_SESSION['previous_search'])) {
    $_SESSION['last_search_query'] = $_SESSION['previous_search'];
    $_SESSION['results'] = $_SESSION['previous_results'];
    // Merge location filters into last_search_query
    if (isset($_SESSION['previous_location'])) {
        $_SESSION['last_search_query'] = array_merge(
            $_SESSION['last_search_query'],
            $_SESSION['previous_location']
        );
    }
    unset($_SESSION['previous_search']);
    unset($_SESSION['previous_results']);
    unset($_SESSION['previous_location']);
}

if ((isset($_SESSION['results']) && !empty($_SESSION['results']))) { // Check if the array of materials is in the session
    $chemicals = $_SESSION['results'];
}


// if a user did a search and comes back, it pulls the data in session
$selectedLab = $_SESSION['last_search_query']['lab'] ?? "All";
$labs = $_SESSION['labs'] ?? "";

// Add helper function to round quantities to 4 decimal places
function formatQuantity($value, $unit = 'g') {
    if ($value === null || $value === '') return 'N/A';

    // Round to 4 decimal places and remove trailing zeros
    $rounded = rtrim(rtrim(number_format((float)$value, 4, '.', ''), '0'), '.');

    // Add back decimal if it's a whole number but we want to show as decimal
    if (strpos($rounded, '.') === false && $value != (int)$value) {
        $rounded .= '.0';
    }

    return $rounded . ' ' . htmlspecialchars($unit);
}

// Fetch WHMIS hazard information for chemicals
require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();

// Create an array to store hazard information for each chemical
$chemicalHazards = [];
if (!empty($chemicals)) {
    foreach ($chemicals as $chemical) {
        if (isset($chemical['id'])) {
            $hazards = $helper->get_chemical_whmis_hazards($chemical['id']);
            $chemicalHazards[$chemical['id']] = $hazards;
        }
    }
}

// Check if any selected lab is under reconciliation
$reconciliation_warning = null;
if (isset($_SESSION['last_search_query']['lab']) && $_SESSION['last_search_query']['lab'] !== "All") {
    $reconciliation_check = isLabUnderReconciliation($_SESSION['last_search_query']['lab']);
    if ($reconciliation_check) {
        $reconciliation_warning = $reconciliation_check['session'];
    }
}

// New function to check if ANY lab is under reconciliation (for global lockdown)
function anyLabUnderReconciliation() {
    $helper = new DatabaseHelper();
    $active_sessions = $helper->get_active_reconciliation_sessions();
    return !empty($active_sessions);
}

$any_reconciliation_active = anyLabUnderReconciliation();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Chemical Inventory Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="./landing.js" type="module"></script>
    <script src="./sortHeaders.js" type="module" defer></script>
    <script src="../utils/domUtils.js" type="module"></script>
    <link href="../css/output.css" rel="stylesheet">
</head>

<body class="bg-gray-50 dark:bg-gray-900 ">
    <?php include '../navbar.php'; ?>

    <!-- Reconciliation Warning Modal (hidden by default) -->
    <div id="reconciliationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
            <div class="flex justify-between items-center mb-4 pb-2 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                    Reconciliation in Progress
                </h3>
                <button id="closeReconciliationModal" class="text-gray-400 hover:text-gray-500 dark:text-gray-300 dark:hover:text-gray-200">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="mb-6">
                <p class="text-gray-600 dark:text-gray-300">
                    Chemical inventory modifications are currently disabled while reconciliation is in progress. Please complete any active reconciliation sessions first.
                </p>
            </div>
            <div class="flex justify-end">
                <button id="confirmReconciliationModal" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Understand
                </button>
            </div>
        </div>
    </div>

    <!-- Message Container -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="max-w-4xl mx-auto px-4 py-4">
            <div class="<?= ($_SESSION['message_type'] ?? 'error') === 'success' ?
                            'bg-green-100 dark:bg-green-900 border-l-4 border-green-500 text-green-700 dark:text-green-200' :
                            'bg-red-100 dark:bg-red-900 border-l-4 border-red-500 text-red-700 dark:text-red-200' ?> 
                p-4 rounded-md shadow-sm">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <?php if (($_SESSION['message_type'] ?? 'error') === 'success'): ?>
                            <!-- Success Icon -->
                            <svg class="w-4 h-4 text-teal-500 justify-center" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16">
                                <path fill="currentColor" d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0" />
                            </svg>
                        <?php else: ?>
                            <!-- Error Icon -->
                            <svg class="h-5 w-5 text-red-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16">
                                <path fill="currentColor" d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-4.646-2.646a.5.5 0 0 0-.708-.708l-6 6a.5.5 0 0 0 .708.708z" />
                            </svg>

                        <?php endif; ?>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm"><?= htmlspecialchars($_SESSION['message']) ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        ?>
    <?php endif; ?>

    <!-- Reconciliation Warning -->
    <?php if ($reconciliation_warning): ?>
        <div class="max-w-4xl mx-auto px-4 py-4">
            <div class="bg-yellow-100 dark:bg-yellow-900 border-l-4 border-yellow-500 text-yellow-700 dark:text-yellow-200 p-4 rounded-md shadow-sm">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium">
                            <strong>Reconciliation in Progress:</strong> Lab <?= htmlspecialchars($reconciliation_warning['lab']) ?> is currently being reconciled by <?= htmlspecialchars($reconciliation_warning['started_by']) ?>.
                        </p>
                        <p class="text-sm mt-1">Editing chemicals in this lab is temporarily disabled until reconciliation is complete.</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Search Form and Results Container -->
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">

        <div class="container mx-auto px-4 py-8">
            <!-- Header Section -->
            <div class="mb-8 text-center">
                <h1 class="text-3xl md:text-4xl font-bold text-gray-800 dark:text-white">Chemical Inventory</h1>
            </div>

            <!-- Search Form -->
            <form method="GET" action="./landingLogic.php" id="searchForm"
                class="bg-white dark:bg-gray-800 shadow-lg rounded-lg p-4 md:p-6 space-y-6 mb-8">

                <!-- Primary Search Fields -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div class="form-group relative">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Chemical Name</label>
                        <input type="text" name="chemical_name" id="chemical_name" list="chemical-suggestions"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md 
                               bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                        <datalist id="chemical-suggestions"></datalist>
                    </div>

                    <div class="form-group">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">CAS Number</label>
                        <input type="text" name="cas_number" id="cas_number"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md 
                               bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                    </div>

                    <div class="form-group">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Barcode</label>
                        <input type="text" name="barcode" id="barcode"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md 
                               bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                    </div>
                </div>

                <!-- Location Search Fields -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="form-group relative">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Room</label>
                        <input type="text" name="room" id="room" list="room-suggestions" autocomplete="off"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md 
                                   bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                        <datalist id="room-suggestions"></datalist>
                        <div id="room-autocomplete" class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-700 rounded-md shadow-lg hidden">
                        </div>
                    </div>

                    <div class="form-group relative">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Cabinet</label>
                        <input type="text" name="cabinet" id="cabinet" list="cabinet-suggestions" autocomplete="off"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md 
                                   bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                        <datalist id="cabinet-suggestions"></datalist>
                        <div id="cabinet-autocomplete" class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-700 rounded-md shadow-lg hidden">
                        </div>
                    </div>

                    <div class="form-group relative">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Shelf</label>
                        <input type="text" name="shelf" id="shelf" list="shelf-suggestions" autocomplete="off"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md 
                                   bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                        <datalist id="shelf-suggestions"></datalist>
                        <div id="shelf-autocomplete" class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-700 rounded-md shadow-lg hidden">
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row justify-center items-center space-y-3 sm:space-y-0 sm:space-x-4 pt-6">
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-2 bg-blue-600 text-white rounded-md cursor-pointer
                               hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Search
                    </button>
                    <?php if (isset($_SESSION['adminLevel']) && $_SESSION['adminLevel'] > 1): ?>
                        <button type="button" onclick="<?= $any_reconciliation_active ? 'showReconciliationWarning()' : "window.location.href='../addChemical/addChemical.php'" ?>"
                            class="w-full sm:w-auto px-6 py-2 bg-green-600 text-white rounded-md cursor-pointer
                               hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500
                               <?= $any_reconciliation_active ? 'opacity-50 cursor-not-allowed' : '' ?>">
                            Add New Chemical
                        </button>
                    <?php endif; ?>
                    <button type="button" onclick="window.location.href='../clearForm/clearForm.php'"
                        class="w-full sm:w-auto px-6 py-2 bg-gray-600 text-white rounded-md cursor-pointer
                               hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500">
                        Clear
                    </button>
                </div>
            </form>

            <!-- View Toggle -->
            <div class="mb-4 flex justify-end">
                <div class="inline-flex rounded-md shadow-sm" role="group">
                    <button type="button" id="gridViewBtn"
                        class="px-4 py-2 text-sm font-medium text-blue-700 bg-white border border-gray-200 rounded-l-lg hover:bg-gray-100 focus:z-10 focus:ring-2 focus:ring-blue-700 focus:text-blue-700 dark:bg-gray-700 dark:border-gray-600 dark:text-white dark:hover:text-white dark:hover:bg-gray-600 dark:focus:ring-blue-500 dark:focus:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        Grid View
                    </button>
                    <button type="button" id="tableViewBtn"
                        class="px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-r-md hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-2 focus:ring-blue-700 focus:text-blue-700 dark:bg-gray-700 dark:border-gray-600 dark:text-white dark:hover:text-white dark:hover:bg-gray-600 dark:focus:ring-blue-500 dark:focus:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        Table View
                    </button>
                </div>
            </div>

            <!-- Table View (hidden by default) -->
            <div id="tableView" class="overflow-x-auto hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800 shadow-lg rounded-lg">
                    <thead>
                        <tr>
                            <th scope="col" class="sort-header px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400" data-sort="chemical_name">
                                Chemical Name
                            </th>
                            <th scope="col" class="sort-header px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400" data-sort="cas_number">
                                CAS Number
                            </th>
                            <th scope="col" class="sort-header px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400" data-sort="barcode">
                                Barcode
                            </th>
                            <th scope="col" class="sort-header px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400" data-sort="quantity">
                                Quantity
                            </th>
                            <th scope="col" class="sort-header px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400" data-sort="room">
                                Room
                            </th>
                            <th scope="col" class="sort-header px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400" data-sort="cabinet">
                                Cabinet
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <?php foreach ($chemicals as $chemical):
                            // Check if this chemical's lab is under reconciliation
                            $isUnderReconciliation = isLabUnderReconciliation($chemical['lab_space'] ?? '');
                        ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 <?= $isUnderReconciliation ? 'bg-yellow-50 dark:bg-yellow-900/20' : '' ?>">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                    <?= htmlspecialchars($chemical['chemical_name']) ?>
                                    <!-- WHMIS Icons for table view -->
                                    <?php if (isset($chemicalHazards[$chemical['id']]) && !empty($chemicalHazards[$chemical['id']])): ?>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <?php foreach ($chemicalHazards[$chemical['id']] as $hazard): ?>
                                                <?php if (!empty($hazard['hazard_symbol_path'])): ?>
                                                    <img src="<?= htmlspecialchars($hazard['hazard_symbol_path']) ?>"
                                                        alt="<?= htmlspecialchars($hazard['hazard_name']) ?>"
                                                        title="<?= htmlspecialchars($hazard['hazard_name']) ?>"
                                                        class="h-5 w-5 object-contain">
                                                <?php else: ?>
                                                    <span class="inline-flex items-center justify-center h-5 w-auto px-1.5 rounded-md bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200 text-xs font-bold whitespace-nowrap"
                                                        title="<?= htmlspecialchars($hazard['hazard_name']) ?>">
                                                        <?= htmlspecialchars($hazard['hazard_code']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($isUnderReconciliation): ?>
                                        <div class="mt-1 text-xs text-yellow-600 dark:text-yellow-400 bg-yellow-50 dark:bg-yellow-900/30 px-2 py-1 rounded-md inline-flex items-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 inline mr-1" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                            </svg>
                                            Under reconciliation
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">
                                    <?= htmlspecialchars($chemical['cas_number']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">
                                    <?= htmlspecialchars($chemical['barcode']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">
                                    <?= formatQuantity($chemical['quantity'], $chemical['quantity_unit'] ?? 'g') ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">
                                    <?= htmlspecialchars($chemical['room']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-300">
                                    <?= htmlspecialchars($chemical['cabinet']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <form method="get" action="../listChemicals/chemical.php" class="inline">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($chemical['id']) ?>">
                                        <button type="submit"
                                            class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1.5 rounded-md cursor-pointer transition-colors duration-200 flex items-center justify-center
                                                <?= ($isUnderReconciliation || $any_reconciliation_active) ? 'opacity-50 cursor-not-allowed' : '' ?>"
                                            <?= ($isUnderReconciliation || $any_reconciliation_active) ? 'disabled title="Details cannot be viewed during reconciliation"' : '' ?>>
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            View Details
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Grid View (default) -->
            <div id="gridView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($chemicals as $chemical):
                    // Check if this chemical's lab is under reconciliation
                    $isUnderReconciliation = isLabUnderReconciliation($chemical['lab_space'] ?? '');
                ?>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow 
                               <?= $isUnderReconciliation ? 'border-2 border-yellow-500' : '' ?>"
                        data-chemical="<?= htmlspecialchars($chemical['chemical_name']) ?>"
                        data-barcode="<?= htmlspecialchars($chemical['barcode']) ?>"
                        data-room="<?= htmlspecialchars($chemical['room']) ?>"
                        data-quantity="<?= htmlspecialchars($chemical['quantity']) ?>"
                        data-quantity-unit="<?= htmlspecialchars($chemical['quantity_unit'] ?? 'g') ?>">

                        <?php if ($isUnderReconciliation || $any_reconciliation_active): ?>
                            <div class="mb-4 text-xs text-yellow-600 dark:text-yellow-400 bg-yellow-50 dark:bg-yellow-900/30 px-2 py-1 rounded-md">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 inline mr-1" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                </svg>
                                <?= $isUnderReconciliation ? 'Under reconciliation' : 'Reconciliation in progress' ?>
                            </div>
                        <?php endif; ?>

                        <div class="space-y-4">
                            <div class="flex justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                        <?= htmlspecialchars($chemical['chemical_name']) ?>
                                    </h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        CAS: <?= htmlspecialchars($chemical['cas_number']) ?>
                                    </p>
                                </div>
                                <!-- WHMIS Hazard Icons -->
                                <?php if (isset($chemicalHazards[$chemical['id']]) && !empty($chemicalHazards[$chemical['id']])): ?>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($chemicalHazards[$chemical['id']] as $hazard): ?>
                                            <?php if (!empty($hazard['hazard_symbol_path'])): ?>
                                                <img src="<?= htmlspecialchars($hazard['hazard_symbol_path']) ?>"
                                                    alt="<?= htmlspecialchars($hazard['hazard_name']) ?>"
                                                    title="<?= htmlspecialchars($hazard['hazard_name']) ?>"
                                                    class="h-6 w-6 object-contain">
                                            <?php else: ?>
                                                <span class="inline-flex items-center justify-center h-6 w-auto px-2 rounded-md bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200 text-xs font-bold whitespace-nowrap"
                                                    title="<?= htmlspecialchars($hazard['hazard_name']) ?>">
                                                    <?= htmlspecialchars($hazard['hazard_code']) ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <p class="text-gray-600 dark:text-gray-300">
                                        Barcode: <?= htmlspecialchars($chemical['barcode']) ?>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-300">
                                        Room: <?= htmlspecialchars($chemical['room']) ?>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-gray-600 dark:text-gray-300">
                                        Quantity: <?= formatQuantity($chemical['quantity'], $chemical['quantity_unit'] ?? 'g') ?>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-300">
                                        Cabinet: <?= htmlspecialchars($chemical['cabinet']) ?>
                                    </p>
                                </div>
                            </div>

                            <div class="flex justify-end mt-4">
                                <form method="get" action="../listChemicals/chemical.php" class="w-full">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($chemical['id']) ?>">
                                    <button type="submit"
                                        class="w-full bg-blue-500 text-white px-4 py-2 rounded-md cursor-pointer
                                               hover:bg-blue-600 transition-colors
                                               <?= ($isUnderReconciliation || $any_reconciliation_active) ? 'opacity-50 cursor-not-allowed' : '' ?>"
                                        <?= ($isUnderReconciliation || $any_reconciliation_active) ? 'disabled title="Details cannot be viewed during reconciliation"' : '' ?>>
                                        View Details
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Empty State -->
            <?php if (empty($chemicals)): ?>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No chemicals found</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Try adjusting your search parameters or add new chemicals.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script type="module">
        import {
            DOMBuilder
        } from '../utils/domUtils.js';

        document.addEventListener('DOMContentLoaded', function() {
            const gridViewBtn = document.getElementById('gridViewBtn');
            const tableViewBtn = document.getElementById('tableViewBtn');
            const gridView = document.getElementById('gridView');
            const tableView = document.getElementById('tableView');
            const reconciliationModal = document.getElementById('reconciliationModal');
            const closeReconciliationModal = document.getElementById('closeReconciliationModal');
            const confirmReconciliationModal = document.getElementById('confirmReconciliationModal');

            // Set default view from localStorage or use grid view
            const currentView = localStorage.getItem('chemicalViewMode') || 'grid';
            setActiveView(currentView);

            gridViewBtn.addEventListener('click', () => {
                setActiveView('grid');
            });

            tableViewBtn.addEventListener('click', () => {
                setActiveView('table');
            });

            function setActiveView(view) {
                if (view === 'grid') {
                    gridView.classList.remove('hidden');
                    tableView.classList.add('hidden');
                    gridViewBtn.classList.add('text-blue-700', 'dark:bg-gray-600');
                    tableViewBtn.classList.remove('text-blue-700', 'dark:bg-gray-600');
                } else {
                    gridView.classList.add('hidden');
                    tableView.classList.remove('hidden');
                    gridViewBtn.classList.remove('text-blue-700', 'dark:bg-gray-600');
                    tableViewBtn.classList.add('text-blue-700', 'dark:bg-gray-600');
                }

                // Save preference
                localStorage.setItem('chemicalViewMode', view);
            }

            // Function to show reconciliation warning modal
            window.showReconciliationWarning = function() {
                reconciliationModal.classList.remove('hidden');
            };

            // Close modal handlers
            function closeModal() {
                reconciliationModal.classList.add('hidden');
            }

            closeReconciliationModal.addEventListener('click', closeModal);
            confirmReconciliationModal.addEventListener('click', closeModal);

            // Close on backdrop click
            reconciliationModal.addEventListener('click', (e) => {
                if (e.target === reconciliationModal) {
                    closeModal();
                }
            });
        });

        // Add global click handler to prevent navigation to any chemical detail page during reconciliation
        document.addEventListener('click', function(e) {
            // Check for ANY reconciliation active
            if (<?= $any_reconciliation_active ? 'true' : 'false' ?>) {
                // Check if clicked element or its parent is a link to chemical.php or moveChemical.php
                const detailLink = e.target.closest('a[href*="chemical.php"]');
                const moveLink = e.target.closest('a[href*="moveChemical.php"]');
                if (detailLink || moveLink) {
                    e.preventDefault();
                    showReconciliationWarning();
                }
            }
        });

        // Add global submit handler to prevent form submissions to moveChemical.php during reconciliation
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.action && form.action.includes('moveChemical.php') && <?= $any_reconciliation_active ? 'true' : 'false' ?>) {
                e.preventDefault();
                showReconciliationWarning();
            }
        });
    </script>
</body>

</html>