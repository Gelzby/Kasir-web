-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 13 Okt 2025 pada 09.29
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_kasir`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `detailpenjualan`
--

CREATE TABLE `detailpenjualan` (
  `DetailID` int(11) NOT NULL,
  `PenjualanID` int(11) NOT NULL,
  `ProdukID` int(11) NOT NULL,
  `JumlahProduk` int(11) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detailpenjualan`
--

INSERT INTO `detailpenjualan` (`DetailID`, `PenjualanID`, `ProdukID`, `JumlahProduk`, `Subtotal`) VALUES
(1, 22, 1, 1, 100000.00),
(2, 24, 8, 1, 200000.00),
(3, 25, 7, 1, 200000.00),
(4, 26, 9, 1, 10000000.00),
(5, 26, 7, 1, 200000.00),
(6, 26, 1, 1, 100000.00),
(7, 27, 9, 1, 10000000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

CREATE TABLE `pelanggan` (
  `PelangganID` int(11) NOT NULL,
  `NamaPelanggan` varchar(100) NOT NULL,
  `Alamat` varchar(255) NOT NULL,
  `NomorTelepon` int(15) NOT NULL,
  `FotoPelanggan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`PelangganID`, `NamaPelanggan`, `Alamat`, `NomorTelepon`, `FotoPelanggan`) VALUES
(8, 'gelz', 'Bumi', 43355455, 'pelanggan_68eca968603487.78027741.jpeg'),
(9, 'rizz', 'sukamaju', 43355, 'pelanggan_68ec8bb4c99315.57565129.jpeg'),
(10, 'pandu', 'sukamaju', 4337238, 'pelanggan_68ec8bd04fd417.79042824.jpg'),
(11, 'pandu', 'sukamaju', 4337238, 'pelanggan_68ec74b371dba8.53043285.jpeg'),
(12, 'gelby', 'dunia', 87235, 'pelanggan_68ec7bffd79133.80612629.jpeg'),
(13, 'Nadis', 'Bumi', 872334, 'pelanggan_68ec8ba43b0cd2.41920294.jpeg'),
(14, 'pandh', 'sukamaju', 66, 'pelanggan_68eca9d20d82d4.30554501.jpeg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `penjualan`
--

CREATE TABLE `penjualan` (
  `PenjualanID` int(11) NOT NULL,
  `TanggalPenjualan` date NOT NULL,
  `TotalHarga` decimal(10,2) NOT NULL,
  `NamaPelanggan` varchar(50) NOT NULL,
  `PelangganID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `penjualan`
--

INSERT INTO `penjualan` (`PenjualanID`, `TanggalPenjualan`, `TotalHarga`, `NamaPelanggan`, `PelangganID`, `UserID`) VALUES
(20, '2025-10-04', 200000.00, 'pandu', 0, 123),
(22, '2025-10-04', 100000.00, 'gelz', 1, 123),
(24, '2025-10-04', 200000.00, 'pandu', 0, 123),
(25, '2025-10-04', 200000.00, 'pandu', 0, 123),
(26, '2025-10-11', 10300000.00, 'gel', 2, 123),
(27, '2025-10-11', 10000000.00, 'nadis', 3, 123);

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `ProdukID` int(11) NOT NULL,
  `NamaProduk` varchar(100) NOT NULL,
  `Harga` decimal(10,2) NOT NULL,
  `Stok` int(11) NOT NULL,
  `FotoProduk` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`ProdukID`, `NamaProduk`, `Harga`, `Stok`, `FotoProduk`) VALUES
(1, 'mouse', 100000.00, 8, '0'),
(7, 'keyboard', 200000.00, 7, ''),
(8, 'monitor', 200000.00, 8, ''),
(9, 'Laptop', 10000000.00, 8, 'Produk_68eca956d04e74.73615927.jpeg'),
(10, 'mouse', 100000.00, 8, 'Produk_68eca951373310.39015778.jpeg'),
(11, 'mouse', 100000.00, 8, 'Produk_68eca94c55c996.79148639.jpeg'),
(12, 'mouse', 100000.00, 8, 'Produk_68eca95d2809a2.67879588.jpeg'),
(13, 'mouse', 100000.00, 8, 'Produk_68eca9e2b4a883.35789794.jpeg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `UserID` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `Level` enum('Admin','Penjualan','','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`UserID`, `username`, `password`, `Level`) VALUES
(123, 'Nadis', '123', 'Admin'),
(1234, 'Gelby', '1234', 'Penjualan'),
(1236, 'Gelby1', '$2y$10$zRwd9GZIqLQu9qa6eT3SkeovwEbEPSvqVi999eq7tA5r/FOtKFGGK', 'Penjualan'),
(1237, 'Miftah', '$2y$10$lzT783iE1LO6Ah04CFjYs.B0dCnvVJEeVD3SwGrNva4VVdsaFCgXC', 'Penjualan'),
(1238, 'peby', '$2y$10$Ol40LZJsSEgor1oN/vz.Y.QhhGDckPy/pQAIlu2fPcyDvaPmGo5Je', 'Penjualan');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `detailpenjualan`
--
ALTER TABLE `detailpenjualan`
  ADD PRIMARY KEY (`DetailID`),
  ADD KEY `PenjualanID` (`PenjualanID`),
  ADD KEY `ProdukID` (`ProdukID`);

--
-- Indeks untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`PelangganID`);

--
-- Indeks untuk tabel `penjualan`
--
ALTER TABLE `penjualan`
  ADD PRIMARY KEY (`PenjualanID`),
  ADD KEY `pelangganID` (`PelangganID`),
  ADD KEY `UserID` (`UserID`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`ProdukID`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`UserID`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detailpenjualan`
--
ALTER TABLE `detailpenjualan`
  MODIFY `DetailID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `PelangganID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `penjualan`
--
ALTER TABLE `penjualan`
  MODIFY `PenjualanID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `ProdukID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `user`
--
ALTER TABLE `user`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1239;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detailpenjualan`
--
ALTER TABLE `detailpenjualan`
  ADD CONSTRAINT `detailpenjualan_ibfk_2` FOREIGN KEY (`ProdukID`) REFERENCES `produk` (`ProdukID`),
  ADD CONSTRAINT `detailpenjualan_ibfk_3` FOREIGN KEY (`PenjualanID`) REFERENCES `penjualan` (`PenjualanID`);

--
-- Ketidakleluasaan untuk tabel `penjualan`
--
ALTER TABLE `penjualan`
  ADD CONSTRAINT `penjualan_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `user` (`UserID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
