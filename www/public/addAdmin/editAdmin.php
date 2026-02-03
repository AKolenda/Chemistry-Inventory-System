<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // Ensure the user has super admin privileges
$loggedInUser = htmlspecialchars($_SESSION['username']); // Get the logged-in username


require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();
$users = $helper->get_all_users(); // Assuming this method fetches all users with id, username, and adminLevel
$helper->disconnect_database();


?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <title>Edit Users</title>
    <script src="../scripts/editAdmin.js" type="module"></script>
    <link href="../css/output.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>

<body class="bg-gray-50">
    <?php include '../navbar.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Manage Users</h1>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">View and manage user accounts and their permissions.</p>
            </div>

            <!-- Table container -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Username</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Permission Level</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                    <?= htmlspecialchars($user['username']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php
                                        switch ($user['adminLevel']) {
                                            case 1:
                                                echo 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200';
                                                break;
                                            case 2:
                                                echo 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200';
                                                break;
                                            case 3:
                                                echo 'bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200';
                                                break;
                                            default:
                                                echo 'bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-200';
                                        }
                                        ?>">
                                        <?php
                                        switch ($user['adminLevel']) {
                                            case 1:
                                                echo 'Viewer';
                                                break;
                                            case 2:
                                                echo 'Manager';
                                                break;
                                            case 3:
                                                echo 'Super Admin';
                                                break;
                                            default:
                                                echo 'Unknown';
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <form method="post" action="./editUser.php" class="inline">
                                        <input type="hidden" name="userId" value="<?= htmlspecialchars($user['id']) ?>">
                                        <button type="submit"
                                            class="bg-indigo-50 dark:bg-indigo-900 text-indigo-600 dark:text-white 
                                            hover:bg-indigo-100 dark:hover:bg-indigo-800 
                                            px-3 py-1 rounded-md transition-colors duration-150 cursor-pointer mr-4">
                                            Edit
                                        </button>
                                    </form>
                                    <?php if ($user['username'] !== $_SESSION['username']): ?>
                                        <form method="post" action="./deleteUserLogic.php" class="inline delete-user-form">
                                            <input type="hidden" name="userId" value="<?= htmlspecialchars($user['id']) ?>">
                                            <button type="submit"
                                                class="bg-red-50 dark:bg-red-900 text-red-600 dark:text-white 
                                                hover:bg-red-100 dark:hover:bg-red-800 
                                                px-3 py-1 rounded-md transition-colors duration-150 cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    <?php endif; ?>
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