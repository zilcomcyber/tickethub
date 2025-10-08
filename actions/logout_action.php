<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';

logout_user();
$_SESSION['success_message'] = "You have been logged out successfully.";
header('Location: ' . BASE_URL . 'login.php');
exit();
?>