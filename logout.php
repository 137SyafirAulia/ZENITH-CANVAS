<?php
require_once 'config.php';

// Destroy session
session_destroy();

// Clear session cookie
setcookie(session_name(), '', time() - 3600, '/');

// Redirect to home page
header('Location: index.php');
exit();
?>