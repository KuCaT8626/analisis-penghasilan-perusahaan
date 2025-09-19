<?php
session_start();
include 'koneksi.php';

// Logika Logout
if (isset($_GET['action']) && $_GET['action'] == 'owner') {
  session_unset();
  session_destroy();
  header("Location: /projekcrt/login.html");
  exit();
}

// Cek session untuk memastikan pengguna adalah owner
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'owner') {
  header("Location: /projekcrt/login.html");
  exit();
}

// Ambil daftar kota untuk dropdown
$cities = [];
$sql = "SELECT DISTINCT kota FROM cabang";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $cities[] = $row['kota'];
  }
}

// Ambil data penjualan berdasarkan kota yang dipilih dengan pagination
$selected_city = isset($_POST['city']) ? $_POST['city'] : '';
$sales_data = [];
$show_all = isset($_POST['show_all']) ? true : false;
$limit = 10; // Jumlah data yang ditampilkan per halaman
$offset = 0; // Offset untuk pagination

$consecutive_negative = 0;
$close_branch = false;
$last_sales_status = '';

if ($selected_city) {
  if (!$show_all) {
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $offset = ($page - 1) * $limit;
  }

  // Query untuk mengambil data penjualan
  $sql = $show_all ?
    "SELECT * FROM penjualan WHERE kota = ? ORDER BY tanggal DESC" :
    "SELECT * FROM penjualan WHERE kota = ? ORDER BY tanggal DESC LIMIT ? OFFSET ?";

  $stmt = $conn->prepare($sql);

  if ($show_all) {
    $stmt->bind_param("s", $selected_city);
  } else {
    $stmt->bind_param("sii", $selected_city, $limit, $offset);
  }

  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $sales_data[] = $row;
    $selisih = $row['pemasukan'] - $row['pengeluaran'];

    if ($selisih < 0) {
      $consecutive_negative++;
      if ($consecutive_negative >= 5) {
        $close_branch = true;
        $last_sales_status = 'Selisih Negatif Berturut-turut!';
      }
    } else {
      $consecutive_negative = 0;
      $close_branch = false; // Jika ada selisih positif, sembunyikan tombol
    }
  }
}

// Tangani aksi hapus cabang
if (isset($_GET['delete_city'])) {
  $city_to_delete = $_GET['delete_city'];

  $conn->begin_transaction();

  try {
    $sql = "DELETE FROM penjualan WHERE kota = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $city_to_delete);
    $stmt->execute();

    $sql = "DELETE FROM cabang WHERE kota = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $city_to_delete);
    $stmt->execute();

    $conn->commit();

    header("Location: /projekcrt/php/owner.php");
    exit();
  } catch (Exception $e) {
    $conn->rollback();
    echo "Gagal menghapus kota: " . $e->getMessage();
  }
}

// Tangani aksi tambah cabang
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_cabang'])) {
  $kota = $_POST['kota'];
  $username = $_POST['username'];
  $password = $_POST['password'];

  // Cek apakah kota sudah ada di database
  $sql = "SELECT kota FROM cabang WHERE kota = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $kota);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows > 0) {
      // Kota sudah ada, tampilkan peringatan
      echo "<script>
              alert('Kota sudah ada! Silakan masukkan kota yang berbeda.');
              document.location.href = 'owner.php';
            </script>";
  } else {
      // Jika kota belum ada, tambahkan cabang
      $sql = "INSERT INTO cabang (kota, username, password) VALUES (?, ?, ?)";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("sss", $kota, $username, $password);
      if ($stmt->execute()) {
          echo "<script>
                  alert('Cabang Berhasil Ditambahkan');
                  document.location.href = 'owner.php';
                </script>";
      } else {
          echo "<script>
                  alert('Cabang Gagal Ditambahkan');
                  document.location.href = 'owner.php';
                </script>" . $stmt->error . "</p>";
      }
  }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Es Krim Shop</title>
  <!-- Bootstrap CSS -->
  <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
  <!-- CSS Kustom -->
  <link href="../css/owner.css?v=<?php echo time(); ?>" rel="stylesheet" />
  <script>
    function confirmDeletion(city) {
      return confirm('Yakin mau menutup cabang ini? Semua data penjualan terkait juga akan dihapus.');
    }

    function confirmAddition() {
      return confirm('Yakin mau menambahkan cabang ini?');
    }
  </script>
