<?php

$servername = "localhost";
$username = "root";
$password = "11345";
$dbname = "faraway";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


?>