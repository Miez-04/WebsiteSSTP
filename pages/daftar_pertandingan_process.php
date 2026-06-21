<?php
session_start();
include('db_connect.php');
$AD_Email = $_SESSION['AD_Email'];

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Sanitize inputs
$PT_Nama = strtoupper($conn->real_escape_string($_POST['PT_Nama']));
$PT_Anjuran = strtoupper($conn->real_escape_string($_POST['PT_Anjuran']));
$PT_Peringkat = strtoupper($conn->real_escape_string($_POST['PT_Peringkat']));
$PT_Tarikh_Mula = $conn->real_escape_string($_POST['PT_Tarikh_Mula']);
$PT_Tarikh_Tamat = $conn->real_escape_string($_POST['PT_Tarikh_Tamat']);
$PT_Tempat = strtoupper($conn->real_escape_string($_POST['PT_Tempat']));
$PT_Catatan = $conn->real_escape_string($_POST['PT_Catatan']);

// Validate start and end dates
if (strtotime($PT_Tarikh_Mula) > strtotime($PT_Tarikh_Tamat)) {
   $_SESSION['status'] = "Tarikh mula tidak boleh lebih lewat dari tarikh tamat";
   $_SESSION['status_type'] = "warning";
   header('Location: daftar_pertandingan.php');
    exit();
}

// Insert pertandingan data into `pertandingan`
$sql = "INSERT INTO pertandingan (PT_Nama, PT_Anjuran, PT_Peringkat, PT_Tarikh_Mula, PT_Tarikh_Tamat, PT_Tempat, PT_Catatan, AD_Email)
        VALUES ('$PT_Nama', '$PT_Anjuran', '$PT_Peringkat', '$PT_Tarikh_Mula', '$PT_Tarikh_Tamat', '$PT_Tempat', '$PT_Catatan', '$AD_Email')";

if ($conn->query($sql) === TRUE) {
    $PT_ID = $conn->insert_id; // Get the ID of the inserted pertandingan

    // Upload directory for templates
    $uploads_dir = 'uploads/templates/';
    if (!is_dir($uploads_dir)) {
        mkdir($uploads_dir, 0777, true);
    }

    // Handle file uploads for templates
    $template_types = ['penyertaan', 'pencapaian', 'pembimbing'];
    foreach ($template_types as $type) {
        $template_path = null;

        if ($_POST["{$type}_template"] === 'upload' && isset($_FILES["{$type}_template_file"])) {
            $file = $_FILES["{$type}_template_file"];
            $template_path = $uploads_dir . basename($file['name']);
            move_uploaded_file($file['tmp_name'], $template_path);
        } elseif ($_POST["{$type}_template"] === 'existing') {
            $selected_sj_id = intval($_POST["{$type}_existing_template"]); // Get the SJ_ID from the POST request
            $sql_get_path = "SELECT SJ_Path FROM sijil WHERE SJ_ID = $selected_sj_id"; // Query to get the path

            $result = $conn->query($sql_get_path);
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $template_path = $row['SJ_Path']; // Retrieve the SJ_Path value
            } else {
                $template_path = null; // Handle cases where the SJ_ID does not exist
            }
        }

        if ($template_path) {
            // Insert template details into `pt_sijil`
            $sql_template = "INSERT INTO pt_sijil (PT_ID, PJ_Jenis, PJ_Path)
                             VALUES ('$PT_ID', UPPER('$type'), '$template_path')";
            if (!$conn->query($sql_template)) {
                echo "Error saving template: " . $conn->error;
            }
        }
    }

    echo "Pertandingan berjaya didaftarkan!";
    header("Location: kategori.php?PT_ID=$PT_ID&is_new_pertandingan=true"); // Redirect to add categories
    exit();
} else {
    echo "Error: " . $sql . "<br>" . $conn->error;
}

$conn->close();
?>
