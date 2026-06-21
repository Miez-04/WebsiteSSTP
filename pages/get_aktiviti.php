<?php
include('db_connect.php'); // Include database connection file

if (isset($_GET['pertandingan_id'])) {
    $pertandinganId = $_GET['pertandingan_id'];

    $query = "
        SELECT 
            AK_ID, PT_Nama AS PT_Nama_AK 
        FROM pertandingan 
        WHERE PT_ID = '$pertandinganId'
    ";
    $result = mysqli_query($conn, $query);

    $aktiviti = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $aktiviti[] = $row;
    }
    echo json_encode($aktiviti);
}
?>
