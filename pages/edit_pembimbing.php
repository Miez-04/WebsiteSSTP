<?php
  // Start the session to access session variables
  session_start();
  include 'db_connect.php'; // Include your database connection

  // Check if the session variables are set properly
  if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
      die("Access denied: Insufficient session data.");
  }

  // Additional check: If role is 'admin', ensure admin_role is set
  if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_role'])) {
      die("Access denied: Admin role not set.");
  }

  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'];

  // Get AK_ID from the URL parameter
  if (!isset($_GET['AK_ID'])) {
      die("No activity selected.");
  }
  $AK_ID = $_GET['AK_ID'];

  // Fetch pembimbing (mentor) details
  $pembimbing_sql = "SELECT pm.PM_ID, pm.GR_IC, gr.GR_Nama, gr.SK_Kod_Sek
                    FROM pembimbing pm
                    LEFT JOIN guru gr ON pm.GR_IC = gr.GR_IC
                    WHERE pm.AK_ID = ?";
  $pembimbing_stmt = $conn->prepare($pembimbing_sql);
  $pembimbing_stmt->bind_param("i", $AK_ID);
  $pembimbing_stmt->execute();
  $pembimbing_result = $pembimbing_stmt->get_result();

  // Prepare an array for pembimbing data
  $pembimbing_data = [];
  while ($row = $pembimbing_result->fetch_assoc()) {
      $pembimbing_data[] = $row;
  }

  // Handle form submission
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $GR_ICs = $_POST['GR_IC'] ?? []; // Updated teacher ICs
      $PM_IDs = $_POST['PM_ID'] ?? []; // Existing PM_IDs (optional)

      foreach ($GR_ICs as $index => $GR_IC) {
          $PM_ID = $PM_IDs[$index] ?? null;

          // Check if the record already exists
          $check_sql = "SELECT PM_ID FROM pembimbing WHERE GR_IC = ? AND AK_ID = ?";
          $check_stmt = $conn->prepare($check_sql);
          $check_stmt->bind_param("si", $GR_IC, $AK_ID);
          $check_stmt->execute();
          $check_result = $check_stmt->get_result();

          if ($check_result->num_rows > 0) {
              // If exists, update the existing record (if needed)
              if ($PM_ID) {
                  $update_sql = "UPDATE pembimbing SET GR_IC = ? WHERE PM_ID = ?";
                  $update_stmt = $conn->prepare($update_sql);
                  $update_stmt->bind_param("si", $GR_IC, $PM_ID);
                  $update_stmt->execute();
              }
          } else {
              // If not exists, insert a new record
              $insert_sql = "INSERT INTO pembimbing (GR_IC, AK_ID) VALUES (?, ?)";
              $insert_stmt = $conn->prepare($insert_sql);
              $insert_stmt->bind_param("si", $GR_IC, $AK_ID);
              $insert_stmt->execute();
          }
      }

      // Redirect to prevent form resubmission
      $_SESSION['status'] = "Data guru pembimbing berjaya dikemas kini.";
      $_SESSION['status_type'] = "success";
      header("Location: detail_rekod.php?AK_ID=" . $AK_ID);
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
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main" style="overflow: hidden; height: 120vh;">
    <div class="sidenav-header text-center">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Edit Guru Pembimbing</li>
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
        <h3>Edit Guru Pembimbing</h3>
        <br>

        <form action="edit_pembimbing.php?AK_ID=<?php echo htmlspecialchars($AK_ID); ?>" method="POST">
          <!-- Teacher Table Container -->
          <div class="mb-3">
              <div class="container p-3" id="teacherTable-container" style="background-color: #f1eeee; border-radius: 10px; max-width: 99%;">
                  <h6>Maklumat Guru Pembimbing</h6>
                  <table id="teacherTable" class="table table-bordered text-center" style="border: 1px solid black;">
                      <thead class="table-dark">
                          <tr>
                              <th style="border: 1px solid black;">No. K/P</th>
                              <th style="border: 1px solid black;">Nama Guru</th>
                              <th style="border: 1px solid black;">Kod Sekolah</th>
                              <th style="border: 1px solid black;">Aksi</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($pembimbing_data as $index => $pembimbing): ?>
                              <tr id="teacherRow<?= $index + 1 ?>">
                                  <td style="border: 1px solid black;">
                                      <input type="text" id="GR_IC_<?= $index + 1 ?>" name="GR_IC[]" class="form-control" 
                                            style="border: 1px solid black; padding:5px;" 
                                            value="<?= htmlspecialchars($pembimbing['GR_IC']) ?>" 
                                            placeholder="Masukkan no. k/p guru" 
                                            oninput="searchTeacher(<?= $index + 1 ?>)">
                                  </td>
                                  <td style="border: 1px solid black;">
                                      <span id="GR_Nama_<?= $index + 1 ?>"><?= htmlspecialchars($pembimbing['GR_Nama']) ?></span>
                                  </td>
                                  <td style="border: 1px solid black;">
                                      <span id="SK_Kod_Sek_GR_<?= $index + 1 ?>"><?= htmlspecialchars($pembimbing['SK_Kod_Sek']) ?></span>
                                  </td>
                                  <td>
                                      <!-- Delete Button -->
                                      <a href="padam_pembimbing.php?PM_ID=<?php echo $pembimbing['PM_ID']; ?>&AK_ID=<?php echo $AK_ID; ?>" onclick="return confirm('Padam pembimbing?')">
                                          <button type="button" class="btn btn-danger">Padam</button>
                                      </a>
                                  </td>
                              </tr>
                          <?php endforeach; ?>
                      </tbody>
                  </table>
              </div>
          </div>

          <!-- Submit Button -->
          <div class="mt-4">
              <button type="submit" class="btn btn-success">Simpan</button> &nbsp;
              
              <a href="tambah_pembimbing.php?AK_ID=<?php echo $AK_ID; ?>">
                <button type="button" class="btn btn-info">Tambah Guru Pembimbing</button>
              </a>
            </div>
        </div>
      </form>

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
    function searchTeacher(row) {
      var GR_IC = document.getElementById('GR_IC_' + row).value.trim();

      if (GR_IC.length >= 12) {
        $.ajax({
          url: 'get_GR.php',
          type: 'POST',
          data: { GR_IC: GR_IC },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              document.getElementById('GR_Nama_' + row).innerText = response.GR_Nama;
              document.getElementById('SK_Kod_Sek_GR_' + row).innerText = response.SK_Kod_Sek;
            } else {
              document.getElementById('GR_Nama_' + row).innerText = '-';
              document.getElementById('SK_Kod_Sek_GR_' + row).innerText = '-';
              alert(response.message || 'Guru tidak dijumpai!');
            }
          },
          error: function() {
            document.getElementById('GR_Nama_' + row).innerText = '-';
            document.getElementById('SK_Kod_Sek_GR_' + row).innerText = '-';
            alert('Error connecting to the server. Please try again later.');
          }
        });
      } else if (GR_IC.length > 0) {
        document.getElementById('GR_Nama_' + row).innerText = '-';
        document.getElementById('SK_Kod_Sek_GR_' + row).innerText = '-';
      } else {
        document.getElementById('GR_Nama_' + row).innerText = '-';
        document.getElementById('SK_Kod_Sek_GR_' + row).innerText = '-';
      }
    }

    function removeTeacherRow(button) {
      var row = button.parentNode.parentNode;
      row.parentNode.removeChild(row);
    }

    function addTeacherRow() {
      var table = document.getElementById("teacherTable").getElementsByTagName('tbody')[0];
      var rowCount = table.rows.length;

      var newRow = table.insertRow(rowCount);

      newRow.style.border = "1px solid black";

      var cell1 = newRow.insertCell(0);
      cell1.style.border = "1px solid black";
      var input = document.createElement('input');
      input.type = "text";
      input.name = "GR_IC[]";
      input.classList.add('form-control');
      input.style.border = "1px solid black";
      input.style.padding = "5px";
      input.placeholder = "Masukkan No. K/P Guru";
      input.id = "GR_IC_" + (rowCount + 1);
      input.setAttribute("oninput", "searchTeacher(" + (rowCount + 1) + ")");
      cell1.appendChild(input);

      var cell2 = newRow.insertCell(1);
      cell2.style.border = "1px solid black";
      var span = document.createElement('span');
      span.id = "GR_Nama_" + (rowCount + 1);
      span.innerText = "-";
      cell2.appendChild(span);

      var cell3 = newRow.insertCell(2);
      cell3.style.border = "1px solid black";
      var span2 = document.createElement('span');
      span2.id = "SK_Kod_Sek_GR_" + (rowCount + 1);
      span2.innerText = "-";
      cell3.appendChild(span2);

      var cell4 = newRow.insertCell(3);
      cell4.style.border = "1px solid black";
      var btn = document.createElement('button');
      btn.type = "button";
      btn.classList.add('btn', 'btn-danger');
      btn.innerText = "Hapus";
      btn.setAttribute("onclick", "removeTeacherRow(this)");
      cell4.appendChild(btn);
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