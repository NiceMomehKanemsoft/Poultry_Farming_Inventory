<?php
/**
 * Main Entry Point - Redirects to login or dashboard
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'app/controllers/AuthController.php';

$auth = new AuthController();

if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
?>