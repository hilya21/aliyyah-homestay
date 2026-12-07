<?php
session_start();
include '../KONEKSI.php';


if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location.href='../LOGIN.php';</script>";
    exit;
}

$id_reservasi = isset($_GET['id']) ? intval($_GET['id']) : 0;
$aksi         = isset($_GET['aksi']) ? $_GET['aksi'] : '';

if ($id_reservasi > 0 && $aksi === 'hapus') {
    
    
    $cek_bukti = $conn->query("SELECT bukti FROM pembayaran WHERE id_reservasi = $id_reservasi");
    if ($cek_bukti && $cek_bukti->num_rows > 0) {
        $data_bukti = $cek_bukti->fetch_assoc();
        $file_bukti = '../uploads/' . $data_bukti['bukti'];
       
        if (!empty($data_bukti['bukti']) && file_exists($file_bukti)) {
            unlink($file_bukti);
        }
    }

    
    $conn->query("DELETE FROM pembayaran WHERE id_reservasi = $id_reservasi");

    
    $hapus = $conn->query("DELETE FROM reservasi WHERE id_reservasi = $id_reservasi");

    if ($hapus) {
        echo "<script>alert('Data reservasi berhasil dihapus!'); window.location.href='DATA_RESERVASI.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data reservasi: " . $conn->error . "'); window.location.href='DATA_RESERVASI.php';</script>";
    }

} else {
    
    echo "<script>window.location.href='DATA_RESERVASI.php';</script>";
}
?>