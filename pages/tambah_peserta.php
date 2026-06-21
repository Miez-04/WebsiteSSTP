<?php
    session_start();
    include 'db_connect.php';

    if (!isset($_SESSION['role'])) {
        header('Location: sign-in.php');
        exit();
    }

    $role = $_SESSION['role'];
    if ($role == 'admin') {
        $admin_role = $_SESSION['admin_role'];
    }
    $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? '';
    $email = '';
    $query = '';

    // Get the AK_ID from the URL
    $AK_ID = isset($_GET['AK_ID']) ? $_GET['AK_ID'] : '';

    // Fetch Pertandingan data
    $pertandingan_sql = "SELECT PT_ID, PT_Nama FROM pertandingan";
    $pertandingan_result = $conn->query($pertandingan_sql);

    // Fetch Pertandingan data for the given AK_ID
    $pertandingan_ak_sql = "SELECT PT_ID FROM aktiviti WHERE AK_ID = ?";
    $stmt = $conn->prepare($pertandingan_ak_sql);
    $stmt->bind_param("i", $AK_ID);
    $stmt->execute();
    $pertandingan_ak_result = $stmt->get_result();
    $pertandingan_ak = $pertandingan_ak_result->fetch_assoc();
    $PT_ID = $pertandingan_ak['PT_ID'] ?? '';

    // Fetch categories (KT) and achievements (PN) based on PT_ID
    if ($PT_ID) {
        $kategori_sql = "SELECT KT_ID, KT_Nama FROM kategori WHERE PT_ID = ?";
        $pencapaian_sql = "SELECT PN_ID, PN_Nama FROM pencapaian WHERE PT_ID = ?";

        // Prepare and execute kategori query
        $stmt = $conn->prepare($kategori_sql);
        $stmt->bind_param("i", $PT_ID);
        $stmt->execute();
        $kategori_result = $stmt->get_result();

        // Prepare and execute pencapaian query
        $stmt = $conn->prepare($pencapaian_sql);
        $stmt->bind_param("i", $PT_ID);
        $stmt->execute();
        $pencapaian_result = $stmt->get_result();
    }

    // Handle form submission for adding new participants
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  // Process form data for each student row
  $MD_ICs = $_POST['MD_IC'];
  $KT_IDs = $_POST['KT_ID'];
  $PN_IDs = $_POST['PN_ID'];
  
  // Array to store duplicate MD_ICs
  $duplicateMDICs = [];

  $stmt = $conn->prepare("INSERT INTO peserta (PS_Nama, MD_IC, AK_ID, PN_ID, KT_ID, KT_Nama_PS, PN_Nama_PS) VALUES (?, ?, ?, ?, ?, ?, ?)");

  foreach ($MD_ICs as $index => $MD_IC) {
      // Check for duplicate MD_IC in the database for the same AK_ID
      $check_duplicate_sql = "SELECT COUNT(*) AS count FROM peserta WHERE MD_IC = ? AND AK_ID = ?";
      $stmt_check = $conn->prepare($check_duplicate_sql);
      $stmt_check->bind_param("si", $MD_IC, $AK_ID);
      $stmt_check->execute();
      $result_check = $stmt_check->get_result();
      $duplicate_count = $result_check->fetch_assoc()['count'];

      if ($duplicate_count > 0) {
          // If duplicate, add MD_IC to the duplicate array and skip insertion
          $duplicateMDICs[] = $MD_IC;
          continue;
      }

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

      // Insert the new participant data
      $stmt->bind_param("ssiiiss", $PS_Nama, $MD_IC, $AK_ID, $PN_ID, $KT_ID, $KT_Nama_PS, $PN_Nama_PS);
      if (!$stmt->execute()) {
          throw new Exception("Gagal menyimpan data peserta.");
      }
  }

  // If there are duplicates, set a warning message
  if (!empty($duplicateMDICs)) {
      $duplicate_message = "Peserta dengan no. k/p berikut telah wujud: " . implode(", ", $duplicateMDICs);
      $_SESSION['status'] = $duplicate_message;
      $_SESSION['status_type'] = "warning";
  } else {
      // If no duplicates, set a success message
      $_SESSION['status'] = "Maklumat peserta berjaya dikemas kini.";
      $_SESSION['status_type'] = "success";
  }

  // Redirect to the same page to prevent resubmission
  header('Location: detail_rekod.php?AK_ID=' . htmlspecialchars($AK_ID));
  exit();
}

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
      </a>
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
          <a class="nav-link active bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-briefcase opacity-5"></i>
            <span class="nav-link-text ms-1">Aktiviti</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
            <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/daftar_rekod_aktiviti.php">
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
            <a class="nav-link text-dark" href="../pages/laporan.php">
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
              <i class="fa fa-address-book opacity-5"></i>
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
                <a class="nav-link text-dark dropdown-toggle" href="#" id="pelajarDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fa fa-users opacity-5"></i>
                  <span class="nav-link-text ms-1">Pelajar</span>
                </a>
                <ul class="dropdown-menu" aria-labelledby="pelajarDropdown" style="padding: 5px; margin: 0;">
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" href="../pages/pelajar.php">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Tambah Peserta</li>
          </ol>
        </nav>
          <ul class="navbar-nav d-flex align-items-center  justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <nav>
                <ul class="nav">
                  <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                    <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
                      <div class="sidenav-toggler-inner">
                        <i class="fa fa-bars fa-lg" data-bs-toggle="tooltip" data-bs-placement="bottom" title="sidebar"></i>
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

    <div style="background-color: white; padding-left: 20px; padding-top: 25px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%;">
        <h3>Tambah Peserta Baharu</h3>
        <br>

        <form action="tambah_peserta.php?AK_ID=<?php echo htmlspecialchars($AK_ID); ?>" method="POST">

            <!-- Student Table Container -->
            <div class="mb-3">
                <div class="container p-3" id="studentTable-container" style="background-color: #f1eeee; border-radius: 10px; max-width: 99%;">
                    <h6>Maklumat Peserta</h6>
                    <table id="studentTable" class="table table-bordered text-center" style="border: 1px solid black;">
                        <thead class="table-dark">
                            <tr>
                                <th>No. K/P</th>
                                <th>Nama Murid</th>
                                <th>Kod Sekolah</th>
                                <th>Kategori</th>
                                <th>Pencapaian</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr id="studentRow1">
                                <td>
                                    <input type="text" id="MD_IC_1" name="MD_IC[]" class="form-control" style="border: 1px solid black; padding-left: 5px;" placeholder="Masukkan no. k/p" oninput="searchStudent(1)">
                                </td>
                                <td><span id="MD_Nama_1">-</span></td>
                                <td><span id="SK_Kod_Sek_1">-</span></td>
                                <td>
                                    <select class="form-select" style="border: 1px solid black; padding-left: 5px;" name="KT_ID[]" id="KT_ID_1" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php while ($row = $kategori_result->fetch_assoc()) : ?>
                                            <option value="<?php echo $row['KT_ID']; ?>"><?php echo $row['KT_Nama']; ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-select" style="border: 1px solid black; padding-left: 5px;" name="PN_ID[]" id="PN_ID_1" required>
                                        <option value="">Pilih Pencapaian</option>
                                        <?php while ($row = $pencapaian_result->fetch_assoc()) : ?>
                                            <option value="<?php echo $row['PN_ID']; ?>"><?php echo $row['PN_Nama']; ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-info" onclick="addStudentRow()">Tambah Peserta</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Submit Button -->
            <div class=" mt-4">
                <button type="submit" class="btn btn-success">Hantar</button>
            </div>
        </form>

    </div>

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

  <!-- Include jQuery for AJAX -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <script>
      // AJAX to fetch Pertandingan details
      $('#PT_ID').change(function() {
          var PT_ID = $(this).val();
          
          if (PT_ID) {
              $.ajax({
                  url: 'get_pt_detail.php',
                  type: 'GET',
                  data: { PT_ID: PT_ID },
                  success: function(response) {
                      $('#pertandingan-details').html(response);
                      
                      // After fetching Pertandingan details, fetch Kategori
                      $.ajax({
                          url: 'get_kt.php',
                          type: 'GET',
                          data: { PT_ID: PT_ID },
                          success: function(kategoriResponse) {
                              // Display the Kategori dropdown
                              $('#kategori-container').show();
                              $('#KT_ID').html(kategoriResponse);
                          }
                      });

                      // After fetching Pertandingan details, fetch pencapaian
                      $.ajax({
                          url: 'get_pn.php',
                          type: 'GET',
                          data: { PT_ID: PT_ID },
                          success: function(pencapaianResponse) {
                              // Display the Kategori dropdown
                              $('#pencapaian-container').show();
                              $('#PN_ID').html(pencapaianResponse);
                          }
                      });
                  }
              });
          } else {
              $('#pertandingan-details').html('');
          }
      });
  </script>

  <script>
    function searchStudent(row) {
      var MD_IC = document.getElementById('MD_IC_' + row).value.trim();

      if (MD_IC.length >= 12 && !isNaN(MD_IC)) {
        $.ajax({
          url: 'get_MD.php',
          type: 'POST',
          data: { MD_IC: MD_IC },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              document.getElementById('MD_Nama_' + row).innerText = response.MD_Nama;
              document.getElementById('SK_Kod_Sek_' + row).innerText = response.SK_Kod_Sek;
            } else {
              document.getElementById('MD_Nama_' + row).innerText = '-';
              document.getElementById('SK_Kod_Sek_' + row).innerText = '-';
              alert(response.message || 'Pelajar tidak dijumpai');
            }
          },
          error: function(xhr, status, error) {
            document.getElementById('MD_Nama_' + row).innerText = '-';
            document.getElementById('SK_Kod_Sek_' + row).innerText = '-';
            alert('Error fetching data: ' + error);
          }
        });
      } else {
        document.getElementById('MD_Nama_' + row).innerText = '-';
        document.getElementById('SK_Kod_Sek_' + row).innerText = '-';
      }
    }

    function removeStudentRow(button) {
      var row = button.parentNode.parentNode;
      row.parentNode.removeChild(row);
    }

    function addStudentRow() {
      var table = document.getElementById("studentTable").getElementsByTagName('tbody')[0];
      var rowCount = table.rows.length;

      var newRow = table.insertRow(rowCount);
      newRow.style.border = "1px solid black";

      // Cell 1 - No. K/P (Student ID)
      var cell1 = newRow.insertCell(0);
      cell1.style.border = "1px solid black";
      var input = document.createElement('input');
      input.type = "text";
      input.name = "MD_IC[]";
      input.classList.add('form-control');
      input.style.border = "1px solid black";
      input.style.padding = "5px";
      input.placeholder = "Masukkan No. K/P Pelajar";
      input.id = "MD_IC_" + (rowCount + 1);
      input.setAttribute("oninput", "searchStudent(" + (rowCount + 1) + ")");
      cell1.appendChild(input);

      // Cell 2 - Student Name (Initially empty, will be filled via AJAX or input)
      var cell2 = newRow.insertCell(1);
      cell2.style.border = "1px solid black";
      var span = document.createElement('span');
      span.id = "MD_Nama_" + (rowCount + 1);
      span.innerText = "-";
      cell2.appendChild(span);

      // Cell 3 - School Code (Initially empty, will be filled via AJAX or input)
      var cell3 = newRow.insertCell(2);
      cell3.style.border = "1px solid black";
      var span2 = document.createElement('span');
      span2.id = "SK_Kod_Sek_" + (rowCount + 1);
      span2.innerText = "-";
      cell3.appendChild(span2);

      // Cell 4 - Category Dropdown (Clone from the first row's category dropdown)
      var cell4 = newRow.insertCell(3);
      cell4.style.border = "1px solid black";
      var firstRowSelect = document.getElementById("KT_ID_1"); // Assuming "KT_ID_1" is the first row's category dropdown
      if (firstRowSelect) {
          var clonedSelect = firstRowSelect.cloneNode(true); // Clone the first row select element
          clonedSelect.id = "KT_ID_" + (rowCount + 1);  // Give it a new ID for the new row
          clonedSelect.name = "KT_ID[]";  // Ensure it's part of the form's array
          clonedSelect.selectedIndex = -1;  // Reset the selection
          cell4.appendChild(clonedSelect);
      }

      // Cell 5 - Achievement Dropdown (Clone from the first row's achievement dropdown)
      var cell5 = newRow.insertCell(4);
      cell5.style.border = "1px solid black";
      var firstRowSelectPN = document.getElementById("PN_ID_1"); // Assuming "PN_ID_1" is the first row's achievement dropdown
      if (firstRowSelectPN) {
          var clonedSelectPN = firstRowSelectPN.cloneNode(true); // Clone the first row select element
          clonedSelectPN.id = "PN_ID_" + (rowCount + 1);  // Give it a new ID for the new row
          clonedSelectPN.name = "PN_ID[]";  // Ensure it's part of the form's array
          clonedSelectPN.selectedIndex = -1;  // Reset the selection
          cell5.appendChild(clonedSelectPN);
      }

      // Cell 6 - Delete Button
      var cell6 = newRow.insertCell(5);
      cell6.style.border = "1px solid black";
      var btn = document.createElement('button');
      btn.type = "button";
      btn.classList.add('btn', 'btn-danger');
      btn.innerText = "Hapus";
      btn.setAttribute("onclick", "removeStudentRow(this)");
      cell6.appendChild(btn);
    }
  </script>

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