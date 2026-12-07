-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 06 Des 2026 pada 18.29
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
-- Database: `aliyyah_homestay`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `galeri`
--

CREATE TABLE `galeri` (
  `id_galeri` int(11) NOT NULL,
  `id_kamar` int(11) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `judul` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `galeri`
--

INSERT INTO `galeri` (`id_galeri`, `id_kamar`, `foto`, `judul`) VALUES
(6, 2, 'gal_1784205583_6a58d10f24b6a.jpg', 'Foto Tambahan'),
(7, 2, 'gal_1784205583_6a58d10f26b45.jpg', 'Foto Tambahan'),
(8, 2, 'gal_1784205583_6a58d10f293da.jpg', 'Foto Tambahan'),
(9, 3, 'gal_1784205658_6a58d15aacc02.jpg', 'Foto Tambahan'),
(10, 3, 'gal_1784205658_6a58d15aaf4b4.jpg', 'Foto Tambahan'),
(11, 3, 'gal_1784205658_6a58d15ab271a.jpg', 'Foto Tambahan'),
(12, 4, 'gal_1784205813_6a58d1f52832f.jpeg', 'Foto Tambahan'),
(13, 4, 'gal_1784205813_6a58d1f52985c.jpg', 'Foto Tambahan'),
(14, 5, 'gal_1784205913_6a58d2599a83a.jpeg', 'Foto Tambahan'),
(15, 5, 'gal_1784205913_6a58d2599b9c7.jpg', 'Foto Tambahan'),
(16, 1, 'gal_1784221652_6a590fd4daa68.jpeg', 'Foto Tambahan'),
(17, 1, 'gal_1784221652_6a590fd4debc2.jpg', 'Foto Tambahan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kamar`
--

CREATE TABLE `kamar` (
  `id_kamar` int(11) NOT NULL,
  `nama_kamar` varchar(100) DEFAULT NULL,
  `jenis` enum('Standard','Double','Keluarga') DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `kapasitas` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('Tersedia','Penuh') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kamar`
--

INSERT INTO `kamar` (`id_kamar`, `nama_kamar`, `jenis`, `harga`, `kapasitas`, `stok`, `deskripsi`, `foto`, `status`) VALUES
(1, 'Kamar Standard', 'Standard', 300000, 1, 5, 'Kamar nyaman berkapasitas 1 orang, cocok untuk solo traveler atau tamu bisnis yang butuh tempat istirahat praktis. Dilengkapi balkon pribadi, AC, TV, dan akses Wi-Fi gratis untuk kenyamanan menginap tanpa khawatir soal koneksi internet.', 'km1.jpg', 'Tersedia'),
(2, 'Kamar Keluarga', 'Keluarga', 690000, 5, 3, 'Kamar luas yang dirancang khusus untuk keluarga kecil, memberi ruang gerak lebih leluasa tanpa mengorbankan kenyamanan. Fasilitas lengkap — balkon, AC, TV, dan Wi-Fi gratis — memastikan waktu berkualitas bersama keluarga tetap nyaman dan menyenangkan.', 'km3.jpg', 'Tersedia'),
(3, 'Kamar Keluarga', 'Keluarga', 880000, 6, 2, 'Pilihan kamar keluarga dengan kapasitas lebih besar, ideal untuk rombongan keluarga yang menginginkan ruang lebih lapang. Dilengkapi balkon dengan pemandangan asri, AC, TV, dan Wi-Fi gratis, menjadikan momen liburan keluarga semakin berkesan.', 'km2.jpg', 'Tersedia'),
(4, 'Kamar Standard', 'Standard', 450000, 2, 3, 'Kamar dengan interior modern dan tata ruang yang luas, menawarkan suasana menginap yang segar dan estetik. Fasilitas balkon, AC, TV, serta Wi-Fi gratis siap menemani aktivitas kerja maupun waktu santai Anda.', 'km4.jpg', 'Tersedia'),
(5, 'Kamar Double', 'Double', 550000, 3, 4, 'Kamar dengan dua tempat tidur yang pas untuk keluarga kecil atau pasangan yang bepergian bersama. Dilengkapi balkon, AC, TV, dan Wi-Fi gratis untuk pengalaman menginap yang santai dan berkesan.', 'km5.jpg', 'Penuh');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_bayar` int(11) NOT NULL,
  `id_reservasi` int(11) DEFAULT NULL,
  `metode` varchar(50) DEFAULT NULL,
  `bukti` varchar(255) DEFAULT NULL,
  `tanggal` datetime DEFAULT NULL,
  `status` enum('Belum Bayar','Menunggu','Lunas') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `reservasi`
--

CREATE TABLE `reservasi` (
  `id_reservasi` int(11) NOT NULL,
  `kode_reservasi` varchar(20) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_kamar` int(11) DEFAULT NULL,
  `checkin` date DEFAULT NULL,
  `checkout` date DEFAULT NULL,
  `jumlah_tamu` int(11) DEFAULT NULL,
  `lama_menginap` int(11) DEFAULT NULL,
  `total_harga` int(11) DEFAULT NULL,
  `tanggal_pesan` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Menunggu','Dikonfirmasi','Selesai','Dibatalkan') DEFAULT NULL,
  `metode` enum('QRIS','Transfer Bank') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `review`
--

CREATE TABLE `review` (
  `id_review` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_kamar` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL,
  `ulasan` text DEFAULT NULL,
  `tanggal` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `no_hp` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT 'default.png',
  `dibuat` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`);

--
-- Indeks untuk tabel `galeri`
--
ALTER TABLE `galeri`
  ADD PRIMARY KEY (`id_galeri`),
  ADD KEY `id_kamar` (`id_kamar`);

--
-- Indeks untuk tabel `kamar`
--
ALTER TABLE `kamar`
  ADD PRIMARY KEY (`id_kamar`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_bayar`),
  ADD KEY `id_reservasi` (`id_reservasi`);

--
-- Indeks untuk tabel `reservasi`
--
ALTER TABLE `reservasi`
  ADD PRIMARY KEY (`id_reservasi`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_kamar` (`id_kamar`);

--
-- Indeks untuk tabel `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`id_review`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `galeri`
--
ALTER TABLE `galeri`
  MODIFY `id_galeri` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `kamar`
--
ALTER TABLE `kamar`
  MODIFY `id_kamar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_bayar` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `reservasi`
--
ALTER TABLE `reservasi`
  MODIFY `id_reservasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `review`
--
ALTER TABLE `review`
  MODIFY `id_review` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `galeri`
--
ALTER TABLE `galeri`
  ADD CONSTRAINT `galeri_ibfk_1` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`);

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_reservasi`) REFERENCES `reservasi` (`id_reservasi`);

--
-- Ketidakleluasaan untuk tabel `reservasi`
--
ALTER TABLE `reservasi`
  ADD CONSTRAINT `reservasi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`),
  ADD CONSTRAINT `reservasi_ibfk_2` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
