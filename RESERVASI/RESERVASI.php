<?php
session_start();
date_default_timezone_set('Asia/Jakarta'); 
include '../KONEKSI.php';


$is_logged_in = isset($_SESSION['user_id']);
if (!$is_logged_in) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location.href='LOGIN.php';</script>";
    exit;
}

$id_user = $_SESSION['user_id'];


$batas_waktu = date('Y-m-d H:i:s', time() - 1800); 

$sql_auto_cancel = "UPDATE reservasi 
                    SET status = 'Dibatalkan' 
                    WHERE id_user = $id_user 
                    AND (LOWER(TRIM(status)) = 'menunggu' OR LOWER(TRIM(status)) = 'booking' OR status IS NULL OR TRIM(status) = '') 
                    AND tanggal_pesan <= '$batas_waktu'";
$conn->query($sql_auto_cancel);




$filter_status = isset($_GET['status']) ? $_GET['status'] : 'Semua';


$where_clause = "r.id_user = $id_user";
if ($filter_status == 'Selesai') {
    
    $where_clause .= " AND NOT (LOWER(TRIM(r.status)) = 'booking' OR LOWER(TRIM(r.status)) = 'menunggu' OR r.status IS NULL OR TRIM(r.status) = '')";
    $where_clause .= " AND NOT (LOWER(TRIM(r.status)) = 'batal' OR LOWER(TRIM(r.status)) = 'dibatalkan')";
} elseif ($filter_status == 'Menunggu') {
    
    $where_clause .= " AND (LOWER(TRIM(r.status)) = 'booking' OR LOWER(TRIM(r.status)) = 'menunggu' OR r.status IS NULL OR TRIM(r.status) = '')";
} elseif ($filter_status == 'Dibatalkan') {
    
    $where_clause .= " AND (LOWER(TRIM(r.status)) = 'batal' OR LOWER(TRIM(r.status)) = 'dibatalkan')";
}


