<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
check_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);
$helper = new DatabaseHelper();

// Handle deletion if requested
if (isset($_POST['delete']) && isset($_POST['missing_ids'])) {
    try {
        $helper->delete_missing_records($_POST['missing_ids']);
        $message = "Selected records deleted successfully";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Error deleting records: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get all reconciliation history instead of just sessions with missing items
$sessions = $helper->get_reconciliation_history();
$selected_session = $_GET['session'] ?? null;

// Get missing items for selected session
$missing_items = [];
if ($selected_session) {
    $missing_items = $helper->get_missing_items_by_session($selected_session);
}

// Calculate status for each item based on deletion_record
foreach ($missing_items as &$item) {
    $item['status'] = $item['deletion_record'] ? 'deleted' : 'missing';
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Reconciliation Logs</title>
    <link href="../css/output.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="./logReconciliation.js" type="module"></script>
</head>

<body class="bg-gray-50">
    <?php include '../navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h1 class="text-2xl font-bold text-gray-900">Reconciliation History (missing)</h1>
                <p class="mt-2 text-sm text-gray-600">Reconciliation Sessions that are completed that have logged items into the 'missing' category</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lab</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Started By</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Missing Items</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($sessions as $session): ?>
                            <tr class="hover:bg-gray-50" data-session-id="<?= htmlspecialchars($session['id']) ?>">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars(date('Y-m-d H:i', strtotime($session['start_time']))) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($session['lab']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($session['started_by']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php
                                        if ($session['status'] === 'cancelled') {
                                            echo 'bg-red-100 text-red-800';
                                        } elseif ($session['missing_items_count'] > 0) {
                                            $all_deleted = strpos($session['missing_items'], 'deleted') !== false;
                                            echo $all_deleted ?
                                                'bg-green-100 text-green-800' :
                                                'bg-yellow-100 text-yellow-800';
                                        } else {
                                            echo 'bg-gray-100 text-gray-800';
                                        }
                                        ?>">
                                        <?= ucfirst(htmlspecialchars($session['status'])) ?>
                                        <?php if ($session['missing_items_count'] > 0): ?>
                                            (<?= $session['missing_items_count'] ?> items)
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php
                                    if (isset($session['missing_items_count']) && $session['missing_items_count'] > 0) {
                                        echo htmlspecialchars($session['missing_items_count']) . ' items';
                                    } else {
                                        echo 'No missing items';
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <a href="../reconciliation/generateReport.php?session=<?= htmlspecialchars($session['id']) ?>"
                                            class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 
                                            px-3 py-1 rounded-md transition-colors inline-flex items-center cursor-pointer"
                                            target="_blank">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            Download
                                        </a>
                                        <button onclick="viewReport(<?= htmlspecialchars($session['id']) ?>)"
                                            class="text-blue-600 hover:text-blue-900 bg-blue-50 hover:bg-blue-100 
                                            px-3 py-1 rounded-md transition-colors inline-flex items-center cursor-pointer">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            View
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($sessions)): ?>
                <div class="text-center py-8">
                    <p class="text-gray-500 text-sm">No reconciliation history found.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($selected_session && !empty($missing_items)): ?>
            <div class="missing-items">
                <h2 class="text-xl font-bold text-gray-900">Missing Items</h2>
                <form method="POST" onsubmit="return confirm('Are you sure you want to delete these records permanently?');">
                    <table class="min-w-full divide-y divide-gray-200 mt-4">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><input type="checkbox" id="select-all"></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Chemical Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CAS Number</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barcode</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($missing_items as $item): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <input type="checkbox" name="missing_ids[]" value="<?= $item['id'] ?>">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($item['chemical_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($item['cas_number']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($item['barcode']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?= htmlspecialchars($item['quantity_missing']) ?> <?= htmlspecialchars($item['quantity_unit'] ?? '') ?>
                                        (<?= htmlspecialchars($item['bottle_size']) ?> <?= htmlspecialchars($item['bottle_size_unit'] ?? '') ?>)
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php echo $item['deletion_record'] ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                            <?= $item['deletion_record'] ? 'Deleted' : 'Missing' ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars(date('Y-m-d H:i', strtotime($item['reported_date']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="actions mt-4">
                        <button type="submit" name="delete" class="delete-btn bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 transition-colors">Delete Selected Records</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div id="reportModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto max-w-4xl bg-white rounded-xl shadow-2xl">
            <div class="flex justify-between items-center p-6 border-b">
                <h3 class="text-lg font-bold text-gray-900">Reconciliation Report</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-500 cursor-pointer">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="reportContent" class="p-6 max-h-[70vh] overflow-y-auto">
                <!-- Report content will be loaded here -->
            </div>
        </div>
    </div>


</body>

</html>