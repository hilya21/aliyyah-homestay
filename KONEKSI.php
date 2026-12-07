<?php
// Konfigurasi Koneksi Database Localhost
$host     = "localhost";
$username = "root";       
$password = "";           
$database = "aliyyah_homestay";

// Membuat koneksi
$conn = new mysqli($host, $username, $password, $database);

// Periksa koneksi
if ($conn->connect_error) {
    die("Koneksi ke database localhost gagal: " . $conn->connect_error);
}
?>