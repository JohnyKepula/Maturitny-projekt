<?php
// Nastavenie údajov pre pripojenie k databáze
$DB_host = 'localhost';   
$DB_username = 'admin';   
$DB_password = 'fLMuMx7hruO_(F1Q';    
$DB_database = 'gallery_db';   

// Vytvorenie nového pripojenia k databáze pomocou objektu mysqli
$conn = new mysqli($DB_host, $DB_username, $DB_password, $DB_database);

// Kontrola prepojenia
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    exit("Database connection error. Please try again later.");
}
?>
