<?php
require_once "../../database/admin-helper.php";
check_login_privileges();
$user = htmlspecialchars($_SESSION['username']);

require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();

// Check for active reconciliation sessions
function anyLabUnderReconciliation() {
    $helper = new DatabaseHelper();
    $active_sessions = $helper->get_active_reconciliation_sessions();
    return !empty($active_sessions);
}

$reconciliation_active = anyLabUnderReconciliation();

// If reconciliation is active, set a flag to show the modal
$show_reconciliation_modal = $reconciliation_active;

// Only continue processing if no reconciliation is active
if (!$reconciliation_active) {
    $chemical = null;
    $chemical_id = null;

    // Check for both POST and GET methods
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $chemical_id = isset($_POST['parentId']) ? intval($_POST['parentId']) : null;
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $chemical_id = isset($_GET['id']) ? intval($_GET['id']) : null;
    }

    if ($chemical_id) {
        $chemical = $helper->pull_chemical_data_by_id($chemical_id);
        $current_location = $helper->pull_lab_by_id($chemical['location_id']);
        $all_lab_spaces = $helper->get_distinct_lab_spaces();
        $all_rooms = $helper->get_rooms_by_lab_space($current_location['lab_space']);
        $all_cabinets = $helper->get_cabinets_for_room($current_location['room']);
        $all_shelves = $helper->get_shelves_for_cabinet($current_location['room'], $current_location['cabinet']);

        // Get WHMIS hazards if available
        $whmis_hazards = $helper->get_chemical_whmis_hazards($chemical_id);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Move Chemical</title>
    <link href="../css/output.css" rel="stylesheet">
    <script src="./dynamic-room-loading.js" type="module"></script>
    <script src="./search.js" type="module"></script>
    <script src="./move-form-validation.js" type="module"></script>
</head>

<body class="bg-gray-50 dark:bg-gray-900 min-h-screen">
    <?php include '../navbar.php'; ?>

    <!-- Reconciliation Warning Modal -->
    <?php if ($show_reconciliation_modal): ?>
        <div id="reconciliationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center backdrop-blur-sm">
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
                    <div class="flex items-center justify-center mb-4">
                        <div class="rounded-full bg-yellow-100 dark:bg-yellow-900 p-3">
                            <svg class="h-8 w-8 text-yellow-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 text-center mb-2">
                        <span class="font-semibold text-gray-900 dark:text-white">Chemical movement is disabled.</span>
                    </p>
                    <p class="text-gray-600 dark:text-gray-300 text-center">
                        A reconciliation is currently in progress. To maintain inventory accuracy, chemical movements are temporarily disabled until the reconciliation is completed.
                    </p>
                </div>
                <div class="flex justify-center">
                    <button id="confirmReconciliationModal" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                        Return to Inventory
                    </button>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('confirmReconciliationModal').addEventListener('click', function() {
                    window.location.href = '../landing/landing.php';
                });

                document.getElementById('closeReconciliationModal').addEventListener('click', function() {
                    window.location.href = '../landing/landing.php';
                });
            });
        </script>
    <?php else: ?>
        <!-- Regular page content when no reconciliation is active -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
            <?php if (!$chemical): ?>
                <!-- Search Interface -->
                <div class="space-y-4 sm:space-y-6">
                    <div class="text-center">
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Move Chemical</h1>
                        <p class="mt-2 text-gray-600 dark:text-gray-400">Search for a chemical to relocate</p>
                    </div>

                    <div class="max-w-xl mx-auto w-full relative"> <!-- Added relative positioning -->
                        <div class="relative">
                            <input type="text"
                                id="search-input"
                                placeholder="Search by chemical name, CAS#, or barcode..."
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 
                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm text-lg">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                <svg class="h-5 w-5 text-gray-400 dark:text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>

                        <!-- Search results container updated to use fixed positioning -->
                        <div id="search-results" class="hidden">
                            <!-- Content will be added by JavaScript -->
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Move Interface -->
                <div>
                    <div class="text-center mb-6 sm:mb-8">
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white">Relocate Chemical</h1>
                        <p class="mt-2 sm:mt-3 text-gray-600 dark:text-gray-400 text-base sm:text-lg">
                            <span class="font-semibold text-blue-600 dark:text-blue-400">
                                <?= htmlspecialchars($chemical['chemical_name']) ?>
                            </span>
                        </p>
                    </div>

                    <!-- Grid container with responsive layout -->
                    <div class="grid grid-cols-1 gap-4 sm:gap-8 lg:grid-cols-12 lg:gap-8">
                        <!-- Current Location Card - 5 columns on large screens -->
                        <div class="lg:col-span-5 bg-white dark:bg-gray-800 rounded-xl shadow-lg p-5 sm:p-6 border border-gray-100 dark:border-gray-700 transition-all hover:shadow-xl">
                            <div class="flex items-start justify-between mb-4">
                                <h2 class="text-lg sm:text-xl font-semibold text-gray-900 dark:text-white">Current Location</h2>
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-200">
                                    Source
                                </span>
                            </div>

                            <!-- Chemical details -->
                            <div class="mb-5 sm:mb-6 pb-5 sm:pb-6 border-b border-gray-200 dark:border-gray-700">
                                <h3 class="text-lg sm:text-xl font-bold text-gray-800 dark:text-gray-100 mb-2 break-words">
                                    <?= htmlspecialchars($chemical['chemical_name']) ?>
                                </h3>
                                <div class="flex flex-wrap gap-2 mb-4">
                                    <!-- CAS badge -->
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs sm:text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                        <span class="mr-1 text-gray-500 dark:text-gray-400">CAS:</span>
                                        <?= htmlspecialchars($chemical['cas_number']) ?>
                                    </span>

                                    <!-- Barcode badge -->
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs sm:text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                        <span class="mr-1 text-gray-500 dark:text-gray-400">ID:</span>
                                        <?= htmlspecialchars($chemical['barcode']) ?>
                                    </span>

                                    <!-- Quantity badge -->
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs sm:text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                        <?= htmlspecialchars($chemical['quantity'] . ' ' . $chemical['quantity_unit']) ?>
                                    </span>
                                </div>

                                <?php if (!empty($whmis_hazards)): ?>
                                    <div class="mt-4">
                                        <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Hazards:</p>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($whmis_hazards as $hazard): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200">
                                                    <?= htmlspecialchars($hazard['hazard_name']) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Location details with icons -->
                            <div class="space-y-3 sm:space-y-4 text-sm sm:text-base">
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-500 dark:text-gray-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    <span class="text-gray-600 dark:text-gray-300 font-medium">Lab Space:</span>
                                    <span class="ml-2 text-gray-900 dark:text-gray-100"><?= htmlspecialchars($current_location['lab_space']) ?></span>
                                </div>

                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-500 dark:text-gray-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span class="text-gray-600 dark:text-gray-300 font-medium">Room:</span>
                                    <span class="ml-2 text-gray-900 dark:text-gray-100"><?= htmlspecialchars($current_location['room']) ?></span>
                                </div>

                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-500 dark:text-gray-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="text-gray-600 dark:text-gray-300 font-medium">Cabinet:</span>
                                    <span class="ml-2 text-gray-900 dark:text-gray-100"><?= htmlspecialchars($current_location['cabinet']) ?></span>
                                </div>

                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-500 dark:text-gray-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span class="text-gray-600 dark:text-gray-300 font-medium">Shelf:</span>
                                    <span class="ml-2 text-gray-900 dark:text-gray-100"><?= htmlspecialchars($current_location['shelf']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Arrow section - 2 columns on large screens -->
                        <div class="hidden lg:flex lg:col-span-2 items-center justify-center">
                            <div class="flex flex-col items-center">
                                <!-- Arrow animation -->
                                <div class="relative transform transition-transform animate-pulse">
                                    <svg class="w-16 h-16 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                    </svg>
                                    <div class="absolute inset-0 bg-blue-100 dark:bg-blue-900 rounded-full opacity-20 scale-75 blur-lg"></div>
                                </div>
                                <span class="mt-3 text-sm font-medium text-gray-600 dark:text-gray-400">Relocate To</span>
                            </div>
                        </div>

                        <!-- Mobile arrow indicator - improved for mobile -->
                        <div class="flex flex-col items-center justify-center lg:hidden py-4">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Relocate To</span>
                            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center">
                                <svg class="w-8 h-8 text-blue-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- New Location Form - 5 columns on large screens -->
                        <div class="lg:col-span-5 bg-white dark:bg-gray-800 rounded-xl shadow-lg p-5 sm:p-6 border border-gray-100 dark:border-gray-700 transition-all hover:shadow-xl">
                            <div class="flex items-start justify-between mb-5 sm:mb-6">
                                <h2 class="text-lg sm:text-xl font-semibold text-gray-900 dark:text-white">New Location</h2>
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-200">
                                    Destination
                                </span>
                            </div>

                            <form method="POST" id="moveForm" action="processMoveChemical.php" class="space-y-5">
                                <input type="hidden" name="parentId" value="<?= $chemical_id ?>">

                                <!-- Lab Space Select -->
                                <div>
                                    <label for="lab_space" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Lab Space
                                    </label>
                                    <div class="relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                        </div>
                                        <select id="lab_space" name="lab_space" required
                                            class="pl-10 block w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white py-2.5 sm:py-3
                                               focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                            <?php foreach ($all_lab_spaces as $lab_space): ?>
                                                <option value="<?= htmlspecialchars($lab_space) ?>"
                                                    <?= ($lab_space === $current_location['lab_space']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($lab_space) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Room Select -->
                                <div>
                                    <label for="room" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Room
                                    </label>
                                    <div class="relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                            </svg>
                                        </div>
                                        <select id="room" name="room" required
                                            class="pl-10 block w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white py-2.5 sm:py-3
                                               focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                            <option value="" disabled<?= empty($all_rooms) ? ' selected' : '' ?>>Select Room</option>
                                            <?php foreach ($all_rooms as $room): ?>
                                                <option value="<?= htmlspecialchars($room) ?>"
                                                    <?= ($room === $current_location['room']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($room) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Cabinet Select -->
                                <div>
                                    <label for="cabinet" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Cabinet
                                    </label>
                                    <div class="relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <select id="cabinet" name="cabinet" required
                                            class="pl-10 block w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white py-2.5 sm:py-3
                                               focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                            <option value="" disabled<?= empty($all_cabinets) ? ' selected' : '' ?>>Select Cabinet</option>
                                            <?php foreach ($all_cabinets as $cabinet): ?>
                                                <option value="<?= htmlspecialchars($cabinet) ?>"
                                                    <?= ($cabinet === $current_location['cabinet']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cabinet) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Shelf Select -->
                                <div>
                                    <label for="shelf" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Shelf
                                    </label>
                                    <div class="relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                            </svg>
                                        </div>
                                        <select id="shelf" name="shelf" required
                                            class="pl-10 block w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white py-2.5 sm:py-3
                                               focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                            <option value="" disabled<?= empty($all_shelves) ? ' selected' : '' ?>>Select Shelf</option>
                                            <?php foreach ($all_shelves as $shelf): ?>
                                                <option value="<?= htmlspecialchars($shelf) ?>"
                                                    <?= ($shelf === $current_location['shelf']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($shelf) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Action buttons -->
                                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 pt-4">
                                    <a href="../listChemicals/chemical.php?id=<?= $chemical_id ?>"
                                        class="flex-1 inline-flex justify-center items-center px-4 py-2.5 sm:py-3 border border-gray-300 
                                          dark:border-gray-600 shadow-sm text-sm font-medium rounded-lg text-gray-700 
                                          dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 
                                          dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 
                                          focus:ring-gray-500 transition-colors">
                                        <svg class="mr-2 -ml-1 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                        Cancel
                                    </a>
                                    <button type="submit" name="move_submit"
                                        class="flex-1 inline-flex justify-center items-center px-4 py-2.5 sm:py-3 bg-blue-600 
                                           hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm 
                                           focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 
                                           transition-colors">
                                        <svg class="mr-2 -ml-1 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        Move Chemical
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Simplified info section -->
                    <div class="mt-6 sm:mt-8 bg-blue-50 dark:bg-blue-900 rounded-lg p-3 sm:p-4 shadow-sm border border-blue-100 dark:border-blue-800">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 text-blue-400 dark:text-blue-300 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                            <p class="ml-3 text-xs sm:text-sm text-blue-700 dark:text-blue-300">
                                Relocating will update inventory records and all system locations.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Add a subtle loading indicator overlay that shows during form submission -->
        <div id="loading-overlay" class="fixed inset-0 bg-black bg-opacity-25 backdrop-blur-sm hidden flex items-center justify-center z-50">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-5 shadow-xl flex items-center">
                <svg class="animate-spin -ml-1 mr-3 h-8 w-8 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <p class="font-medium text-gray-800 dark:text-gray-200">Moving chemical...</p>
            </div>
        </div>
    <?php endif; ?>
</body>

</html>