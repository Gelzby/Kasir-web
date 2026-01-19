<?php
session_start();
// --- CEK LOGIN ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
     header("Location: index.php");
     exit;
}

$level = $_SESSION['Level'];
$is_admin_or_penjualan = ($level === "Admin" || $level === "Penjualan");

// === KONFIGURASI UPLOAD ===
$upload_dir = 'uploads/produk/';
if (!file_exists($upload_dir)) {
     mkdir($upload_dir, 0777, true);
}

// === KONEKSI DATABASE ===
$koneksi = new mysqli("localhost", "root", "", "db_kasir");
if ($koneksi->connect_error) {
     die("Koneksi gagal: " . $koneksi->connect_error);
}

// === FUNGSI UPLOAD FILE ===
function handleFileUpload($file_array, $old_photo_name = null)
{
     global $upload_dir;

     if (isset($file_array) && isset($file_array['error']) && $file_array['error'] == UPLOAD_ERR_OK) {
          $file_name = basename($file_array['name']);
          $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
          $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

          if (in_array($file_ext, $allowed_ext)) {
               $new_file_name = uniqid('Produk_', true) . '.' . $file_ext;
               $target_file = $upload_dir . $new_file_name;

               if (move_uploaded_file($file_array['tmp_name'], $target_file)) {
                    if ($old_photo_name && file_exists($upload_dir . $old_photo_name) && $old_photo_name !== "default.png") {
                         unlink($upload_dir . $old_photo_name);
                    }
                    return $new_file_name;
               }
          }
     }
     return $old_photo_name ?: "default.png";
}

// === TAMBAH PRODUK ===
if (isset($_POST['tambah']) && $is_admin_or_penjualan) {
     $nama = htmlspecialchars($_POST['nama']);
     $harga = filter_var($_POST['harga'], FILTER_VALIDATE_FLOAT);
     $stok = filter_var($_POST['stok'], FILTER_VALIDATE_INT);
     $foto_produk = handleFileUpload($_FILES['foto']);

     if ($nama && $harga !== false && $stok !== false) {
          $stmt = $koneksi->prepare("INSERT INTO produk (NamaProduk, Harga, Stok, FotoProduk) VALUES (?, ?, ?, ?)");
          $stmt->bind_param("sdss", $nama, $harga, $stok, $foto_produk);
          $stmt->execute();
          $stmt->close();
     }
     header("Location: produk.php");
     exit;
}

// === EDIT PRODUK ===
if (isset($_POST['edit']) && $is_admin_or_penjualan) {
     $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
     $nama = htmlspecialchars($_POST['nama']);
     $harga = filter_var($_POST['harga'], FILTER_VALIDATE_FLOAT);
     $stok = filter_var($_POST['stok'], FILTER_VALIDATE_INT);
     $foto_lama = $_POST['foto_lama'];

     if ($id && $nama && $harga !== false && $stok !== false) {
          $foto_produk_baru = handleFileUpload($_FILES['foto'], $foto_lama);

          $stmt = $koneksi->prepare("UPDATE produk SET NamaProduk=?, Harga=?, Stok=?, FotoProduk=? WHERE ProdukID=?");
          $stmt->bind_param("sdssi", $nama, $harga, $stok, $foto_produk_baru, $id);
          $stmt->execute();
          $stmt->close();
     }
     header("Location: produk.php");
     exit;
}

// === HAPUS PRODUK ===
if (isset($_GET['hapus']) && $level === "Admin") {
     $id = intval($_GET['hapus']);
     $res = $koneksi->query("SELECT FotoProduk FROM produk WHERE ProdukID = $id");
     $row = $res->fetch_assoc();
     $foto_to_delete = $row['FotoProduk'];

     $stmt = $koneksi->prepare("DELETE FROM produk WHERE ProdukID=?");
     $stmt->bind_param("i", $id);
     $stmt->execute();
     $stmt->close();

     if ($foto_to_delete && $foto_to_delete !== "default.png" && file_exists($upload_dir . $foto_to_delete)) {
          unlink($upload_dir . $foto_to_delete);
     }
     header("Location: produk.php");
     exit;
}

