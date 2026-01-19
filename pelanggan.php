<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
     header("Location: index.php");
     exit;
}

$level = $_SESSION['Level'];
$is_admin = ($level === "Admin");

//untuk menyimpan foto
$upload_dir = 'uploads/pelanggan/';

// Koneksi ke database
$koneksi = new mysqli("localhost", "root", "", "db_kasir");
if ($koneksi->connect_error) {
     die("Koneksi gagal: " . $koneksi->connect_error);
}

// validasi No Handphone
function validateNomorTelepon($nohp)
{
     return preg_match('/^[0-9]+$/', $nohp);
}

//upload foto
function handleFileUpload($file_array, $old_photo_name = null)
{
     global $upload_dir;


     if (isset($file_array) && $file_array['error'] == UPLOAD_ERR_OK) {
          $file_name = basename($file_array['name']);
          $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
          $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');

          if (in_array($file_ext, $allowed_ext)) {

               $new_file_name = uniqid('pelanggan_', true) . '.' . $file_ext;
               $target_file = $upload_dir . $new_file_name;

               if (move_uploaded_file($file_array['tmp_name'], $target_file)) {
                    // Hapus foto lama
                    if ($old_photo_name && file_exists($upload_dir . $old_photo_name)) {
                         unlink($upload_dir . $old_photo_name);
                    }
                    return $new_file_name;
               } else {
                    $_SESSION['error_message'] = "Gagal memindahkan file foto.";
                    return null;
               }
          } else {
               $_SESSION['error_message'] = "Format file foto tidak diizinkan (hanya JPG, PNG, GIF).";
               return null;
          }
     }
     return $old_photo_name;
}

// Tambah data pelanggan
if (isset($_POST['tambah']) && $is_admin) {
     $nama = $_POST['nama'];
     $alamat = $_POST['alamat'];
     $nohp = $_POST['nohp'];

     if (!validateNomorTelepon($nohp)) {
          $_SESSION['error_message'] = "Gagal menambah data: Nomor Telepon harus angka.";
          header("Location: pelanggan.php");
          exit;
     }

     // upload foto
     $foto_pelanggan = handleFileUpload($_FILES['foto']);

     $stmt = $koneksi->prepare("INSERT INTO pelanggan (NamaPelanggan, Alamat, NomorTelepon, FotoPelanggan) VALUES (?, ?, ?, ?)");
     $stmt->bind_param("ssss", $nama, $alamat, $nohp, $foto_pelanggan);
     $stmt->execute();
     header("Location: pelanggan.php");
     exit;
}

// Edit data pelanggan
if (isset($_POST['edit']) && $is_admin) {
     $id = $_POST['id'];
     $nama = $_POST['nama'];
     $alamat = $_POST['alamat'];
     $nohp = $_POST['nohp'];
     $foto_lama = $_POST['foto_lama']; // Ambil nama foto lama 

     if (!validateNomorTelepon($nohp)) {
          $_SESSION['error_message'] = "Gagal mengedit data: Nomor Telepon harus angka.";
          header("Location: pelanggan.php");
          exit;
     }

     //  upload foto
     $foto_pelanggan = handleFileUpload($_FILES['foto'], $foto_lama);

     $stmt = $koneksi->prepare("UPDATE pelanggan SET NamaPelanggan=?, Alamat=?, NomorTelepon=?, FotoPelanggan=? WHERE PelangganID=?");
     $stmt->bind_param("ssssi", $nama, $alamat, $nohp, $foto_pelanggan, $id);
     $stmt->execute();
     header("Location: pelanggan.php");
     exit;
}

// Hapus data pelanggan
if (isset($_GET['hapus']) && $is_admin) {
     $id = intval($_GET['hapus']);

     // Ambil nama file foto sebelum dihapus
     $res = $koneksi->query("SELECT FotoPelanggan FROM pelanggan WHERE PelangganID = $id");
     $row = $res->fetch_assoc();
     $foto_to_delete = $row['FotoPelanggan'];

     $stmt = $koneksi->prepare("DELETE FROM pelanggan WHERE PelangganID=?");
     $stmt->bind_param("i", $id);
     $stmt->execute();

     // Hapus file fisik jika ada
     if ($foto_to_delete && file_exists($upload_dir . $foto_to_delete)) {
          unlink($upload_dir . $foto_to_delete);
     }

     header("Location: pelanggan.php");
     exit;
}

