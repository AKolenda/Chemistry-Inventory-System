<script>
    // Set dark mode class immediately before page renders
    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
        document.documentElement.style.colorScheme = 'dark';
    } else {
        document.documentElement.classList.remove('dark');
        document.documentElement.style.colorScheme = 'light';
    }

    // Favicon injection
    function injectFavicons() {
        const head = document.head;
        const faviconElements = [{
                rel: 'apple-touch-icon',
                href: '/res/mruIcons/apple-touch-icon.png',
                sizes: '180x180'
            },
            {
                rel: 'icon',
                href: '/res/mruIcons/favicon-32x32.png',
                sizes: '32x32',
                type: 'image/png'
            },
            {
                rel: 'icon',
                href: '/res/mruIcons/favicon-16x16.png',
                sizes: '16x16',
                type: 'image/png'
            },
            {
                rel: 'mask-icon',
                href: '/res/mruIcons/safari-pinned-tab-2color.svg'
            }
        ];

        faviconElements.forEach(favicon => {
            const link = document.createElement('link');
            Object.entries(favicon).forEach(([attr, value]) => link.setAttribute(attr, value));
            head.appendChild(link);
        });

        // Add meta tag for msapplication-TileColor
        const meta = document.createElement('meta');
        meta.setAttribute('name', 'msapplication-TileColor');
        meta.setAttribute('content', '#da532c');
        head.appendChild(meta);
    }

    // Execute favicon injection
    injectFavicons();
</script>

<script type="module">
    import {
        ThemeManager
    } from '../utils/themeManager.js';

    window.themeManager = ThemeManager;
    ThemeManager.init();
</script>


<?php
// Use relative paths from navbar location
require_once __DIR__ . "/../database/admin-helper.php";
require_once __DIR__ . "/../database/database-helper.php";

// Check login privileges
check_login_privileges();
if (!isset($_SESSION['username'])) {
    header("Location: ../admin/admin.php");
    exit;
}

// Get current page for highlighting active nav item
$currentPage = basename($_SERVER['SCRIPT_NAME']);

// Define navigation items with relative paths and required admin levels
$navItems = [];

// Add base items that most users can access first
$navItems['inventory'] = [
    'path' => '../landing/landing.php',
    'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
    'text' => 'Inventory',
    'minLevel' => 1,  // Everyone can view inventory
    'group' => 'core'  // Add a group identifier for core functions
];

// Add move chemicals for level 2+
if ($_SESSION['adminLevel'] >= 2) {
    $navItems['moveChemicals'] = [
        'path' => '../move/moveChemical.php',
        'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        'text' => 'Move',
        'minLevel' => 2,  // Level 2+ can move chemicals
        'group' => 'core'  // Same group as inventory
    ];
}

// Add admin-only items for level 3
if ($_SESSION['adminLevel'] >= 3) {
    $navItems['manageLabs'] = [
        'path' => '../manageLocations/manageLocations.php',
        'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'text' => 'Labs',
        'minLevel' => 3  // Only level 3 can manage locations
    ];

    $navItems['reconciliation'] = [
        'path' => '../reconciliation/reconcile.php',
        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'text' => 'Reconciliation',
        'minLevel' => 3  // Only level 3 can do reconciliation
    ];

    $navItems['export'] = [
        'path' => '../dataExport/dataExport.php',
        'icon' => 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'text' => 'Export',
        'minLevel' => 3  // Only level 3 can export data
    ];
}

// Add admin tools only visible to level 3 users
if (return_admin_level_higher_than_two_bool()) {
    $navItems['users'] = [
        'text' => 'Users',
        'minLevel' => 3,
        'dropdown' => true,
        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        'items' => [
            [
                'path' => '../addAdmin/editAdmin.php',
                'icon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
                'text' => 'Edit Users'
            ],
            [
                'path' => '../addAdmin/addAdmin.php',
                'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
                'text' => 'Add Users'
            ]
        ]
    ];

    $navItems['logs'] = [
        'text' => 'Logs',
        'minLevel' => 3,
        'dropdown' => true,
        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'items' => [
            [
                'path' => '../log/log.php',
                'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
                'text' => 'System Logs'
            ],
            [
                'path' => '../log/logReconciliation.php',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                'text' => 'Reconciliation Logs'
            ]
        ]
    ];
}
?>

