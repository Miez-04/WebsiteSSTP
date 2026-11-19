<?php
    session_start();
    include ('db_connect.php');
    error_reporting(E_ALL); ini_set('display_errors', 1);

    // Ensure session variables are set
    if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
      $_SESSION['status'] = "Data untuk sesi anda tidak mencukupi! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
    }

    // Check if the admin role is set for 'admin' users
    if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_role'])) {
      $_SESSION['status'] = "Kategori admin tidak diset! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
    }

    $role = $_SESSION['role'];
    if ($role == 'admin') {
        $admin_role = $_SESSION['admin_role'];
    }

    // Get session variables for filtering
    $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? null;  // Sekolah Kod
    $PPD_ID = $_SESSION['PPD_ID'] ?? null;  // PPD ID

    // Get the current year
    $currentYear = date("Y");

    // Retrieve filter parameters from the GET request
    $year = $_GET['year'] ?? ''; 
    $peringkat = $_GET['peringkat'] ?? ''; 
    $pencapaian = $_GET['pencapaian'] ?? ''; 
    $kategori = $_GET['kategori'] ?? '';
    $ppd = $_GET['ppd'] ?? '';

    // Start building the where condition for filtering
    $whereClauses = [];
    if (!empty($year)) {
        $year = mysqli_real_escape_string($conn, $year); // Prevent SQL injection
        $whereClauses[] = "YEAR(aktiviti.PT_Tarikh_Mula_AK) = '$year'";
    }
    if (!empty($ppd)) {
        $ppd = mysqli_real_escape_string($conn, $ppd);
        $whereClauses[] = "sekolah.PPD_ID = '$ppd'";
    }
    if (!empty($peringkat)) {
        $peringkat = mysqli_real_escape_string($conn, $peringkat); // Prevent SQL injection
        $whereClauses[] = "aktiviti.PT_Peringkat_AK = '$peringkat'";
    }

    // Role-based filtering
    if ($role == 'guru') {
        // Filter by school code for 'guru' role
        $whereClauses[] = "aktiviti.SK_Kod_Sek = '$SK_Kod_Sek'";
    } elseif ($role == 'admin') {
        // Admin role-specific filtering
        switch ($admin_role) {
            case 'Negeri':
                // No additional filter for 'Negeri'
                break;
            case 'PPD':
                $whereClauses[] = "sekolah.PPD_ID = '$PPD_ID'";
                break;
            case 'Sekolah':
                $whereClauses[] = "aktiviti.SK_Kod_Sek = '$SK_Kod_Sek'";
                break;
        }
    }

    // Combine the where clauses into one string
    $whereClauseString = implode(' AND ', $whereClauses);
    
    
    $pesertaQuery = "
    SELECT 
        peserta.PS_Nama, aktiviti.SK_Nama_AK, aktiviti.PT_Nama_AK, peserta.PN_Nama_PS, peserta.KT_Nama_PS, sekolah.PPD_ID
    FROM peserta
    JOIN murid ON peserta.MD_IC = murid.MD_IC
    JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
    JOIN sekolah ON sekolah.SK_Kod_Sek= aktiviti.SK_Kod_Sek
    JOIN ppd ON ppd.PPD_ID= sekolah.PPD_ID
    WHERE 1=1
    " . ($whereClauseString ? " AND $whereClauseString" : "") . "
    ORDER BY PT_Tarikh_Mula_AK DESC;
    ";

    // Execute the penyertaan query
    $pesertaResult = mysqli_query($conn, $pesertaQuery);

    $penyertaanQuery = "
    SELECT 
        peserta.PS_Nama, aktiviti.SK_Nama_AK, sekolah.PPD_ID,
        peserta.MD_IC, 
        COUNT(DISTINCT peserta.AK_ID) AS penyertaan_count
    FROM peserta
    JOIN murid ON peserta.MD_IC = murid.MD_IC
    JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
    JOIN sekolah ON sekolah.SK_Kod_Sek= aktiviti.SK_Kod_Sek
    JOIN ppd ON ppd.PPD_ID= sekolah.PPD_ID
    WHERE 1=1
    " . ($whereClauseString ? " AND $whereClauseString" : "") . "
    GROUP BY peserta.MD_IC, peserta.PS_Nama, aktiviti.SK_Nama_AK, sekolah.PPD_ID
    ORDER BY penyertaan_count DESC;
    ";

    // Execute the penyertaan query
    $penyertaanResult = mysqli_query($conn, $penyertaanQuery);

    // Define the query for pencapaian (achievements) with your new structure
    $pencapaianQuery = "
      SELECT peserta.PS_Nama, aktiviti.SK_Nama_AK, pencapaian.PN_Kedudukan,
            COUNT(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      THEN 1 
                      ELSE NULL 
                  END) AS Bilangan_Pencapaian,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Antarabangsa' 
                      THEN 1 
                      ELSE 0 
                  END) AS Antarabangsa,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Kebangsaan' 
                      THEN 1 
                      ELSE 0 
                  END) AS Kebangsaan,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Negeri' 
                      THEN 1 
                      ELSE 0 
                  END) AS Negeri,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Daerah' 
                      THEN 1 
                      ELSE 0 
                  END) AS Daerah
      FROM peserta
      LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
      LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
      LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
      LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
      GROUP BY peserta.MD_IC, peserta.PS_Nama, aktiviti.SK_Nama_AK, pencapaian.PN_Kedudukan
      ORDER BY Bilangan_Pencapaian DESC

    ";

    // Execute the pencapaian query
    $pencapaianResult = mysqli_query($conn, $pencapaianQuery);


    if (!$pencapaianResult) {
      die("Query failed on laporan page: " . mysqli_error($conn));  // Show detailed error message
    }

    // Check for any query errors
    if (!$penyertaanResult) {
        die("Penyertaan query failed: " . mysqli_error($conn)); // Show error if the query fails
    }

    if (!$pencapaianResult) {
        die("Pencapaian query failed: " . mysqli_error($conn)); // Show error if the query fails
    }

    // Retrieve available years for the filter
    $yearQuery = "SELECT DISTINCT YEAR(PT_Tarikh_Tamat_AK) AS year FROM aktiviti ORDER BY year DESC";
    $yearResult = mysqli_query($conn, $yearQuery);

    // Collect all years for the dropdown options
    $existingYears = [];
    while ($row = mysqli_fetch_assoc($yearResult)) {
        $existingYears[] = $row['year'];
    }

    // Add current year if not already present
    if (!in_array($currentYear, $existingYears)) {
        $existingYears[] = $currentYear;
    }

    // Sort years in descending order
    rsort($existingYears);

    // Retrieve available peringkat (levels) for the filter
    $peringkatQuery = "SELECT DISTINCT PT_Peringkat_AK FROM aktiviti";
    $peringkatResult = mysqli_query($conn, $peringkatQuery);

    // Retrieve available categories for the filter
    $kategoriQuery = "SELECT DISTINCT MD_Jenis FROM murid";
    $kategoriResult = mysqli_query($conn, $kategoriQuery);

    // Query to fetch student performance for Sekolah Rendah (SR)
    $studentPerformanceQuerySR = "
    SELECT peserta.PS_Nama, 
          aktiviti.SK_Nama_AK,
          COUNT(pencapaian.PN_ID) AS Bilangan_Pencapaian,   
          
          -- Count and Points for each peringkat
          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) AS Antarabangsa_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 1 ELSE NULL END) AS Antarabangsa_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) AS Kebangsaan_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 1 ELSE NULL END) AS Kebangsaan_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) AS Negeri_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 1 ELSE NULL END) AS Negeri_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) AS Daerah_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 1 ELSE NULL END) AS Daerah_Bilangan_Pencapaian,
          
          -- Count and Points for each pencapaian category
          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) AS Johan_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 1 ELSE NULL END) AS Johan_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) AS Naib_Johan_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 1 ELSE NULL END) AS Naib_Johan_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) AS Tempat_Ketiga_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 1 ELSE NULL END) AS Tempat_Ketiga_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) AS Tempat_Keempat_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 1 ELSE NULL END) AS Tempat_Keempat_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END) AS Tempat_Kelima_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 1 ELSE NULL END) AS Tempat_Kelima_Bilangan_Pencapaian,

          -- Total points for ranking (including both peringkat and pencapaian)
          (SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) +
            
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END)
          ) AS Total_Points
      FROM peserta
      LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
      LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
      LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
      LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
      LEFT JOIN murid ON peserta.MD_IC = murid.MD_IC
      WHERE murid.MD_Jenis = 'SR'
      ";

    // Apply the whereClauses for filtering
    if (count($whereClauses) > 0) {
    $studentPerformanceQuerySR .= " AND " . implode(" AND ", $whereClauses);
    }

    // Add grouping and ordering to the query, ordering by Total_Points to rank the students
    $studentPerformanceQuerySR .= "
    GROUP BY peserta.MD_IC, peserta.PS_Nama, aktiviti.SK_Nama_AK
    ORDER BY Total_Points DESC
    ";

    // Execute the query
    $studentPerformanceResultSR = mysqli_query($conn, $studentPerformanceQuerySR);


      // Query to fetch student performance for Sekolah Menengah (SM)
      $studentPerformanceQuerySM = "
      SELECT peserta.PS_Nama, 
            aktiviti.SK_Nama_AK,
            COUNT(pencapaian.PN_ID) AS Bilangan_Pencapaian,   
            
            -- Count and Points for each peringkat
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) AS Antarabangsa_Points,
            COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 1 ELSE NULL END) AS Antarabangsa_Bilangan_Pencapaian,

            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) AS Kebangsaan_Points,
            COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 1 ELSE NULL END) AS Kebangsaan_Bilangan_Pencapaian,

            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) AS Negeri_Points,
            COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 1 ELSE NULL END) AS Negeri_Bilangan_Pencapaian,

            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) AS Daerah_Points,
            COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 1 ELSE NULL END) AS Daerah_Bilangan_Pencapaian,
            
            -- Count and Points for each pencapaian category
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) AS Johan_Points,
            COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 1 ELSE NULL END) AS Johan_Bilangan_Pencapaian,

            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) AS Naib_Johan_Points,
            COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 1 ELSE NULL END) AS Naib_Johan_Bilangan_Pencapaian,

            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) AS Tempat_Ketiga_Points,
            COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 1 ELSE NULL END) AS Tempat_Ketiga_Bilangan_Pencapaian,

            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) AS Tempat_Keempat_Points,
            COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 1 ELSE NULL END) AS Tempat_Keempat_Bilangan_Pencapaian,

            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END) AS Tempat_Kelima_Points,
            COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 1 ELSE NULL END) AS Tempat_Kelima_Bilangan_Pencapaian,

            -- Total points for ranking (including both peringkat and pencapaian)
            (SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) +
              SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) +
              SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) +
              SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) +
              
              SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) +
              SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) +
              SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) +
              SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) +
              SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END)
            ) AS Total_Points
        FROM peserta
        LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
        LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
        LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
        LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
        LEFT JOIN murid ON peserta.MD_IC = murid.MD_IC
        WHERE murid.MD_Jenis = 'SM'
        ";

    // Apply the whereClauses for filtering
    if (count($whereClauses) > 0) {
    $studentPerformanceQuerySM .= " AND " . implode(" AND ", $whereClauses);
    }

    // Add grouping and ordering to the query, ordering by Total_Points to rank the students
    $studentPerformanceQuerySM .= "
    GROUP BY peserta.MD_IC, peserta.PS_Nama, aktiviti.SK_Nama_AK
    ORDER BY Total_Points DESC
    ";

    // Execute the query
    $studentPerformanceResultSM = mysqli_query($conn, $studentPerformanceQuerySM);


    // Query to fetch student performance for Pendidikan Khas (PPKI) students
    $studentPerformanceQueryPPKI = "
    SELECT peserta.PS_Nama, murid.MD_Jenis,
          aktiviti.SK_Nama_AK,
          COUNT(pencapaian.PN_ID) AS Bilangan_Pencapaian,   
          
          -- Count and Points for each peringkat
          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) AS Antarabangsa_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 1 ELSE NULL END) AS Antarabangsa_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) AS Kebangsaan_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 1 ELSE NULL END) AS Kebangsaan_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) AS Negeri_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 1 ELSE NULL END) AS Negeri_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) AS Daerah_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 1 ELSE NULL END) AS Daerah_Bilangan_Pencapaian,
          
          -- Count and Points for each pencapaian category
          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) AS Johan_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 1 ELSE NULL END) AS Johan_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) AS Naib_Johan_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 1 ELSE NULL END) AS Naib_Johan_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) AS Tempat_Ketiga_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 1 ELSE NULL END) AS Tempat_Ketiga_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) AS Tempat_Keempat_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 1 ELSE NULL END) AS Tempat_Keempat_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END) AS Tempat_Kelima_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 1 ELSE NULL END) AS Tempat_Kelima_Bilangan_Pencapaian,

          -- Total points for ranking (including both peringkat and pencapaian)
          (SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) +
            
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END)
          ) AS Total_Points
      FROM peserta
      LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
      LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
      LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
      LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
      LEFT JOIN murid ON peserta.MD_IC = murid.MD_IC
      WHERE murid.MD_Jenis LIKE '%(PPKI)'
      ";

    // Apply the whereClauses for filtering
    if (count($whereClauses) > 0) {
    $studentPerformanceQueryPPKI .= " AND " . implode(" AND ", $whereClauses);
    }

    // Add grouping and ordering to the query, ordering by Total_Points to rank the students
    $studentPerformanceQueryPPKI .= "
    GROUP BY peserta.MD_IC, peserta.PS_Nama, murid.MD_Jenis, aktiviti.SK_Nama_AK
    ORDER BY Total_Points DESC
    ";

    // Execute the query
    $studentPerformanceResultPPKI = mysqli_query($conn, $studentPerformanceQueryPPKI);

    // Query to fetch student performance for Pendidikan Khas (PPKI) students
    $bestStudentQuery = "
    SELECT peserta.PS_Nama, murid.MD_Jenis,
          aktiviti.SK_Nama_AK,
          COUNT(pencapaian.PN_ID) AS Bilangan_Pencapaian,   
          
          -- Count and Points for each peringkat
          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) AS Antarabangsa_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 1 ELSE NULL END) AS Antarabangsa_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) AS Kebangsaan_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 1 ELSE NULL END) AS Kebangsaan_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) AS Negeri_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 1 ELSE NULL END) AS Negeri_Bilangan_Pencapaian,

          SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) AS Daerah_Points,
          COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 1 ELSE NULL END) AS Daerah_Bilangan_Pencapaian,
          
          -- Count and Points for each pencapaian category
          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) AS Johan_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 1 ELSE NULL END) AS Johan_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) AS Naib_Johan_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 1 ELSE NULL END) AS Naib_Johan_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) AS Tempat_Ketiga_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 1 ELSE NULL END) AS Tempat_Ketiga_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) AS Tempat_Keempat_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 1 ELSE NULL END) AS Tempat_Keempat_Bilangan_Pencapaian,

          SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END) AS Tempat_Kelima_Points,
          COUNT(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 1 ELSE NULL END) AS Tempat_Kelima_Bilangan_Pencapaian,

          -- Total points for ranking (including both peringkat and pencapaian)
          (SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) +
            SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) +
            
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'JOHAN' THEN 20 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'NAIB JOHAN' THEN 15 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KETIGA' THEN 10 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KEEMPAT' THEN 5 ELSE 0 END) +
            SUM(CASE WHEN pencapaian.PN_Kedudukan = 'TEMPAT KELIMA' THEN 5 ELSE 0 END)
          ) AS Total_Points
      FROM peserta
      LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
      LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
      LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
      LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
      LEFT JOIN murid ON peserta.MD_IC = murid.MD_IC
      ";

    // Apply the whereClauses for filtering
    if (count($whereClauses) > 0) {
      $bestStudentQuery .= " WHERE " . implode(" AND ", $whereClauses);
    }
  

    // Add grouping and ordering to the query, ordering by Total_Points to rank the students
    $bestStudentQuery .= "
    GROUP BY peserta.MD_IC, peserta.PS_Nama, murid.MD_Jenis, aktiviti.SK_Nama_AK
    ORDER BY Total_Points DESC
    ";

    // Execute the query
    $bestStudentResult = mysqli_query($conn, $bestStudentQuery);

    $pembimbingTerbaikQuery = "
    SELECT 
        pembimbing.PM_Nama, 
        aktiviti.SK_Nama_AK,
        guru.GR_IC AS IC_Guru, 
        guru.GR_Nama AS Nama_Guru,

        -- Points and Count for each peringkat
        SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) AS Antarabangsa_Points,
        COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 1 ELSE NULL END) AS Antarabangsa_Bilangan,

        SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) AS Kebangsaan_Points,
        COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 1 ELSE NULL END) AS Kebangsaan_Bilangan,

        SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) AS Negeri_Points,
        COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 1 ELSE NULL END) AS Negeri_Bilangan,

        SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END) AS Daerah_Points,
        COUNT(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 1 ELSE NULL END) AS Daerah_Bilangan,

        -- Total points for each pembimbing
        (SUM(CASE WHEN pertandingan.PT_Peringkat = 'Antarabangsa' THEN 20 ELSE 0 END) +
         SUM(CASE WHEN pertandingan.PT_Peringkat = 'Kebangsaan' THEN 15 ELSE 0 END) +
         SUM(CASE WHEN pertandingan.PT_Peringkat = 'Negeri' THEN 10 ELSE 0 END) +
         SUM(CASE WHEN pertandingan.PT_Peringkat = 'Daerah' THEN 5 ELSE 0 END)
        ) AS Total_Points

    FROM pembimbing
    LEFT JOIN guru ON pembimbing.GR_IC = guru.GR_IC
    LEFT JOIN sekolah ON guru.SK_Kod_Sek = sekolah.SK_Kod_Sek
    LEFT JOIN ppd ON sekolah.PPD_ID = ppd.PPD_ID
    LEFT JOIN aktiviti ON pembimbing.AK_ID = aktiviti.AK_ID
    LEFT JOIN pertandingan ON aktiviti.PT_ID = pertandingan.PT_ID
  ";

  if (!empty($whereClauses)) {
      $pembimbingTerbaikQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  // Grouping and Ordering
  $pembimbingTerbaikQuery .= "
      GROUP BY guru.GR_IC, guru.GR_Nama, pembimbing.PM_Nama, aktiviti.SK_Nama_AK
      ORDER BY Total_Points DESC
  ";

  $pembimbingTerbaikResult = mysqli_query($conn, $pembimbingTerbaikQuery);



    $studentPerformanceQuery = "
      SELECT peserta.PS_Nama, aktiviti.SK_Nama_AK, pencapaian.PN_Kedudukan,
            COUNT(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      THEN 1 
                      ELSE NULL 
                  END) AS Bilangan_Pencapaian,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Antarabangsa' 
                      THEN 1 
                      ELSE 0 
                  END) AS Antarabangsa,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Kebangsaan' 
                      THEN 1 
                      ELSE 0 
                  END) AS Kebangsaan,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Negeri' 
                      THEN 1 
                      ELSE 0 
                  END) AS Negeri,
            SUM(CASE 
                      WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                      AND pertandingan.PT_Peringkat = 'Daerah' 
                      THEN 1 
                      ELSE 0 
                  END) AS Daerah
      FROM peserta
      LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
      LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
      LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
      LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek  
      GROUP BY peserta.MD_IC, peserta.PS_Nama, aktiviti.SK_Nama_AK, pencapaian.PN_Kedudukan
      ORDER BY Bilangan_Pencapaian DESC
    ";

    // Execute the pencapaian query
    $studentPerformanceResult = mysqli_query($conn, $studentPerformanceQuery);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/logo sstp.jpg">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <title>
    SSTP JPNK
  </title>
  <!--     Fonts and icons     -->
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <!-- Nucleo Icons -->
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <!-- Font Awesome Icons -->
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <!-- Material Icons -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <!-- CSS Files -->
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
</head>