// Ambil semua pelanggan dan urutkan
$pelanggan = $koneksi->query("SELECT * FROM pelanggan ORDER BY PelangganID ASC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
     <meta charset="UTF-8">
     <title>Data Pelanggan</title>
     <link href="asset/css/bootstrap.min.css" rel="stylesheet">
     <style>
          .pelanggan-foto {
               width: 40px;
               height: 40px;
               object-fit: cover;
               border-radius: 50%;
               margin-right: 10px;
               vertical-align: middle;
          }
     </style>
</head>

<body class="container mt-5">
     <h2>Data Pelanggan</h2>
     <a href="dashboard.php" class="btn btn-secondary mb-3">← Kembali ke Dashboard</a>

     <?php
     if (isset($_SESSION['error_message'])) : ?>
          <div class="alert alert-danger" role="alert">
               <?= htmlspecialchars($_SESSION['error_message']) ?>
          </div>
     <?php unset($_SESSION['error_message']);
     endif; ?>

     <?php if ($is_admin) : ?>
          <form method="POST" class="row g-3 mb-4" onsubmit="return validateNomorTeleponForm(this);" enctype="multipart/form-data">
               <div class="col-md-3">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Pelanggan" required>
               </div>
               <div class="col-md-3">
                    <input type="text" name="alamat" class="form-control" placeholder="Alamat" required>
               </div>
               <div class="col-md-2">
                    <input type="text" name="nohp" id="nohp_tambah" class="form-control"
                         placeholder="No. HP (Angka)" required
                         pattern="[0-9]*" inputmode="numeric"
                         oninput="validateRealTime('nohp_tambah', 'error_nohp_tambah')">
                    <span id="error_nohp_tambah" class="text-danger small" style="display: none;">Nomor Telepon harus angka!</span>
               </div>
               <div class="col-md-3">
                    <label class="form-label visually-hidden">Foto</label>
                    <input type="file" name="foto" class="form-control" accept="image/*">
               </div>
               <div class="col-md-1">
                    <button type="submit" name="tambah" class="btn btn-primary">Tambah</button>
               </div>
          </form>
     <?php endif; ?>

     <table class="table table-bordered">
          <thead>
               <tr>
                    <th>ID</th>
                    <th>Nama Pelanggan</th>
                    <th>Alamat</th>
                    <th>No. HP</th>
                    <?php if ($is_admin) : ?>
                         <th>Aksi</th>
                    <?php endif; ?>
               </tr>
          </thead>
          <tbody>
               <?php while ($row = $pelanggan->fetch_assoc()) : ?>
                    <tr>
                         <td><?= htmlspecialchars($row['PelangganID']) ?></td>
                         <td>
                              <?php
                              // Tampilkan foto jika ada
                              if ($row['FotoPelanggan'] && file_exists($upload_dir . $row['FotoPelanggan'])) : ?>
                                   <img src="<?= htmlspecialchars($upload_dir . $row['FotoPelanggan']) ?>" alt="Foto <?= htmlspecialchars($row['NamaPelanggan']) ?>" class="pelanggan-foto">
                              <?php else : ?>
                                   <span class="pelanggan-foto d-inline-block bg-secondary text-white text-center pt-2">👤</span>
                              <?php endif; ?>
                              <?= htmlspecialchars($row['NamaPelanggan']) ?>
                         </td>
                         <td><?= htmlspecialchars($row['Alamat']) ?></td>
                         <td><?= htmlspecialchars($row['NomorTelepon']) ?></td>
                         <?php if ($is_admin) : ?>
                              <td>
                                   <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['PelangganID'] ?>">Edit</button>
                                   <a href="?hapus=<?= htmlspecialchars($row['PelangganID']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus pelanggan dan fotonya?')">Hapus</a>
                              </td>
                         <?php endif; ?>
                    </tr>
               <?php endwhile; ?>
          </tbody>
     </table>

     <?php
     $pelanggan->data_seek(0);
     while ($row = $pelanggan->fetch_assoc()) :
          if ($is_admin) :
     ?>
               <div class="modal fade" id="editModal<?= $row['PelangganID'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                         <form method="POST" class="modal-content" onsubmit="return validateNomorTeleponForm(this);" enctype="multipart/form-data">
                              <div class="modal-header">
                                   <h5 class="modal-title">Edit Pelanggan</h5>
                                   <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                              </div>
                              <div class="modal-body">
                                   <input type="hidden" name="id" value="<?= htmlspecialchars($row['PelangganID']) ?>">
                                   <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($row['FotoPelanggan']) ?>">

                                   <div class="mb-3">
                                        <label>Nama</label>
                                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['NamaPelanggan']) ?>" required>
                                   </div>
                                   <div class="mb-3">
                                        <label>Alamat</label>
                                        <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($row['Alamat']) ?>" required>
                                   </div>
                                   <div class="mb-3">
                                        <label>No. HP</label>
                                        <input type="text" name="nohp" id="nohp_edit_<?= $row['PelangganID'] ?>"
                                             class="form-control" value="<?= htmlspecialchars($row['NomorTelepon']) ?>" required
                                             pattern="[0-9]*" inputmode="numeric"
                                             oninput="validateRealTime('nohp_edit_<?= $row['PelangganID'] ?>', 'error_nohp_edit_<?= $row['PelangganID'] ?>')">
                                        <span id="error_nohp_edit_<?= $row['PelangganID'] ?>" class="text-danger small" style="display: none;">Nomor Telepon harus angka!</span>
                                   </div>

                                   <div class="mb-3">
                                        <label>Ganti Foto (Kosongkan jika tidak ingin ganti)</label>
                                        <?php if ($row['FotoPelanggan']) : ?>
                                             <div class="mb-2">
                                                  <a href="<?= htmlspecialchars($upload_dir . $row['FotoPelanggan']) ?>" type="_blank">
                                                       <img src="<?= htmlspecialchars($upload_dir . $row['FotoPelanggan']) ?>" alt="Foto Saat Ini" style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%;">
                                                  </a>
                                             </div>
                                        <?php endif; ?>
                                        <input type="file" name="foto" class="form-control" accept="image/*">
                                   </div>
                              </div>
                              <div class="modal-footer">
                                   <button type="submit" name="edit" class="btn btn-success">Simpan</button>
                              </div>
                         </form>
                    </div>
               </div>
     <?php endif;
     endwhile; ?>

     <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
     <script src="asset/js/bootstrap.min.js"></script>

     <script>
          /**
           * Menampilkan pesan error di bawah input jika terdapat karakter non-angka.
           */
          function validateRealTime(inputId, errorId) {
               const inputElement = document.getElementById(inputId);
               const errorElement = document.getElementById(errorId);

               // untuk mendeteksi karakter non-digit (bukan angka 0-9)
               const nonNumericRegex = /[^0-9]/;

               if (nonNumericRegex.test(inputElement.value)) {
                    // Tampilkan pesan error p
                    errorElement.style.display = 'block';
                    inputElement.classList.add('is-invalid');
               } else {
                    // Sembunyikan pesan error 
                    errorElement.style.display = 'none';
                    inputElement.classList.remove('is-invalid');
               }
          }

          /**
           * Menggunakan validasi real-time dan mencegah submit jika ada error.
           */
          function validateNomorTeleponForm(form) {
               const nohpInput = form.querySelector('input[name="nohp"]');

               // Ambil ID dari input nohp di form ini (bisa tambah atau edit)
               const inputId = nohpInput.id;
               const errorId = 'error_' + inputId.replace('nohp_', 'nohp_');

               // Jalankan validasi real-time sekali lagi
               validateRealTime(inputId, errorId);


               if (nohpInput.classList.contains('is-invalid')) {
                    nohpInput.focus();
                    return false;
               }

               // Validasi final (seperti validasi server)
               const finalNumericRegex = /^\d+$/;
               if (!finalNumericRegex.test(nohpInput.value.trim())) {
                    alert('Nomor Telepon harus berupa angka! (Validasi Akhir)');
                    nohpInput.focus();
                    return false;
               }

               return true;
          }

          document.addEventListener('DOMContentLoaded', function() {
               var modalElList = [].slice.call(document.querySelectorAll('.modal'))
               modalElList.map(function(modalEl) {
                    return new bootstrap.Modal(modalEl)
               })
          });
     </script>
</body>

</html>