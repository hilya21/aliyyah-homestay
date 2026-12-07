<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
include '../KONEKSI.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location.href='LOGIN.php';</script>";
    exit;
}

$id_user      = intval($_SESSION['user_id']);
$id_reservasi = isset($_GET['id']) ? intval($_GET['id']) : 0;

$query_str = "
    SELECT r.*, 
           k.nama_kamar, k.harga, k.kapasitas, k.foto,
           p.status AS status_bayar, p.tanggal AS tanggal_bayar, p.bukti,
           p.metode AS metode_bayar_db
    FROM reservasi r
    JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN pembayaran p ON p.id_reservasi = r.id_reservasi
    WHERE r.id_reservasi = $id_reservasi AND r.id_user = $id_user
    ORDER BY p.tanggal DESC
    LIMIT 1
";
$query = $conn->query($query_str);

if (!$query || $query->num_rows == 0) {
    echo "<script>alert('Data reservasi tidak ditemukan.'); window.location.href='RIWAYAT_RESERVASI.php';</script>";
    exit;
}

$reservasi = $query->fetch_assoc();

function tanggal_indo($tanggal_string) {
    if (empty($tanggal_string) || $tanggal_string == '0000-00-00') return '-';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($tanggal_string);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

$kode_reservasi = $reservasi['kode_reservasi'];
$status         = $reservasi['status'] ?? 'Menunggu';
$nama_kamar     = $reservasi['nama_kamar'];
$foto_kamar     = '../' . $reservasi['foto'];
$deskripsi_kamar= $reservasi['kapasitas'] . ' Tamu, 2 Kasur, Free Wifi, AC'; 
$check_in       = tanggal_indo($reservasi['checkin']);
$check_out      = tanggal_indo($reservasi['checkout']);
$jumlah_malam   = $reservasi['lama_menginap'];
$harga_per_malam= $reservasi['harga'];


$metode_bayar   = !empty($reservasi['metode_bayar_db'])
                    ? $reservasi['metode_bayar_db']
                    : (!empty($reservasi['metode']) ? $reservasi['metode'] : 'Transfer Bank');

$waktu_dipesan = !empty($reservasi['tanggal_pesan']) ? $reservasi['tanggal_pesan'] : date('Y-m-d H:i:s');
$dipesan_pada  = $waktu_dipesan;

$total_kamar    = $harga_per_malam * $jumlah_malam;
$persen_diskon  = ($jumlah_malam >= 7) ? 0.10 : (($jumlah_malam > 2) ? 0.05 : 0);
$diskon         = $total_kamar * $persen_diskon;
$subtotal       = $total_kamar - $diskon;
$biaya_layanan  = $subtotal * 0.03;
$pajak          = $subtotal * 0.10;
$total_tagihan  = $subtotal + $biaya_layanan + $pajak;

$bukti_tf = $reservasi['bukti'] ?? null;

$waktu_buat_pesanan = strtotime($waktu_dipesan);
$waktu_kadaluarsa   = $waktu_buat_pesanan + (30 * 60); 
$sekarang           = time();

if (!empty($bukti_tf)) {
    $badge_class = 'badge-selesai';
    $teks_status_atas = 'Selesai';
} else {
    if ($sekarang > $waktu_kadaluarsa) {
        $badge_class = 'badge-dibatalkan';
        $teks_status_atas = 'Dibatalkan';
        
        if (strtolower(trim($status)) !== 'dibatalkan') {
            $conn->query("UPDATE reservasi SET status = 'Dibatalkan' WHERE id_reservasi = $id_reservasi");
            echo "<meta http-equiv='refresh' content='0'>";
            exit;
        }
    } else {
        $badge_class = 'badge-menunggu';
        $teks_status_atas = 'Menunggu';
    }
}

$badge_class_bayar = $badge_class;
$teks_status_bawah = $teks_status_atas;

$popup_data = null; 

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_bukti'])) {
    if (time() > $waktu_kadaluarsa) {
        $popup_data = [
            'title' => 'Waktu Habis',
            'msg' => 'Gagal! Waktu pembayaran telah habis. Reservasi dibatalkan otomatis.',
            'redirect' => 'RELOAD' 
        ];
    } else {
        $bukti    = $_FILES['bukti_transfer']['name'];
        $tmp_name = $_FILES['bukti_transfer']['tmp_name'];
        $tanggal_upload = date('Y-m-d H:i:s');
        
        if ($bukti != "") {
            $ekstensi_diperbolehkan = array('png', 'jpg', 'jpeg');
            $x         = explode('.', $bukti);
            $ekstensi  = strtolower(end($x));
            $nama_file_baru = 'bukti_' . time() . '.' . $ekstensi;
            $direktori = '../uploads/'; 

            if (in_array($ekstensi, $ekstensi_diperbolehkan) === true) {
                if ($_FILES['bukti_transfer']['size'] <= 2000000) {
                    if(move_uploaded_file($tmp_name, $direktori . $nama_file_baru)){
                        
                        $cek_bayar = $conn->query("SELECT id_bayar FROM pembayaran WHERE id_reservasi = $id_reservasi");
                        if ($cek_bayar && $cek_bayar->num_rows > 0) {
                            $conn->query("UPDATE pembayaran SET bukti = '$nama_file_baru', status = 'Selesai', tanggal = '$tanggal_upload' WHERE id_reservasi = $id_reservasi");
                        } else {
                            $conn->query("INSERT INTO pembayaran (id_reservasi, metode, bukti, tanggal, status) VALUES ($id_reservasi, '$metode_bayar', '$nama_file_baru', '$tanggal_upload', 'Selesai')");
                        }
                        
                        $conn->query("UPDATE reservasi SET status = 'Selesai' WHERE id_reservasi = $id_reservasi");
                        
                        $popup_data = [
                            'title' => 'Berhasil',
                            'msg' => 'Bukti transfer telah berhasil diunggah.',
                            'redirect' => 'RELOAD'
                        ];
                    } else {
                        $popup_data = [
                            'title' => 'Gagal',
                            'msg' => 'Sistem gagal mengunggah file. Silakan coba lagi.',
                            'redirect' => ''
                        ];
                    }
                } else {
                    $popup_data = [
                        'title' => 'Ukuran File Terlalu Besar',
                        'msg' => 'Maksimal ukuran foto adalah 2MB. Silakan kompres foto Anda.',
                        'redirect' => ''
                    ];
                }
            } else {
                $popup_data = [
                    'title' => 'Format Foto Salah',
                    'msg' => 'Ekstensi file tidak diperbolehkan. Harap upload format JPG atau PNG.',
                    'redirect' => ''
                ];
            }
        } else {
            $popup_data = [
                'title' => 'Bukti Kosong',
                'msg' => 'Silakan pilih file bukti transfer terlebih dahulu.',
                'redirect' => ''
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mogra&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Mogra&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aliyyah Homestay - Detail Reservasi</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        body { 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh; 
            background-color: #fafafa; 
            overflow-x: hidden; 
            width: 100%; 
        }
        .container { 
            width: 100%; 
            max-width: 1200px; 
            padding: 0 40px; 
            margin: 0 auto; 
        }
        img { 
            max-width: 100%; 
            height: auto; 
        }

        header { 
            width: 100%; 
            background: #fff; 
            position: sticky; 
            top: 0; 
            z-index: 100; 
            box-shadow: 0 2px 8px rgba(0,0,0,.05); 
            border-bottom: 1px solid #eaeaea; 
        }
        .header-content { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            min-height: 90px; 
            transition: all 0.3s ease; 
        }
        .logo img { 
            max-height: 120px; 
            width: auto; 
            max-width: 100%; 
            display: block; 
            object-fit: contain; 
            margin: 0; 
            transition: all 0.3s ease; 
        }
        
        nav ul { 
            display: flex; 
            list-style: none; 
            gap: 50px; 
            transition: all 0.3s ease; 
            flex-wrap: nowrap; 
            align-items: center; 
        }
        nav ul li a { 
            text-decoration: none; 
            color: #5c3d2e; 
            font-size: 17px; 
            font-weight: 500; 
            padding-bottom: 6px; 
            border-bottom: 2px solid transparent; 
            transition: all 0.2s ease; 
            white-space: nowrap; 
        }
        nav ul li a:hover, nav ul li a.active { 
            font-weight: 700; 
            border-bottom: 2px solid; 
        }

        .page-content { 
            padding: 40px 0 60px; 
            width: 100%; 
        }
        .page-title { 
            display: flex; 
            align-items: center; 
            gap: 14px; 
            color: #4a2820; 
            font-family: 'Montserrat', sans-serif; 
            font-size: 24px; 
            font-weight: 800; 
            margin-bottom: 25px; 
            flex-wrap: wrap; 
        }
        .page-title a { 
            color: #4a2820; 
            text-decoration: none; 
            font-size: 22px; 
            display: flex; 
            flex-shrink: 0; 
        }

        .payment-container { 
            max-width: 850px; 
            margin: 0 auto; 
            width: 100%; 
        }
        .detail-card { 
            background: #fff; 
            padding: 30px; 
            border-radius: 12px; 
            border: 1px solid #eaeaea; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.02); 
            overflow: hidden; 
        }

        .status-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-start; 
            margin-bottom: 20px; 
            flex-wrap: wrap; 
            gap: 10px; 
        }
        .kode-reservasi { 
            font-family: 'Montserrat', sans-serif; 
            font-size: 20px; 
            font-weight: 800; 
            color: #111; 
            word-wrap: break-word; 
        }
        .dipesan-pada { 
            color: #888; 
            font-size: 13px; 
            margin-top: 4px; 
        }
        
        .badge { 
            display: inline-flex; 
            align-items: center; 
            padding: 6px 14px; 
            border-radius: 20px; 
            font-family: 'Montserrat', sans-serif; 
            font-size: 12px; 
            font-weight: 700; 
            color: #fff; 
            white-space: nowrap; 
        }
        .badge-menunggu { 
            background: #7dd3fc; 
            color: #fff; 
        }
        .badge-dibatalkan { 
            background: #ef4444; 
            color: #fff; 
        }
        .badge-selesai { 
            background: #4ade80; 
            color: #fff; 
        }

        .section-label { 
            font-family: 'Montserrat', sans-serif; 
            font-size: 13px; 
            font-weight: 700; 
            color: #111; 
            margin: 24px 0 10px; 
            text-transform: uppercase; 
            letter-spacing: .5px; 
        }
        .section-box { 
            border: 1px solid #eaeaea; 
            border-radius: 8px; 
            padding: 18px 20px; 
            width: 100%; 
        }

        .kamar-row { 
            display: flex; 
            gap: 20px; 
            align-items: center; 
            justify-content: space-between; 
            flex-wrap: wrap; 
        }
        .kamar-row img { 
            width: 150px; 
            max-width: 100%; 
            height: 120px; 
            object-fit: cover; 
            border-radius: 6px; 
            flex-shrink: 0; 
        }
        .kamar-info { 
            flex: 1; 
            min-width: 200px; 
        }
        .kamar-row h3 { 
            font-family: 'Montserrat', sans-serif; 
            font-size: 17px; 
            color: #111; 
            margin-bottom: 4px; 
            word-wrap: break-word; 
        }
        .kamar-row .sub { 
            color: #777; 
            font-size: 13px; 
            margin-bottom: 10px; 
            word-wrap: break-word; 
        }
        .kamar-row .total-label { 
            color: #999; 
            font-size: 12px; 
        }
        .kamar-row .total-harga { 
            font-family: 'Montserrat', sans-serif; 
            font-weight: 800; 
            font-size: 18px; 
            color: #4a2820; 
            word-wrap: break-word; 
        }
        .kamar-row .total-harga span { 
            font-size: 12px; 
            font-weight: 400; 
            color: #999; 
        }

        .payment-side-box {
            flex-shrink: 0;
            width: 220px;
            background: transparent;
            border: none;
            padding: 5px;
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: center;
        }

        .tanggal-grid { 
            display: flex; 
            align-items: center; 
            justify-content: space-around; 
            text-align: center; 
        }
        .tanggal-grid .divider { 
            width: 1px; 
            align-self: stretch; 
            background: #eee; 
            border-left: 1px dashed #d1d1d1; 
        }
        .tanggal-grid .label { 
            color: #999; 
            font-size: 12px; 
            margin-bottom: 6px; 
        }
        .tanggal-grid .value { 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            gap: 8px; 
            font-family: 'Montserrat', sans-serif; 
            font-weight: 700; 
            color: #4a2820; 
            font-size: 15px; 
        }
        .icon-cal { 
            width: 16px; 
            height: 16px; 
            flex-shrink: 0; 
            max-width: 100%; 
        }

        .rincian-box { 
            border: 1px solid #eaeaea; 
            border-radius: 8px; 
            padding: 20px 22px; 
            margin-top: 10px; 
            width: 100%; 
        }
        .rincian-row { 
            display: flex; 
            justify-content: space-between; 
            flex-wrap: wrap; 
            gap: 5px; 
            margin-bottom: 10px; 
            font-size: 14px; 
            color: #444; 
        }
        .rincian-row .label-sub { 
            color: #999; 
            font-size: 12px; 
            display: block; 
            margin-top: 2px; 
        }
        .rincian-row.diskon { 
            color: #22c55e; 
            font-weight: 600; 
        }
        .rincian-divider { 
            border-top: 1px solid #eee;
            margin: 15px 0; 
        }
        .bold { 
            font-weight: 700; 
            font-size: 15px; 
            color: #111; 
        }
        .rincian-row.bold .value { 
            color: #111; 
            text-align: right; 
            word-wrap: break-word; 
        }

        .alert-timer { 
            background-color: #fff3cd; 
            color: #856404; 
            padding: 12px; 
            border-radius: 6px; 
            border: 1px solid #ffeeba; 
            font-family: 'Montserrat', sans-serif; 
            font-size: 13px; 
            text-align: center; 
            margin-top: 15px; 
        }

        .popup-overlay { 
            position: fixed; 
            inset: 0; 
            background: rgba(0,0,0,0.55); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            z-index: 1000; 
            padding: 20px; 
        }
        .popup-card { 
            background: #fff; 
            border-radius: 20px; 
            padding: 40px 35px 32px; 
            max-width: 90%; 
            width: 380px; 
            text-align: center; 
            box-shadow: 0 15px 45px rgba(0,0,0,0.2); 
            box-sizing: border-box; 
        }
        .popup-title { 
            font-family: 'Montserrat', sans-serif; 
            font-size: 18px; 
            font-weight: 700; 
            color: #4a2820; 
            margin-bottom: 12px; 
            word-wrap: break-word; 
        }
        .popup-text { 
            font-size: 14px; 
            color: #666; 
            line-height: 1.6;
            margin-bottom: 28px; 
            word-wrap: break-word; 
        }
        .popup-btn { 
            display: inline-block; 
            padding: 12px 36px; 
            background: #5c3d2e; 
            color: #fff; 
            border: none; 
            border-radius: 6px; 
            font-family: 'Montserrat', sans-serif; 
            font-size: 14px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: 0.3s; 
            max-width: 100%; 
        }
        .popup-btn:hover { 
            background: #4a2820; 
        }
        
        footer { 
            width: 100%; 
            background-color: #4a2820; 
            margin-top: auto; 
            padding: 20px 0; 
            position: relative; 
            overflow: hidden; 
        }
        .footer-grid { 
            display: grid; 
            grid-template-columns: auto 1fr 1.5fr; 
            gap: 40px; 
            align-items: center; 
            transition: all 0.3s ease; 
        }
        .footer-logo { 
            display: flex; 
            align-items: center; 
            height: 100px; 
            justify-content: center; 
        }
        .footer-logo img { 
            height: 200px; 
            max-width: 220px; 
            filter: brightness(0) invert(1); 
            object-fit: contain; 
            display: block; 
            margin: 0; 
            flex-shrink: 0; 
            transition: all 0.3s ease; 
        }
        
        .footer-col { 
            min-width: 0; 
        }
        .footer-col h5 { 
            font-size: 15px; 
            font-weight: 700; 
            margin-bottom: 12px; 
            text-transform: uppercase; 
            letter-spacing: 0.8px; 
            color: #d7ccc8; 
        }
        .footer-col ul { 
            list-style: none; 
        }
        .footer-col ul li { 
            margin-bottom: 6px; 
            color: #dfd5d2; 
            font-size: 14px; 
            cursor: pointer; 
            transition: color 0.2s; 
        }
        .footer-col ul li:hover { 
            color: #ffffff; 
        }
        .footer-col ul li a { 
            color: inherit; 
            text-decoration: none; 
            display: inline-block; 
            width: 100%; 
        }
        .footer-col p { 
            margin-bottom: 0; 
            color: #dfd5d2; 
            font-size: 14px; 
            transition: color 0.2s; 
            word-wrap: break-word; 
        }
        .footer-contact-item { 
            display: flex; 
            align-items: flex-start; 
            gap: 12px; 
            margin-bottom: 12px; 
            text-decoration: none; 
        }
        a.footer-contact-item:hover p { 
            color: #ffffff; 
        }
        .footer-contact-item img { 
            height: 16px; 
            width: auto; 
            object-fit: contain; 
            flex-shrink: 0; 
            margin-top: 3px; 
            max-width: 100%; 
        }
        
        @media (max-width: 992px) {
            .container { 
                padding: 0 20px; 
            }
            .header-content { 
                min-height: 70px; 
                padding: 10px 0; 
            }
            .logo img { 
                max-height: 80px; 
            }
            nav ul { 
                gap: 25px; 
            }
            nav ul li a { 
                font-size: 14px; 
            }
            .footer-grid { 
                gap: 25px; 
            }
            .footer-logo img { 
                max-height: 120px; 
            }
            .footer-col h5 { 
                font-size: 13px; 
            }
            .footer-col ul li, .footer-col p { 
                font-size: 12px; 
            }
        }
        
        @media (max-width: 768px) {
            .container { 
                padding: 0 10px; 
            }
            .header-content { 
                min-height: 60px; 
            }
            .logo img { 
                max-height: 60px;
            }
            nav ul { 
                gap: 15px; 
            }
            nav ul li a { 
                font-size: 11px; 
                padding-bottom: 2px; 
            }
            .page-title { 
                font-size: 20px; 
            }
            .page-title a { 
                font-size: 18px; 
            }
            .detail-card { 
                padding: 20px 15px; 
            }
            .status-header { 
                flex-direction: column; 
                align-items: flex-start; 
            }
            .kamar-row { 
                flex-direction: column; 
                text-align: center; 
            }
            .kamar-row img { 
                width: 100%; 
                height: auto; 
                max-height: 200px; 
            }
            .payment-side-box { 
                width: 100%; 
                max-width: 280px; 
                margin-top: 15px; 
                align-items: center; 
                text-align: center; 
            }
            .tanggal-grid { 
                flex-direction: column; 
                gap: 15px; 
            }
            .tanggal-grid .divider { 
                height: 1px; 
                width: 100%;
                border-top: 1px dashed #d1d1d1; 
                border-left: none; 
            }
            .footer-grid { 
                grid-template-columns: auto 1fr 1.5fr; 
                gap: 15px; 
            }
            .footer-logo img { 
                max-height: 80px; 
            }
            .footer-col h5 { 
                font-size: 11px; 
                margin-bottom: 8px; 
            }
            .footer-col ul li, .footer-col p { 
                font-size: 9px; 
            }
            .footer-contact-item { 
                gap: 6px; 
                margin-bottom: 8px; 
            }
            .footer-contact-item img { 
                height: 12px; 
                margin-top: 1px; 
            }
        }

        @media (max-width: 480px) {
            .logo img { 
                max-height: 40px; 
            }
            nav ul { 
                gap: 10px; 
            }
            nav ul li a { 
                font-size: 9px; 
                border-bottom-width: 1px; 
            }
            .rincian-row { 
                flex-direction: column; 
                border-bottom: 1px dashed #f0f0f0; 
                padding-bottom: 8px; 
            }
            .rincian-row:last-child { 
                border-bottom: none; 
                padding-bottom: 0; 
            }
            .rincian-row.bold .value { 
                text-align: left; 
                margin-top: 5px; 
            }
            .footer-grid { 
                grid-template-columns: 20% 35% 45%; 
                gap: 10px; 
            }
            .footer-logo img { 
                max-height: 50px; 
            }
            .footer-col h5 { 
                font-size: 9px; 
                margin-bottom: 5px; 
            }
            .footer-col ul li, .footer-col p { 
                font-size: 7.5px; 
            }
            .footer-contact-item { 
                gap: 4px; 
                margin-bottom: 5px; 
            }
            .footer-contact-item img { 
                height: 10px; 
                margin-top: 0; 
            }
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
                    <li><a href="RESERVASI.php" class="active">Reservasi</a></li>
                    <li><a href="../AKUN/AKUN.php">Akun</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="page-content container">
        <div class="page-title">
            <a href="RESERVASI.php" title="Kembali">←</a>
            <span>Detail Reservasi Yang Kamu Buat</span>
        </div>

        <div class="payment-container">
            <div class="detail-card">

                <div class="status-header">
                    <div>
                        <div class="kode-reservasi"><?php echo htmlspecialchars($kode_reservasi); ?></div>
                        <?php if ($dipesan_pada): ?>
                        <div class="dipesan-pada">
                            Dipesan Pada <?php echo tanggal_indo($dipesan_pada); ?> - <?php echo date('H.i', strtotime($dipesan_pada)); ?> WIB
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($teks_status_atas); ?></div>
                </div>

                <div class="section-label">Informasi Kamar</div>
                <div class="section-box">
                    <div class="kamar-row">
                        <img src="<?php echo htmlspecialchars($foto_kamar); ?>" alt="<?php echo htmlspecialchars($nama_kamar); ?>">
                        <div class="kamar-info">
                            <h3><?php echo htmlspecialchars($nama_kamar); ?></h3>
                            <div class="sub">
                                <?php echo htmlspecialchars($deskripsi_kamar); ?>
                            </div>
                            <div class="total-label">Total</div>
                            <div class="total-harga">Rp. <?php echo number_format($harga_per_malam, 0, ',', '.'); ?><span>/malam</span></div>
                        </div>

                        <?php 
                        // KOTAK PEMBAYARAN DI KANAN SEJAJAR DENGAN KAMAR (BERSIH TANPA BACKGROUND)
                        if (empty($bukti_tf) && $badge_class !== 'badge-dibatalkan'): 
                        ?>
                        <div class="payment-side-box">
                            <?php 
                            // FIX: gunakan $metode_bayar yang sudah dihitung dengan fallback di atas
                            // (sebelumnya di sini membaca $reservasi['metode'] yang tidak pernah ada
                            // di hasil query, sehingga selalu kosong dan QRIS tidak pernah muncul).
                            $metode = strtolower(trim($metode_bayar)); 

                            // KONDISI 1: JIKA USER PILIH QRIS -> MUNCUL FOTO QR.jpeg
                            if (strpos($metode, 'qris') !== false): ?>
                                <img src="../QR.jpeg" alt="QRIS" style="width: 130px; border-radius: 4px; display: inline-block;">
                            
                            <?php 
                            // KONDISI 2: JIKA USER PILIH TRANSFER BANK -> HANYA MUNCUL LOGO BCA DAN NOREK
                            else: ?>
                                <div style="width: 100%; text-align: center;">
                                    <img src="../bca.png" alt="Bank BCA" style="max-height: 50px; width: auto; display: inline-block; margin-bottom: 8px;">
                                    <span style="font-size: 22px; font-weight: 800; color: #111; font-family: 'Montserrat', sans-serif; display: block;">8670835015</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>

                <div class="section-label">Tanggal Menginap</div>
                <div class="section-box">
                    <div class="tanggal-grid">
                        <div>
                            <div class="label">Check-In</div>
                            <div class="value">
                                <svg class="icon-cal" viewBox="0 0 24 24" fill="none" stroke="#4a2820" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M9 16l2 2 4-4"/></svg>
                                <?php echo $check_in; ?>
                            </div>
                        </div>
                        <div class="divider"></div>
                        <div>
                            <div class="label">Check-Out</div>
                            <div class="value">
                                <svg class="icon-cal" viewBox="0 0 24 24" fill="none" stroke="#4a2820" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M9 16l2 2 4-4"/></svg>
                                <?php echo $check_out; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section-label">Rincian Biaya</div>
                <div class="rincian-box">
                    <div class="rincian-row">
                        <span>Harga Kamar <span class="label-sub">(1 kamar x <?php echo $jumlah_malam; ?> malam)</span></span>
                        <span>Rp. <?php echo number_format($total_kamar, 0, ',', '.'); ?></span>
                    </div>
                    <?php if ($diskon > 0): ?>
                    <div class="rincian-row diskon">
                        <span>Diskon (<?php echo $persen_diskon * 100; ?>%)</span>
                        <span>- Rp. <?php echo number_format($diskon, 0, ',', '.'); ?></span>
                    </div>
                    <?php endif; ?>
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
                        <span class="value">Rp. <?php echo number_format($total_tagihan, 0, ',', '.'); ?></span>
                    </div>
                    <div class="rincian-row bold">
                        <span>Metode Pembayaran</span>
                        <span class="value"><?php echo htmlspecialchars($metode_bayar); ?></span>
                    </div>
                    <div class="rincian-row bold">
                        <span>Status Bayar</span>
                        <span class="badge <?php echo $badge_class_bayar; ?>"><?php echo htmlspecialchars($teks_status_bawah); ?></span>
                    </div>

                    <?php if (empty($bukti_tf) && $badge_class !== 'badge-dibatalkan'): ?>
                        <div class="rincian-divider"></div>
                        
                        <div class="alert-timer">
                            Sisa waktu pembayaran: <strong id="countdown-timer">Menghitung...</strong>
                        </div>

                        <form action="" method="POST" enctype="multipart/form-data" style="margin-top: 15px; display: flex; flex-direction: column; gap: 10px;">
                            <label for="bukti_transfer" style="font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 700; color: #111;">Upload Bukti Transfer</label>
                            
                            <input type="file" name="bukti_transfer" id="bukti_transfer" accept="image/png, image/jpeg, image/jpg" required style="padding: 10px; border: 1px dashed #c0c0c0; border-radius: 6px; font-size: 13px; background-color: #fafafa; cursor: pointer;">
                            <small style="color: red; font-size: 11px; margin-top: -5px; display: block;">* Upload foto maksimal berukuran 2Mb</small>
                            
                            <button type="submit" name="submit_bukti" style="background: #5c3d2e; color: white; padding: 12px; border-radius: 6px; font-weight: 600; border: none; cursor: pointer; font-family: 'Montserrat', sans-serif; transition: 0.3s;">Kirim Bukti Transfer</button>
                        </form>
                    <?php endif; ?>
                    
                    <?php 
                    $cek_status = strtolower($status ?? '');
                    if (strpos($cek_status, 'selesai') !== false || strpos($cek_status, 'dikonfirmasi') !== false || strpos($cek_status, 'batal') !== false): 
                    ?>
                        <div class="rincian-divider"></div>
                        <div class="rincian-row" style="justify-content: flex-end; margin-top: 15px;">
                            <a href="REVIEW.php?id_kamar=<?php echo $reservasi['id_kamar']; ?>" style="display: inline-block; background: #5c3d2e; color: white; padding: 10px 22px; border-radius: 6px; text-decoration: none; font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 13px; text-align: center; transition: background 0.2s;">Tulis Ulasan Kamar</a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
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

    <?php if ($popup_data): ?>
    <div class="popup-overlay" id="customPopup">
        <div class="popup-card">
            <div class="popup-title"><?php echo htmlspecialchars($popup_data['title']); ?></div>
            <div class="popup-text"><?php echo htmlspecialchars($popup_data['msg']); ?></div>
            
            <?php if ($popup_data['redirect'] == 'RELOAD'): ?>
                <button type="button" class="popup-btn" onclick="window.location.href = window.location.pathname + window.location.search;">OK</button>
            <?php elseif ($popup_data['redirect'] != ''): ?>
                <button type="button" class="popup-btn" onclick="window.location.href='<?php echo $popup_data['redirect']; ?>';">OK</button>
            <?php else: ?>
                <button type="button" class="popup-btn" onclick="document.getElementById('customPopup').style.display='none';">Mengerti</button>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (empty($bukti_tf) && $badge_class !== 'badge-dibatalkan'): ?>
    <script>
        var countDownDate = <?php echo $waktu_kadaluarsa * 1000; ?>;

        var x = setInterval(function() {
            var now = new Date().getTime();
            var distance = countDownDate - now;

            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);

            var timerElement = document.getElementById("countdown-timer");
            if(timerElement) {
                timerElement.innerHTML = minutes + " menit " + seconds + " detik";
            }

            if (distance < 0) {
                clearInterval(x);
                if(timerElement) {
                    timerElement.innerHTML = "WAKTU HABIS";
                }
                window.location.reload();
            }
        }, 1000);
    </script>
    <?php endif; ?>

</body>
</html>