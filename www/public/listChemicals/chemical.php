<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_login_privileges();
$user = htmlspecialchars($_SESSION['username']);

try {
    // Initialize DatabaseHelper
    $helper = new DatabaseHelper();

    // If coming from POST, redirect to GET
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $chemical_id = $_POST['parentId'] ?? null;
        if ($chemical_id) {
            // Store any necessary session data before redirecting
            if (isset($_POST['return_search'])) {
                $_SESSION['previous_search'] = $_SESSION['last_search_query'];
                $_SESSION['previous_results'] = $_SESSION['results'];
                if (isset($_SESSION['last_search_query']['lab'])) {
                    $_SESSION['previous_location'] = [
                        'lab' => $_SESSION['last_search_query']['lab']
                    ];
                }
            }
            header("Location: chemical.php?id=" . urlencode($chemical_id));
            exit();
        }
    }

    // Get chemical ID from GET
    $chemical_id = $_GET['id'] ?? null;

    if (!$chemical_id) {
        throw new Exception('No chemical ID provided');
    }

    // Get chemical data
    $chemical = $helper->pull_chemical_data_by_id($chemical_id);

    // If no chemical found, redirect to landing page with error message
    if (!$chemical) {
        $_SESSION['message'] = "Chemical not found";
        $_SESSION['message_type'] = "error";
        header('Location: ../landing/landing.php');
        exit();
    }

    // Store previous search state if coming from search results
    if (isset($_POST['return_search'])) {
        $_SESSION['previous_search'] = $_SESSION['last_search_query'];
        $_SESSION['previous_results'] = $_SESSION['results'];
        if (isset($_SESSION['last_search_query']['lab'])) {
            $_SESSION['previous_location'] = [
                'lab' => $_SESSION['last_search_query']['lab']
            ];
        }
    }

    // Safe access to chemical data with defaults
    $chemical_data = [
        'chemical_name' => $chemical['chemical_name'] ?? 'N/A',
        'cas_number' => $chemical['cas_number'] ?? 'N/A',
        'barcode' => $chemical['barcode'] ?? 'N/A',
        'quantity' => $chemical['quantity'] ?? 0,
        'quantity_unit' => $chemical['quantity_unit'] ?? 'g',
        'bottle_size' => $chemical['bottle_size'] ?? 0,
        'bottle_size_unit' => $chemical['bottle_size_unit'] ?? 'ml',
        'sds_link' => $chemical['sds_link'] ?? '#',
        'lab_space' => $chemical['lab_space'] ?? 'N/A',
        'room' => $chemical['room'] ?? 'N/A',
        'shelf' => $chemical['shelf'] ?? 'N/A',
        'cabinet' => $chemical['cabinet'] ?? 'N/A',
        'date_added' => $chemical['date_added'] ?? null,
        'last_modified' => $chemical['last_modified'] ?? null
    ];

    // Get WHMIS hazards for this chemical
    $whmis_hazards = $helper->get_chemical_whmis_hazards($chemical_id);

    // Format dates properly
    $date_added = $chemical_data['date_added'] ?
        date("M j, Y", strtotime($chemical_data['date_added'])) : 'N/A';
    $last_modified = $chemical_data['last_modified'] ?
        date("M j, Y", strtotime($chemical_data['last_modified'])) : 'N/A';
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = "error";
    header('Location: ../landing/landing.php');
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Chemical Details</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="../css/output.css" rel="stylesheet">
</head>

