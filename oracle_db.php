<?php
// oracle_db.php
// This file connects to your Oracle database

// --- YOUR ORACLE CONNECTION DETAILS ---
$ora_username = "system";
$ora_password = "1234"; // Your password
$ora_connection_string = "localhost:1521/XE"; // Default for Oracle XE

$pdo_ora = null; // Initialize PDO variable

try {
    // Create a new PDO connection for Oracle
    $pdo_ora = new PDO("oci:dbname=".$ora_connection_string, $ora_username, $ora_password);
    
    // Set PDO to show errors
    $pdo_ora->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (PDOException $e) {
    // If connection fails, stop everything and show the error
    die("Oracle Database connection failed: ". $e->getMessage());
}
?>