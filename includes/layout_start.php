<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/baseConfig.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . '/../config/roleBasedMenus.php';

?>
<!DOCTYPE html>

<head>
    <meta charset="utf-8">

    <title><?= AppConstants::APP_NAME ?> | <?= AppConstants::APP_TAGLINE ?></title>

    <meta name="description" content="">
    <meta name="keywords" content="">
    <meta name="author" content="<?= AppConstants::APP_NAME ?>">
    <meta name="viewport" content="width=device-width,initial-scale=1.0,user-scalable=0">
    <link rel="shortcut icon" href="<?php echo BaseConfig::$BASE_URL; ?>assets/images/logo.png">
    <link rel="stylesheet" href="<?php echo BaseConfig::$BASE_URL; ?>assets/css/bootstrap.css">
    <link rel="stylesheet" href="<?php echo BaseConfig::$BASE_URL; ?>assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BaseConfig::$BASE_URL; ?>assets/css/applications.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
