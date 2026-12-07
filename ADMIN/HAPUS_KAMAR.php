<?php
session_start();
include '../KONEKSI.php';

$folder_upload = 'uploads/';

$id_kamar = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_kamar <= 0) {
    header("Location: DAFTAR_KAMAR.php?error=id_tidak_valid");
    exit;
}


$stmt = $conn->prepare("SELECT foto FROM kamar WHERE id_kamar = ?");
$stmt->bind_param("i", $id_kamar);
$stmt->execute();
$hasil = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hasil) {
    header("Location: DAFTAR_KAMAR.php?error=kamar_tidak_ditemukan");
    exit;
}

$foto_utama = $hasil['foto'];


$stmt_galeri = $conn->prepare("SELECT foto FROM galeri WHERE id_kamar = ?");
$stmt_galeri->bind_param("i", $id_kamar);
$stmt_galeri->execute();
$daftar_galeri = $stmt_galeri->get_result();
$file_galeri = [];
while ($row = $daftar_galeri->fetch_assoc()) {
    $file_galeri[] = $row['foto'];
}
$stmt_galeri->close();


$stmt_hapus_galeri = $conn->prepare("DELETE FROM galeri WHERE id_kamar = ?");
$stmt_hapus_galeri->bind_param("i", $id_kamar);
$stmt_hapus_galeri->execute();
$stmt_hapus_galeri->close();


$stmt_hapus_kamar = $conn->prepare("DELETE FROM kamar WHERE id_kamar = ?");
$stmt_hapus_kamar->bind_param("i", $id_kamar);

if ($stmt_hapus_kamar->execute()) {
    $stmt_hapus_kamar->close();

    
    if (!empty($foto_utama) && file_exists($folder_upload . $foto_utama)) {
        @unlink($folder_upload . $foto_utama);
    }

    
    foreach ($file_galeri as $file) {
        if (!empty($file) && file_exists($folder_upload . $file)) {
            @unlink($folder_upload . $file);
        }
    }

    header("Location: DAFTAR_KAMAR.php?sukses=hapus");
    exit;
} else {
    $error_msg = $stmt_hapus_kamar->error;
    $stmt_hapus_kamar->close();

    
    if (strpos($error_msg, 'foreign key') !== false || strpos($error_msg, 'a foreign key constraint') !== false) {
        header("Location: DAFTAR_KAMAR.php?error=masih_ada_reservasi");
    } else {
        header("Location: DAFTAR_KAMAR.php?error=gagal_hapus");
    }
    exit;
}
?>