</head>

<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <a class="navbar-brand d-flex align-items-center" href="../index.html">
      <img src="../img/images.png" alt="Logo" width="50" height="50" class="mr-2">
      MAFIA PENTOL
    </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ml-auto">
        <li class="nav-item">
          <a class="nav-link" href="?action=owner">.</a>
        </li>
      </ul>
    </div>
  </nav>

  <!-- Tabel -->
  <div class="container mt-4">
    <h4>Selamat Datang Owner!!</h4>
    <form method="post" action="owner.php">
      <div class="form-group">
        <label for="city">Pilih Kota</label>
        <select id="city" name="city" class="form-control" onchange="this.form.submit()">
          <option value="">-- Pilih Kota --</option>
          <?php foreach ($cities as $city): ?>
            <option value="<?= htmlspecialchars($city) ?>" <?= $selected_city === $city ? 'selected' : '' ?>>
              <?= htmlspecialchars($city) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($selected_city): ?>
        <div class="form-group">
          <button type="submit" name="show_all" class="btn btn-primary">Tampilkan Semua Data</button>
        </div>
      <?php endif; ?>
    </form>

    <?php if ($selected_city && count($sales_data) > 0): ?>
      <table class="table table-bordered mt-4">
        <thead>
          <tr>
            <th>Kota</th>
            <th>Tanggal</th>
            <th>Pemasukan</th>
            <th>Pengeluaran</th>
            <th>Selisih</th>
            <th>Rekomendasi</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $consecutive_negative = 0;
          foreach ($sales_data as $sale):
            $selisih = $sale['pemasukan'] - $sale['pengeluaran'];
            if ($selisih < 0) {
              $rekomendasi = 'Terancam';
              $bg_color = 'bg-warning';
              $consecutive_negative++;
              if ($consecutive_negative >= 5) {
                $close_branch = true;
                $bg_color = 'bg-danger';
                $last_sales_status = 'Selisih Negatif Berturut-turut!';
              }
            } else {
              $rekomendasi = 'Aman';
              $bg_color = 'bg-success';
              $consecutive_negative = 0;
              $close_branch = false; // Jika ada selisih positif, sembunyikan tombol
            }
            ?>
            <tr class="<?= $bg_color ?>">
              <td><?= htmlspecialchars($sale['kota']) ?></td>
              <td><?= htmlspecialchars($sale['tanggal']) ?></td>
              <td><?= htmlspecialchars(number_format($sale['pemasukan'], 2)) ?></td>
              <td><?= htmlspecialchars(number_format($sale['pengeluaran'], 2)) ?></td>
              <td><?= htmlspecialchars(number_format($selisih, 2)) ?></td>
              <td><?= $rekomendasi ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Tombol untuk menutup cabang jika syarat terpenuhi -->
      <?php if ($close_branch): ?>
        <div class="alert alert-danger mt-3">
          <?= $last_sales_status ?>
          <a href="?delete_city=<?= urlencode($selected_city) ?>" class="btn btn-danger float-right"
            onclick="return confirmDeletion('<?= htmlspecialchars($selected_city) ?>');">Tutup Cabang</a>
        </div>
      <?php endif; ?>
    <?php elseif ($selected_city): ?>
      <p>Tidak ada data untuk kota yang dipilih.</p>
    <?php endif; ?>
  </div>

  <!-- Tambah Cabang -->
  <div class="form-wrapper">
    <div class="form-container">
      <h3>Tambah Cabang</h3>
      <form method="post" action="owner.php">
        <div class="form-group">
          <label for="kota">Kota</label>
          <input type="text" class="form-control" id="kota" name="kota" placeholder="Masukkan nama kota" required>
        </div>
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username"
            required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password"
            required>
        </div>
        <button type="submit" class="btn btn-primary" name="add_cabang">Done Min!</button>
      </form>
    </div>
  </div>

  <!-- Footer -->
  <footer class="bg-dark text-white mt-5 p-4 text-center">
    &copy; 2024 Es Krim C.R.T. All Rights Reserved.
  </footer>

  <!-- Bootstrap JS dan dependensi -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>

</html>