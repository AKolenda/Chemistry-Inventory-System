<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

// Check if user has appropriate access level
check_admin_privileges(); // Only admins can add chemicals
$user = htmlspecialchars($_SESSION['username']);

// Check for any active reconciliation sessions
function anyLabUnderReconciliation() {
    $helper = new DatabaseHelper();
    $active_sessions = $helper->get_active_reconciliation_sessions();
    return !empty($active_sessions);
}

$any_reconciliation_active = anyLabUnderReconciliation();

// If any reconciliation is active, prevent chemical addition
if ($any_reconciliation_active) {
    $_SESSION['message'] = "Chemical inventory modifications are disabled while reconciliation is in progress.";
    $_SESSION['message_type'] = "error";
    header("Location: ../landing/landing.php");
    exit;
}

$helper = new DatabaseHelper();

$mass_units = $helper->get_units_by_type('mass');
$volume_units = $helper->get_units_by_type('volume');

// Get WHMIS hazard categories
$whmis_hazards = $helper->get_all_whmis_hazards();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['chemical_name'])) {
    try {
        // Validate inputs
        $quantity = floatval($_POST['quantity']);
        $bottle_size = floatval($_POST['bottle_size']);

        // Updated validation for DECIMAL(24,8)
        if ($quantity <= 0 || $quantity > 9999999999999999.99999999) {
            throw new Exception("Invalid quantity value. Must be greater than 0 and within database limits.");
        }

        if ($bottle_size <= 0 || $bottle_size > 9999999999999999.99999999) {
            throw new Exception("Invalid bottle size value. Must be greater than 0 and within database limits.");
        }

        // First add location and get its ID
        $locationData = [
            'lab_space' => $_POST['lab_space'],
            'room' => $_POST['room'],
            'shelf' => $_POST['shelf'],
            'cabinet' => $_POST['cabinet']
        ];

        $location_id = $helper->add_location($locationData);

        // Then add chemical with the location ID
        $chemicalData = [
            'chemical_name' => $_POST['chemical_name'],
            'cas_number' => $_POST['cas_number'],
            'barcode' => $_POST['barcode'],
            'quantity' => $quantity,  // Use validated value
            'quantity_unit' => $_POST['quantity_unit'],
            'bottle_size' => $bottle_size,  // Use validated value
            'bottle_size_unit' => $_POST['bottle_size_unit'],
            'sds_link' => $_POST['sds_link'],
            'location_id' => $location_id
        ];

        $chemical_id = $helper->add_chemical($chemicalData);

        // Add WHMIS hazards if any were selected
        if (isset($_POST['whmis_hazards']) && !empty($_POST['whmis_hazards'])) {
            $helper->add_chemical_whmis_hazards($chemical_id, $_POST['whmis_hazards']);
        }

        // Log the addition
        $helper->log_new_chemical($chemicalData, $locationData, $chemical_id, $user);

        $_SESSION['message'] = "Chemical added successfully";
        $_SESSION['message_type'] = "success";
        header("Location: ../landing/landing.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['message'] = "Error adding chemical: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Add New Chemical</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="../css/output.css" rel="stylesheet">
</head>

<body class="bg-gray-50 dark:bg-gray-900 ">
    <?php include '../navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="mb-6 <?= ($_SESSION['message_type'] ?? 'error') === 'success' ?
                                    'bg-green-50 dark:bg-green-900 border-green-500 text-green-700 dark:text-green-200' :
                                    'bg-red-50 dark:bg-red-900 border-red-500 text-red-700 dark:text-red-200' ?> 
                            border-l-4 p-4 rounded-md">
                <p><?= htmlspecialchars($_SESSION['message']) ?></p>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Add New Chemical</h1>
            </div>

            <form method="POST" class="p-6 space-y-6">
                <!-- Chemical Information Section -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Chemical Information</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Chemical Name</label>
                                <input type="text" name="chemical_name" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Enter chemical name">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">CAS Number</label>
                                <input type="text" name="cas_number" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Enter CAS Number">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Barcode</label>
                                <div class="input-group">
                                    <input type="text"
                                        id="barcodeInput"
                                        name="barcode"
                                        required
                                        class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                               bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                               focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Enter barcode">
                                    <!-- Warning message container for barcode -->
                                    <div class="warning-message-container mt-1"></div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quantity</label>
                                <div class="input-group">
                                    <div class="flex space-x-2">
                                        <input type="number"
                                            id="quantityInput"
                                            name="quantity"
                                            required
                                            min="0.00000001"
                                            max="9999999999999999.99999999"
                                            step="0.00000001"
                                            pattern="\d*\.?\d{0,8}"
                                            title="Please enter a valid quantity with up to 8 decimal places"
                                            class="flex-1 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="Enter quantity">
                                        <select name="quantity_unit"
                                            class="w-24 px-2 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                            <?php foreach ($mass_units as $unit): ?>
                                                <option value="<?= htmlspecialchars($unit['unit_name']) ?>"
                                                    <?= $unit['unit_name'] === 'g' ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($unit['unit_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <!-- Warning message container for quantity -->
                                    <div class="warning-message-container mt-1"></div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bottle Size</label>
                                <div class="input-group">
                                    <div class="flex space-x-2">
                                        <input type="number"
                                            id="bottleSizeInput"
                                            name="bottle_size"
                                            required
                                            min="0.00000001"
                                            max="9999999999999999.99999999"
                                            step="0.00000001"
                                            pattern="\d*\.?\d{0,8}"
                                            title="Please enter a valid bottle size with up to 8 decimal places"
                                            class="flex-1 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="Enter size">
                                        <select name="bottle_size_unit"
                                            class="w-24 px-2 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                                   bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                                   focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                            <?php foreach ($volume_units as $unit): ?>
                                                <option value="<?= htmlspecialchars($unit['unit_name']) ?>"
                                                    <?= $unit['unit_name'] === 'ml' ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($unit['unit_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <!-- Warning message container for bottle size -->
                                    <div class="warning-message-container mt-1"></div>
                                </div>
                            </div>
                            <div class="mb-6">
                                <label for="sds_link" class="block mb-2 text-sm font-medium text-gray-900 dark:text-gray-300">
                                    SDS Link
                                    <span class="text-red-500">*</span>
                                    <span class="ml-1 inline-flex items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-blue-500" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                        </svg>
                                        <span class="sr-only">Info</span>
                                    </span>
                                </label>
                                <div class="relative">
                                    <input type="url" id="sds_link" name="sds_link" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder="https://example.com/sds" required>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    A valid SDS link is required. If you don't have one available, use "https://placeholder" temporarily.
                                </p>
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
                                    <option value="">Select Lab Space</option>
                                    <?php foreach ($helper->get_distinct_lab_spaces() as $lab): ?>
                                        <option value="<?= htmlspecialchars($lab) ?>"><?= htmlspecialchars($lab) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Room</label>
                                <select id="room" name="room" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Room</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Cabinet</label>
                                <select id="cabinet" name="cabinet" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Cabinet</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Shelf</label>
                                <select id="shelf" name="shelf" required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                                           bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100
                                           focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Shelf</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- WHMIS Hazards Section -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">WHMIS Hazard Categories</h2>
                    </div>
                    <div class="p-6">
                        <p class="mb-4 text-sm text-gray-700 dark:text-gray-300">Select all hazard categories that apply to this chemical:</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <?php foreach ($whmis_hazards as $hazard): ?>
                                <div class="flex items-center">
                                    <input type="checkbox"
                                        id="whmis_<?= $hazard['id'] ?>"
                                        name="whmis_hazards[]"
                                        value="<?= $hazard['id'] ?>"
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
                                                <span class="inline-block mr-1 px-2 py-0.5 text-xs font-bold rounded-md bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200 whitespace-nowrap">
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
                    <a href="../landing/landing.php"
                        class="px-6 py-2 border border-gray-300 dark:border-gray-600 rounded-lg 
                               text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 
                               focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500
                               transition-colors cursor-pointer">
                        Cancel
                    </a>
                    <button type="submit" name="add_chemical" id="submit-btn"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 
                               focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500
                               transition-colors cursor-pointer">
                        Add Chemical
                    </button>
                </div>

                <!-- SDS Warning Modal -->
                <div id="sds-warning-modal"
                    class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden items-center justify-center backdrop-blur-sm">
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-md w-full mx-4 shadow-xl">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">
                            No SDS Link Provided
                        </h3>
                        <p class="text-gray-600 dark:text-gray-300 mb-6">
                            You are about to add a chemical without an SDS link. Are you sure you want to continue?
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
            </form>
        </div>
    </div>

    <script src="../utils/location-cascade.js" type="module"></script>
    <script>
        document.getElementById('submit-btn').addEventListener('click', function(e) {
            e.preventDefault();
            const sdsLink = document.getElementById('sds_link').value.trim();
            const form = this.closest('form');

            if (!sdsLink) {
                document.getElementById('sds-warning-modal').classList.remove('hidden');
                document.getElementById('sds-warning-modal').classList.add('flex');
            } else {
                form.submit();
            }
        });

        document.getElementById('cancel-submit').addEventListener('click', function() {
            document.getElementById('sds-warning-modal').classList.add('hidden');
            document.getElementById('sds-warning-modal').classList.remove('flex');
        });

        document.getElementById('confirm-submit').addEventListener('click', function() {
            document.getElementById('sds-warning-modal').classList.add('hidden');
            document.getElementById('sds-warning-modal').classList.remove('flex');
            document.querySelector('form').submit();
        });
    </script>
</body>

</html>