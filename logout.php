<?php
/**
 * Logout - Handles user logout and session cleanup
 * Author: Amazon Q Developer
 * Date: 2024
 */

require_once 'config/config.php';
require_once 'app/controllers/AuthController.php';

$auth = new AuthController();
$auth->logout();
?>