$query_riwayat = $conn->query("
    SELECT r.*, k.nama_kamar, k.foto, 
           p.status AS status_bayar
    FROM reservasi r 
    JOIN kamar k ON r.id_kamar = k.id_kamar 
    LEFT JOIN pembayaran p ON p.id_reservasi = r.id_reservasi
    WHERE $where_clause 
    ORDER BY r.id_reservasi DESC
");


function format_tanggal_indo($tanggal) {
    if (!$tanggal || $tanggal == '0000-00-00') return '-';
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $pecahkan = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $pecahkan[2] . ' ' . $bulan[ (int)$pecahkan[1] ] . ' ' . $pecahkan[0];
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
    <title>Aliyyah Homestay - Reservasi</title>
    <style>
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #ffffff; overflow-x: hidden; width: 100%; }
        
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        img { max-width: 100%; height: auto; }

        
        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); border-bottom: 1px solid #eaeaea; }
        .header-content { display: flex; justify-content: space-between; align-items: center; min-height: 90px; transition: all 0.3s ease; }
        .logo img { max-height: 120px; width: auto; max-width: 100%; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; flex-wrap: nowrap; align-items: center; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        
        .page-content { padding: 40px 0 80px; width: 100%; }
        .page-title { font-family: 'Montserrat', sans-serif; font-size: 26px; font-weight: 800; color: #4a2820; margin-bottom: 30px; word-wrap: break-word; }
        
       
        .tabs-container { display: flex; justify-content: center; gap: 70px; margin: 0 auto 30px; position: relative; z-index: 2; max-width: 900px; width: 100%; }
        .tabs-container a { text-decoration: none; font-family: 'Montserrat', sans-serif; font-size: 15px; font-weight: 600; color: #666; padding-bottom: 15px; border-bottom: 3px solid transparent; transition: 0.2s; white-space: nowrap; }
        .tabs-container a:hover { color: #4a2820; }
        .tabs-container a.active { color: #4a2820; border-bottom-color: #4a2820; font-weight: 700; }

        
        .riwayat-wrapper { background: #fafafa; border-radius: 12px; padding: 40px; max-width: 900px; margin: 0 auto; display: flex; flex-direction: column; gap: 25px; border: 1px solid #f0f0f0; width: 100%; }
        .empty-state { text-align: center; color: #888; font-family: 'Montserrat', sans-serif; font-size: 15px; padding: 40px 0; width: 100%; }

       
        .card-riwayat { display: flex; background: #fff; padding: 22px; border-radius: 12px; gap: 25px; border: 1px solid #eaeaea; box-shadow: 0 4px 12px rgba(0,0,0,0.015); align-items: stretch; width: 100%; overflow: hidden; }
        .card-riwayat img.foto-kamar { width: 220px; max-width: 100%; height: 220px; object-fit: cover; border-radius: 8px; flex-shrink: 0; }
        
        .card-body { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 4px; flex-wrap: wrap; gap: 10px; width: 100%; }
        .kode-reservasi { font-family: 'Montserrat', sans-serif; font-size: 20px; font-weight: 800; color: #111; word-wrap: break-word; }
        
        
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 20px; font-family: 'Montserrat', sans-serif; font-size: 11px; font-weight: 700; white-space: nowrap; color: #fff; }
        .badge svg { width: 12px; height: 12px; flex-shrink: 0; }
        
        .badge-menunggu { background: #7dd3fc; color: #ffffff; }
        .badge-dibatalkan { background: #ef4444; color: #ffffff; }
        .badge-selesai { background: #4ade80; color: #ffffff; }

        .nama-kamar { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; color: #111; margin-bottom: 8px; word-wrap: break-word; }
        .teks-detail { font-size: 13px; color: #666; margin-bottom: 4px; word-wrap: break-word; }

        .card-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: auto; padding-top: 20px; flex-wrap: wrap; gap: 15px; width: 100%; }
        .total-label { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; color: #111; }
        
        
        .harga-box { text-align: right; min-width: 0; display: flex; flex-direction: column; align-items: flex-end; }
        .harga-value { font-family: 'Montserrat', sans-serif; font-size: 20px; font-weight: 800; color: #4a2820; margin-bottom: 12px; word-wrap: break-word; }
        
        .btn-detail { display: inline-block; background: #5c3d2e; color: #fff; padding: 10px 20px; border-radius: 6px; font-family: 'Montserrat', sans-serif; font-size: 12px; font-weight: 600; text-decoration: none; transition: 0.3s; text-align: center; white-space: nowrap; }
        .btn-detail:hover { background: #4a2820; }

        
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
            .logo img { max-height: 80px; }
            nav ul { gap: 25px; }
            nav ul li a { font-size: 14px; }
            
            .riwayat-wrapper { padding: 25px; }
            .tabs-container { gap: 35px; }
            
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
            
            .page-title { font-size: 20px; margin-bottom: 20px; text-align: center; }
            
            
            .tabs-container { gap: 15px; justify-content: flex-start; overflow-x: auto; padding: 0 10px 10px; -webkit-overflow-scrolling: touch; }
            .tabs-container a { font-size: 13px; padding-bottom: 8px; }
            
            .riwayat-wrapper { padding: 15px; gap: 20px; background: transparent; border: none; }
            
            
            .card-riwayat { flex-direction: column; align-items: center; padding: 20px 15px; text-align: center; }
            .card-riwayat img.foto-kamar { width: 100%; height: auto; max-height: 200px; }
            
            .card-header { flex-direction: column; align-items: center; gap: 8px; }
            .card-footer { flex-direction: column; align-items: center; gap: 10px; border-top: 1px dashed #eaeaea; }
            .harga-box { align-items: center; text-align: center; width: 100%; }
            .btn-detail { width: 100%; }
            
            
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
                    <li><a href="RESERVASI.php" class="active">Reservasi</a></li>
                    <li><a href="../AKUN/AKUN.php">Akun</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="page-content">
        <div class="container">
            <h2 class="page-title">Semua Kamar Yang Kamu Reservasi</h2>
            
            <div class="tabs-container">
                <a href="?status=Semua" class="<?= ($filter_status == 'Semua') ? 'active' : '' ?>">Semua</a>
                <a href="?status=Selesai" class="<?= ($filter_status == 'Selesai') ? 'active' : '' ?>">Selesai</a>
                <a href="?status=Menunggu" class="<?= ($filter_status == 'Menunggu') ? 'active' : '' ?>">Menunggu</a>
                <a href="?status=Dibatalkan" class="<?= ($filter_status == 'Dibatalkan') ? 'active' : '' ?>">Dibatalkan</a>
            </div>

            <div class="riwayat-wrapper">
                
                <?php 
                if ($query_riwayat && $query_riwayat->num_rows > 0) {
                    while ($row = $query_riwayat->fetch_assoc()) {
                        tampilkan_kartu_reservasi($row);
                    }
                } else {
                    echo "<div class='empty-state'>Belum ada reservasi dengan status <strong>" . htmlspecialchars($filter_status) . "</strong>.</div>";
                }

                
                function tampilkan_kartu_reservasi($row) {
                    
                    $status_reservasi = strtolower(trim($row['status']));
                    
                    if ($status_reservasi == 'booking' || $status_reservasi == 'menunggu' || $status_reservasi == '') {
                        $badge_class = 'badge-menunggu'; 
                        $teks_status = 'Menunggu';
                        $svg_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>';
                    } elseif ($status_reservasi == 'batal' || $status_reservasi == 'dibatalkan') {
                        $badge_class = 'badge-dibatalkan'; 
                        $teks_status = 'Dibatalkan';
                        $svg_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
                    } else { 
                        
                        $badge_class = 'badge-selesai'; 
                        $teks_status = 'Selesai';
                        $svg_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
                    }

                    $foto = (!empty($row['foto'])) ? '../' . $row['foto'] : '../uploads/default_kamar.jpg';
                    ?>
                    <div class="card-riwayat">
                        <img src="<?php echo htmlspecialchars($foto); ?>" alt="<?php echo htmlspecialchars($row['nama_kamar']); ?>" class="foto-kamar">
                        <div class="card-body">
                            
                            <div class="card-header">
                                <div class="kode-reservasi"><?php echo htmlspecialchars($row['kode_reservasi']); ?></div>
                                <div class="badge <?php echo $badge_class; ?>">
                                    <?php echo $svg_icon; ?> <?php echo htmlspecialchars($teks_status); ?>
                                </div>
                            </div>
                            
                            <div class="nama-kamar"><?php echo htmlspecialchars($row['nama_kamar']); ?></div>
                            <div class="teks-detail"><?php echo format_tanggal_indo($row['checkin']); ?> - <?php echo format_tanggal_indo($row['checkout']); ?></div>
                            <div class="teks-detail"><?php echo isset($row['lama_menginap']) ? $row['lama_menginap'] : 1; ?> Malam</div>
                            
                            <div class="card-footer">
                                <div class="total-label">Total</div>
                                <div class="harga-box">
                                    <div class="harga-value">Rp. <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></div>
                                    <a href="DETAIL_RESERVASI.php?id=<?php echo $row['id_reservasi']; ?>" class="btn-detail">Lihat Detail Reservasi</a>
                                </div>
                            </div>

                        </div>
                    </div>
                    <?php
                }
                ?>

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
                    <li><a href="RESERVASI.php">Reservasi</a></li>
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