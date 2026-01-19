<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["Level"] !== "Admin") {
     header("Location: index.php");
     exit;
}
include 'koneksi.php';

// Tambah user baru
if (isset($_POST['tambah'])) {
     $username = $_POST['username'];
     $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
     $level = $_POST['level'];

     $stmt = $koneksi->prepare("INSERT INTO user (username, Password, Level) VALUES (?, ?, ?)");
     $stmt->bind_param("sss", $username, $password, $level);
     $stmt->execute();
     $stmt->close();
     header("Location: kelola_user.php");
     exit;
}

// Edit user
if (isset($_POST['edit'])) {
     $id = $_POST['id'];
     $username = $_POST['username'];
     $level = $_POST['level'];

     if (!empty($_POST['password'])) {
          $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
          $stmt = $koneksi->prepare("UPDATE user SET username=?, Password=?, Level=? WHERE UserID=?");
          $stmt->bind_param("sssi", $username, $password, $level, $id);
     } else {
          $stmt = $koneksi->prepare("UPDATE user SET username=?, Level=? WHERE UserID=?");
          $stmt->bind_param("ssi", $username, $level, $id);
     }
     $stmt->execute();
     $stmt->close();
     header("Location: kelola_user.php");
     exit;
}

// Hapus user
if (isset($_GET['hapus'])) {
     $id = intval($_GET['hapus']);
     $stmt = $koneksi->prepare("DELETE FROM user WHERE UserID=?");
     $stmt->bind_param("i", $id);
     $stmt->execute();
     $stmt->close();
     header("Location: kelola_user.php");
     exit;
}

// Ambil semua data user
$users = $koneksi->query("SELECT * FROM user ORDER BY UserID ASC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
     <meta charset="UTF-8">
     <title>Kelola User</title>
     <link href="asset/css/bootstrap.min.css" rel="stylesheet">
     </head>

<body class="container mt-5">

     <h2>Kelola User</h2>
     <a href="dashboard.php" class="btn btn-secondary mb-3">← Kembali ke Dashboard</a>

     <p>Halaman ini hanya bisa diakses oleh Admin.</p>

     <form method="POST" class="row g-3 mb-4">
          <div class="col-md-3">
               <input type="text" name="username" class="form-control" placeholder="Username" required>
          </div>
          <div class="col-md-3">
               <input type="password" name="password" class="form-control" placeholder="Password" required>
          </div>
          <div class="col-md-3">
               <select name="level" class="form-select" required>
                    <option value="Admin">Admin</option>
                    <option value="Penjualan">Penjualan</option>
                    <option value="Kasir">Kasir</option>
               </select>
          </div>
          <div class="col-md-3">
               <button type="submit" name="tambah" class="btn btn-primary">Tambah User</button>
          </div>
     </form>

     <table class="table table-bordered">
          <thead>
               <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Level</th>
                    <th>Aksi</th>
               </tr>
          </thead>
          <tbody>
               <?php while ($row = $users->fetch_assoc()) : ?>
                    <tr>
                         <td><?= htmlspecialchars($row['UserID']) ?></td>
                         <td><?= htmlspecialchars($row['username']) ?></td>
                         <td><?= htmlspecialchars($row['Level']) ?></td>
                         <td>
                              <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['UserID'] ?>">Edit</button>
                              <a href="?hapus=<?= htmlspecialchars($row['UserID']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus user ini?')">Hapus</a>
                         </td>
                    </tr>
               <?php endwhile; ?>
          </tbody>
     </table>

     <?php
     $users->data_seek(0);
     while ($row = $users->fetch_assoc()) : ?>
          <div class="modal fade" id="editModal<?= $row['UserID'] ?>" tabindex="-1">
               <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                         <div class="modal-header">
                              <h5 class="modal-title">Edit User</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                         </div>
                         <div class="modal-body">
                              <input type="hidden" name="id" value="<?= htmlspecialchars($row['UserID']) ?>">
                              <div class="mb-3">
                                   <label>Username</label>
                                   <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($row['username']) ?>" required>
                              </div>
                              <div class="mb-3">
                                   <label>Password (kosongkan jika tidak ingin diubah)</label>
                                   <input type="password" name="password" class="form-control">
                              </div>
                              <div class="mb-3">
                                   <label>Level</label>
                                   <select name="level" class="form-select" required>
                                        <option value="Admin" <?= $row['Level'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="Penjualan" <?= $row['Level'] === 'Penjualan' ? 'selected' : '' ?>>Penjualan</option>
                                        <option value="Kasir" <?= $row['Level'] === 'Kasir' ? 'selected' : '' ?>>Kasir</option>
                                   </select>
                              </div>
                         </div>
                         <div class="modal-footer">
                              <button type="submit" name="edit" class="btn btn-success">Simpan Perubahan</button>
                         </div>
                    </form>
               </div>
          </div>
     <?php endwhile; ?>

     <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
     <script src="asset/js/bootstrap.min.js"></script>
</body>

</html>