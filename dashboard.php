<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
     header("Location: index.php");
     exit;
}
include 'koneksi.php'; // Sertakan file koneksi

// Ambil data total penjualan keseluruhan
$sql_penjualan = "SELECT SUM(TotalHarga) AS total_penjualan FROM penjualan";
$result_penjualan = mysqli_query($koneksi, $sql_penjualan);
$data_penjualan = mysqli_fetch_assoc($result_penjualan);
$total_penjualan = $data_penjualan['total_penjualan'] ? number_format($data_penjualan['total_penjualan'], 0, ',', '.') : 0;

// Ambil data jumlah produk
$sql_produk = "SELECT COUNT(*) AS total_produk FROM produk";
$result_produk = mysqli_query($koneksi, $sql_produk);
$data_produk = mysqli_fetch_assoc($result_produk);
$total_produk = $data_produk['total_produk'];

// Ambil aktivitas terbaru (misalnya 5 transaksi terakhir)
$sql_aktivitas = "SELECT * FROM penjualan ORDER BY TanggalPenjualan DESC, PenjualanID DESC LIMIT 5";
$aktivitas_terbaru = mysqli_query($koneksi, $sql_aktivitas);
?>

<!DOCTYPE html>
<html lang="id">

<head>
     <meta charset="UTF-8">
     <title>Dashboard</title>
     <link href="asset/css/bootstrap.min.css" rel="stylesheet">
     <style>
          .sidebar {
               height: 100vh;
               background-color: #f8f9fa;
               padding-top: 1rem;
               border-right: 1px solid #dee2e6;
          }
          .content {
               padding: 2rem;
          }
          @media (max-width: 768px) {
               .sidebar {
                    height: auto;
                    border-right: none;
               }
          }
     </style>
</head>

<body class="bg-light">

     <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
          <div class="container-fluid">
               <a class="navbar-brand" href="#">Kasir App</a>
               <div class="d-flex">
                    <span class="navbar-text text-white me-3">
                         Halo, <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong>
                    </span>
                    <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
               </div>
          </div>
     </nav>

     <div class="container-fluid">
          <div class="row">
               <div class="col-md-3 sidebar">
                    <h5 class="px-3">Menu</h5>
                    <ul class="nav flex-column px-3">
                         <li class="nav-item">
                              <a class="nav-link" href="dashboard.php">Dashboard</a>
                         </li>
                         <li class="nav-item">
                              <a class="nav-link" href="penjualan.php">Penjualan</a>
                         </li>
                         <?php if ($_SESSION["Level"] === "Admin") : ?>
                              <li class="nav-item">
                                   <a class="nav-link" href="kelola_user.php">Kelola User</a>
                              </li>
                         <?php endif; ?>
                         <li class="nav-item">
                              <a class="nav-link" href="produk.php">Produk</a>
                         </li>
                         <li class="nav-item">
                              <a class="nav-link" href="pelanggan.php">Pelanggan</a>
                         </li>
                    </ul>
               </div>

               <div class="col-md-9 content">
                    <h1>Selamat Datang, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h1>
                    <p>Ini adalah halaman dashboard kasir.</p>

                    <div class="row g-4">
                         <div class="col-md-6">
                              <div class="card bg-primary text-white">
                                   <div class="card-body">
                                        <h5 class="card-title">Total Penjualan Keseluruhan</h5>
                                        <p class="fs-4">Rp <?php echo $total_penjualan; ?></p>
                                   </div>
                              </div>
                         </div>
                         <div class="col-md-6">
                              <div class="card bg-success text-white">
                                   <div class="card-body">
                                        <h5 class="card-title">Jumlah Produk</h5>
                                        <p class="fs-4"><?php echo $total_produk; ?> Item</p>
                                   </div>
                              </div>
                         </div>
                    </div>

                    <div class="mt-5">
                         <h3>Aktivitas Terbaru</h3>
                         <ul class="list-group">
                              <?php if (mysqli_num_rows($aktivitas_terbaru) > 0) : ?>
                                   <?php while ($row = mysqli_fetch_assoc($aktivitas_terbaru)) : ?>
                                        <li class="list-group-item">Transaksi baru: Rp <?php echo number_format($row['TotalHarga'], 0, ',', '.'); ?> dari pelanggan <strong><?php echo htmlspecialchars($row['NamaPelanggan']); ?></strong></li>
                                   <?php endwhile; ?>
                              <?php else : ?>
                                   <li class="list-group-item">Tidak ada aktivitas penjualan terbaru.</li>
                              <?php endif; ?>
                         </ul>
                    </div>
               </div>
          </div>
     </div>

</body>

</html>