<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: LOGIN.php"); exit(); }

include '../KONEKSI.php';


if (!isset($koneksi)) {
    if (isset($conn)) { $koneksi = $conn; }
    elseif (isset($db)) { $koneksi = $db; }
    elseif (isset($connect)) { $koneksi = $connect; }
    elseif (isset($link)) { $koneksi = $link; }
}

$user_id = $_SESSION['user_id'];
$notifications = [];


function tanggal_indo_waktu($tanggal_string) {
    if (empty($tanggal_string) || $tanggal_string == '0000-00-00 00:00:00') return 'Hari ini';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($tanggal_string);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y, H:i', $ts);
}

function tanggal_indo_saja($tanggal_string) {
    if (empty($tanggal_string) || $tanggal_string == '0000-00-00') return '';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($tanggal_string);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}


$notifications[] = [
    'title' => 'Registrasi Akun Berhasil',
    'time'  => 'Sistem Homestay',
    'body'  => 'Selamat datang di Aliyyah Homestay! Akun Anda telah berhasil terdaftar. Silakan lengkapi profil Anda untuk mempermudah proses reservasi.',
    'unread'=> false,
    'timestamp' => 0 // Akan selalu berada paling bawah
];


$query = "SELECT r.kode_reservasi, r.checkin, r.status AS status_reservasi,
                 p.status AS status_pembayaran, p.tanggal AS tgl_pembayaran,
                 k.nama_kamar
          FROM reservasi r
          JOIN kamar k ON r.id_kamar = k.id_kamar
          LEFT JOIN pembayaran p ON r.id_reservasi = p.id_reservasi
          WHERE r.id_user = ?";

$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $nama_kamar = $row['nama_kamar'];
        $checkin = tanggal_indo_saja($row['checkin']);
        $kode = $row['kode_reservasi'];
        
        
        $waktu_acuan = !empty($row['tgl_pembayaran']) ? $row['tgl_pembayaran'] : date('Y-m-d H:i:s');
        $ts_acuan = strtotime($waktu_acuan);

        
        $notifications[] = [
            'title' => "Reservasi Dibuat ($kode)",
            'time'  => tanggal_indo_waktu($waktu_acuan),
            'body'  => "Reservasi Anda untuk $nama_kamar pada tanggal $checkin berhasil dibuat. Silakan segera selesaikan pembayaran Anda.",
            'unread'=> false,
            'timestamp' => $ts_acuan - 10 
        ];

        
        if (!empty($row['status_pembayaran'])) {
            $status_pembayaran = strtolower($row['status_pembayaran']);
            $waktu_bayar = tanggal_indo_waktu($waktu_acuan);

            if ($status_pembayaran == 'selesai') {
                $notifications[] = [
                    'title' => 'Pembayaran Berhasil Dikonfirmasi!',
                    'time'  => $waktu_bayar,
                    'body'  => "Reservasi Anda untuk $nama_kamar pada tanggal $checkin telah dikonfirmasi. Selamat menikmati pengalaman menginap nyaman seperti di rumah sendiri!",
                    'unread'=> true,
                    'timestamp' => $ts_acuan
                ];
            } elseif (strpos($status_pembayaran, 'menunggu') !== false) {
                $notifications[] = [
                    'title' => "Pembayaran Sedang Diverifikasi",
                    'time'  => $waktu_bayar,
                    'body'  => "Pembayaran untuk reservasi $kode sedang dalam tahap pengecekan. Kami akan memberitahu Anda setelah diverifikasi.",
                    'unread'=> true,
                    'timestamp' => $ts_acuan
                ];
            }
        }

       
        $status_reservasi = strtolower($row['status_reservasi']);
        if (strpos($status_reservasi, 'batal') !== false) {
            $notifications[] = [
                'title' => "Reservasi Dibatalkan ($kode)",
                'time'  => tanggal_indo_waktu($waktu_acuan),
                'body'  => "Mohon maaf, reservasi Anda untuk $nama_kamar telah dibatalkan.",
                'unread'=> true,
                'timestamp' => $ts_acuan + 10
            ];
        }
    }
}