// === AMBIL DATA PRODUK ===
$produk = $koneksi->query("SELECT * FROM produk ORDER BY ProdukID DESC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
     <meta charset="UTF-8">
     <title>Data Produk</title>
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
     <style>
          .produk-foto {
               width: 50px;
               height: 50px;
               object-fit: cover;
               border-radius: 8px;
          }
     </style>
</head>

<body class="container mt-5">
     <h2>Data Produk</h2>
     <a href="dashboard.php" class="btn btn-secondary mb-3">← Kembali ke Dashboard</a>

     <?php if ($is_admin_or_penjualan): ?>
          <form method="POST" enctype="multipart/form-data" class="row g-3 mb-4">
               <div class="col-md-3"><input type="text" name="nama" class="form-control" placeholder="Nama Produk" required></div>
               <div class="col-md-2"><input type="number" name="harga" class="form-control" placeholder="Harga" min="0" required></div>
               <div class="col-md-2"><input type="number" name="stok" class="form-control" placeholder="Stok" min="0" required></div>
               <div class="col-md-3"><input type="file" name="foto" class="form-control" accept="image/*"></div>
               <div class="col-md-2"><button type="submit" name="tambah" class="btn btn-primary w-100">Tambah</button></div>
          </form>
     <?php endif; ?>

     <table class="table table-bordered text-center align-middle">
          <thead class="table-dark">
               <tr>
                    <th>ID</th>
                    <th class="text-start">Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <?php if ($is_admin_or_penjualan): ?><th>Aksi</th><?php endif; ?>
               </tr>
          </thead>
          <tbody>
               <?php while ($row = $produk->fetch_assoc()): ?>
                    <tr>
                         <td><?= $row['ProdukID'] ?></td>
                         <td class="text-start d-flex align-items-center p-2">
                              <?php
                              $foto_path = $upload_dir . $row['FotoProduk'];
                              $image_src = (file_exists($foto_path) && $row['FotoProduk'])
                                   ? $foto_path : $upload_dir . 'default.png';
                              ?>
                              <img src="<?= $image_src ?>" class="produk-foto" alt="">
                              <span class="ms-2"><?= htmlspecialchars($row['NamaProduk']) ?></span>
                         </td>
                         <td>Rp <?= number_format($row['Harga'], 0, ',', '.') ?></td>
                         <td><?= $row['Stok'] ?></td>
                         <?php if ($is_admin_or_penjualan): ?>
                              <td>
                                   <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['ProdukID'] ?>">Edit</button>
                                   <?php if ($level === "Admin"): ?>
                                        <a href="?hapus=<?= $row['ProdukID'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin hapus produk ini?')">Hapus</a>
                                   <?php endif; ?>
                              </td>
                         <?php endif; ?>
                    </tr>
               <?php endwhile; ?>
          </tbody>
     </table>

     <!-- ===== MODAL EDIT DITARUH DI LUAR TABLE ===== -->
     <?php
     $produk->data_seek(0);
     while ($row = $produk->fetch_assoc()):
     ?>
          <div class="modal fade" id="editModal<?= $row['ProdukID'] ?>" tabindex="-1">
               <div class="modal-dialog">
                    <form method="POST" enctype="multipart/form-data" class="modal-content">
                         <div class="modal-header">
                              <h5 class="modal-title">Edit Produk</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                         </div>
                         <div class="modal-body">
                              <input type="hidden" name="id" value="<?= $row['ProdukID'] ?>">
                              <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($row['FotoProduk']) ?>">
                              <div class="mb-3">
                                   <label>Nama Produk</label>
                                   <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['NamaProduk']) ?>" required>
                              </div>
                              <div class="mb-3">
                                   <label>Harga</label>
                                   <input type="number" name="harga" class="form-control" value="<?= htmlspecialchars($row['Harga']) ?>" min="0" required>
                              </div>
                              <div class="mb-3">
                                   <label>Stok</label>
                                   <input type="number" name="stok" class="form-control" value="<?= htmlspecialchars($row['Stok']) ?>" min="0" required>
                              </div>
                              <div class="mb-3">
                                   <label>Foto Produk (Opsional)</label>
                                   <input type="file" name="foto" class="form-control" accept="image/*">
                                   <small class="text-muted">Kosongkan jika tidak ingin mengubah foto.</small>
                              </div>
                         </div>
                         <div class="modal-footer">
                              <button type="submit" name="edit" class="btn btn-success">Simpan Perubahan</button>
                         </div>
                    </form>
               </div>
          </div>
     <?php endwhile; ?>

     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>