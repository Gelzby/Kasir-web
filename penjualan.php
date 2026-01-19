<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
     header("Location: index.php");
     exit;
}

$level = $_SESSION['Level'];
$is_admin_or_penjualan = ($level === "Admin" || $level === "Penjualan");

// Koneksi ke database
$koneksi = new mysqli("localhost", "root", "", "db_kasir");
if ($koneksi->connect_error) {
     die("Koneksi gagal: " . $koneksi->connect_error);
}

// Inisialisasi error
$error = ''; 

// --- AMBIL DATA UNTUK FORM ---
$produk = $koneksi->query("SELECT * FROM produk WHERE Stok > 0 ORDER BY NamaProduk ASC");
$pelanggan = $koneksi->query("SELECT * FROM pelanggan ORDER BY NamaPelanggan ASC");
// --- AKHIR AMBIL DATA UNTUK FORM ---


// Proses Tambah Penjualan (LOGIKA UTAMA)
if (isset($_POST['tambah']) && $is_admin_or_penjualan) {
     $total_harga_penjualan = 0;

     try {
          $id_pelanggan = $_POST['pelanggan'];
          $tanggal = date('Y-m-d');
          $user_id = $_SESSION['UserID'];
          $produk_ids = $_POST['produk']; 
          $jumlah_produk = $_POST['jumlah'];

          // 1. Ambil data pelanggan untuk NamaPelanggan
          $stmt_pelanggan = $koneksi->prepare("SELECT NamaPelanggan FROM pelanggan WHERE PelangganID = ?");
          $stmt_pelanggan->bind_param("i", $id_pelanggan);
          $stmt_pelanggan->execute();
          $result_pelanggan = $stmt_pelanggan->get_result();
          if ($result_pelanggan->num_rows === 0) {
               throw new Exception("Pelanggan tidak ditemukan.");
          }
          $data_pelanggan = $result_pelanggan->fetch_assoc();
          $nama_pelanggan = $data_pelanggan['NamaPelanggan'];
          $stmt_pelanggan->close();

          // 2. Insert data ke tabel penjualan 
          $stmt_penjualan = $koneksi->prepare("INSERT INTO penjualan (TanggalPenjualan, TotalHarga, PelangganID, NamaPelanggan, UserID) VALUES (?, ?, ?, ?, ?)");
          $total_harga_awal = 0.00; 
          
          $pelanggan_id_int = (int)$id_pelanggan;
          $user_id_int = (int)$user_id;       
          
          $stmt_penjualan->bind_param("sdisi", $tanggal, $total_harga_awal, $pelanggan_id_int, $nama_pelanggan, $user_id_int);
          
          if (!$stmt_penjualan->execute()) {
               throw new Exception("Gagal menyimpan data penjualan utama. Error: " . $stmt_penjualan->error);
          }
          
          $penjualan_id = $koneksi->insert_id;
          $stmt_penjualan->close();
          
          if ($penjualan_id === 0 || $penjualan_id === null) {
              throw new Exception("Sistem tidak dapat mengambil ID Penjualan baru. Coba reset AUTO_INCREMENT di PhpMyAdmin.");
          }
          

          // 3. Loop untuk Detail Penjualan dan Pengurangan Stok
          $stmt_detail = $koneksi->prepare("INSERT INTO detailpenjualan (PenjualanID, ProdukID, JumlahProduk, Subtotal) VALUES (?, ?, ?, ?)");
          $stmt_stok = $koneksi->prepare("UPDATE produk SET Stok = Stok - ? WHERE ProdukID = ? AND Stok >= ?");
          $stmt_get_produk = $koneksi->prepare("SELECT NamaProduk, Harga, Stok FROM produk WHERE ProdukID = ?");

          foreach ($produk_ids as $key => $produk_id) {
               $jumlah = (int) $jumlah_produk[$key];
               if ($jumlah <= 0) continue; 
               
               $stmt_get_produk->bind_param("i", $produk_id);
               $stmt_get_produk->execute();
               $result_produk = $stmt_get_produk->get_result();
               if ($result_produk->num_rows === 0) {
                    throw new Exception("Produk ID $produk_id tidak ditemukan.");
               }
               $data_produk = $result_produk->fetch_assoc();
               $harga = $data_produk['Harga'];
               $stok_saat_ini = $data_produk['Stok'];
               $nama_produk = $data_produk['NamaProduk'];
               
               if ($jumlah > $stok_saat_ini) {
                    throw new Exception("Stok produk **'$nama_produk'** tidak mencukupi. Hanya tersedia $stok_saat_ini.");
               }

               $subtotal = $harga * $jumlah;
               $total_harga_penjualan += $subtotal;

               $stmt_detail->bind_param("iiid", $penjualan_id, $produk_id, $jumlah, $subtotal);
               if (!$stmt_detail->execute()) {
                    throw new Exception("Gagal menyimpan detail penjualan untuk Produk ID $produk_id.");
               }
               
               $stmt_stok->bind_param("iii", $jumlah, $produk_id, $jumlah);
               if (!$stmt_stok->execute() || $koneksi->affected_rows === 0) {
                    throw new Exception("Gagal mengurangi stok atau stok tidak mencukupi saat proses update untuk Produk ID $produk_id.");
               }
          }

          // 4. Update TotalHarga di tabel penjualan
          $stmt_update_penjualan = $koneksi->prepare("UPDATE penjualan SET TotalHarga = ? WHERE PenjualanID = ?");
          $stmt_update_penjualan->bind_param("di", $total_harga_penjualan, $penjualan_id);
          if (!$stmt_update_penjualan->execute()) {
               throw new Exception("Gagal memperbarui total harga penjualan.");
          }
          $stmt_update_penjualan->close();

          // Tutup statement yang digunakan di dalam loop
          $stmt_detail->close();
          $stmt_stok->close();
          $stmt_get_produk->close();

          // Pindah halaman jika semua berhasil
          header("Location: penjualan.php?status=sukses");
          exit;

     } catch (Exception $e) {
          // Jika terjadi kegagalan setelah data penjualan utama tersimpan (misal di detail/stok)
          // Maka data penjualan yang baru terlanjur dibuat harus dihapus manual
          if (isset($penjualan_id) && $penjualan_id > 0) {
               // Hapus detail yang mungkin sudah masuk
               $koneksi->query("DELETE FROM detailpenjualan WHERE PenjualanID = $penjualan_id");
               // Hapus data penjualan utama
               $koneksi->query("DELETE FROM penjualan WHERE PenjualanID = $penjualan_id");
          }
          
          $error = "Transaksi Gagal: " . $e->getMessage();
     }
}

