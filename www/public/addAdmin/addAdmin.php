<?php
require_once "../../database/admin-helper.php";
check_super_admin_privileges(); // checks if user is SUPER ADMIN.
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Add Users</title>
    <script src="../scripts/addAdmin.js" type="module"></script>
    <link href="../css/output.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>

<body class="bg-gray-50">
    <?php include '../navbar.php'; ?>

    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 border border-gray-100 dark:border-gray-700">
            <form id="addAdminForm" action="./addAdminLogic.php" method="post" class="space-y-6">
                <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Add Users</h1>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Create new user accounts with specific permission levels.</p>
                </div>

                <div class="space-y-4">
                    <div class="form-group">
                        <label for="username" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Username</label>
                        <input type="text" id="username" name="username"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                            required />
                    </div>

                    <div class="form-group">
                        <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password</label>
                        <input type="password" id="password" name="password"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                            required />
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Confirm Password</label>
                        <input type="password" id="confirmPassword" name="confirmPassword"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                            required />
                    </div>

                    <div class="form-group">
                        <label for="adminLevel" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Permission Level</label>
                        <select id="adminLevel" name="adminLevel"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm 
                            focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 cursor-pointer
                            bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                            required>
                            <option value="1">Viewer - Basic Access</option>
                            <option value="2">Manager/Employee - Extended Access</option>
                            <option value="3">Super Admin - Full Access</option>
                        </select>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Choose the appropriate permission level for this user.</p>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit"
                        class="w-full bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 
                        focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 
                        transition-all duration-200 cursor-pointer">
                        Create User Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>

</html>