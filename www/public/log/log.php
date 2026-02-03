<?php
// check if user is admin

require_once "../../database/admin-helper.php";
check_admin_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

require_once '../../database/database-helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logAmount'])) {
    $logAmount = $_POST['logAmount'] ?? '10';
    $logAmount = ($logAmount === 'all') ? PHP_INT_MAX : (int)$logAmount;
    // Ensure $logAmount is a safe integer for the database query
    $logAmount = filter_var($logAmount, FILTER_VALIDATE_INT, ['options' => ['default' => 10, 'min_range' => 1]]);
} else {
    // Default behavior if not a POST request
    $logAmount = 10;
}

$databaseHelper = new DatabaseHelper();
$materials = $databaseHelper->pull_logs($logAmount);
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Activity Logs</title>
    <link href="../css/output.css" rel="stylesheet">
</head>

<body class="bg-gray-50">
    <?php include '../navbar.php'; ?>

    <div class="max-w-9xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div class="flex justify-between items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Activity Logs</h1>

                    <!-- Log amount selector -->
                    <form method="post" action="log.php" class="flex items-center space-x-2">
                        <label for="logAmount" class="text-sm text-gray-600">Show entries:</label>
                        <select id="logAmount" name="logAmount"
                            onchange="this.form.submit()"
                            class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <?php
                            $options = [10, 50, 100, 200, 300, 500, 'all'];
                            foreach ($options as $option) {
                                $selected = ($logAmount == $option) ? 'selected' : '';
                                echo "<option value='$option' $selected>" . ucfirst($option) . "</option>";
                            }
                            ?>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Chemical</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CAS#</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barcode</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($materials as $item): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($item['log_date'] ?? "") ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php
                                        $action = strtolower($item['action'] ?? '');
                                        if (strpos($action, 'add') !== false) {
                                            echo 'bg-green-100 text-green-800';
                                        } elseif (strpos($action, 'delete') !== false) {
                                            echo 'bg-red-100 text-red-800';
                                        } elseif (strpos($action, 'modify') !== false) {
                                            echo 'bg-yellow-100 text-yellow-800';
                                        } else {
                                            echo 'bg-blue-100 text-blue-800';
                                        }
                                        ?>">
                                        <?= htmlspecialchars($item['action'] ?? "") ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($item['username'] ?? "") ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($item['chemical_name'] ?? "") ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-900">
                                    <?= htmlspecialchars($item['cas_number'] ?? "") ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-900">
                                    <?= htmlspecialchars($item['barcode'] ?? "") ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php if (isset($item['quantity'])): ?>
                                        <?= number_format($item['quantity'], 3) ?>
                                        <?= htmlspecialchars($item['quantity_unit'] ?? "g") ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($item['room'] ?? "") ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <div class="max-w-2xl lg:max-w-4xl ">
                                        <?= htmlspecialchars($item['details'] ?? "") ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>