<!-- Main navigation - completely redesigned for desktop -->
<div class="nav-container bg-white dark:bg-gray-800 shadow-lg">
    <nav class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between h-16 px-4 sm:px-6 lg:px-8">
            <!-- Logo section - aligned to left -->
            <div class="flex-shrink-0">
                <div class="hidden dark:block">
                    <img class="h-8 w-auto brightness-0 invert" src="/res/mruIcons/safari-pinned-tab-2color.svg" alt="Logo">
                </div>
                <div class="block dark:hidden">
                    <img class="h-8 w-auto" src="/res/mruIcons/mruLogo.png" alt="Logo">
                </div>
            </div>

            <!-- Desktop navigation - new simpler design -->
            <div class="hidden lg:flex flex-1 px-4 justify-center">
                <div class="inline-flex items-center space-x-1">
                    <!-- Main navbar items -->
                    <?php foreach ($navItems as $key => $item): ?>
                        <?php if ($_SESSION['adminLevel'] >= $item['minLevel'] && empty($item['dropdown'])): ?>
                            <a href="<?= $item['path'] ?>"
                                class="nav-item px-3 py-2 rounded-md text-sm font-medium transition-colors
                                    <?= $currentPage === basename($item['path']) ?
                                        'bg-indigo-50 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-300' :
                                        'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700' ?>"
                                <?php if (isset($item['minLevel'])): ?>
                                data-level="<?= $item['minLevel'] ?>"
                                <?php endif; ?>>
                                <div class="flex items-center">
                                    <?php if (isset($item['icon'])): ?>
                                        <svg class="mr-1.5 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>" />
                                        </svg>
                                    <?php endif; ?>
                                    <span><?= $item['text'] ?></span>
                                </div>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <!-- Dropdown menus -->
                    <?php foreach ($navItems as $key => $item): ?>
                        <?php if ($_SESSION['adminLevel'] >= $item['minLevel'] && !empty($item['dropdown'])): ?>
                            <div class="relative dropdown-group">
                                <button class="nav-item px-3 py-2 rounded-md text-sm font-medium transition-colors
                                        text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700"
                                    <?php if (isset($item['minLevel'])): ?>
                                    data-level="<?= $item['minLevel'] ?>"
                                    <?php endif; ?>>
                                    <div class="flex items-center">
                                        <?php if (isset($item['icon'])): ?>
                                            <svg class="mr-1.5 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>" />
                                            </svg>
                                        <?php endif; ?>
                                        <span><?= $item['text'] ?></span>
                                        <svg class="ml-1 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </button>
                                <div class="dropdown-menu absolute z-40 left-0 w-48 mt-1 rounded-md shadow-lg bg-white dark:bg-gray-700 ring-1 ring-black ring-opacity-5 py-1">
                                    <?php foreach ($item['items'] as $subItem): ?>
                                        <a href="<?= $subItem['path'] ?>"
                                            class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 
                                                  hover:bg-gray-50 dark:hover:bg-gray-600">
                                            <div class="flex items-center">
                                                <?php if (isset($subItem['icon'])): ?>
                                                    <svg class="mr-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $subItem['icon'] ?>" />
                                                    </svg>
                                                <?php endif; ?>
                                                <span><?= $subItem['text'] ?></span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right-aligned user menu -->
            <div class="flex items-center space-x-3">
                <button id="themeToggle"
                    class="p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-transform duration-200 cursor-pointer"
                    onclick="themeManager.toggle()">
                    <!-- Sun icon -->
                    <svg class="w-5 h-5 transform transition-transform duration-300 ease-in-out rotate-0 dark:rotate-90 hidden dark:block" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd" />
                    </svg>
                    <!-- Moon icon -->
                    <svg class="w-5 h-5 transform transition-transform duration-300 ease-in-out rotate-0 dark:-rotate-90 block dark:hidden" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
                    </svg>
                </button>

                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-200">
                        <?= htmlspecialchars($_SESSION['username']) ?>
                    </span>
                    <span class="text-xs px-1.5 py-0.5 rounded-full
                          bg-<?= $_SESSION['adminLevel'] == 3 ? 'indigo' : ($_SESSION['adminLevel'] == 2 ? 'green' : 'blue') ?>-100 
                          text-<?= $_SESSION['adminLevel'] == 3 ? 'indigo' : ($_SESSION['adminLevel'] == 2 ? 'green' : 'blue') ?>-800">
                        <?= $_SESSION['adminLevel'] == 3 ? 'Admin' : ($_SESSION['adminLevel'] == 2 ? 'Manager' : 'Viewer') ?>
                    </span>
                </div>

                <a href="/logout/logout.php"
                    class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-md text-sm font-medium cursor-pointer">
                    Logout
                </a>
            </div>

            <!-- Mobile menu button - visible on tablets and mobile -->
            <div class="lg:hidden">
                <button id="mobile-menu-button" class="p-2 rounded-md text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile menu - hidden by default, improved for mobile layout -->
        <div id="mobile-menu" class="lg:hidden hidden overflow-hidden bg-white dark:bg-gray-800 shadow-lg rounded-lg mt-2">
            <div class="px-2 py-3 space-y-1 sm:px-3">
                <!-- User info for mobile -->
                <div class="flex items-center px-3 py-2 border-b border-gray-200 dark:border-gray-700 mb-2 pb-2">
                    <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-200"><?= htmlspecialchars($_SESSION['username']) ?></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Access Level: <span class="font-medium">Level <?= $_SESSION['adminLevel'] ?></span>
                        </p>
                    </div>
                </div>

                <?php
                foreach ($navItems as $key => $item):
                    if ($_SESSION['adminLevel'] >= $item['minLevel']):
                ?>
                        <?php if (isset($item['dropdown'])): ?>
                            <div class="py-2">
                                <p class="px-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    <?= $item['text'] ?>
                                </p>
                                <?php foreach ($item['items'] as $subItem): ?>
                                    <a href="<?= $subItem['path'] ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <div class="flex items-center">
                                            <svg class="mr-3 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $subItem['icon'] ?>" />
                                            </svg>
                                            <?= $subItem['text'] ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <a href="<?= $item['path'] ?>"
                                class="<?= $currentPage === basename($item['path']) ?
                                            'bg-indigo-50 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-300' :
                                            'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700' ?> 
                                block px-3 py-2 rounded-md text-base font-medium">
                                <div class="flex items-center">
                                    <svg class="mr-3 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>" />
                                    </svg>
                                    <?= $item['text'] ?>
                                </div>
                            </a>
                        <?php endif; ?>
                <?php
                    endif;
                endforeach;
                ?>

                <div class="mt-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                    <a href="/logout/logout.php"
                        class="block w-full text-center bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-md text-base font-medium">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>
