<?php
if (!headers_sent()) {
    header('Access-Control-Allow-Origin: *');
}

$hostname = "localhost";
$username = "u944039679_usr_rBKOCyoR";
$password = "Aquatic2026";
$dbname   = "u944039679_db_rBKOCyoR";


$conn = new mysqli($hostname, $username, $password, $dbname);

if ($conn && !$conn->connect_error) {
    $db_connected = true;
    // echo "Connected Successfully!";
} else {
    $db_connected = false;
    echo "Connection Error: " . ($conn ? $conn->connect_error : "Cannot connect to database");
}
?>
