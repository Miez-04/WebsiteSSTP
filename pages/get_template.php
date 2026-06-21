<?php
    // Include database connection
    include('db_connect.php');

    // Get the type from the GET request
    $type = isset($_GET['type']) ? $_GET['type'] : '';

    // Map type to corresponding template keyword
    $templateType = "";
    if ($type === "penyertaan") {
        $templateType = "penyertaan_template";
    } elseif ($type === "pencapaian") {
        $templateType = "pencapaian_template";
    } elseif ($type === "pembimbing") {
        $templateType = "pembimbing_template";
    }

    // Initialize an empty response array
    $response = array();

    if (!empty($templateType)) {
        try {
            // Query to fetch only templates matching the specific type
            $query = "SELECT SJ_ID, SJ_Jenis FROM sijil WHERE SJ_Jenis LIKE '%$templateType%'";
            $result = mysqli_query($conn, $query);

            if (mysqli_num_rows($result) > 0) {
                // Fetch templates and add them to the response
                while ($row = mysqli_fetch_assoc($result)) {
                    $response[] = array(
                        'SJ_ID' => $row['SJ_ID'],
                        'SJ_Jenis' => $row['SJ_Jenis']
                    );
                }
            } else {
                $response['message'] = "Tiada templat tersedia.";
            }
        } catch (Exception $e) {
            $response['error'] = "Ralat: " . $e->getMessage();
        }
    } else {
        $response['error'] = "Jenis templat tidak sah.";
    }

    // Return JSON response
    echo json_encode($response);
?>