<body class="g-sidenav-show  bg-light">
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main">
    <div class="sidenav-header text-center">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav" style="overflow: hidden; height: 120vh;"></i>
      <a class="navbar-brand d-flex flex-column align-items-center px-4 py-3 m-0" href="../pages/dashboard.php" target="_blank">
      <img src="../assets/img/jata kpm jpnk.png" class="navbar-brand-img" width="165px" height="79px" alt="main_logo">
      <a href="../pages/profile.php">
        <div class="user-details text-uppercase text-md mt-2">
          <strong class="text-sm"><?php echo $_SESSION['name']; ?></strong>
          <p class="text-xs text-muted"><?php echo ucfirst($_SESSION['role']); ?></p> <!-- Role: Guru or Admin -->
        </div>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-2">
    <div class="collapse navbar-collapse  w-auto " id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/dashboard.php">
            <i class="fa fa-th opacity-5"></i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-briefcase opacity-5"></i>
            <span class="nav-link-text ms-1">Aktiviti</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/daftar_rekod_aktiviti.php">
                <i class="fa fa-pencil-square opacity-5"></i>
                <span class="nav-link-text ms-1">Rekod Aktiviti Baharu</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/rekod_aktiviti.php">
                <i class="fa fa-list-alt opacity-5"></i>
                <span class="nav-link-text ms-2">Senarai Rekod Aktiviti</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/statistik.php">
                <i class="fa fa-line-chart opacity-5"></i>
                <span class="nav-link-text ms-1">Statistik Aktiviti</span>
              </a>
            </li>
          </ul>
        </li>
        <?php
        if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')){
          ?>
          <li class="nav-item">
            <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-trophy opacity-5"></i>
              <span class="nav-link-text ms-1">Pertandingan</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/daftar_pertandingan.php">
                  <i class="fa fa-pencil-square opacity-5"></i>
                  <span class="nav-link-text ms-1">Daftar Pertandingan Baharu</span>
                </a>
              </li>
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/senarai_pertandingan.php">
                  <i class="fa fa-list-alt opacity-5"></i>
                  <span class="nav-link-text ms-2">Senarai Pertandingan</span>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <li class="nav-item">
            <a class="nav-link bg-gradient-dark text-white" href="../pages/laporan.php">
              <i class="fa fa-file-text opacity-5"></i>
              <span class="nav-link-text ms-1">Laporan</span>
            </a>
          </li>
          <?php if ($role === 'admin' && ($admin_role === 'Negeri')) { ?>
          <li class="nav-item">
            <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-certificate opacity-5"></i>
              <span class="nav-link-text ms-1">Sijil</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/certificate_template.php">
                  <i class="fa fa-upload opacity-5"></i>
                  <span class="nav-link-text ms-2">Muat Naik Templat Sijil</span>
                </a>
              </li>
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/generate_certificate.php">
                  <i class="fa fa-print opacity-5"></i>
                  <span class="nav-link-text ms-2">Muat Turun Sijil</span>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <?php if ($role === 'guru' || $role === 'admin' && ($admin_role === 'Sekolah' || $admin_role === 'PPD')) {?>
          <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/generate_certificate.php">
                <i class="fa fa-print opacity-5"></i>
                <span class="nav-link-text ms-2">Muat Turun Sijil</span>
              </a>
            </li>
          <?php }?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-5">Ruang Pengguna</h6>
        </li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/profile.php">
              <i class="fa fa-user-circle opacity-5"></i>
              <span class="nav-link-text ms-1">Profil</span>
            </a>
          </li>
          <?php if ($role === 'guru') { ?>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/profil_bimbingan.php">
              <i class="fa fa-address-book  opacity-5"></i>
              <span class="nav-link-text ms-1">Profil Bimbingan</span>
            </a>
          </li>
        <?php }?>
          <?php
        if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')){
        ?>
        <li class="nav-item">
          <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-user opacity-5"></i>
            <span class="nav-link-text ms-1">Admin</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
          <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/admin.php">
                <i class="fa fa-list-alt opacity-5"></i>
                <span class="nav-link-text ms-1">Senarai Admin</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/tambah_admin.php">
                <i class="fa fa-users opacity-5"></i>
                <span class="nav-link-text ms-1">Daftar Admin</span>
              </a>
            </li>
          </ul>
        </li>
        <?php } ?>
            <?php if ($role === 'admin' && ($admin_role === 'Sekolah')){?>
              <li class="nav-item">
                <a class="nav-link active bg-gradient-dark text-white dropdown-toggle" href="#" id="pelajarDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fa fa-users opacity-5"></i>
                  <span class="nav-link-text ms-1">Pelajar</span>
                </a>
                <ul class="dropdown-menu" aria-labelledby="pelajarDropdown" style="padding: 5px; margin: 0;">
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/pelajar.php">
                      <i class="fa fa-list-alt opacity-5"></i>
                      <span class="nav-link-text ms-1">Senarai Pelajar</span>
                    </a>
                  </li>
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" href="../pages/tambah_pelajar.php">
                      <i class="fa fa-user-plus opacity-5"></i>
                      <span class="nav-link-text ms-1">Daftar Pelajar</span>
                    </a>
                  </li>
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" href="../pages/import_pelajar.php">
                      <i class="fa fa-id-badge opacity-5"></i>
                      <span class="nav-link-text ms-1">Import Pelajar</span>
                    </a>
                  </li>
                </ul>
              </li>
            <?php 
            }
            ?>
        </li>
      </ul>
    </div>
  </aside>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <!-- Navbar -->
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
        <div class="container-fluid py-1 px-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
                <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Halaman</a></li>
                <li class="breadcrumb-item text-sm text-dark active" aria-current="page"><a href="../pages/laporan.php">Laporan Aktiviti</a></li>
                </ol>
            </nav>
          <ul class="navbar-nav d-flex align-items-center  justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <nav>
                <ul class="nav">
                  <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                    <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
                      <div class="sidenav-toggler-inner">
                        <i class="fa fa-bars fa-lg" data-bs-toggle="tooltip" data-bs-placement="bottom" title="sidebar" style="padding-right: 15px;"></i>
                      </div>
                    </a>
                  </li>
                  <li class="nav-item d-flex align-items-center justify-content-center">
                    <a href="../pages/profile.php" class="nav-link text-body font-weight-bold px-0 d-flex align-items-center">
                      <i class="fa fa-user-circle fa-xl" data-bs-toggle="tooltip" data-bs-placement="bottom" title="profil"></i>
                    </a>
                  </li>
                  <li class="nav-item d-flex align-items-center justify-content-center">
                    <a href="../pages/sign-out.php" class="nav-link text-body font-weight-bold px-2 d-flex align-items-center">
                      <i class="fa fa-sign-out fa-xl" data-bs-toggle="tooltip" data-bs-placement="bottom" title="log keluar"></i>
                    </a>
                  </li>
                </ul>
              </nav>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <!-- End Navbar -->
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
        <?php
          if (isset($_SESSION['status']) && isset($_SESSION['status_type'])) {
            // Assign the status type to a Bootstrap alert class
            $statusType = '';
            switch ($_SESSION['status_type']) {
                case 'success':
                    $statusType = 'success'; // Green
                    break;
                case 'error':
                    $statusType = 'danger'; // Red
                    break;
                case 'info':
                    $statusType = 'info'; // Blue
                    break;
                case 'warning':
                default:
                    $statusType = 'warning'; // Yellow (default)
                    break;
            }
            ?>
            <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" style="width: 98%;" role="alert">
                <strong>Notifikasi : </strong> <?php echo $_SESSION['status']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">X</button>
            </div>
            <br>
            <?php
            unset($_SESSION['status']);       // Clear the status message
            unset($_SESSION['status_type']); // Clear the status type
            }
        ?>
          <div class="card my-4" style="border-color: lightgrey;">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Laporan Aktiviti</h6>
              </div>
              <div class="text-start card-body px-0 pb-2">
              <form method="get" action="laporan.php" class="mb-4">
                  <div class="row">
                      <div class="col-sm-3">
                          <label for="year">Tahun</label>
                          <select name="year" id="year" class="form-select" style="border: 1px solid black; padding-left:5px;">
                              <option value="">Pilih Tahun</option>
                              <?php foreach ($existingYears as $yearOption) : ?>
                                  <option value="<?= htmlspecialchars($yearOption) ?>" <?= $year == $yearOption ? 'selected' : '' ?>>
                                      <?= htmlspecialchars($yearOption) ?>
                                  </option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      <div class="col-sm-3">
                          <label for="peringkat">Peringkat</label>
                          <?php
                            $selected_peringkat = $_GET['peringkat'] ?? ''; // Replace with $_POST['peringkat'] if using POST method
                          ?>
                        <select name="peringkat" id="peringkat" class="form-select" style="border: 1px solid black; padding-left:5px;">
                            <option value="">Pilih Peringkat</option>
                            <option value="ANTARABANGSA" <?php echo ($selected_peringkat == 'ANTARABANGSA') ? 'selected' : ''; ?>>ANTARABANGSA</option>
                            <option value="KEBANGSAAN" <?php echo ($selected_peringkat == 'KEBANGSAAN') ? 'selected' : ''; ?>>KEBANGSAAN</option>
                            <option value="NEGERI" <?php echo ($selected_peringkat == 'NEGERI') ? 'selected' : ''; ?>>NEGERI</option>
                            <option value="DAERAH" <?php echo ($selected_peringkat == 'DAERAH') ? 'selected' : ''; ?>>DAERAH</option>
                        </select>
                      </div>
                      <!--div class="col-sm-3">
                          <label for="pencapaian">Pencapaian</label>
                          <select name="pencapaian" id="pencapaian" class="form-select" style="border: 1px solid black; padding-left:5px;">
                              <option value="">Pilih Pencapaian</option>
                              <option value="JOHAN">JOHAN</option>
                             
                          </select>
                      </!--div>
                      <div class="col-sm-3">
                          <label for="kategori">Kategori Pelajar</label>
                          <select name="kategori" id="kategori" class="form-select" style="border: 1px solid black; padding-left:5px;">
                              <option value="">Pilih Kategori Pelajar</option>
                              </*?php while ($row = mysqli_fetch_assoc($kategoriResult)) : ?>
                                  <option value="<!?= htmlspecialchars($row['MD_Jenis']) ?>" <!?= $kategori == $row['MD_Jenis'] ? 'selected' : '' ?>>
                                      <!?= htmlspecialchars($row['MD_Jenis']) ?>
                                  </option>
                              </*?php endwhile; ?*/>
                          </select>
                      </div-->
                  </div>
                  <button type="submit" class="btn btn-primary mt-4">Tapis</button>
              </form>

                <!-- Penyertaan dan Pencapaian Table -->
                 <?php if ($role === 'guru' || $role === 'admin' &&($admin_role === 'PPD')) { ?>
                <h4>Peserta dan Pencapaian</h4>
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;border: 4px solid black;">
                  <table class="table table-light table-hover text-center" id="pesertaTable" style="border: none">
                      <thead style='border-bottom:1px solid black; background-color:white;position: sticky; top: 0; z-index: 2;'>
                          <tr>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Nama Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Pertandingan</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Kategori</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Pencapaian</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php 
                          if (mysqli_num_rows($pesertaResult) > 0): 
                              while ($row = mysqli_fetch_assoc($pesertaResult)) : ?>
                                  <tr>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PT_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['KT_Nama_PS']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PN_Nama_PS']) ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="6" class="text-center bg-gradient-light" style="border-bottom:1px solid black; background-color:white;">Tiada data dijumpai</td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>
                <br>
                <button class="btn btn-success mb-5" onclick="exportToCSV('pesertaTable', 'peserta.csv')">Muat Turun CSV</button>
                <?php } ?>
                <!-- Penyertaan dan Pencapaian Table -->
                <?php 
                if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')) {
                ?>
                <h4>Penyertaan</h4>
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;border: 4px solid black;">
                  <table class="table table-light table-hover text-center" id="penyertaanTable" style="border: none">
                      <thead style='border-bottom:1px solid black; background-color:white;position: sticky; top: 0; z-index: 2;'>
                          <tr>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Nama Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Penyertaan</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php 
                          if (mysqli_num_rows($penyertaanResult) > 0): 
                              while ($row = mysqli_fetch_assoc($penyertaanResult)) : ?>
                                  <tr>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['penyertaan_count']) ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="6" class="text-center bg-gradient-light" style="border-bottom:1px solid black; background-color:white;">Tiada data dijumpai</td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>
                <br>
                <button class="btn btn-success mb-5" onclick="exportToCSV('penyertaanTable', 'penyertaan.csv')">Muat Turun fail CSV</button>

                <h4>Pencapaian</h4>
                  <div class="table-responsive" style="max-height: 500px; overflow-y: auto; border: 4px solid black;">
                    <table class="table table-responsive table-light table-hover" id="pencapaianTable" style="border: none;">
                      <thead style='border-bottom:1px solid black; background-color:white;position: sticky; top: 0; z-index: 2;'>
                        <tr class="text-center" style='border-bottom:1px solid black; background-color:white;'>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Nama Pelajar</th>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Nama Sekolah</th>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Bilangan Pencapaian</th>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Antarabangsa</th>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Kebangsaan</th>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Negeri</th>
                          <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white" style="border-bottom:1px solid black; background-color:white;">Daerah</th>
                        </tr>
                      </thead>
                      <tbody style="border-bottom:1px solid black; background-color:white;">
                          <?php while ($row = mysqli_fetch_assoc($studentPerformanceResult)) { ?>
                              <tr style='border-bottom:1px solid black; background-color:white;'>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['PS_Nama'] ?></td>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['SK_Nama_AK'] ?></td>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['Bilangan_Pencapaian'] ?></td>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['Antarabangsa'] ?></td>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['Kebangsaan'] ?></td>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['Negeri'] ?></td>
                                  <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= $row['Daerah'] ?></td>
                              </tr>
                          <?php } ?>
                      </tbody>
                    </table>
                  </div>
                <br>
              <button class="btn btn-success mb-5" onclick="exportToCSV('pencapaianTable', 'pencapaian.csv')">Muat Turun Fail CSV</button>
              <?php } ?>

              
                <div style="background-color: cream; padding-right: 30px; padding-left: 30px; padding-top: 30px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%; margin-top: 10px;">
                  <h4>Pengiraan Mata Untuk Pelajar dan Guru Terbaik</h4><br>
                  <!-- Container for side-by-side layout -->
                  <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 20px;">
                    <!-- Mata Berdasarkan Peringkat Pertandingan -->
                    <div style="flex: 1;">
                      <h6>Mata Berdasarkan Peringkat Pertandingan</h6>
                      <table class="table table-danger table-hover" style="border:2px solid black; width: 100%; text-align: center;">
                        <thead>
                          <tr style="border:2px solid black;">
                            <th>Peringkat Pertandingan</th>
                            <th>Mata</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr >
                            <td>Antarabangsa</td>
                            <td>20</td>
                          </tr>
                          <tr>
                            <td>Kebangsaan</td>
                            <td>15</td>
                          </tr>
                          <tr>
                            <td>Negeri</td>
                            <td>10</td>
                          </tr>
                          <tr>
                            <td>Daerah</td>
                            <td>5</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>

                    <!-- Mata Berdasarkan Pencapaian -->
                    <div style="flex: 1;">
                      <h6>Mata Berdasarkan Pencapaian</h6>
                      <table class="table table-warning table-hover" style="border: 2px solid black; width: 100%; text-align: center;">
                        <thead>
                          <tr style="border: 2px solid black;">
                            <th>Pencapaian</th>
                            <th>Mata</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr>
                            <td>Johan</td>
                            <td>20</td>
                          </tr>
                          <tr>
                            <td>Naib Johan</td>
                            <td>15</td>
                          </tr>
                          <tr>
                            <td>Tempat Ketiga</td>
                            <td>10</td>
                          </tr>
                          <tr>
                            <td>Tempat Keempat</td>
                            <td>5</td>
                          </tr>
                          <tr>
                            <td>Tempat Kelima</td>
                            <td>5</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>

                  <p>Mata akan dikira mengikut formula tersebut:
                    <br><br><strong>Mata Akhir = Mata berdasarkan peringkat pertandingan + Mata berdasarkan pencapaian</strong>
                    <br><br><strong>Mata akhir pertandingan</strong> akan <strong>ditambah</strong> dengan <strong>mata akhir setiap pertandingan disertai pelajar</strong> bagi menentukan <strong>mata keseluruhan pelajar terbaik.</strong>
                    <br><br><strong>Mata untuk guru pembimbing</strong> dikira berdasarkan <strong>peringkat pertandingan sahaja</strong>.
                  </p>
                </div>
                <br>          

                <?php 
                if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')) {
                ?>
                <h4>Pelajar Terbaik Sekolah Rendah</h4>

                <div style="max-height: 241px; overflow-y: auto; border: 4px solid black;">
                  <table id="studentPerformanceResultSR" class="table table-responsive table-light table-hover" style="border-collapse: collapse; width: 100%;">
                      <thead style="position: sticky; top: 0; z-index: 1;">
                          <tr class="text-center">
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Point</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php if (mysqli_num_rows($studentPerformanceResultSR) > 0): ?>
                              <?php while ($row = mysqli_fetch_assoc($studentPerformanceResultSR)) : ?>
                                  <tr class="text-center">
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['Total_Points']) ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="8" class="text-center text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black; background-color:white;">
                                      Tiada data dijumpai
                                  </td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>

                <button class="btn btn-success mt-3 mb-5" onclick="exportToCSV('studentPerformanceResultSR', 'pelajar_terbaik_sr.csv')">Muat Turun Fail CSV</button>

                <h4>Pelajar Terbaik Sekolah Menengah</h4>
                <div style="max-height: 241px; overflow-y: auto; border: 4px solid black;">
                  <table class="table table-responsive table-light table-hover" id="studentPerformanceResultSM" style="border-collapse: collapse; width: 100%;">
                      <thead style="position: sticky; top: 0; z-index: 1;">
                          <tr class="text-center">
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Point</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php if (mysqli_num_rows($studentPerformanceResultSM) > 0): ?>
                              <?php while ($row = mysqli_fetch_assoc($studentPerformanceResultSM)) : ?>
                                  <tr class="text-center">
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['Total_Points']) ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="8" class="text-center text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black; background-color:white;">
                                      Tiada data dijumpai
                                  </td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>

                <button class="btn btn-success mt-3 mb-5" onclick="exportToCSV('studentPerformanceResultSM', 'pelajar_terbaik_sm.csv')">Muat Turun Fail CSV</button>
  
                <h4>Pelajar Terbaik Pendidikan Khas</h4>
                <div style="max-height: 241px; overflow-y: auto; border: 4px solid black;">
                  <table class="table table-responsive table-light table-hover" id="studentPerformanceResultPPKI" style="border-collapse: collapse; width: 100%;">
                      <thead style="position: sticky; top: 0; z-index: 1; background-color: #343a40; color: white;">
                          <tr class="text-center">
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Kategori Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Point</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php if (mysqli_num_rows($studentPerformanceResultPPKI) > 0): ?>
                              <?php while ($row = mysqli_fetch_assoc($studentPerformanceResultPPKI)) : ?>
                                  <tr class="text-center">
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['MD_Jenis']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['Total_Points']) ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="9" class="text-center bg-gradient-light" style="border-bottom:1px solid black; background-color:white;">Tiada data dijumpai</td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>

                <button class="btn btn-success mt-3 mb-5" onclick="exportToCSV('studentPerformanceResultPPKI', 'pelajar_terbaik_ppki.csv')">Muat Turun Fail CSV</button>
                <?php } ?>

                <?php if ($role === 'guru' || $role === 'admin' && ($admin_role === 'Sekolah')) { ?>
                
                <h4>Pelajar Terbaik </h4>
                <div style="max-height: 241px; overflow-y: auto; border: 4px solid black;">
                  <table class="table table-responsive table-light table-hover" id="bestStudent" style="border-collapse: collapse; width: 100%;">
                      <thead style="position: sticky; top: 0; z-index: 1;">
                          <tr class="text-center">
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Pelajar</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Point</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php if (mysqli_num_rows($bestStudentResult) > 0): ?>
                              <?php while ($row = mysqli_fetch_assoc($bestStudentResult)) : ?>
                                  <tr class="text-center">
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['Total_Points']) ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="9" class="text-center bg-gradient-light" style="border-bottom:1px solid black; background-color:white;">Tiada data dijumpai</td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>

                <button class="btn btn-success mt-3 mb-5" onclick="exportToCSV('bestStudent', 'pelajar_terbaik.csv')">Muat Turun Fail CSV</button>
                <?php } ?>
                
                <h4>Guru Pembimbing Terbaik</h4>
                <div style="max-height: 241px; overflow-y: auto; border: 4px solid black;">
                  <table class="table table-responsive table-light table-hover" id="pembimbingPerformance" style="border-collapse: collapse; width: 100%;">
                      <thead style="position: sticky; top: 0; z-index: 1;">
                          <tr class="text-center">
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Guru</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Nama Sekolah</th>
                              <th class="text-uppercase text-center text-secondary bg-gradient-dark text-sm text-white">Point</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php if (mysqli_num_rows($pembimbingTerbaikResult) > 0): ?>
                              <?php while ($row = mysqli_fetch_assoc($pembimbingTerbaikResult)) : ?>
                                  <tr class="text-center">
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['PM_Nama'] ?? '') ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['SK_Nama_AK'] ?? '') ?></td>
                                      <td class='text-center text-uppercase text-sm bg-gradient-light text-dark' style='border-bottom:1px solid black; background-color:white;'><?= htmlspecialchars($row['Total_Points'] ?? '0') ?></td>
                                  </tr>
                              <?php endwhile; ?>
                          <?php else: ?>
                              <tr>
                                  <td colspan="9" class="text-center bg-gradient-light" style="border-bottom:1px solid black; background-color:white;">Tiada data dijumpai</td>
                              </tr>
                          <?php endif; ?>
                      </tbody>
                  </table>
                </div>

                <button class="btn btn-success mt-3 mb-5" onclick="exportToCSV('pembimbingPerformance', 'guru_pembimbing.csv')">Muat Turun Fail CSV</button>
              
              </div>
            </div>
          </div>
        </div>

    <script>
        function exportToCSV(tableId, filename) {
            const table = document.getElementById(tableId);
            let csv = [];
            const rows = table.querySelectorAll('tr');

            for (const row of rows) {
                const cols = row.querySelectorAll('td, th');
                const csvRow = [];
                for (const col of cols) {
                    csvRow.push(col.innerText);
                }
                csv.push(csvRow.join(','));
            }

            const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });

            const link = document.createElement('a');
            link.href = URL.createObjectURL(csvFile);
            link.download = filename;
            link.click();
        }
    </script>

      <footer class="footer py-4  ">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                © <script>
                  document.write(new Date().getFullYear())
                </script>,
                <a href="../pages/dashboard.php" class="font-weight-bold" target="_blank">Sektor Sumber Dan Teknologi Pendidikan Jabatan Pendidikan Negeri Kelantan</a>
              </div>
            </div>
          </div>
        </div>
      </footer>
        
  <!--   Core JS Files   -->
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
  <script>
    var win = navigator.platform.indexOf('Win') > -1;
    if (win && document.querySelector('#sidenav-scrollbar')) {
      var options = {
        damping: '0.5'
      }
      Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
    }
  </script>
  <!-- Github buttons -->
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <!-- Control Center for Material Dashboard: parallax effects, scripts for the example pages etc -->
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>

</html>