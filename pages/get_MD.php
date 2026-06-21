<?php
session_start();  // Start the session to access session variables

include 'db_connect.php';  // Include the database connection file

$response = ['success' => false];  // Default response

// Check if MD_IC is provided via POST
$MD_IC = $_POST['MD_IC'] ?? '';  // Use null coalescing operator to handle missing MD_IC

// Check if SK_Kod_Sek is set in the session
if (!isset($_SESSION['SK_Kod_Sek'])) {
    // If SK_Kod_Sek is not found in the session, return an error
    $response['message'] = "Kod Sekolah tidak dijumpai dalam sesi.";
    echo json_encode($response);
    exit;  // Stop further processing if the session variable is not set
}

$SK_Kod_Sek = $_SESSION['SK_Kod_Sek'];  // Get SK_Kod_Sek from session

if (!empty($MD_IC)) {
    // Prepare the SQL query to fetch MD_Nama and SK_Kod_Sek based on MD_IC
    $sql = "SELECT MD_Nama, SK_Kod_Sek FROM murid WHERE MD_IC = ?";
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters to prevent SQL injection
        $stmt->bind_param("s", $MD_IC);
        
        // Execute the statement
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Fetch the student data
            $row = $result->fetch_assoc();

            // Check if the SK_Kod_Sek from the database matches the session value
            if ($row['SK_Kod_Sek'] !== $SK_Kod_Sek) {
                // If they don't match, set an appropriate message
                $response['message'] = "Pelajar bukan dari sekolah anda. Sila hubungi admin sekolah anda sekiranya terdapat kesalahan maklumat berkenaan pelajar tersebut.";
            } else {
                // If they match, return the student information
                $response = [
                    'success' => true,
                    'MD_Nama' => $row['MD_Nama'],
                    'SK_Kod_Sek' => $SK_Kod_Sek  // Return the SK_Kod_Sek from the session
                ];
            }
        } else {
            // If no student was found in the database
            $response['message'] = "Pelajar tidak dijumpai!";
        }

        // Close the prepared statement
        $stmt->close();
    } else {
        // If the SQL statement fails to prepare
        $response['message'] = "Database query failed.";
    }
} else {
    // If MD_IC is empty or not provided
    $response['message'] = "IC number is required.";
}

// Return the response as JSON
echo json_encode($response);
?>
