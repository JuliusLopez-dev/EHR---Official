<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "ehr";

$conn = new mysqli($host, $user, $pass, $db);
// Connection error will be handled in the code that uses $conn
$conn->set_charset("utf8mb4");
?>
