<!DOCTYPE html>
<html lang="en">

<head>
    <title>Admin Login</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="../css/output.css" rel="stylesheet">
    <link rel="apple-touch-icon" href="/res/mruIcons/apple-touch-icon.png" sizes="180x180">
    <link rel="icon" href="/res/mruIcons/favicon-32x32.png" sizes="32x32" type="image/png">
    <link rel="icon" href="/res/mruIcons/favicon-16x16.png" sizes="16x16" type="image/png">
    <link rel="mask-icon" href="/res/mruIcons/safari-pinned-tab-2color.svg">
</head>

<body class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-indigo-50 flex items-center justify-center p-6">
    <div class="w-full max-w-md">
        <!-- Card Container -->
        <div class="bg-white rounded-2xl shadow-xl p-8 space-y-8 transition-transform duration-300 hover:scale-[1.02] border border-gray-100">
            <!-- Logo -->
            <div class="flex justify-center mb-8">
                <img src="../res/mruIcons/mruLogo.png" alt="MRU Logo" class="h-20 object-contain drop-shadow-md" />
            </div>

            <!-- Login Form -->
            <form method="POST" class="space-y-6">
                <!-- Username Field -->
                <div class="space-y-2">
                    <label for="userNameField" class="block text-sm font-medium text-gray-700">Username</label>
                    <div class="relative">
                        <input type="text"
                            id="userNameField"
                            name="userName"
                            value="<?= $_POST['userName'] ?? "" ?>"
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 
                                focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                transition-all duration-300 bg-gray-50"
                            required />
                    </div>
                </div>

                <!-- Password Field -->
                <div class="space-y-2">
                    <label for="passwordField" class="block text-sm font-medium text-gray-700">Password</label>
                    <div class="relative">
                        <input type="password"
                            id="passwordField"
                            name="password"
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 
                                focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                transition-all duration-300 bg-gray-50"
                            required />
                    </div>
                </div>

                <!-- Error Message -->
                <?php if (!empty($error_message)): ?>
                    <div class="bg-red-50 text-red-600 px-4 py-3 rounded-lg text-sm border border-red-200">
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                            <span><?= $error_message ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Submit Button -->
                <button type="submit"
                    class="w-full bg-indigo-600 text-white py-3 rounded-lg hover:bg-indigo-700 
                        focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 
                        transition-all duration-300 font-medium shadow-lg hover:shadow-xl
                        transform hover:-translate-y-0.5 cursor-pointer">
                    Sign In
                </button>
            </form>

            <!-- Last Login Info -->
            <?php if (isset($_COOKIE['last_access'])): ?>
                <div class="text-center text-sm text-gray-500 pt-4 border-t border-gray-100">
                    <div class="flex items-center justify-center space-x-2">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
                        </svg>
                        <span>Last login: <?= htmlspecialchars($_COOKIE['last_access']) ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>