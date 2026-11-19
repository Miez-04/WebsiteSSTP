<?php
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_sstp";

// Create connection
$conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
// echo "Connected successfully!"; // Uncomment this line to test if it works!
?>