<body class="bg-gray-50 dark:bg-gray-900 ">

    <?php include '../navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Message Display -->
        <?php if (isset($message)): ?>
            <div class="mb-6 bg-blue-50 dark:bg-blue-900 border-l-4 border-blue-500 p-4 rounded-md">
                <p class="text-blue-700 dark:text-blue-200"><?= $message ?></p>
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="flex justify-end space-x-4 mb-6">
            <?php if (return_admin_level_higher_than_one_bool()): ?>
                <form method="post" action="../move/moveChemical.php" class="inline-block">
                    <input type="hidden" name="parentId" value="<?= htmlspecialchars($chemical_id) ?>">
                    <button type="submit" name="action" value="edit"
                        class="bg-indigo-600 dark:bg-indigo-500 text-white px-4 py-2 rounded-lg 
                               hover:bg-indigo-700 dark:hover:bg-indigo-600 transition-colors 
                               flex items-center space-x-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span>Move Chemical</span>
                    </button>
                </form>

                <form method="post" action="../editChemical/editChemical.php" class="inline-block">
                    <input type="hidden" name="parentId" value="<?= htmlspecialchars($chemical_id) ?>">
                    <button type="submit" name="action" value="edit"
                        class="bg-blue-600 dark:bg-blue-500 text-white px-4 py-2 rounded-lg 
                               hover:bg-blue-700 dark:hover:bg-blue-600 transition-colors 
                               flex items-center space-x-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Edit</span>
                    </button>
                </form>
            <?php endif; ?>

            <?php if (return_admin_level_higher_than_two_bool()): ?>
                <form method="post" action="../remove/deleteChemical.php" class="inline-block">
                    <input type="hidden" name="parentId" value="<?= htmlspecialchars($chemical_id) ?>">
                    <button type="submit" name="action" value="remove"
                        class="bg-red-600 dark:bg-red-500 text-white px-4 py-2 rounded-lg 
                               hover:bg-red-700 dark:hover:bg-red-600 transition-colors 
                               flex items-center space-x-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Delete</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Chemical Details Card -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    <?= htmlspecialchars($chemical_data['chemical_name']) ?>
                </h1>
            </div>

            <!-- Content Grid -->
            <div class="flex flex-col space-y-6 p-6">
                <!-- Main Info Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Chemical Information Section -->
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Chemical Information</h2>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">CAS Number</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100 font-mono"><?= htmlspecialchars($chemical_data['cas_number']) ?></div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Barcode</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100 font-mono"><?= htmlspecialchars($chemical_data['barcode']) ?></div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600 ">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Quantity</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100">
                                        <?= number_format($chemical_data['quantity'], 2) ?>
                                        <?= htmlspecialchars($chemical_data['quantity_unit']) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Container Size</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100">
                                        <?= number_format($chemical_data['bottle_size'], 2) ?>
                                        <?= htmlspecialchars($chemical_data['bottle_size_unit']) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">SDS Link</div>
                                    <div>
                                        <a href="<?= htmlspecialchars($chemical_data['sds_link']) ?>" target="_blank"
                                            class="inline-flex items-center space-x-1 text-base text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-600 transition-colors">
                                            <span>View SDS</span>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                        </a>
                                    </div>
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
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Lab Space</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100"><?= htmlspecialchars($chemical_data['lab_space']) ?></div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600 ">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Room</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100"><?= htmlspecialchars($chemical_data['room']) ?></div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Cabinet</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100"><?= htmlspecialchars($chemical_data['cabinet']) ?></div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                                <div class="grid grid-cols-[140px,1fr] gap-4 items-center">
                                    <div class="text-base font-semibold text-gray-700 dark:text-gray-300">Shelf</div>
                                    <div class="text-base text-gray-900 dark:text-gray-100"><?= htmlspecialchars($chemical_data['shelf']) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- WHMIS Hazards Section -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">WHMIS Hazards</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($whmis_hazards)): ?>
                            <p class="text-gray-500 dark:text-gray-400 italic">No hazard information available</p>
                        <?php else: ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php foreach ($whmis_hazards as $hazard): ?>
                                    <div class="flex items-center py-1 px-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                                        <div class="flex-shrink-0 w-10 h-10 mr-3 flex items-center justify-center">
                                            <?php if (!empty($hazard['hazard_symbol_path'])): ?>
                                                <img src="<?= htmlspecialchars($hazard['hazard_symbol_path']) ?>"
                                                    alt="<?= htmlspecialchars($hazard['hazard_name']) ?>"
                                                    class="max-w-full max-h-full">
                                            <?php else: ?>
                                                <span class="text-sm font-semibold bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200 px-2 py-1 rounded">
                                                    <?= htmlspecialchars($hazard['hazard_code']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ml-2">
                                            <h4 class="text-sm font-medium text-gray-900 dark:text-white">
                                                <?= htmlspecialchars($hazard['hazard_name']) ?>
                                            </h4>
                                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                                <?= htmlspecialchars($hazard['hazard_code']) ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline Section - Full Width -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Timeline</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="bg-gray-50 dark:bg-gray-700 flex justify-between items-center p-4 rounded-lg">
                                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Added</span>
                                <span class="text-sm text-gray-900 dark:text-gray-100"><?= htmlspecialchars($date_added) ?></span>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700 flex justify-between items-center p-4 rounded-lg">
                                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Last Modified</span>
                                <span class="text-sm text-gray-900 dark:text-gray-100"><?= htmlspecialchars($last_modified) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>