// Hapus penjualan (hanya untuk Admin)
if (isset($_GET['hapus']) && $level === "Admin") {
     $id = intval($_GET['hapus']);
     // Hapus detail penjualan yang terkait dulu
     $stmt_detail = $koneksi->prepare("DELETE FROM detailpenjualan WHERE PenjualanID = ?");
     $stmt_detail->bind_param("i", $id);
     $stmt_detail->execute();
     $stmt_detail->close();
     
     // Hapus penjualan utama
     $stmt_penjualan = $koneksi->prepare("DELETE FROM penjualan WHERE PenjualanID = ?");
     $stmt_penjualan->bind_param("i", $id);
     $stmt_penjualan->execute();
     $stmt_penjualan->close();

     header("Location: penjualan.php");
     exit;
}

// Ambil semua data penjualan untuk ditampilkan
$sql_penjualan = "
    SELECT 
        p.PenjualanID, 
        p.TanggalPenjualan, 
        p.TotalHarga, 
        p.NamaPelanggan, 
        u.Username 
    FROM penjualan p
    LEFT JOIN user u ON p.UserID = u.UserID
    ORDER BY p.PenjualanID DESC
";
$result_penjualan = $koneksi->query($sql_penjualan);
?>

<!DOCTYPE html>
<html lang="id">

