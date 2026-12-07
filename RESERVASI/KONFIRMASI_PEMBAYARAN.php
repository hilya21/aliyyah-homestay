<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
include '../KONEKSI.php';

// 1. Cek Autentikasi
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location.href='LOGIN.php';</script>";
    exit;
}

$id_user = (int) $_SESSION['user_id'];
// 2. Keamanan: Casting ID langsung ke integer untuk mencegah SQL Injection
$id_reservasi = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// 3. Ambil data reservasi (Digabung menjadi 1 query saja)
$query_reservasi = $conn->query("
    SELECT r.*, k.nama_kamar, k.harga, k.kapasitas, k.foto 
    FROM reservasi r 
    JOIN kamar k ON r.id_kamar = k.id_kamar 
    WHERE r.id_reservasi = $id_reservasi AND r.id_user = $id_user 
    LIMIT 1
");

if ($query_reservasi && $query_reservasi->num_rows > 0) {
    $reservasi = $query_reservasi->fetch_assoc();
    
    $reservasi['deskripsi_kamar'] = $reservasi['kapasitas'] . ' Tamu, 2 Kasur, Free Wifi, AC';
    $reservasi['foto_kamar']      = '../' . $reservasi['foto'];
    $reservasi['harga_kamar']     = $reservasi['harga'];
    $reservasi['check_in']        = $reservasi['checkin'];
    $reservasi['check_out']       = $reservasi['checkout'];
    $reservasi['jumlah_kamar']    = 1;
    $reservasi['jumlah_malam']    = (int) $reservasi['lama_menginap'];
    
    $harga_kamar_total = $reservasi['harga'] * $reservasi['jumlah_malam'];
    
    $persen_diskon = 0;
    if ($reservasi['jumlah_malam'] >= 7) {
        $persen_diskon = 0.10;
    } elseif ($reservasi['jumlah_malam'] > 2) {
        $persen_diskon = 0.05;
    }
    
    $reservasi['diskon']            = $harga_kamar_total * $persen_diskon;
    $harga_setelah_diskon           = $harga_kamar_total - $reservasi['diskon'];
    $reservasi['biaya_layanan']     = $harga_setelah_diskon * 0.03;
    $reservasi['pajak']             = $harga_setelah_diskon * 0.10;
    $reservasi['metode_pembayaran'] = $reservasi['metode'];
    
} else {
    // Fallback data jika reservasi tidak ditemukan / mode testing
    $reservasi = [
        'id_reservasi'      => $id_reservasi,
        'kode_reservasi'    => 'RSV0123B',
        'tanggal_pesan'     => date('Y-m-d H:i:s'),
        'nama_kamar'        => 'Kamar Double',
        'deskripsi_kamar'   => '3 Tamu, 2 Kasur, Free Wifi, AC',
        'foto_kamar'        => '../uploads/kamar_double.jpg',
        'harga_kamar'       => 550000,
        'jumlah_kamar'      => 1,
        'jumlah_malam'      => 1,
        'check_in'          => date('Y-m-d', strtotime('+1 day')),
        'check_out'         => date('Y-m-d', strtotime('+2 day')),
        'diskon'            => 0,
        'biaya_layanan'     => 25000,
        'pajak'             => 46500,
        'total_harga'       => 621500,
        'metode_pembayaran' => 'Transfer Bank',
        'status'            => 'Menunggu'
    ];
}

function val($arr, $key, $default = '') {
    return isset($arr[$key]) && $arr[$key] !== '' ? $arr[$key] : $default;
}

$status_saat_ini = trim(strtolower(val($reservasi, 'status', 'menunggu')));
$is_menunggu     = ($status_saat_ini === 'menunggu' || $status_saat_ini === 'booking' || strpos($status_saat_ini, 'menunggu') !== false);

// 4. Hitung Waktu Mundur & Auto-Cancel
try {
    $waktu_pesan_dt = new DateTime(val($reservasi, 'tanggal_pesan', 'now'), new DateTimeZone('Asia/Jakarta'));
} catch (Exception $e) {
    $waktu_pesan_dt = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
}

$sekarang_dt      = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$selisih_detik    = $sekarang_dt->getTimestamp() - $waktu_pesan_dt->getTimestamp();
$sisa_waktu_detik = max(0, 1800 - $selisih_detik);

if ($selisih_detik > 1800 && $is_menunggu) {
    $conn->query("UPDATE reservasi SET status = 'Dibatalkan' WHERE id_reservasi = $id_reservasi");
    $status_saat_ini  = 'dibatalkan';
    $sisa_waktu_detik = 0;
    $is_menunggu      = false;
}

// 5. Proses Submit Pembayaran
$popup_data = null; 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pembayaran'])) {
    if ($selisih_detik > 1800 && $status_saat_ini !== 'selesai') {
        $popup_data = [
            'title'    => 'Waktu Habis',
            'msg'      => 'Waktu pembayaran sudah habis. Reservasi otomatis dibatalkan.',
            'redirect' => 'RESERVASI.php'
        ];
        $status_saat_ini = 'dibatalkan';
    } else {
        $metode_bayar = val($reservasi, 'metode_pembayaran', 'Transfer Bank');
        $tanggal      = date('Y-m-d H:i:s');
        $status_bayar = "Selesai"; 

        if (!empty($_FILES['bukti_transfer']['name'])) {
            $bukti                  = $_FILES['bukti_transfer']['name'];
            $tmp_name               = $_FILES['bukti_transfer']['tmp_name'];
            $ekstensi_diperbolehkan = ['png', 'jpg', 'jpeg'];
            $ekstensi               = strtolower(pathinfo($bukti, PATHINFO_EXTENSION));

            if (in_array($ekstensi, $ekstensi_diperbolehkan, true)) {
                if ($_FILES['bukti_transfer']['size'] <= 2000000) {
                    $nama_file_baru = 'bukti_' . time() . '_' . uniqid() . '.' . $ekstensi;
                    $direktori      = '../uploads/'; 

                    if (move_uploaded_file($tmp_name, $direktori . $nama_file_baru)) {
                        $stmt = $conn->prepare("INSERT INTO pembayaran (id_reservasi, metode, bukti, tanggal, status) VALUES (?, ?, ?, ?, ?)");
                        $stmt->bind_param("issss", $id_reservasi, $metode_bayar, $nama_file_baru, $tanggal, $status_bayar);

                        if ($stmt->execute()) {
                            $conn->query("UPDATE reservasi SET status = 'Selesai' WHERE id_reservasi = $id_reservasi");
                            $status_saat_ini = 'selesai';
                            $is_menunggu     = false;
                            $popup_data = [
                                'title'    => 'Berhasil',
                                'msg'      => 'Upload bukti pembayaran berhasil dikirim',
                                'redirect' => 'RESERVASI.php'
                            ];
                        } else {
                            $popup_data = [
                                'title'    => 'Kesalahan Sistem',
                                'msg'      => 'Terjadi kesalahan database: ' . $conn->error,
                                'redirect' => ''
                            ];
                        }
                    }
                } else {
                    $popup_data = ['title' => 'Ukuran File Terlalu Besar', 'msg' => 'Maksimal ukuran foto adalah 2MB. Silakan kompres foto Anda.', 'redirect' => ''];
                }
            } else {
                $popup_data = ['title' => 'Format Foto Salah', 'msg' => 'Ekstensi file tidak diperbolehkan. Harap upload format JPG atau PNG.', 'redirect' => ''];
            }
        } else {
            $popup_data = ['title' => 'Bukti Transfer Belum Diunggah', 'msg' => 'Anda belum upload bukti transfer.', 'redirect' => ''];
        }
    }
}

