<?php
require 'config/permissions.php';

$currentPath = $_SERVER['PHP_SELF'];
$userRole =  $_SESSION['employee']['employee_type'] ?? 0;
$allowed = true;

if (!isset($_SESSION['employee'])) {
    session_unset();
    session_destroy();
    header("Location: " . BaseConfig::$BASE_URL . "index.php");
    exit;
}

foreach ($ACCESS_RULES as $path => $roles) {

    if (strpos($currentPath, $path) != false) {
        if (!in_array($userRole, $roles)) {
            $allowed = false;
        }
        break;
    }
}


if (!$allowed) {
    header("Location: " . BaseConfig::$BASE_URL . "pages/access-denied.php");
    exit();
}