usort($notifications, function($a, $b) {
    return $b['timestamp'] <=> $a['timestamp'];
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - Aliyyah Homestay</title>
    <style>
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #fafafa; min-height: 100vh; display: flex; flex-direction: column; overflow-x: hidden; width: 100%; }
        
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; box-sizing: border-box; flex: 1; }
        img { max-width: 100%; height: auto; }

        
        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); border-bottom: 1px solid #eaeaea; }
        .header-content { display: flex; justify-content: space-between; align-items: center; min-height: 90px; transition: all 0.3s ease; }
        .logo img { max-height: 80px; width: auto; max-width: 100%; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; flex-shrink: 0; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; flex-wrap: nowrap; align-items: center; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        
        .noti-container { width: 100%; max-width: 700px; margin: 40px auto; background: #ffffff; padding: 30px; box-sizing: border-box; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); border: 1px solid #eaeaea; }
        .page-title { font-size: 24px; color: #4a2820; font-weight: 700; margin-bottom: 30px; text-align: center; word-wrap: break-word; }
        
        .noti-item { padding: 20px; border-left: 4px solid #b85c38; background-color: #fcfbfa; margin-bottom: 15px; border-radius: 0 8px 8px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.02); word-wrap: break-word; overflow-wrap: break-word; }
        .noti-item.unread { border-left-color: #4a2820; background-color: #fff9f6; }
        
        .noti-header { display: flex; justify-content: space-between; margin-bottom: 8px; flex-wrap: wrap; gap: 8px; }
        .noti-title { font-weight: 600; color: #333; font-size: 15px; }
        .noti-time { font-size: 12px; color: #999; white-space: nowrap; }
        .noti-body { font-size: 14px; color: #555; line-height: 1.5; }

        .btn-back { display: inline-block; margin-top: 20px; padding: 12px 24px; background-color: #5c2d22; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; transition: background-color 0.3s; text-align: center; }
        .btn-back:hover { background-color: #4a2820; }

        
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

       
        @media (max-width: 992px) { 
            .container { padding: 0 20px; }
            .header-content { min-height: 70px; padding: 10px 0; }
            nav ul { gap: 25px; }
            nav ul li a { font-size: 14px; }
            
            .footer-grid { grid-template-columns: auto 1fr 1.5fr; gap: 25px; }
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
            
            .noti-container { margin: 30px auto; padding: 20px 15px; }
            .page-title { font-size: 22px; margin-bottom: 20px; }
            
           
            .footer-grid { grid-template-columns: auto 1fr 1.5fr; gap: 15px; }
            .footer-logo img { max-height: 80px; }
            .footer-col h5 { font-size: 11px; margin-bottom: 8px; }
            .footer-col ul li, .footer-col p { font-size: 9px; }
            .footer-contact-item { gap: 6px; margin-bottom: 8px; }
            .footer-contact-item img { height: 12px; margin-top: 1px; }
        }

        @media (max-width: 480px) { 
            .logo img { max-height: 40px; }
            nav ul { gap: 10px; }
            nav ul li a { font-size: 9px; border-bottom-width: 1px; }
            
            .noti-container { margin: 20px auto; padding: 15px 12px; }
            .page-title { font-size: 20px; }
            .noti-item { padding: 15px; margin-bottom: 12px; }
            .noti-title { font-size: 14px; }
            .noti-body { font-size: 13px; }
            .btn-back { width: 100%; display: block; padding: 14px; font-size: 14px; }

            
            .footer-grid { grid-template-columns: 20% 35% 45%; gap: 10px; }
            .footer-logo img { max-height: 50px; }
            .footer-col h5 { font-size: 9px; margin-bottom: 5px; }
            .footer-col ul li, .footer-col p { font-size: 7.5px; }
            .footer-contact-item { gap: 4px; margin-bottom: 5px; }
            .footer-contact-item img { height: 10px; margin-top: 0; }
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
                    <li><a href="../RESERVASI/RESERVASI.php">Reservasi</a></li>
                    <li><a href="AKUN.php" class="active">Akun</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="noti-container">
            <h2 class="page-title">Notifikasi</h2>
            
            <?php 
            
            foreach ($notifications as $noti): 
            ?>
                <div class="noti-item <?php echo $noti['unread'] ? 'unread' : ''; ?>">
                    <div class="noti-header">
                        <span class="noti-title"><?php echo htmlspecialchars($noti['title']); ?></span>
                        <span class="noti-time"><?php echo htmlspecialchars($noti['time']); ?></span>
                    </div>
                    <p class="noti-body"><?php echo htmlspecialchars($noti['body']); ?></p>
                </div>
            <?php endforeach; ?>

            <a href="AKUN.php" class="btn-back">Kembali ke Akun</a>
        </div>
    </div>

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
</body>
</html>