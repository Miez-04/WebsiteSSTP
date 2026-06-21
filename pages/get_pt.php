<?php
include('db_connect.php'); // Ensure this connects to your database

if (isset($_GET['search']) && isset($_GET['year'])) {
    $search = $_GET['search'];
    $year = intval($_GET['year']);
    
    // Query to fetch matching data
    $sql = "SELECT PT_ID, PT_Nama FROM Pertandingan WHERE YEAR(PT_Tarikh_Mula) = ? AND PT_Nama LIKE ?";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("is", $year, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'PT_ID' => $row['PT_ID'],
            'PT_Nama' => $row['PT_Nama']
        ];
    }

    $stmt->close();
    echo json_encode($data); // Return JSON response
    exit;
}
?>
