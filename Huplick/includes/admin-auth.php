<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If user is not logged in, redirect to login page
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

/*
// 5 minutes = 300 seconds
$timeout_duration = 300;

// If idle for too long, log out
if (isset($_SESSION["last_activity"])) {
    $idle_time = time() - $_SESSION["last_activity"];

    if ($idle_time > $timeout_duration) {
        session_unset();
        session_destroy();

        header("Location: ../login.php?timeout=1");
        exit();
    }
}

// Update last activity time
$_SESSION["last_activity"] = time();
*/

// Admin role check
if ($_SESSION["role"] !== "admin") {
    header("Location: ../dashboard.php");
    exit();
}
?>