<?php
require_once '../includes/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Store user name for goodbye message
$userName = $_SESSION['user_name'] ?? 'User';

// Destroy all session data
session_destroy();

// Start a new session for the flash message
session_start();
$_SESSION['flash_message'] = "Goodbye, $userName! You have been successfully logged out.";
$_SESSION['flash_type'] = 'success';

// Redirect to homepage
header('Location: index.php');
exit;
?>