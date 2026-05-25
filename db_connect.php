<?php
// db_connect.php

$host = 'localhost';
$user = 'u728463759_ICC';
$pass = 'L4601f?f'; // Default XAMPP/WAMP password
$dbname = 'u728463759_Icechoco';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
