<?php
session_start();  // Start the session to access session variables

include 'db_connect.php';  // Include your database connection file

$response = ['success' => false];

// Check if the session is started and if the 'SK_Kod_Sek' session variable exists
if (isset($_SESSION['SK_Kod_Sek'])) {
    $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'];  // Get SK_Kod_Sek from session
} else {
    $response['message'] = "Kod Sekolah tidak dijumpai dalam sesi.";
    echo json_encode($response);
    exit;  // Stop the script if session SK_Kod_Sek is not set
}

// Check if GR_IC is provided
$GR_IC = $_POST['GR_IC'] ?? '';  // Get GR_IC from POST request

if (empty($GR_IC)) {
    $response['message'] = "No GR_IC provided!";
    echo json_encode($response);
    exit;  // Exit if GR_IC is missing
}

try {
    // Query to get GR_Nama and SK_Kod_Sek based on GR_IC
    $sql = "SELECT GR_Nama, SK_Kod_Sek FROM guru WHERE GR_IC = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        throw new Exception("Failed to prepare statement: " . $conn->error);
    }

    $stmt->bind_param("s", $GR_IC);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Check if the SK_Kod_Sek from the database matches the session value
        if ($row['SK_Kod_Sek'] !== $SK_Kod_Sek) {
            $response['message'] = "Guru bukan dari sekolah anda. Sila hubungi admin sekolah anda sekiranya terdapat kesalahan maklumat berkenaan guru tersebut.";
        } else {
            // Return GR_Nama and SK_Kod_Sek from the session if they match
            $response = [
                'success' => true,
                'GR_Nama' => $row['GR_Nama'],
                'SK_Kod_Sek' => $SK_Kod_Sek  // Fetch SK_Kod_Sek from session
            ];
        }
    } else {
        $response['message'] = "Guru tidak dijumpai!";
    }
} catch (Exception $e) {
    $response['message'] = "Error: " . $e->getMessage();
}

echo json_encode($response);  // Return the response as JSON
?>
