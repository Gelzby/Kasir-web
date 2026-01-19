<?php
session_start();

// Koneksi ke database
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "db_kasir";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
     die("Koneksi gagal: " . $conn->connect_error);
}

// Proses login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
     $username = $_POST['username'];
     $password = $_POST['password']; // Menggunakan password input langsung

     // Cek user di DB (mencocokkan username dan password tanpa hashing)
     $stmt = $conn->prepare("SELECT UserID, Username, Level FROM user WHERE username = ? AND Password = ?");
     $stmt->bind_param("ss", $username, $password); 
     $stmt->execute();
     $result = $stmt->get_result();

     if ($result->num_rows === 1) {
          $user = $result->fetch_assoc();
          
          $_SESSION["loggedin"] = true;
          $_SESSION["username"] = $user["Username"];
          $_SESSION["UserID"] = $user["UserID"];
          $_SESSION["Level"] = $user["Level"];
          
          header("Location: dashboard.php");
          exit;
     } else {
          $error = "Username atau password salah!";
     }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
     <meta charset="UTF-8">
     <title>Login - Kasir App</title>
     <link href="asset/css/bootstrap.min.css" rel="stylesheet">
     <style>
          .login-box {
               max-width: 400px;
               margin: 10% auto;
               padding: 2rem;
               background: white;
               border-radius: 8px;
               box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
          }
     </style>
</head>

<body class="bg-light">

     <div class="login-box">
          <h3 class="text-center mb-4">Login Kasir</h3>

          <?php if (!empty($error)): ?>
               <div class="alert alert-danger"><?php echo $error; ?></div>
          <?php endif; ?>

          <form method="POST" action="">
               <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
               </div>

               <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
               </div>

               <button type="submit" class="btn btn-primary w-100">Login</button>
          </form>
     </div>

</body>

</html>