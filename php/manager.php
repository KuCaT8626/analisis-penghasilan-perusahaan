<?php
session_start();
include 'koneksi.php';

if (isset($_GET['action']) && $_GET['action'] == 'manager') {
  session_unset();
  session_destroy();
  header("Location: /projekcrt/login.html");
  exit();
}

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
  header("Location: /projekcrt/login.html");
  exit();
}

$selected_city = $_SESSION['username']; // Mengambil kota berdasarkan username yang login
$show_all = isset($_GET['show_all']);
$limit = 10; // Jumlah record per halaman
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit; // Menghitung offset untuk pagination

// Ambil data penjualan berdasarkan kota yang sesuai dan paginasi jika tidak menampilkan semua
$sales_data = [];
if ($show_all) {
  $sql = "SELECT * FROM penjualan WHERE kota = ? ORDER BY tanggal DESC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $selected_city);
} else {
  $sql = "SELECT * FROM penjualan WHERE kota = ? ORDER BY tanggal DESC LIMIT ? OFFSET ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sii", $selected_city, $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $sales_data[] = $row;
}

// Tangani aksi hapus
if (isset($_GET['delete_kota']) && isset($_GET['delete_tanggal'])) {
  $delete_kota = $_GET['delete_kota'];
  $delete_tanggal = $_GET['delete_tanggal'];

  $sql = "DELETE FROM penjualan WHERE kota = ? AND tanggal = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ss", $delete_kota, $delete_tanggal);

  if ($stmt->execute()) {
    echo "<script>
                alert('Data Berhasil Dihapus');
                document.location.href = 'manager.php';
              </script>";
  } else {
    echo "<script>
                alert('Data Gagal Dihapus');
              </script>";
  }
}

// Tangani aksi tambah penjualan
if (isset($_POST['add_sales'])) {
  $tanggal = $_POST['tanggal'];
  $pemasukan = $_POST['pemasukan'];
  $pengeluaran = $_POST['pengeluaran'];

  $sql = "INSERT INTO penjualan (kota, tanggal, pemasukan, pengeluaran) VALUES (?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssdd", $selected_city, $tanggal, $pemasukan, $pengeluaran);

  if ($stmt->execute()) {
    echo "<script>
                alert('Penjualan berhasil ditambahkan');
                document.location.href = 'manager.php';
              </script>";
  } else {
    echo "<script>
                alert('Gagal menambahkan penjualan');
              </script>";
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
  <!-- Custom CSS -->
  <link href="../css/manager.css?v=<?php echo time(); ?>" rel="stylesheet" />
</head>

<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <a class="navbar-brand d-flex align-items-center" href="../index.html">
      <!-- Tambahkan Gambar Logo di sini -->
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
          <a class="nav-link" href="?action=manager">.</a>
        </li>
      </ul>
    </div>
  </nav>

  <!-- Tabel Penjualan -->
  <div class="container mt-4">
    <h4>Selamat Datang Manager: <?= htmlspecialchars($selected_city) ?></h4>
    <?php if (count($sales_data) > 0): ?>
      <table class="table table-bordered mt-4">
        <thead>
          <tr>
            <th>Kota</th>
            <th>Tanggal</th>
            <th>Pemasukan</th>
            <th>Pengeluaran</th>
            <th>Selisih</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sales_data as $sale):
            $selisih = $sale['pemasukan'] - $sale['pengeluaran'];
            ?>
            <tr>
              <td><?= htmlspecialchars($sale['kota']) ?></td>
              <td><?= htmlspecialchars($sale['tanggal']) ?></td>
              <td><?= htmlspecialchars(number_format($sale['pemasukan'], 2)) ?></td>
              <td><?= htmlspecialchars(number_format($sale['pengeluaran'], 2)) ?></td>
              <td><?= htmlspecialchars(number_format($selisih, 2)) ?></td>
              <td>
                <a href="?delete_kota=<?= urlencode($sale['kota']) ?>&delete_tanggal=<?= urlencode($sale['tanggal']) ?>&page=<?= $page ?>"
                  onclick="return confirm('Yakin mau menghapus data ini?')" class="btn btn-danger btn-sm">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Kontrol Pagination -->
      <?php if (!$show_all): ?>
        <div class="mt-3">
          <a href="?show_all=true" class="btn btn-secondary">Tampilkan Semua</a>
        </div>
      <?php else: ?>
        <!-- Tampilkan kontrol pagination -->
        <?php
        $sql_count = "SELECT COUNT(*) as total FROM penjualan WHERE kota = ?";
        $stmt = $conn->prepare($sql_count);
        $stmt->bind_param("s", $selected_city);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_rows = $result->fetch_assoc()['total'];
        $total_pages = ceil($total_rows / $limit);
        ?>
        <div class="mt-3">
          <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>&show_all=true&city=<?= urlencode($selected_city) ?>"
              class="btn btn-primary">Sebelumnya</a>
          <?php endif; ?>
          <?php if ($page < $total_pages): ?>
            <a href="?page=<?= $page + 1 ?>&show_all=true&city=<?= urlencode($selected_city) ?>"
              class="btn btn-primary">Berikutnya</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p>Tidak ada data penjualan untuk kota yang dipilih.</p>
    <?php endif; ?>
  </div>

  <!-- Formulir Tambah Penjualan -->
  <div class="container mt-4">
    <div class="form-wrapper">
      <div class="form-container">
        <h3>Isi Data Disini:</h3>
        <form method="post" action="">
          <div class="form-group">
            <label for="tanggal">Tanggal</label>
            <input type="date" class="form-control" id="tanggal" name="tanggal" required>
          </div>
          <div class="form-group">
            <label for="pemasukan">Pemasukan</label>
            <input type="number" class="form-control" id="pemasukan" name="pemasukan" placeholder="Masukkan pemasukan"
              step="0.01" required>
          </div>
          <div class="form-group">
            <label for="pengeluaran">Pengeluaran</label>
            <input type="number" class="form-control" id="pengeluaran" name="pengeluaran"
              placeholder="Masukkan pengeluaran" step="0.01" required>
          </div>
          <button type="submit" class="btn btn-primary" name="add_sales">Done Min!</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="footer text-center">
    &copy; 2024 Es Krim C.R.T Dibuat oleh Tri, Sabu, Haidar.
  </footer>
  <!-- Bootstrap JS and dependencies -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>

</html>