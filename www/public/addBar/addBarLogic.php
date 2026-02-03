<?php



require_once "../../database/admin-helper.php";
check_admin_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check



if ($_SERVER['REQUEST_METHOD'] === "POST") {
    // pulling information from post and filtering
    $parentId = intval($_POST['parentId']);
    $purchaseOrder = htmlspecialchars($_POST['purchaseOrder'], ENT_QUOTES, 'UTF-8');
    $shelf = htmlspecialchars($_POST['shelf'], ENT_QUOTES, 'UTF-8');
    $length = (float)$_POST['length'];
    $costInch = (float)$_POST['costInch'];
    $comments = htmlspecialchars($_POST['comments'], ENT_QUOTES, 'UTF-8');
    $heatNumber = htmlspecialchars($_POST['heatNumber'], ENT_QUOTES, 'UTF-8');

    addBar($parentId, $length, $purchaseOrder, $shelf, $costInch, $comments, $user);



    $_SESSION['redirect'] = true;
    $_SESSION['parentId'] = $parentId;
    header("Location: ../bar/bar.php");
    exit();
} else { // if they're cheating to get here and logged in, back to main lobby
    header("Location: ../landing/landingLogic.php");
    exit();
}

function addBar($parentId, $length, $purchaseOrder, $shelf, $costInch, $comments, $user) {
    require_once '../../database/database-helper.php';
    $helper = new DatabaseHelper();
    $helper->add_bar($parentId, $length, $purchaseOrder, $shelf, $costInch, $comments);
    logAddBar($helper->pull_recent_bar_entry(), $user, $costInch); // adding it to the logs by filtering recently added
    $helper->disconnect_database();
}

function logAddBar($barData, $user, $costInch) {
    require_once '../../database/database-helper.php';
    $helper = new DatabaseHelper();
    $helper->log_bar($barData, $user, $costInch);
    $helper->disconnect_database();
}
