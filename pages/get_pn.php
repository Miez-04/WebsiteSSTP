<?php
    // Include the database connection
    include('db_connect.php');

    // Check if PT_ID is provided and valid
    if (isset($_GET['PT_ID']) && !empty($_GET['PT_ID'])) {
        $PT_ID = $_GET['PT_ID'];

        // SQL query to fetch Pencapaian based on PT_ID (using prepared statements to prevent SQL injection)
        $sql = "SELECT PN_ID, PN_Nama FROM pencapaian WHERE PT_ID = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("i", $PT_ID); // Binding PT_ID as an integer parameter
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Output the options for Pencapaian
                while ($row = $result->fetch_assoc()) {
                    echo "<option value='" . $row['PN_ID'] . "'>" . htmlspecialchars($row['PN_Nama']) . "</option>";
                }
            } else {
                // Add a more meaningful message if no categories are found
                echo "<option value=''>Tiada pencapaian tersedia.</option>";
            }

            // Close the prepared statement
            $stmt->close();
        } else {
            // Return a meaningful error if the query fails
            echo "<option value=''>Error executing SQL query: " . $conn->error . "</option>";
        }

        // Close the database connection
        $conn->close();
    } else {
        echo "<option value=''>Invalid or missing PT_ID</option>";
    }
?>