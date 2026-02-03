<?php

require_once "../../database/admin-helper.php";
check_login_privileges(); // checks if user is admin+

// Clear all search-related session variables
unset($_SESSION['results']);
unset($_SESSION['last_search_query']);
unset($_SESSION['labs']);

// Redirect back to landing page
header("Location: ../landing/landing.php");
exit;
