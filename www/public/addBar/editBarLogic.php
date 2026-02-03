<?php


require_once "../../database/admin-helper.php";
check_admin_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check


if ($_SERVER['REQUEST_METHOD'] === "POST") {
    // $parentId = intval(htmlspecialchars($_POST['parentId']));
    // $childId = intval(htmlspecialchars($_POST['childId']));
    // $purchaseOrder = htmlspecialchars($_POST['purchaseOrder'], ENT_QUOTES, 'UTF-8');
    // $shelf = htmlspecialchars($_POST['shelf'], ENT_QUOTES, 'UTF-8');
    // $length = (float)$_POST['length'];
    // $costInch = (float)$_POST['costInch'];
    // $comments = htmlspecialchars($_POST['comments'], ENT_QUOTES, 'UTF-8');


    $childData = [
        'parentId' => intval(htmlspecialchars($_POST['parentId'])),
        'childId' => intval(htmlspecialchars($_POST['childId'])),
        'purchaseOrder' => htmlspecialchars($_POST['purchaseOrder'], ENT_QUOTES, 'UTF-8'),
        'shelf' => htmlspecialchars($_POST['shelf'], ENT_QUOTES, 'UTF-8'),
        'length' => (float)$_POST['length'],
        'costInch' => (float)$_POST['costInch'],
        'comments' => htmlspecialchars($_POST['comments'], ENT_QUOTES, 'UTF-8'),
        'user' => $user
    ];

    logData($childData);
    editBar($childData);

    $_SESSION['redirect'] = true;
    $_SESSION['parentId'] = $childData['parentId'];

    header("Location: ../bar/bar.php"); // Corrected header function
    exit();
} else {
    header("../landing/landingLogic.php");
    exit();
}




function logData($childData) {
    require_once '../../database/database-helper.php';
    $helper = new DatabaseHelper();
    $helper->log_bar_update_info($childData);
    $helper->disconnect_database();
}


function editBar($childData) {
    require_once '../../database/database-helper.php';
    $helper = new DatabaseHelper();
    $helper->update_bar_info($childData);
    $helper->disconnect_database();
}