// 6. Format Display Variabel
$kode_reservasi    = val($reservasi, 'kode_reservasi', 'RSV-' . $id_reservasi);
$tanggal_pesan_fmt = date('d F Y - H:i', strtotime(val($reservasi, 'tanggal_pesan', date('Y-m-d H:i:s'))));
$nama_kamar        = val($reservasi, 'nama_kamar', 'Kamar');
$deskripsi_kamar   = val($reservasi, 'deskripsi_kamar', '');
$foto_kamar        = val($reservasi, 'foto_kamar', '../uploads/default_kamar.jpg');
$harga_kamar       = (float) val($reservasi, 'harga_kamar', 0);
$check_in          = val($reservasi, 'check_in', '') ? date('d F Y', strtotime($reservasi['check_in'])) : '-';
$check_out         = val($reservasi, 'check_out', '') ? date('d F Y', strtotime($reservasi['check_out'])) : '-';
$jumlah_kamar      = (int) val($reservasi, 'jumlah_kamar', 1);
$jumlah_malam      = (int) val($reservasi, 'jumlah_malam', 1);
$diskon            = (float) val($reservasi, 'diskon', 0);
$biaya_layanan     = (float) val($reservasi, 'biaya_layanan', 0);
$pajak             = (float) val($reservasi, 'pajak', 0);
$total_harga       = (float) val($reservasi, 'total_harga', ($harga_kamar * $jumlah_kamar * $jumlah_malam) + $biaya_layanan + $pajak - $diskon);
$metode_pembayaran = val($reservasi, 'metode_pembayaran', 'Transfer Bank');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mogra&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Mogra&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aliyyah Homestay - Konfirmasi Pembayaran</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #fafafa; overflow-x: hidden; width: 100%; }
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        img { max-width: 100%; height: auto; }

        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); border-bottom: 1px solid #eaeaea; }
        .header-content { display: flex; justify-content: space-between; align-items: center; min-height: 90px; transition: all 0.3s ease; }
        .logo img { max-height: 120px; width: auto; max-width: 100%; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; flex-wrap: nowrap; align-items: center; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        .page-header { padding: 40px 0 20px; width: 100%; }
        .back-link { display: inline-flex; align-items: center; gap: 12px; text-decoration: none; font-family: 'Montserrat', sans-serif; font-size: 24px; font-weight: 700; color: #4a2820; word-wrap: break-word; }
        .back-link span.arrow { font-size: 22px; flex-shrink: 0; }

        .payment-container { max-width: 850px; margin: 0 auto 60px; width: 100%; }
        .detail-card { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); border: 1px solid #eaeaea; width: 100%; box-sizing: border-box; overflow: hidden; }

        .timer-box { background-color: #fff3e0; border: 1px solid #ffe0b2; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-family: 'Montserrat', sans-serif; font-size: 15px; font-weight: 600; color: #e65100; }
        .timer-box span#countdown { font-size: 20px; font-weight: 800; color: #d84315; margin-left: 10px; }
        .alert-box { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-family: 'Montserrat', sans-serif; font-weight: 600; }
        .alert-danger { background-color: #ffebee; border: 1px solid #ffcdd2; color: #c62828; }
        .alert-success { background-color: #e8f5e9; border: 1px solid #c8e6c9; color: #2e7d32; }

        .detail-top { margin-bottom: 22px; display: flex; flex-direction: column; }
        .kode-reservasi { font-family: 'Montserrat', sans-serif; font-size: 18px; font-weight: 700; color: #111; word-wrap: break-word; }
        .tanggal-pesan { font-size: 13px; color: #888; margin-top: 4px; word-wrap: break-word; }

        .box { border: 1px solid #eaeaea; border-radius: 8px; padding: 18px 20px; margin-bottom: 20px; width: 100%; box-sizing: border-box; }
        .box h4 { font-family: 'Montserrat', sans-serif; font-size: 13px; color: #555; margin-bottom: 14px; font-weight: 700; }

        .kamar-row { display: flex; gap: 18px; align-items: center; justify-content: space-between; flex-wrap: wrap; }
        .kamar-row img.foto-kamar { width: 150px; max-width: 100%; height: 120px; object-fit: cover; border-radius: 6px; flex-shrink: 0; }
        .kamar-info { flex: 1; min-width: 0; }
        .kamar-info h3 { font-family: 'Montserrat', sans-serif; font-size: 16px; color: #111; margin-bottom: 4px; word-wrap: break-word; }
        .kamar-info .kamar-desc { font-size: 13px; color: #777; margin-bottom: 6px; word-wrap: break-word; }
        .kamar-info .kamar-total-label { font-size: 12px; color: #777; margin-bottom: 2px; }
        .kamar-info .kamar-total-value { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; color: #4a2820; word-wrap: break-word; }
        .kamar-info .kamar-total-value span { font-size: 12px; font-weight: 400; color: #999; }

        .qr-inline { flex-shrink: 0; display: flex; justify-content: center; align-items: center; min-width: 150px; min-height: 150px; background: #f9f9f9; border-radius: 8px; padding: 10px; border: 1px solid #eee; }
        .qr-inline img { width: 130px; max-width: 100%; height: 130px; object-fit: contain; border-radius: 6px; display: block; }
        
        .bank-info { text-align: center; padding: 10px; }
        .bank-info p { margin: 5px 0; font-size: 14px; }
        .bank-info .account-number { font-size: 20px; font-weight: 700; color: #111; letter-spacing: 2px; display: inline-block; }

        .split-box { display: flex; border: 1px solid #eaeaea; border-radius: 8px; overflow: hidden; margin-bottom: 20px; width: 100%; }
        .split-box .split-item { flex: 1; padding: 16px 20px; text-align: center; }
        .split-box .split-item + .split-item { border-left: 1px dashed #d1d1d1; }
        .split-box .split-label { font-size: 12px; color: #888; margin-bottom: 6px; }
        .split-box .split-value { font-family: 'Montserrat', sans-serif; font-size: 15px; font-weight: 700; color: #4a2820; word-wrap: break-word; }

        .rincian-box { border: 1px solid #eaeaea; border-radius: 8px; padding: 20px 22px; width: 100%; box-sizing: border-box; }
        .rincian-box h4 { font-family: 'Montserrat', sans-serif; font-size: 14px; color: #111; margin-bottom: 16px; font-weight: 700; }
        .rincian-row { display: flex; justify-content: space-between; font-size: 14px; color: #444; margin-bottom: 10px; flex-wrap: wrap; gap: 5px; }
        .rincian-row .label-sub { color: #999; font-size: 12px; display: block; margin-top: 2px; }
        .rincian-row.diskon { color: #2e7d32; }
        .rincian-divider { border-bottom: 1px solid #eaeaea; margin: 14px 0; }
        .rincian-row.bold { font-weight: 700; color: #111; font-size: 15px; }
        .rincian-row.bold .value { color: #111; text-align: right; word-wrap: break-word; }

        .upload-group { display: flex; flex-direction: column; margin-top: 16px; text-align: left; width: 100%; }
        .upload-group label { font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 700; margin-bottom: 8px; color: #111; }
        .upload-group input[type="file"] { width: 100%; padding: 10px; border: 1px dashed #c0c0c0; border-radius: 6px; font-size: 13px; color: #555; background-color: #fafafa; cursor: pointer; box-sizing: border-box; }

        .btn-submit { display: block; width: 100%; padding: 15px; background: #5c3d2e; color: white; text-align: center; border-radius: 6px; font-weight: 600; border: none; cursor: pointer; transition: 0.3s; font-family: 'Montserrat', sans-serif; font-size: 15px; margin-top: 16px; box-sizing: border-box; }
        .btn-submit:hover { background: #4a2820; }
        .btn-disabled { background: #ccc; cursor: not-allowed; }

        .popup-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.55); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
        .popup-card { background: #fff; border-radius: 20px; padding: 40px 35px 32px; max-width: 90%; width: 380px; text-align: center; box-shadow: 0 15px 45px rgba(0,0,0,0.2); box-sizing: border-box; }
        .popup-title { font-family: 'Montserrat', sans-serif; font-size: 18px; font-weight: 700; color: #4a2820; margin-bottom: 12px; word-wrap: break-word; }
        .popup-text { font-size: 14px; color: #666; line-height: 1.6; margin-bottom: 28px; word-wrap: break-word; }
        .popup-btn { display: inline-block; padding: 12px 36px; background: #5c3d2e; color: #fff; border: none; border-radius: 6px; font-family: 'Montserrat', sans-serif; font-size: 14px; font-weight: 600; cursor: pointer; transition: 0.3s; max-width: 100%; }

        footer { width: 100%; background-color: #4a2820; margin-top: auto; padding: 20px 0; position: relative; overflow: hidden; }
        .footer-grid { display: grid; grid-template-columns: auto 1fr 1.5fr; gap: 40px; align-items: center; transition: all 0.3s ease; }
        .footer-logo { display: flex; align-items: center; height: 100px; justify-content: center; }
        .footer-logo img { height: 200px; max-width: 220px; filter: brightness(0) invert(1); object-fit: contain; display: block; margin: 0; flex-shrink: 0; transition: all 0.3s ease; }
        
        .footer-col { min-width: 0; }
        .footer-col h5 { font-size: 15px; font-weight: 700; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.8px; color: #d7ccc8; }
        .footer-col ul { list-style: none; }
        .footer-col ul li { margin-bottom: 6px; color: #dfd5d2; font-size: 14px; cursor: pointer; transition: color 0.2s; }
        .footer-col ul li:hover { color: #ffffff; }
        .footer-col ul li a { color: inherit; text-decoration: none; display: inline-block; width: 100%; }
        .footer-col p { margin-bottom: 0; color: #dfd5d2; font-size: 14px; transition: color 0.2s; word-wrap: break-word; }
        
        .footer-contact-item { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px; text-decoration: none; }
        a.footer-contact-item:hover p { color: #ffffff; }
        .footer-contact-item img { height: 16px; width: auto; object-fit: contain; flex-shrink: 0; margin-top: 3px; max-width: 100%; }

        .payment-display { text-align: center; }
        .payment-display .payment-label { font-size: 12px; color: #888; margin-bottom: 8px; font-weight: 600; }

        @media (max-width: 992px) {
            .container { padding: 0 20px; }
            .header-content { min-height: 70px; padding: 10px 0; }
            .logo img { max-height: 80px; }
            nav ul { gap: 25px; }
            nav ul li a { font-size: 14px; }
            .footer-grid { gap: 25px; }
            .footer-logo img { max-height: 120px; }
            .footer-col h5 { font-size: 13px; }
            .footer-col ul li, .footer-col p { font-size: 12px; }
        }
        @media (max-width: 768px) {
            .container { padding: 0 10px; }
            .header-content { min-height: 60px; }
            .logo img { max-height: 60px; }
            nav ul { gap: 15px; }
            nav ul li a { font-size: 11px; padding-bottom: 2px; }
            .page-header { padding: 20px 10px; }
            .back-link { font-size: 18px; }
            .detail-card { padding: 20px 15px; }
            .kamar-row { flex-direction: column; align-items: center; text-align: center; gap: 15px; }
            .kamar-row img.foto-kamar { width: 100%; height: auto; max-height: 200px; }
            .qr-inline { min-width: 120px; min-height: 120px; width: 100%; }
            .qr-inline img { width: 120px; height: 120px; }
            .split-box { flex-direction: column; }
            .split-box .split-item + .split-item { border-left: none; border-top: 1px dashed #d1d1d1; }
            .footer-grid { grid-template-columns: auto 1fr 1.5fr; gap: 15px; }
            .footer-logo img { max-height: 80px; }
            .footer-col h5 { font-size: 11px; margin-bottom: 8px; }
            .footer-col ul li, .footer-col p { font-size: 9px; }
            .footer-contact-item { gap: 6px; margin-bottom: 8px; }
            .footer-contact-item img { height: 12px; margin-top: 1px; }
            .bank-info .account-number { font-size: 16px; }
        }
        @media (max-width: 480px) {
            .logo img { max-height: 40px; }
            nav ul { gap: 10px; }
            nav ul li a { font-size: 9px; border-bottom-width: 1px; }
            .detail-top { flex-direction: column; gap: 5px; }
            .rincian-row { flex-direction: column; border-bottom: 1px dashed #f0f0f0; padding-bottom: 8px; }
            .rincian-row:last-child { border-bottom: none; padding-bottom: 0; }
            .rincian-row.bold .value { text-align: left; margin-top: 5px; }
            .footer-grid { grid-template-columns: 20% 35% 45%; gap: 10px; }
            .footer-logo img { max-height: 50px; }
            .footer-col h5 { font-size: 9px; margin-bottom: 5px; }
            .footer-col ul li, .footer-col p { font-size: 7.5px; }
            .footer-contact-item { gap: 4px; margin-bottom: 5px; }
            .footer-contact-item img { height: 10px; margin-top: 0; }
            .qr-inline { min-width: 100px; min-height: 100px; }
            .qr-inline img { width: 100px; height: 100px; }
            .bank-info .account-number { font-size: 14px; }
        }
    </style>
</head>
<body>

    <header>
        <div class="container header-content">
            <div class="logo">
                <img src="../lg.png" alt="Aliyyah Homestay">
            </div>
            <nav>
                <ul>
                    <li><a href="../BERANDA.php">Beranda</a></li>
                    <li><a href="../KAMAR/KAMAR.php">Kamar</a></li>
                    <li><a href="RESERVASI/RESERVASI.php" class="active">Reservasi</a></li>
                    <li><a href="../AKUN/AKUN.php">Akun</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <a href="RESERVASI.php" class="back-link"><span class="arrow">←</span> Detail Reservasi Yang Kamu Buat</a>
        </div>

        <div class="payment-container">
            <!-- Ditambahkan ID formBayar untuk di-cek oleh script -->
            <form action="" method="POST" enctype="multipart/form-data" id="formBayar">
                <div class="detail-card">
                    
                    <?php if ($is_menunggu): ?>
                        <div class="timer-box" id="timerContainer">
                            Selesaikan pembayaran dalam <span id="countdown">Memuat...</span>
                        </div>
                    <?php elseif ($status_saat_ini === 'dibatalkan'): ?>
                        <div class="alert-box alert-danger">
                            Waktu pembayaran telah habis. Reservasi ini dibatalkan secara otomatis.
                        </div>
                    <?php else: ?>
                        <div class="alert-box alert-success">
                            Pesanan ini sudah selesai / telah diunggah bukti transfernya.
                        </div>
                    <?php endif; ?>

                    <div class="detail-top">
                        <div class="kode-reservasi"><?php echo htmlspecialchars($kode_reservasi); ?></div>
                        <div class="tanggal-pesan">Dipesan Pada <?php echo $tanggal_pesan_fmt; ?> WIB</div>
                    </div>

                    <div class="box">
                        <h4>Informasi Kamar</h4>
                        <div class="kamar-row">
                            <img class="foto-kamar" src="<?php echo htmlspecialchars($foto_kamar); ?>" alt="<?php echo htmlspecialchars($nama_kamar); ?>">
                            <div class="kamar-info">
                                <h3><?php echo htmlspecialchars($nama_kamar); ?></h3>
                                <div class="kamar-desc"><?php echo htmlspecialchars($deskripsi_kamar); ?></div>
                                <div class="kamar-total-label">Total</div>
                                <div class="kamar-total-value">Rp. <?php echo number_format($harga_kamar, 0, ',', '.'); ?><span>/malam</span></div>
                            </div>
                            
                            <?php if ($is_menunggu): ?>
                            <div class="qr-inline">
                                <div class="payment-display">
                                    <?php 
                                    $metode_display = strtolower(trim($metode_pembayaran));
                                    if (strpos($metode_display, 'qris') !== false): 
                                    ?>
                                        <div class="payment-label">Scan QRIS</div>
                                        <img src="../QR.jpeg" alt="QR Code Pembayaran" style="width: 130px; height: 130px; object-fit: contain;">
                                        <div style="font-size: 11px; color: #888; margin-top: 5px;">QRIS</div>
                                    <?php elseif (strpos($metode_display, 'transfer') !== false || strpos($metode_display, 'bank') !== false): ?>
                                        <div class="bank-info">
                                            <img src="../bca.png" alt="BCA" style="width: 130px; height: 50px; object-fit: contain; display: block; margin: 0 auto 6px;">
                                            <p class="account-number">8670835015</p>
                                        </div>
                                    <?php else: ?>
                                        <div style="padding: 15px; text-align: center;">
                                            <p style="font-size: 14px; color: #666;">Metode: <?php echo htmlspecialchars($metode_pembayaran); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="split-box">
                        <div class="split-item">
                            <div class="split-label">Check-In</div>
                            <div class="split-value"><?php echo $check_in; ?></div>
                        </div>
                        <div class="split-item">
                            <div class="split-label">Check-Out</div>
                            <div class="split-value"><?php echo $check_out; ?></div>
                        </div>
                    </div>

                    <div class="rincian-box">
                        <h4>Rincian Biaya</h4>

                        <div class="rincian-row">
                            <span>Harga Kamar <span class="label-sub">(<?php echo $jumlah_kamar; ?> kamar x <?php echo $jumlah_malam; ?> malam)</span></span>
                            <span>Rp. <?php echo number_format($harga_kamar * $jumlah_kamar * $jumlah_malam, 0, ',', '.'); ?></span>
                        </div>
                        <div class="rincian-row diskon">
                            <span>Diskon</span>
                            <span>- Rp. <?php echo number_format($diskon, 0, ',', '.'); ?></span>
                        </div>
                        <div class="rincian-row">
                            <span>Biaya Layanan</span>
                            <span>Rp. <?php echo number_format($biaya_layanan, 0, ',', '.'); ?></span>
                        </div>
                        <div class="rincian-row">
                            <span>Pajak dan Biaya Lainnya</span>
                            <span>Rp. <?php echo number_format($pajak, 0, ',', '.'); ?></span>
                        </div>

                        <div class="rincian-divider"></div>

                        <div class="rincian-row bold">
                            <span>Total Biaya</span>
                            <span class="value" id="totalBayar">Rp. <?php echo number_format($total_harga, 0, ',', '.'); ?></span>
                        </div>
                        
                        <div class="rincian-row">
                            <span style="font-weight: 600;">Metode Pembayaran</span>
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($metode_pembayaran); ?></span>
                        </div>

                        <div class="rincian-row bold">
                            <span>Status Pesanan</span>
                            <span class="value" style="color: <?php echo ($status_saat_ini === 'dibatalkan' ? '#c62828' : ($is_menunggu ? '#e65100' : '#2e7d32')); ?>;">
                                <?php echo $is_menunggu ? "Menunggu Pembayaran" : ucfirst($status_saat_ini); ?>
                            </span>
                        </div>
                        
                        <?php if ($is_menunggu): ?>
                            <div class="upload-group">
                                <label for="bukti_transfer">Upload Bukti Transfer</label>
                                <!-- Atribut required DIHAPUS agar pop-up kustom yang muncul -->
                                <input type="file" name="bukti_transfer" id="bukti_transfer" accept="image/png, image/jpeg, image/jpg">
                                <small style="color: red; font-size: 11px; margin-top: 5px; display: block;">* Upload foto maksimal berukuran 2MB</small>
                            </div>
                            <button type="submit" name="submit_pembayaran" id="btnSubmit" class="btn-submit">Selesai</button>
                        <?php else: ?>
                            <a href="RESERVASI.php" class="btn-submit" style="text-decoration: none;">Kembali ke Daftar Reservasi</a>
                        <?php endif; ?>
                    </div>

                </div>
            </form>
        </div>
    </main>

    <footer>
        <div class="container footer-grid">
            <div class="footer-logo">
                <img src="../lg.png" alt="Aliyyah Homestay Logo">
            </div>
            <div class="footer-col">
                <h5>Menu</h5>
                <ul>
                    <li><a href="../KAMAR/KAMAR.php">Kamar</a></li>
                    <li><a href="../RESERVASI/RESERVASI.php">Reservasi</a></li>
                    <li><a href="../BERANDA.php">Tentang Kami</a></li>
                    <li><a href="../BERANDA.php">Kontak</a></li>
                    <li><a href="../AKUN/AKUN.php">Akun</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h5>Hubungi Kami</h5>
                <a href="https://maps.app.goo.gl/Wpk14U7K7kgg7Z4r8" target="_blank" class="footer-contact-item">
                    <img src="../maps-pt.png" alt="Alamat">
                    <p>Merdeka Square, Jalan Lapangan Monas, RT.5/RW.2, Gambir, Kecamatan Gambir, Kota Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10110</p>
                </a>
                <a href="mailto:aliyyahhomestay@gmail.com" class="footer-contact-item">
                    <img src="../email-pt.png" alt="Email">
                    <p>aliyyahhomestay@gmail.com</p>
                </a>
                <a href="https://wa.me/6281211047300" target="_blank" class="footer-contact-item">
                    <img src="../wa-pt.png" alt="WhatsApp">
                    <p>0123-4567-8910</p>
                </a>
                <a href="https://instagram.com/aliyyahhomestay" target="_blank" class="footer-contact-item">
                    <img src="../ig-pt.png" alt="Instagram">
                    <p>@aliyyahhomestay</p>
                </a>
            </div>
        </div>
    </footer>

    <!-- WADAH POP-UP UNTUK FILE KOSONG & RESPONSE DATABASE -->
    <div class="popup-overlay" id="customPopup" style="<?php echo $popup_data ? 'display:flex;' : 'display:none;'; ?>">
        <div class="popup-card">
            <div class="popup-title" id="popupTitle"><?php echo $popup_data ? htmlspecialchars($popup_data['title']) : ''; ?></div>
            <div class="popup-text" id="popupMsg"><?php echo $popup_data ? htmlspecialchars($popup_data['msg']) : ''; ?></div>
            <?php if (!empty($popup_data['redirect'])): ?>
                <button type="button" class="popup-btn" onclick="window.location.href='<?php echo $popup_data['redirect']; ?>';">OK</button>
            <?php else: ?>
                <button type="button" class="popup-btn" onclick="document.getElementById('customPopup').style.display='none';">Mengerti</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- SCRIPT VALIDASI KUSTOM + TIMER -->
    <script>
        // 1. Validasi Pop-Up Kustom untuk Bukti Transfer
        var form = document.getElementById('formBayar');
        if (form) {
            form.addEventListener('submit', function(e) {
                var inputBukti = document.getElementById('bukti_transfer');
                // Cek jika pengguna belum memilih file
                if (!inputBukti || inputBukti.files.length === 0) {
                    e.preventDefault(); // Mencegah form di-submit
                    
                    // Isi teks dan tampilkan pop-up kustom
                    document.getElementById('popupTitle').innerText = 'Bukti Transfer Belum Diunggah';
                    document.getElementById('popupMsg').innerText = 'Anda belum upload bukti transfer';
                    document.getElementById('customPopup').style.display = 'flex';
                }
            });
        }

        // 2. Timer Countdown
        <?php if ($is_menunggu): ?>
        var sisaDetik = <?php echo (int) $sisa_waktu_detik; ?>;

        var x = setInterval(function() {
            var minutes = Math.floor(sisaDetik / 60);
            var seconds = sisaDetik % 60;

            if (minutes < 10) { minutes = "0" + minutes; }
            if (seconds < 10) { seconds = "0" + seconds; }

            document.getElementById("countdown").innerHTML = minutes + ":" + seconds;

            if (sisaDetik <= 0) {
                clearInterval(x);
                document.getElementById("countdown").innerHTML = "HABIS";
                var timerBox = document.getElementById("timerContainer");
                if(timerBox) { timerBox.style.color = "#c62828"; }
                
                var btn = document.getElementById("btnSubmit");
                if (btn) {
                    btn.disabled = true;
                    btn.className = "btn-submit btn-disabled";
                    btn.innerHTML = "Waktu Habis";
                }
                
                setTimeout(function(){
                    window.location.reload();
                }, 1500);
            }
            sisaDetik--;
        }, 1000);
        <?php endif; ?>
    </script>

</body>
</html>