</div>

<style>
    /* Dropdown styling */
    .dropdown-group {
        position: relative;
    }

    .dropdown-menu {
        position: absolute;
        top: 100%;
        left: 0;
        margin-top: 0.25rem;
        visibility: hidden;
        opacity: 0;
        transition: all 150ms ease-in-out;
    }

    .dropdown-group:hover .dropdown-menu {
        visibility: visible;
        opacity: 1;
    }

    /* Permission level visual indicators */
    .nav-item[data-level="1"] {
        border-bottom: 2px solid transparent;
    }

    .nav-item[data-level="1"]:hover {
        border-color: #3b82f6;
        /* blue */
    }

    .nav-item[data-level="2"] {
        border-bottom: 2px solid transparent;
    }

    .nav-item[data-level="2"]:hover {
        border-color: #10b981;
        /* green */
    }

    .nav-item[data-level="3"] {
        border-bottom: 2px solid transparent;
    }

    .nav-item[data-level="3"]:hover {
        border-color: #6366f1;
        /* indigo */
    }

    /* Keep nav item styling consistent */
    .nav-item {
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
        font-weight: 500;
        min-width: 5rem;
        height: 2.5rem;
        justify-content: center;
    }

    /* Smooth transitions */
    .nav-item,
    .dropdown-menu {
        transition: all 0.15s ease-in-out;
    }

    /* Fix icon alignment within nav items */
    .nav-item svg {
        flex-shrink: 0;
    }
</style>

<script>
    // Mobile menu toggle
    document.getElementById('mobile-menu-button')?.addEventListener('click', () => {
        const mobileMenu = document.getElementById('mobile-menu');
        mobileMenu?.classList.toggle('hidden');
    });

    // Hide mobile menu when clicking outside
    document.addEventListener('click', (e) => {
        const mobileMenu = document.getElementById('mobile-menu');
        const mobileMenuButton = document.getElementById('mobile-menu-button');

        if (mobileMenu && mobileMenuButton &&
            !mobileMenu.contains(e.target) &&
            !mobileMenuButton.contains(e.target)) {
            mobileMenu.classList.add('hidden');
        }
    });

    // Handle window resize to fix mobile menu visibility
    window.addEventListener('resize', () => {
        const mobileMenu = document.getElementById('mobile-menu');
        if (window.innerWidth >= 1024) { // 1024px is the lg breakpoint
            mobileMenu?.classList.add('hidden');
        }
    });
</script>