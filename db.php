<?php
// This file holds our database connection
// We will 'include' this file in all other pages

$db_path = __DIR__ . '/pfms.db';
$pdo = null; // Initialize PDO variable

try {
    // Create a new PDO connection
    $pdo = new PDO("sqlite:" . $db_path);
    
    // Set PDO to show errors
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Enable foreign key constraints (important for data integrity)
    $pdo->exec('PRAGMA foreign_keys = ON;');
    
} catch (PDOException $e) {
    // If connection fails, stop everything and show the error
    die("Database connection failed: ". $e->getMessage());
}
?>