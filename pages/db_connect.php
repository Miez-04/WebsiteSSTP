<?php
// Ensure these are set correctly
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_sstp";

// Create connection
$conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name, 3308);