<?php
require("db_connect.php");

$response = ['success' => false]; // Default response

if (isset($_POST['SK_Kod_Sek'])) {
    $SK_Kod_Sek = $_POST['SK_Kod_Sek'];

    $sql = "SELECT SK_Nama FROM sekolah WHERE SK_Kod_Sek = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $SK_Kod_Sek);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            // Only return the school name
            echo $row['SK_Nama'];
        } else {
            echo "Nama sekolah tidak dijumpai untuk kod ini."; // Error message
        }
        $stmt->close();
    } else {
        echo "Query gagal."; // Error message for query failure
    }
} else {
    echo "Kod Sekolah tidak disediakan."; // Error message if SK_Kod_Sek is not provided
}
?>
