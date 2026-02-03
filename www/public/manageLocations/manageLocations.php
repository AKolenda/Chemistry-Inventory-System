<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // Only super admins can manage locations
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

$lab_spaces = $helper->get_distinct_lab_spaces();
$locations = $helper->get_all_locations_with_counts(); // New method to add

if (isset($_SESSION['message'])) {
    $message = htmlspecialchars($_SESSION['message']);
    $messageType = $_SESSION['message_type'] ?? 'error';
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Locations</title>
    <link href="../css/output.css" rel="stylesheet">
    <script src="./location-manager.js" type="module"></script>
    <script type="module">
        import {
            ThemeManager
        } from '../utils/themeManager.js';

        window.themeManager = ThemeManager;
        ThemeManager.init();
    </script>
</head>

<body class="bg-gray-100 dark:bg-gray-900">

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
                        <span class="font-semibold text-gray-900 dark:text-white">Location management is disabled.</span>
                    </p>
                    <p class="text-gray-600 dark:text-gray-300 text-center">
                        A reconciliation is currently in progress. To maintain inventory accuracy, location management is temporarily disabled until the reconciliation is completed.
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
    <?php endif; ?>

    <?php if (isset($message)): ?>
        <div id="message"
            class="max-w-4xl mx-auto mt-4 p-3 sm:p-4 rounded-lg 
            <?= $messageType === 'error' ?
                'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200' :
                'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' ?>">
            <p class="text-center text-sm sm:text-base"><?= $message ?></p>
        </div>
    <?php endif; ?>

    <?php if (!$show_reconciliation_modal): ?>
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-8">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 sm:mb-8 gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white">Manage Locations</h1>
                <button onclick="showNewLocationForm()"
                    class="w-full sm:w-auto bg-green-600 dark:bg-green-500 text-white px-4 py-3 sm:py-2 rounded-lg 
                       hover:bg-green-700 dark:hover:bg-green-600 transition-colors 
                       focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 cursor-pointer
                       text-sm sm:text-base">
                    Add New Location
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                <?php foreach ($locations as $location): ?>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 border border-gray-100 dark:border-gray-700"
                        data-location-id="<?= $location['id'] ?>"
                        data-chemical-count="<?= $location['chemical_count'] ?>">

                        <div class="p-4 sm:p-6 space-y-3 sm:space-y-4">
                            <div class="flex justify-between items-center border-b border-gray-100 dark:border-gray-700 pb-3 sm:pb-4">
                                <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white">Location Details</h3>
                                <span class="bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 px-2 sm:px-3 py-1 rounded-full text-xs sm:text-sm font-medium">
                                    <?= htmlspecialchars($location['chemical_count']) ?> chemicals
                                </span>
                            </div>

                            <div class="space-y-2 sm:space-y-3">
                                <div class="grid grid-cols-3 gap-1 sm:gap-2">
                                    <span class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">Lab Space:</span>
                                    <span class="col-span-2 text-xs sm:text-sm text-gray-900 dark:text-gray-100"><?= htmlspecialchars($location['lab_space']) ?></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1 sm:gap-2">
                                    <span class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">Room:</span>
                                    <span class="col-span-2 text-xs sm:text-sm text-gray-900 dark:text-gray-100"><?= htmlspecialchars($location['room']) ?></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1 sm:gap-2">
                                    <span class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">Cabinet:</span>
                                    <span class="col-span-2 text-xs sm:text-sm text-gray-900 dark:text-gray-100"><?= htmlspecialchars($location['cabinet']) ?></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1 sm:gap-2">
                                    <span class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">Shelf:</span>
                                    <span class="col-span-2 text-xs sm:text-sm text-gray-900 dark:text-gray-100"><?= htmlspecialchars($location['shelf']) ?></span>
                                </div>
                            </div>

                            <div class="pt-3 sm:pt-4 flex flex-col sm:flex-row gap-2 sm:space-x-3">
                                <button onclick="showEditForm(<?= htmlspecialchars(json_encode($location)) ?>)"
                                    class="w-full bg-indigo-600 dark:bg-indigo-500 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-indigo-700 dark:hover:bg-indigo-600 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 cursor-pointer text-sm">
                                    Edit
                                </button>
                                <button onclick="showDeleteOptions(<?= $location['id'] ?>)"
                                    class="w-full bg-red-600 dark:bg-red-500 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-red-700 dark:hover:bg-red-600 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 cursor-pointer text-sm">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Edit Location Modal -->
    <div id="editModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-70 backdrop-blur-sm z-50 overflow-y-auto hidden flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 w-full max-w-md sm:max-w-xl rounded-xl shadow-2xl overflow-hidden transform transition-all">
            <div class="p-5 sm:p-8">
                <div class="flex justify-between items-center mb-4 sm:mb-6">
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Edit Location</h2>
                    <button class="close text-gray-400 hover:text-gray-500 focus:outline-none cursor-pointer">
                        <span class="text-2xl sm:text-3xl">&times;</span>
                    </button>
                </div>
                <form id="editForm" action="processLocation.php" method="POST" class="space-y-4 sm:space-y-6">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" id="edit_location_id" name="location_id">

                    <div class="space-y-2">
                        <label for="edit_lab_space" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Lab Space</label>
                        <input type="text" id="edit_lab_space" name="lab_space" required class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                    </div>
                    <div class="space-y-2">
                        <label for="edit_room" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Room</label>
                        <input type="text" id="edit_room" name="room" required class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                    </div>
                    <div class="space-y-2">
                        <label for="edit_cabinet" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Cabinet</label>
                        <input type="text" id="edit_cabinet" name="cabinet" required class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                    </div>
                    <div class="space-y-2">
                        <label for="edit_shelf" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Shelf</label>
                        <input type="text" id="edit_shelf" name="shelf" required class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                    </div>

                    <div class="flex justify-end space-x-3 pt-4">
                        <button type="button" class="close px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 cursor-pointer">Cancel</button>
                        <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Location Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-70 backdrop-blur-sm z-50 overflow-y-auto hidden flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 w-full max-w-md sm:max-w-xl rounded-xl shadow-2xl overflow-hidden transform transition-all">
            <div class="p-5 sm:p-8">
                <div class="flex justify-between items-center mb-4 sm:mb-6">
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Delete Location</h2>
                    <button class="close text-gray-400 hover:text-gray-500 focus:outline-none cursor-pointer">
                        <span class="text-2xl sm:text-3xl">&times;</span>
                    </button>
                </div>
                <form id="deleteForm" action="processLocation.php" method="POST" class="space-y-4 sm:space-y-6" onsubmit="return validateDeleteForm()">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" id="delete_location_id" name="location_id">

                    <!-- Options for locations with chemicals -->
                    <div id="moveOptions" class="space-y-4" style="display: none;">
                        <p class="text-sm text-gray-700 dark:text-gray-300">This location contains chemicals. Choose an action:</p>
                        <div class="space-y-2">
                            <label class="flex items-center space-x-2 p-3 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer">
                                <input type="radio" name="delete_action" value="move" class="form-radio h-4 w-4 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500">
                                <span class="text-sm text-gray-900 dark:text-gray-100">Move chemicals to another location and delete this one</span>
                            </label>
                            <div id="locationSelectContainer" class="pl-6 space-y-2">
                                <label for="new_location_id" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Destination Location:</label>
                                <select id="new_location_id" name="new_location_id" class="w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                    <!-- Options will be populated by JavaScript -->
                                </select>
                            </div>
                            <label class="flex items-center space-x-2 p-3 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer">
                                <input type="radio" name="delete_action" value="delete" class="form-radio h-4 w-4 text-red-600 dark:text-red-400 focus:ring-red-500">
                                <span class="text-sm text-red-700 dark:text-red-300">Delete this location and all chemicals within it (irreversible)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Confirmation for locations without chemicals -->
                    <div id="confirmDeleteSection" class="space-y-4" style="display: none;">
                        <p class="text-sm text-gray-700 dark:text-gray-300">Are you sure you want to delete this location? This action cannot be undone.</p>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4">
                        <button type="button" class="close px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 cursor-pointer">Cancel</button>
                        <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 cursor-pointer">Confirm Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>

</html>