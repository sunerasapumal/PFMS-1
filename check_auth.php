<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION["user_id"])) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit;
}

// If they are logged in, we can get their ID and name
$user_id = $_SESSION["user_id"];
$user_first_name = $_SESSION["user_first_name"];
?>