<?php
$host     = "localhost";
$user     = "root";
$password = "";
$db       = "db_kasir";

// Mengubah dari procedural ke Object-Oriented (OO) untuk konsistensi.
$koneksi = new mysqli($host, $user, $password, $db);

if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}
?>