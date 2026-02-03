<?php
// simple logout page

session_start();
unset($_SESSION['adminLevel']);
session_destroy();
header("Location: ../admin/admin.php");
exit();
