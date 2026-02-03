<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // Ensure the user has super admin privileges
$user = htmlspecialchars($_SESSION['username']); // Get the logged-in username

if (isset($_GET['userId']) || (isset($_POST['userId']))) {
    $userId = isset($_GET['userId']) ? intval($_GET['userId']) : intval($_POST['userId']);
    require_once "../../database/database-helper.php";
    $helper = new DatabaseHelper();
    $userDetails = $helper->pull_user_data_id($userId);
    $helper->disconnect_database();
    $isEditingSelf = ($user === $userDetails['username']);
} else {
    header("Location: ../landing/landingLogic.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>EDIT USER</title>
    <link href="../css/output.css" rel="stylesheet">
    <script src="../scripts/editUser.js" type="module"></script>
</head>

<body class="bg-gray-50">
    <?php include '../navbar.php'; ?>

    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 border border-gray-100 dark:border-gray-700">
            <form id="editUserForm" action="./editUserLogic.php" method="post" class="space-y-6">
                <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit User</h1>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Update user account details and permissions.</p>
                </div>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 dark:bg-red-900 p-4 rounded-lg border border-red-200 dark:border-red-700">
                        <p class="text-red-800 dark:text-red-200"><?= htmlspecialchars($_SESSION['error']) ?></p>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="space-y-4">
                    <div class="form-group">
                        <label for="username" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Username</label>
                        <input type="text" id="username" name="username"
                            value="<?= htmlspecialchars($userDetails['username']) ?>"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                            <?= $isEditingSelf ? 'data-self="true"' : '' ?>
                            required />
                        <!-- Add a hidden warning div that will be shown when typing -->
                        <?php if ($isEditingSelf): ?>
                            <p id="usernameWarning" class="mt-1 text-sm text-yellow-600 dark:text-yellow-400 hidden">
                                Warning: Changing your own username will log you out.
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            New Password <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(optional)</span>
                        </label>
                        <input type="password" id="password" name="password"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Leave blank to keep the current password.
                        </p>
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Confirm New Password <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(optional)</span>
                        </label>
                        <input type="password" id="confirmPassword" name="confirmPassword"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white" />
                    </div>

                    <div class="form-group">
                        <label for="adminLevel" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Permission Level</label>
                        <select id="adminLevel" name="adminLevel"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500
                            <?= $isEditingSelf ? 'cursor-not-allowed bg-gray-50 dark:bg-gray-600' : 'cursor-pointer bg-white dark:bg-gray-700' ?>
                            text-gray-900 dark:text-white"
                            <?= $isEditingSelf ? 'disabled' : '' ?>
                            required>
                            <option value="1" <?= $userDetails['adminLevel'] == 1 ? 'selected' : '' ?>>
                                Viewer - Basic Access
                            </option>
                            <option value="2" <?= $userDetails['adminLevel'] == 2 ? 'selected' : '' ?>>
                                Manager/Employee - Extended Access
                            </option>
                            <option value="3" <?= $userDetails['adminLevel'] == 3 ? 'selected' : '' ?>>
                                Super Admin - Full Access
                            </option>
                        </select>
                        <?php if ($isEditingSelf): ?>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">You cannot modify your own permission level.</p>
                            <input type="hidden" name="adminLevel" value="<?= htmlspecialchars($userDetails['adminLevel']) ?>">
                        <?php endif; ?>
                    </div>
                </div>

                <input type="hidden" name="userId" value="<?= htmlspecialchars($userDetails['id']) ?>" />

                <div class="pt-4 flex space-x-3">
                    <button type="submit"
                        class="flex-1 bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 
                        focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 
                        transition-all duration-200 cursor-pointer">
                        Update User Account
                    </button>
                    <a href="./editAdmin.php"
                        class="flex-1 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 px-6 py-3 rounded-lg 
                        hover:bg-gray-200 dark:hover:bg-gray-600 
                        focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 
                        transition-all duration-200 cursor-pointer text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Add client-side password validation
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            // Only validate passwords if either field is not empty
            if (password || confirmPassword) {
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match. Please try again.');
                }
            }
        });
    </script>
</body>

</html>