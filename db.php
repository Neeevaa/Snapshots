<?php
// THIS MUST BE THE VERY FIRST LINE
session_start();

// Report all errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$username = "root"; // Your MySQL username
$password = "";     // Your MySQL password
$dbname = "snapshots_db"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // This will stop the script and show an error
    die("Connection failed: " . $conn->connect_error);
}
?>