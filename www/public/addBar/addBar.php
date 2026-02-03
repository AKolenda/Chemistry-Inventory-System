<?php

require_once "../../database/admin-helper.php";
check_admin_privileges(); // checks if user is admin+
$user = htmlspecialchars($_SESSION['username']); // means they made it past the check




if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $heatNumber = htmlspecialchars($_POST['heatNumber'] ?? "No Heat");
    $parentId = intval(htmlspecialchars($_POST['parentId'])) ?? ($_SESSION['message'] = "Major Fault in POST addBar.php when adding Bar, ParentId unidentifiable"); // converting to int and filtering special chars
    if (isset($_POST['childId'])) {
        $childId = intval(htmlspecialchars($_POST['childId']));
        $childData = pullData(intval(htmlspecialchars($_POST['childId'])));
    }
} else {
    header("Location: ../landing/landingLogic.php");
    exit();
}


function pullData($childId) {
    require_once '../../database/database-helper.php';
    $helper = new DatabaseHelper();
    $data = $helper->pull_child_info($childId);
    $helper->disconnect_database();
    return $data;
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bar Form</title>
    <link rel="stylesheet" href="../css/default.css" />
    <link rel="stylesheet" href="../css/addBar.css" />
    <link rel="icon" href="../res/novapro-icon.png" type="image/x-icon">
    <link rel="stylesheet" href="../css/navbar.css" />
</head>

<body>
    <header>
        <form method="post" action="../redirect/redirect.php" class="top-bar">
            <input type="hidden" name="parentId" value="<?= htmlspecialchars($parentId) ?>" />
            <button type="submit" class="back-button">← BACK</button>
        </form>
        <form class="top-bar">
            <button type="submit" formaction="../addAdmin/editAdmin.php">EDIT USERS</button>
            <button type="submit" formaction="../addAdmin/addAdmin.php">ADD USERS</button>
            <button type="submit" formaction="../log/log.php">LOGS PAGE</button>
            <button type="submit" formaction="../logout/logout.php">LOGOUT</button>
        </form>
    </header>

    <div class="form-container">
        <h2><?= isset($childData['costInch'])  ? "Edit" : "New Bar" ?> Form - <?= htmlspecialchars($heatNumber) ?></h2>
        <form method="post" action="./<?= isset($childData['costInch'])  ? "edit" : "add" ?>BarLogic.php">
            <div class="form-group">
                <label for="length">Length:</label>
                <input type="number" id="length" name="length" class="form-input" value="<?= htmlspecialchars($childData['length'] ?? "") ?>" step="0.00001" required />
            </div>
            <div class="form-group">
                <label for="shelf">Shelf:</label>
                <input type="text" id="shelf" name="shelf" class="form-input" value="<?= htmlspecialchars($childData['shelf'] ?? "") ?>" required />
            </div>
            <div class="form-group">
                <label for="costPerInch">Cost Per Inch:</label>
                <input type="number" id="costPerInch" name="costInch" class="form-input" value="<?= htmlspecialchars($childData['costInch'] ?? "") ?>" step="0.01" required />
            </div>
            <div class="form-group">
                <label for="purchaseOrder">Purchase Order#:</label>
                <input type="text" id="purchaseOrder" name="purchaseOrder" class="form-input" value="<?= htmlspecialchars($childData['purchaseOrder'] ?? "") ?>" required />
            </div>
            <div class="form-group comments">
                <label for="comments">Comments (less than 255 characters):</label>
                <textarea id="comments" name="comments" class="form-input" rows="2" maxlength="255"><?= htmlspecialchars($childData['comments'] ?? "") ?></textarea>
            </div>
            <input type="hidden" name="parentId" value="<?= $parentId ?>" />
            <input type="hidden" name="childId" value="<?= $childId ?>" />
            <input type="hidden" name="heatNumber" value="<?= $heatNumber ?>" />

            <button type="submit">Submit</button>
        </form>
    </div>
</body>

</html>