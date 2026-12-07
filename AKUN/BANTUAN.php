<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../LOGIN.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bantuan - Aliyyah Homestay</title>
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

        
        .help-wrapper { padding: 40px 0; width: 100%; display: flex; justify-content: center; }
        .help-container { width: 100%; max-width: 800px; background: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); border: 1px solid #eaeaea; box-sizing: border-box; }
        .page-title { font-family: 'Montserrat', sans-serif; font-size: 24px; color: #4a2820; font-weight: 700; margin-bottom: 30px; text-align: center; word-wrap: break-word; }
        
        .faq-item { margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; word-wrap: break-word; overflow-wrap: break-word; }
        .faq-question { font-size: 16px; font-weight: 600; color: #4a2820; margin-bottom: 8px; cursor: default; line-height: 1.4; }
        .faq-answer { font-size: 14px; color: #555; line-height: 1.6; }

        .btn-back { display: inline-block; margin-top: 10px; padding: 12px 24px; background-color: #5c2d22; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; transition: background-color 0.3s; text-align: center; }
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
            .logo img { max-height: 80px; }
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
            
            .help-wrapper { padding: 30px 10px; }
            .help-container { padding: 30px 20px; }
            .page-title { font-size: 22px; margin-bottom: 25px; }
            
            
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
            
            .help-wrapper { padding: 20px 0; }
            .help-container { padding: 20px 15px; border-radius: 8px; }
            .page-title { font-size: 20px; }
            
            .faq-question { font-size: 15px; }
            .faq-answer { font-size: 13px; }
            .btn-back { display: block; width: 100%; padding: 14px; font-size: 14px; }

            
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

    <main class="help-wrapper">
        <div class="container">
            <div class="help-container">
                <h2 class="page-title">Pusat Bantuan (FAQ)</h2>
                
                <div class="faq-item">
                    <h4 class="faq-question">Bagaimana cara memesan kamar di Aliyyah Homestay?</h4>
                    <p class="faq-answer">Anda harus masuk (login) terlebih dahulu, lalu pilih menu 'Reservasi', tentukan jenis kamar beserta tanggal menginap, kemudian unggah bukti pembayaran Anda.</p>
                </div>

                <div class="faq-item">
                    <h4 class="faq-question">Kapan batas waktu check-in dan check-out?</h4>
                    <p class="faq-answer">Waktu standar untuk melakukan check-in dimulai pukul 14:00 WIB, sedangkan batas maksimal waktu check-out adalah pukul 12:00 WIB hari berikutnya.</p>
                </div>

                <div class="faq-item">
                    <h4 class="faq-question">Apakah saya bisa membatalkan reservasi kamar?</h4>
                    <p class="faq-answer">Pembatalan dapat dilakukan maksimal H-2 sebelum tanggal menginap dengan menghubungi kontak admin WhatsApp yang tertera di bagian bawah website.</p>
                </div>

                <a href="AKUN.php?page=akun" class="btn-back">Kembali ke Akun</a>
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
</body>
</html>