<head>
     <meta charset="UTF-8">
     <title>Penjualan - Kasir App</title>
     <link href="asset/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="container mt-5">
     <h2>Transaksi Penjualan</h2>
     <a href="dashboard.php" class="btn btn-secondary mb-3">← Kembali ke Dashboard</a>


     <?php if (!empty($error)) : ?>
          <div class="alert alert-danger" role="alert">
               <h4 class="alert-heading">Transaksi Gagal!</h4>
               <p><?= htmlspecialchars($error) ?></p>
          </div>
     <?php endif; ?>

     <?php if (isset($_GET['status']) && $_GET['status'] == 'sukses') : ?>
          <div class="alert alert-success" role="alert">
               Transaksi berhasil dicatat dan stok produk telah diperbarui!
          </div>
     <?php endif; ?>

     <?php if ($is_admin_or_penjualan) : ?>
          <div class="card mb-4">
               <div class="card-header">
                    Tambah Penjualan Baru
               </div>
               <div class="card-body">
                    <form method="POST" action="">
                         <div class="mb-3">
                              <label for="pelanggan" class="form-label">Pelanggan</label>
                              <select id="pelanggan" name="pelanggan" class="form-select" required>
                                   <option value="">Pilih Pelanggan</option>
                                   <?php if ($pelanggan && $pelanggan->num_rows > 0) {
                                        $pelanggan->data_seek(0);
                                        while ($row = $pelanggan->fetch_assoc()) : ?>
                                             <option value="<?= htmlspecialchars($row['PelangganID']) ?>"><?= htmlspecialchars($row['NamaPelanggan']) ?></option>
                                   <?php endwhile; } ?>
                              </select>
                         </div>

                         <hr>
                         <h5>Detail Produk</h5>
                         <div id="produk-list">
                              <div class="row mb-3 produk-item align-items-end">
                                   <div class="col-6">
                                        <label>Produk</label>
                                        <select name="produk[]" class="form-select" required>
                                             <option value="">Pilih Produk</option>
                                             <?php 
                                             if ($produk && $produk->num_rows > 0) {
                                                  $produk->data_seek(0);
                                                  while ($row = $produk->fetch_assoc()): ?>
                                                       <option value="<?= htmlspecialchars($row['ProdukID']) ?>"><?= htmlspecialchars($row['NamaProduk']) ?> (Stok: <?= htmlspecialchars($row['Stok']) ?>)</option>
                                             <?php endwhile; } ?>
                                        </select>
                                   </div>
                                   <div class="col-4">
                                        <label>Jumlah</label>
                                        <input type="number" name="jumlah[]" class="form-control" value="1" min="1" required>
                                   </div>
                                   <div class="col-2 d-flex">
                                        <button type="button" class="btn btn-danger remove-btn w-100">Hapus</button>
                                   </div>
                              </div>
                         </div>

                         <button type="button" id="add-product-btn" class="btn btn-info btn-sm text-white mt-2">Tambah Produk Lain</button>
                         <button type="submit" name="tambah" class="btn btn-success mt-3 w-100">Catat Penjualan</button>
                    </form>
               </div>
          </div>
     <?php endif; ?>

     <h3 class="mt-5">Riwayat Penjualan</h3>
     <div class="table-responsive">
          <table class="table table-bordered table-striped">
               <thead>
                    <tr>
                         <th>ID Penjualan</th>
                         <th>Tanggal</th>
                         <th>Pelanggan</th>
                         <th>Kasir/User</th>
                         <th>Total Harga</th>
                         <?php if ($level === "Admin" || $level === "Penjualan") : ?>
                              <th>Aksi</th>
                         <?php endif; ?>
                    </tr>
               </thead>
               <tbody>
                    <?php 
                    if ($result_penjualan && $result_penjualan->num_rows > 0) : 
                         while ($row = $result_penjualan->fetch_assoc()) : 
                    ?>
                         <tr>
                              <td><?= htmlspecialchars($row['PenjualanID']) ?></td>
                              <td><?= htmlspecialchars($row['TanggalPenjualan']) ?></td>
                              <td><?= htmlspecialchars($row['NamaPelanggan']) ?></td>
                              <td><?= htmlspecialchars($row['Username'] ?? 'N/A') ?></td>
                              <td>Rp <?= number_format($row['TotalHarga'], 0, ',', '.') ?></td>
                              <?php if ($level === "Admin" || $level === "Penjualan") : ?>
                                   <td>
                                        <a href="penjualan.php?hapus=<?= htmlspecialchars($row['PenjualanID']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini? Semua detail transaksi akan ikut terhapus!')">Hapus</a>
                                   </td>
                              <?php endif; ?>
                         </tr>
                    <?php 
                         endwhile; 
                    else:
                    ?>
                         <tr>
                              <td colspan="6" class="text-center">Belum ada data penjualan.</td>
                         </tr>
                    <?php endif; ?>
               </tbody>
          </table>
     </div>

     <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
     <script src="asset/js/bootstrap.min.js"></script>
     
     <script>
          document.getElementById('add-product-btn').addEventListener('click', function() {
               const produkList = document.getElementById('produk-list');
               const firstItem = document.querySelector('.produk-item');
               if (!firstItem) return; 
               
               // Clone the entire row div
               const newItem = firstItem.cloneNode(true);
               
               // Reset nilai input dan select di item baru
               newItem.querySelector('select').selectedIndex = 0;
               newItem.querySelector('input[type="number"]').value = 1;
               
               produkList.appendChild(newItem);
               
               // Attach event listener untuk tombol hapus pada item baru
               newItem.querySelector('.remove-btn').addEventListener('click', function() {
                    // Cek jika jumlah item lebih dari 1 sebelum menghapus
                    if (document.querySelectorAll('.produk-item').length > 1) {
                         this.closest('.produk-item').remove();
                    } else {
                         alert('Minimal harus ada satu produk.');
                    }
               });
          });
          
          // Event listener untuk tombol hapus pada item produk yang sudah ada saat load
          document.querySelectorAll('.remove-btn').forEach(btn => {
               btn.addEventListener('click', function() {
                    if (document.querySelectorAll('.produk-item').length > 1) {
                         this.closest('.produk-item').remove();
                    } else {
                         alert('Minimal harus ada satu produk.');
                    }
               });
          });
     </script>
</body>

</html>