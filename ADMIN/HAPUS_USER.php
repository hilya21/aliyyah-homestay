<?php
session_start();
include '../KONEKSI.php';

$folder_upload = '../';

$id_user = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_user <= 0) {
    header("Location: DATA_USER.php?error=id_tidak_valid");
    exit;
}


$stmt = $conn->prepare("SELECT foto FROM user WHERE id_user = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$hasil = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hasil) {
    header("Location: DATA_USER.php?error=user_tidak_ditemukan");
    exit;
}

$foto_lama = $hasil['foto'];


$stmt_hapus = $conn->prepare("DELETE FROM user WHERE id_user = ?");
$stmt_hapus->bind_param("i", $id_user);

if ($stmt_hapus->execute()) {
    $stmt_hapus->close();

    if (!empty($foto_lama) && file_exists($folder_upload . $foto_lama)) {
        @unlink($folder_upload . $foto_lama);
    }

    header("Location: DATA_USER.php?sukses=hapus");
    exit;
} else {
    $error_msg = $stmt_hapus->error;
    $stmt_hapus->close();

    
    if (strpos($error_msg, 'foreign key') !== false || strpos($error_msg, 'a foreign key constraint') !== false) {
        header("Location: DATA_USER.php?error=masih_ada_reservasi");
    } else {
        header("Location: DATA_USER.php?error=gagal_hapus");
    }
    exit;
}
?>