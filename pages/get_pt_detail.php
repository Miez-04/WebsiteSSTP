<?php
// Include the database connection
include('db_connect.php');  // Make sure this is the correct path to your database connection

// Check if PT_ID is provided
if (isset($_GET['PT_ID'])) {
    $PT_ID = $_GET['PT_ID'];

    // SQL query to fetch the details of the selected Pertandingan
    $sql = "SELECT * FROM pertandingan WHERE PT_ID = '$PT_ID'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Fetch the row
        $row = $result->fetch_assoc();

        // Output the details
        echo "
            <div class='mb-3'>
                <label for='PT_Anjuran' class='form-label'>Anjuran</label>
                <h6>" . htmlspecialchars($row['PT_Anjuran']) . "</h6>
            </div>
            <div class='mb-3'>
                <label for='PT_Peringkat' class='form-label'>Peringkat</label>
                <h6>" . htmlspecialchars($row['PT_Peringkat']) . "</h6>
            </div>
            <div class='mb-3'>
                <label for='PT_Tarikh_Mula' class='form-label'>Tarikh Mula</label>
                <h6>" . htmlspecialchars($row['PT_Tarikh_Mula']) . "</h6>
            </div>
            <div class='mb-3'>
                <label for='PT_Tarikh_Tamat' class='form-label'>Tarikh Tamat</label>
                <h6>" . htmlspecialchars($row['PT_Tarikh_Tamat']) . "</h6>
            </div>
            <div class='mb-3'>
                <label for='PT_Tempat' class='form-label'>Tempat</label>
                <h6>" . htmlspecialchars($row['PT_Tempat']) . "</h6>
            </div>
            <div class='mb-3'>
                <label for='PT_Catatan' class='form-label'>Catatan</label>
                <h6>" . (!empty($row['PT_Catatan']) ? nl2br(htmlspecialchars($row['PT_Catatan'])) : '-') . "</h6>
            </div>
            ";
    


    } else {
        echo "<p>No details found for the selected Pertandingan.</p>";
    }

    $conn->close();
}
?>
