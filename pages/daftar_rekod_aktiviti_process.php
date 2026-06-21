<?php
    session_start();
    include ('db_connect.php');  // Include your database connection
    error_reporting(E_ALL);
    ini_set('display_errors', 1);


    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Get form data
        $PT_ID = $_POST['PT_ID'];  // Competition ID
        $KT_IDs = $_POST['KT_ID'];  // Array of Category IDs for each peserta
        $PN_IDs = $_POST['PN_ID'];  // Array of Achievement IDs for each peserta
        $MD_ICs = $_POST['MD_IC'];  // Array of Student ICs
        $GR_IC = $_POST['GR_IC'];  // Array of Teacher ICs
        $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'];  // School Code from session

        // Validate required fields
        if (empty($PT_ID) || empty($KT_IDs) || empty($PN_IDs) || empty($MD_ICs) || empty($GR_IC) || empty($SK_Kod_Sek)) {
            $_SESSION['status'] = "Sila pastikan semua maklumat diisi dengan betul.";
            $_SESSION['status_type'] = "warning";
            header("Location: daftar_rekod_aktiviti.php");
            exit();
        }

        // Check for duplicates within MD_IC (students) array
        if (count($MD_ICs) !== count(array_unique($MD_ICs))) {
            $_SESSION['status'] = "Terdapat duplikasi dalam nombor kad pengenalan pelajar.";
            $_SESSION['status_type'] = "warning";
            header("Location: daftar_rekod_aktiviti.php");
            exit();
        }

        // Check for duplicates within GR_IC (teachers) array
        if (count($GR_IC) !== count(array_unique($GR_IC))) {
            $_SESSION['status'] = "Terdapat duplikasi dalam nombor kad pengenalan guru.";
            $_SESSION['status_type'] = "warning";
            header("Location: daftar_rekod_aktiviti.php");
            exit();
        }

        // Begin MySQL transaction
        $conn->begin_transaction();

        try {
            // Fetch competition details
            $sql = "SELECT * FROM pertandingan WHERE PT_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $PT_ID);
            $stmt->execute();
            $result = $stmt->get_result();
            $pertandingan = $result->fetch_assoc();

            if (!$pertandingan) {
                $_SESSION['status'] = "Pertandingan tidak dijumpai.";
                $_SESSION['status_type'] = "warning";
                header("Location: daftar_rekod_aktiviti.php");
                exit();
            }

            // Fetch school details
            $sql = "SELECT SK_Nama FROM sekolah WHERE SK_Kod_Sek = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $SK_Kod_Sek);
            $stmt->execute();
            $result = $stmt->get_result();
            $sekolah = $result->fetch_assoc();
            $SK_Nama_AK = $sekolah['SK_Nama'];

            // Insert into aktiviti table
            $sql = "INSERT INTO aktiviti (PT_ID, PT_Nama_AK, PT_Peringkat_AK, PT_Tarikh_Mula_AK, PT_Tarikh_Tamat_AK, PT_Anjuran_AK, PT_Tempat_AK, SK_Nama_AK, AK_Tarikh_Disediakan, SK_Kod_Sek) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "isssssssss",
                $PT_ID,
                $pertandingan['PT_Nama'],
                $pertandingan['PT_Peringkat'],
                $pertandingan['PT_Tarikh_Mula'],
                $pertandingan['PT_Tarikh_Tamat'],
                $pertandingan['PT_Anjuran'],
                $pertandingan['PT_Tempat'],
                $SK_Nama_AK,
                date('Y-m-d'),
                $SK_Kod_Sek
            );

            if (!$stmt->execute()) {
                throw new Exception("Gagal memasukkan data ke dalam rekod aktiviti.");
            }

            $AK_ID = $stmt->insert_id;  // Get the newly inserted AK_ID

            // Insert students into peserta table
            $sql = "INSERT INTO peserta (PS_Nama, MD_IC, AK_ID, PN_ID, KT_ID, KT_Nama_PS, PN_Nama_PS) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            foreach ($MD_ICs as $index => $MD_IC) {
                // Fetch student details
                $sql_fetch_murid = "SELECT MD_Nama FROM murid WHERE MD_IC = ?";
                $stmt_fetch = $conn->prepare($sql_fetch_murid);
                $stmt_fetch->bind_param("s", $MD_IC);
                $stmt_fetch->execute();
                $result = $stmt_fetch->get_result();
                $murid = $result->fetch_assoc();

                if (!$murid) {
                    throw new Exception("Pelajar dengan no. k/p $MD_IC tidak dijumpai.");
                }

                $PS_Nama = $murid['MD_Nama'];
                $KT_ID = $KT_IDs[$index];
                $PN_ID = $PN_IDs[$index];

                // Fetch category and achievement names
                $stmt_fetch_category = $conn->prepare("SELECT KT_Nama FROM kategori WHERE KT_ID = ?");
                $stmt_fetch_category->bind_param("i", $KT_ID);
                $stmt_fetch_category->execute();
                $category = $stmt_fetch_category->get_result()->fetch_assoc();
                $KT_Nama_PS = $category['KT_Nama'];

                $stmt_fetch_achievement = $conn->prepare("SELECT PN_Nama FROM pencapaian WHERE PN_ID = ?");
                $stmt_fetch_achievement->bind_param("i", $PN_ID);
                $stmt_fetch_achievement->execute();
                $achievement = $stmt_fetch_achievement->get_result()->fetch_assoc();
                $PN_Nama_PS = $achievement['PN_Nama'];

                $stmt->bind_param("ssiiiss", $PS_Nama, $MD_IC, $AK_ID, $PN_ID, $KT_ID, $KT_Nama_PS, $PN_Nama_PS);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menyimpan data peserta.");
                }
            }

            // Insert teachers into pembimbing table
            $stmt_pembimbing = $conn->prepare("INSERT INTO pembimbing (PM_Nama, GR_IC, AK_ID) VALUES (?, ?, ?)");
            foreach ($GR_IC as $guru_ic) {
                $stmt_fetch_guru = $conn->prepare("SELECT GR_Nama FROM guru WHERE GR_IC = ?");
                $stmt_fetch_guru->bind_param("s", $guru_ic);
                $stmt_fetch_guru->execute();
                $guru = $stmt_fetch_guru->get_result()->fetch_assoc();

                if (!$guru) {
                    throw new Exception("Guru dengan no. k/p $guru_ic tidak dijumpai.");
                }

                $PM_Nama = $guru['GR_Nama'];
                $stmt_pembimbing->bind_param("ssi", $PM_Nama, $guru_ic, $AK_ID);
                if (!$stmt_pembimbing->execute()) {
                    throw new Exception("Gagal menyimpan data pembimbing.");
                }
            }

            $conn->commit();
            $_SESSION['status'] = "Rekod berjaya disimpan.";
            $_SESSION['status_type'] = "success";
            header("Location: detail_rekod.php?AK_ID=" . $AK_ID);
            exit();        
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['status'] = "Ralat berlaku" . $e->getMessage();
            $_SESSION['status_type'] = "error";
            header("Location: daftar_rekod_aktiviti.php");
            exit();
        }
    }
?>