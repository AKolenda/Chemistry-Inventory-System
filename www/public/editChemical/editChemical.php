<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

// Start output buffering
ob_start();

check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);
$helper = new DatabaseHelper();

// Add these near the top after DatabaseHelper initialization
$mass_units = $helper->get_units_by_type('mass');
$volume_units = $helper->get_units_by_type('volume');

// Get all labs for dropdown - using get_distinct_lab_spaces which returns a flat array
$all_labs = $helper->get_distinct_lab_spaces();

// Get WHMIS hazard categories
$whmis_hazards = $helper->get_all_whmis_hazards();

// Get chemical's current hazards if ID is in session
$selected_hazard_ids = [];
if (isset($_SESSION['edit_chemical_id'])) {
    $selected_hazards = $helper->get_chemical_whmis_hazards($_SESSION['edit_chemical_id']);
    $selected_hazard_ids = array_column($selected_hazards, 'id');
}

// Store chemical ID in session for back button handling
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['parentId'])) {
    $_SESSION['edit_chemical_id'] = intval(htmlspecialchars($_POST['parentId']));
    // Redirect to self using GET to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle form submission for updating chemical
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['update_chemical'])) {
    try {
        // Get current chemical data to check if location changed
        $currentData = $helper->pull_chemical_data_by_id($_SESSION['edit_chemical_id']);
        $currentLocation = $helper->pull_lab_by_id($currentData['location_id']);

        // Extract location data from form
        $newLocationData = [
            'lab_space' => $_POST['lab_space'],
            'room' => $_POST['room'],
            'shelf' => $_POST['shelf'],
            'cabinet' => $_POST['cabinet']
        ];

        // Extract chemical data from form
        $newChemicalData = [
            'chemical_name' => $_POST['chemical_name'],
            'cas_number' => $_POST['cas_number'],
            'barcode' => $_POST['barcode'],
            'quantity' => $_POST['quantity'],
            'quantity_unit' => $_POST['quantity_unit'],
            'bottle_size' => $_POST['bottle_size'],
            'bottle_size_unit' => $_POST['bottle_size_unit'],
            'sds_link' => $_POST['sds_link']
        ];

        // Check if location has changed
        $locationChanged = ($currentLocation['lab_space'] !== $newLocationData['lab_space'] ||
            $currentLocation['room'] !== $newLocationData['room'] ||
            $currentLocation['cabinet'] !== $newLocationData['cabinet'] ||
            $currentLocation['shelf'] !== $newLocationData['shelf']);



        // If location changed, handle it separately like in processMoveChemical.php
        if ($locationChanged) {
            // First, create or get the location ID - using same method as in processMoveChemical.php
            $location_id = $helper->add_location($newLocationData);
            $location_id = intval($location_id);

            // Move the chemical to the new location - using same method as in processMoveChemical.php
            $moveSuccess = $helper->move_chemical($_SESSION['edit_chemical_id'], $location_id, $user);

            if (!$moveSuccess) {
                throw new Exception("Failed to update chemical location");
            }
        }

        // Now update the chemical data without changing the location
        // We'll use a different method that doesn't touch location data
        $updateSuccess = $helper->update_chemical_details($newChemicalData, $_SESSION['edit_chemical_id'], $user);

        if (!$updateSuccess) {
            throw new Exception("Failed to update chemical details");
        }

        // Extract selected WHMIS hazard IDs
        $whmis_ids = isset($_POST['whmis_hazards']) ? $_POST['whmis_hazards'] : [];

        // Update chemical's WHMIS hazards
        $helper->update_chemical_whmis_hazards($_SESSION['edit_chemical_id'], $whmis_ids);

        $_SESSION['message'] = "Chemical updated successfully";
        $_SESSION['message_type'] = "success";

        // Redirect to chemical details page with the chemical ID
        header("Location: ../listChemicals/chemical.php?id=" . htmlspecialchars($_SESSION['edit_chemical_id']));
        exit();
    } catch (Exception $e) {
        $_SESSION['message'] = "Error updating chemical: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
}

// Get chemical data if ID is in session
$data = [];
if (isset($_SESSION['edit_chemical_id'])) {
    $data = $helper->pull_chemical_data_by_id($_SESSION['edit_chemical_id']);
    if (!$data) {
        $_SESSION['message'] = "Chemical not found";
        header("Location: ../landing/landing.php");
        exit();
    }
}

ob_end_flush();
?>

<!DOCTYPE html>
<html>

<head>
    <title>Edit Chemical</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="../css/output.css" rel="stylesheet">
    <script src="./editChemical.js" type="module"></script>
</head>

<body class="bg-gray-50">
    <?php include '../navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="mb-6 <?= ($_SESSION['message_type'] ?? 'error') === 'success' ?
                                    'bg-green-50 border-green-500 text-green-700' :
                                    'bg-red-50 border-red-500 text-red-700' ?> border-l-4 p-4 rounded-md">
                <p><?= htmlspecialchars($_SESSION['message']) ?></p>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Chemical</h1>
            </div>

            <form method="POST" class="p-6 space-y-6" id="chemical-edit-form">
                <!-- Chemical Information Section -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Chemical Information</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Chemical Name</label>
                                <input type="text" name="chemical_name" value="<?= htmlspecialchars($data['chemical_name'] ?? '') ?>"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">CAS Number</label>
                                <input type="text" name="cas_number" value="<?= htmlspecialchars($data['cas_number'] ?? '') ?>"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Barcode</label>
                                <input type="text" name="barcode" value="<?= htmlspecialchars($data['barcode'] ?? '') ?>"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quantity</label>
                                <div class="flex space-x-2">
                                    <input type="number" name="quantity" value="<?= htmlspecialchars($data['quantity'] ?? '') ?>"
                                        step="0.01" min="0"
                                        class="flex-1 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                               focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                                    <select name="quantity_unit"
                                        class="w-24 px-2 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <?php foreach ($mass_units as $unit): ?>
                                            <option value="<?= htmlspecialchars($unit['unit_name']) ?>"
                                                <?= ($data['quantity_unit'] ?? 'g') === $unit['unit_name'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($unit['unit_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Container Size</label>
                                <div class="flex space-x-2">
                                    <input type="number" name="bottle_size" value="<?= htmlspecialchars($data['bottle_size'] ?? '') ?>"
                                        step="0.01" min="0"
                                        class="flex-1 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                               focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                                    <select name="bottle_size_unit"
                                        class="w-24 px-2 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <?php foreach ($volume_units as $unit): ?>
                                            <option value="<?= htmlspecialchars($unit['unit_name']) ?>"
                                                <?= ($data['bottle_size_unit'] ?? 'ml') === $unit['unit_name'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($unit['unit_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">SDS Link</label>
                                <input type="url" name="sds_link" id="sds_link" value="<?= htmlspecialchars($data['sds_link'] ?? '') ?>"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Optional - Enter SDS URL">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Location Information Section -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Location Information</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Lab Space</label>
                                <select id="lab_space" name="lab_space" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select lab space</option>
                                    <?php foreach ($all_labs as $lab): ?>
                                        <option value="<?= htmlspecialchars($lab) ?>"
                                            <?= ($data['lab_space'] ?? '') === $lab ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($lab) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Room</label>
                                <select id="room" name="room" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="<?= htmlspecialchars($data['room'] ?? '') ?>">
                                        <?= htmlspecialchars($data['room'] ?? 'Select room') ?>
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Cabinet</label>
                                <select id="cabinet" name="cabinet" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="<?= htmlspecialchars($data['cabinet'] ?? '') ?>">
                                        <?= htmlspecialchars($data['cabinet'] ?? 'Select cabinet') ?>
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Shelf</label>
                                <select id="shelf" name="shelf" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="<?= htmlspecialchars($data['shelf'] ?? '') ?>">
                                        <?= htmlspecialchars($data['shelf'] ?? 'Select shelf') ?>
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">WHMIS Hazard Categories</h2>
                    </div>
                    <div class="p-6">
                        <p class="mb-4 text-sm text-gray-700 dark:text-gray-300">Select all hazard categories that apply to this chemical:</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4" id="whmis-container">
                            <?php foreach ($whmis_hazards as $hazard): ?>
                                <div class="flex items-center">
                                    <input type="checkbox"
                                        id="whmis_<?= $hazard['id'] ?>"
                                        name="whmis_hazards[]"
                                        value="<?= $hazard['id'] ?>"
                                        <?= in_array($hazard['id'], $selected_hazard_ids) ? 'checked' : '' ?>
                                        class="h-4 w-4 text-blue-600 rounded border-gray-300 dark:border-gray-600
                                                  focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-gray-100
                                                  dark:bg-gray-700 dark:focus:ring-offset-gray-800">
                                    <label for="whmis_<?= $hazard['id'] ?>"
                                        class="ml-2 block text-sm text-gray-900 dark:text-gray-100 cursor-pointer">
                                        <span class="flex items-center">
                                            <?php if (!empty($hazard['hazard_symbol_path'])): ?>
                                                <img src="<?= htmlspecialchars($hazard['hazard_symbol_path']) ?>"
                                                    alt="<?= htmlspecialchars($hazard['hazard_name']) ?>"
                                                    class="h-6 w-6 mr-1">
                                            <?php else: ?>
                                                <span class="inline-block mr-1 px-2 py-0.5 text-xs font-bold rounded bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200">
                                                    <?= htmlspecialchars($hazard['hazard_code']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars($hazard['hazard_name']) ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end space-x-4">
                    <a href="../listChemicals/chemical.php?id=<?= htmlspecialchars($_SESSION['edit_chemical_id'] ?? '') ?>"
                        class="px-6 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300
                        hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 
                         cursor-pointer">
                        Cancel
                    </a>
                    <button type="submit" name="update_chemical" id="submit-btn"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 
                        focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 
                         cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SDS Warning Modal -->
    <div id="sds-warning-modal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden items-center justify-center backdrop-blur-sm">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-md w-full mx-4 shadow-xl">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">
                No SDS Link Provided
            </h3>
            <p class="text-gray-600 dark:text-gray-300 mb-6">
                You are about to update a chemical without an SDS link. Are you sure you want to continue?
            </p>
            <div class="flex justify-end space-x-4">
                <button type="button" id="cancel-submit"
                    class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg 
                           text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 
                           transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="confirm-submit"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 
                           transition-colors cursor-pointer">
                    Continue Anyway
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('chemical-edit-form');
            const submitBtn = document.getElementById('submit-btn');
            const sdsWarningModal = document.getElementById('sds-warning-modal');
            const cancelSubmit = document.getElementById('cancel-submit');
            const confirmSubmit = document.getElementById('confirm-submit');
            const sdsLink = document.getElementById('sds_link');

            // Handle form submission and SDS validation
            if (form) {
                form.addEventListener('submit', function(e) {
                    // SDS validation is optional - no need to stop submission if SDS link is empty
                    // The form will submit normally, even if SDS link is empty
                });
            }

            // Add click handlers for modal controls
            if (cancelSubmit) {
                cancelSubmit.addEventListener('click', function() {
                    sdsWarningModal.classList.add('hidden');
                    sdsWarningModal.classList.remove('flex');
                });
            }

            if (confirmSubmit) {
                confirmSubmit.addEventListener('click', function() {
                    sdsWarningModal.classList.add('hidden');
                    sdsWarningModal.classList.remove('flex');
                    form.submit();
                });
            }
        });
    </script>
</body>

</html>