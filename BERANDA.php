<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mogra&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&family=Mogra&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aliyyah Homestay - Beranda</title>
    <style>
        /* --- GENERAL STYLES & RESET --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        html, body {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            overflow-x: hidden;
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #fafafa;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            padding: 0 40px;
            margin: 0 auto;
        }

        img { max-width: 100%; height: auto; }

        .text-center {
            text-align: center;
        }

        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
        .header-content { display: flex; justify-content: space-between; align-items: center; height: 90px; transition: all 0.3s ease; }
        .logo img { height: 120px; width: auto; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }

        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        .hero-section {
            width: 100%;
            max-height: 550px;
            overflow: hidden;
            position: relative;
        }

        .hero-image {
            width: 100%;
            height: 550px;
            object-fit: cover;
            display: block;
            max-width: 100%;
            transition: all 0.3s ease;
        }

        .tentang-kami-box {
            background-color: #ffffff;
            border-radius: 30px 30px 0 0;
            margin-top: -60px;
            position: relative;
            z-index: 20;
            padding: 50px 60px 20px 60px;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.03);
            text-align: center;
            transition: all 0.3s ease;
            width: 100%;
        }

        .section-header-icon {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            max-width: 100%;
        }

        .section-header-icon img {
            height: 70px; 
            width: auto;
            max-width: 100%;
            object-fit: contain;
            margin-right: -20px;
            transition: all 0.3s ease;
        }

        .section-title {
            font-size: 28px;
            color: #5c3d2e;
            font-weight: 700;
            margin-bottom: 0;
            letter-spacing: 0.5px;
            word-wrap: break-word;
        }

        .section-desc {
            font-size: 16px;
            color: #444444;
            line-height: 1.9;
            max-width: 950px;
            margin: 0 auto;
            text-align: center;
            word-wrap: break-word;
        }

        .line-divider {
            width: 100%;
            height: 1px;
            background-color: #e8e8e8;
            margin: 50px 0;
        }

        .visi-misi-section {
            padding: 20px 0;
            width: 100%;
        }

        .visi-misi-section h3 {
            font-size: 24px;
            color: #5c3d2e;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .visi-misi-section p {
            font-size: 16px;
            color: #444444;
            max-width: 800px;
            margin: 0 auto 40px auto;
            line-height: 1.8;
            word-wrap: break-word;
        }

        .misi-list {
            list-style: none;
            display: inline-block;
            text-align: left;
            margin: 0 auto 40px auto;
            max-width: 100%;
        }

        .misi-list li {
            font-size: 16px;
            color: #444444;
            margin-bottom: 12px;
            position: relative;
            padding-left: 25px;
            word-wrap: break-word;
        }

        .misi-list li::before {
            content: "•";
            color: #b85c38;
            font-weight: bold;
            font-size: 22px;
            position: absolute;
            left: 0;
            top: -4px;
        }

        .slogan-box {
            background-color: #ffffff;
            padding: 30px 40px; 
            margin: 50px auto;
            max-width: 750px;
            width: 100%;
            text-align: center;
            border-top: 1px solid #333333;
            border-bottom: 1px solid #333333;
            border-left: none;
            border-right: none; 
            border-radius: 50px; 
            box-shadow: none; 
            transition: all 0.3s ease;
        }

        .slogan-box p {
            font-family: 'Montserrat', sans-serif;
            font-size: 15px;
            color: #333333; 
            font-weight: 500; 
            margin-bottom: 5px;
            letter-spacing: 0.3px;
            word-wrap: break-word;
        }

        .slogan-box h4 {
            font-family: 'Mogra', serif, system-ui;
            font-size: 28px; 
            color: #4a2820; 
            font-style: italic; 
            font-weight: 400; 
            margin: 12px 0;
            letter-spacing: 0.5px;
            text-shadow: none;
            word-wrap: break-word;
        }

        .fasilitas-grid {
            display: flex;
            justify-content: center;
            gap: 60px;
            margin: 40px 0 50px 0;
            flex-wrap: wrap;
            transition: all 0.3s ease;
            width: 100%;
        }

        .fasilitas-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 110px;
        }

        .fasilitas-item img {
            height: 45px;
            width: auto;
            max-width: 100%;
            margin-bottom: 15px;
            object-fit: contain;
        }

        .fasilitas-item p {
            font-size: 15px;
            color: #333333;
            font-weight: 600;
        }

        h2.section-title {
            color: #000000; 
        }

        .gallery-row, .gallery-kamar-row {
            display: grid;
            gap: 20px;
            margin-top: 40px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            padding-bottom: 15px;
            scroll-behavior: smooth;
            width: 100%;
        }

        .gallery-row {
            grid-template-columns: repeat(6, calc(33.333% - 14px)); 
        }

        .gallery-kamar-row {
            grid-template-columns: repeat(5, calc(33.333% - 14px)); 
        }

        .gallery-row::-webkit-scrollbar, .gallery-kamar-row::-webkit-scrollbar {
            height: 6px;
        }
        .gallery-row::-webkit-scrollbar-thumb, .gallery-kamar-row::-webkit-scrollbar-thumb {
            background: #b85c38;
            border-radius: 10px;
        }
        .gallery-row::-webkit-scrollbar-track, .gallery-kamar-row::-webkit-scrollbar-track {
            background: #e8e8e8;
            border-radius: 10px;
        }

        .gallery-row img, .gallery-kamar-row img {
            width: 100%;
            max-width: 100%;
            height: 260px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            scroll-snap-align: start;
            transition: all 0.3s ease;
        }

        .hubungi-section {
            padding-bottom: 40px;
            width: 100%;
        }

        .hubungi-section > p {
            font-size: 16px;
            color: #555555;
            margin-bottom: 50px;
        }

        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            max-width: 1000px;
            margin: 0 auto;
            transition: all 0.3s ease;
            width: 100%;
        }

        .map-wrapper {
            width: 100%;
            min-height: 400px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            border: 1px solid #e8e8e8;
        }

        .map-wrapper iframe {
            width: 100%;
            height: 100%;
            border: none;
            max-width: 100%;
        }

        .contact-details {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 20px;
            width: 100%;
        }

        .contact-item {
            display: flex;
            flex-direction: row;
            align-items: center;
            text-align: left;
            background: #ffffff;
            padding: 20px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            text-decoration: none;
            color: inherit;
            gap: 20px;
            max-width: 100%;
        }

        .contact-item:hover {
            cursor: default;
        }

        .contact-item img {
            height: 40px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            flex-shrink: 0;
        }

        .contact-item p {
            font-size: 15px;
            color: #333333;
            line-height: 1.6;
            margin: 0;
            word-wrap: break-word;
        }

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
        
        .footer-col p { 
            margin-bottom: 0; 
            color: #dfd5d2; 
            font-size: 14px; 
            transition: color 0.2s; 
            word-wrap: break-word; 
        }
        .footer-contact-item { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px; text-decoration: none; }
        a.footer-contact-item:hover p { color: #ffffff; }
        .footer-contact-item img { height: 16px; width: auto; object-fit: contain; flex-shrink: 0; margin-top: 3px; max-width: 100%; }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 20px; box-sizing: border-box; }
        .modal-card { background: white; padding: 40px 30px; border-radius: 12px; max-width: 420px; width: 100%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.15); box-sizing: border-box; }
        .modal-card h3 { font-family: 'Montserrat', sans-serif; color: #4a2820; font-size: 20px; font-weight: 700; margin-bottom: 10px; word-wrap: break-word; }
        .modal-card p { font-size: 13.5px; color: #555; margin-bottom: 25px; line-height: 1.5; word-wrap: break-word; }
        
        .error-icon-wrapper { width: 70px; height: 70px; border-radius: 50%; background: #fce8e6; border: 3px solid #f5c2bc; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; flex-shrink: 0; }
        .error-icon-wrapper svg { width: 35px; height: 35px; color: #a83232; }

        .btn-submit { width: 100%; padding: 16px; background-color: #5c2d22; color: #ffffff; border: none; border-radius: 8px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 15px; margin-bottom: 0; display: block; font-family: 'Montserrat', sans-serif; letter-spacing: 0.5px; box-sizing: border-box; }
        .btn-submit:hover { background-color: #4a2820; }

        @media (max-width: 992px) { /* Mode Tablet */
            .container { padding: 0 20px; }

            .header-content { flex-direction: row; height: 75px; }
            .logo img { height: 80px; }
            nav ul { gap: 20px; }
            nav ul li a { font-size: 15px; }

            .contact-container { grid-template-columns: 1fr; } 
            
            .footer-grid { grid-template-columns: auto 1fr 1fr; gap: 20px; }
            .footer-logo img { height: 120px; }
        }

        @media (max-width: 768px) { /* Mode HP / Mobile */
            .container { padding: 0 10px; }

            .header-content { flex-direction: row; height: 60px; padding: 0 10px; justify-content: space-between; }
            .logo img { height: 50px; }
            nav ul { gap: 12px; flex-wrap: nowrap; } 
            nav ul li a { font-size: 12px; padding-bottom: 2px; }
            
            .hero-section { max-height: 350px; }
            .hero-image { height: 350px; }
            .tentang-kami-box { margin-top: -30px; padding: 30px 20px; border-radius: 20px 20px 0 0; }
            .section-header-icon img { height: 50px; margin-right: -10px; }
            .section-title { font-size: 24px; }
            .slogan-box { padding: 20px; border-radius: 25px; margin: 30px auto; }
            .slogan-box h4 { font-size: 22px; }
            .fasilitas-grid { gap: 20px; margin: 30px 0; }
            
            .gallery-row { grid-template-columns: repeat(6, calc(50% - 10px)); }
            .gallery-kamar-row { grid-template-columns: repeat(5, calc(50% - 10px)); }
            .map-wrapper { min-height: 300px; }
            
            .footer-grid { grid-template-columns: 25% 35% 40%; gap: 10px; padding: 10px 0; text-align: left; }
            .footer-logo { height: auto; justify-content: flex-start; }
            .footer-logo img { height: 70px; max-width: 100%; object-fit: contain; }
            .footer-col h5 { font-size: 11px; margin-bottom: 8px; }
            .footer-col ul li { font-size: 10px; margin-bottom: 4px; }
            .footer-contact-item { gap: 6px; margin-bottom: 6px; align-items: flex-start; }
            .footer-contact-item img { height: 14px; margin-top: 1px; }
            .footer-contact-item p { font-size: 9px; line-height: 1.4; }
        }

        @media (max-width: 480px) { /* Mode Layar HP Sangat Kecil */
            nav ul { gap: 8px; }
            nav ul li a { font-size: 10px; }
            .logo img { height: 40px; }

            .hero-section { max-height: 250px; }
            .hero-image { height: 250px; }
            .section-desc, .visi-misi-section p, .misi-list li { font-size: 13px; }
            
            .gallery-row { grid-template-columns: repeat(6, calc(85% - 10px)); }
            .gallery-kamar-row { grid-template-columns: repeat(5, calc(85% - 10px)); }
            .contact-item { flex-direction: column; text-align: center; gap: 10px; padding: 15px; }
            .fasilitas-item { width: 80px; }
            .fasilitas-item img { height: 36px; margin-bottom: 10px; }
            .fasilitas-item p { font-size: 13px; }
            .section-header-icon img { height: 40px; }
            .map-wrapper { min-height: 220px; }

            .footer-grid { gap: 5px; grid-template-columns: 25% 33% 42%; }
            .footer-logo img { height: 50px; }
            .footer-col h5 { font-size: 9px; margin-bottom: 5px; }
            .footer-col ul li { font-size: 8px; }
            .footer-contact-item p { font-size: 7.5px; }
            .footer-contact-item img { height: 10px; }
        }
    </style>
</head>
<body>

    <div style="width: 100%; background-color: #ffffff;">

        <header>
            <div class="container header-content">
                <div class="logo">
                    <img src="lg.png" alt="Aliyyah Homestay">
                </div>
                <nav>
                    <ul>
                        <li><a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?> class="active">Beranda</a></li>
                        <li><a href="<?php echo $is_logged_in ? 'KAMAR/KAMAR.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kamar</a></li>
                        <li><a href="<?php echo $is_logged_in ? 'RESERVASI/RESERVASI.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Reservasi</a></li>
                        <?php if ($is_logged_in): ?>
                            <li><a href="AKUN/AKUN.php">Akun</a></li>
                        <?php else: ?>
                            <li><a href="LOGIN.php">Login</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </header>

        <section class="hero-section">
            <img src="ahs.jpg" alt="Aliyyah Homestay Exterior" class="hero-image">
        </section>

        <section class="container">
            <div class="tentang-kami-box text-center">
                <div class="section-header-icon">
                    <img src="hm.jpg" alt="Tentang Kami Icon">
                    <h2 class="section-title">Tentang Kami</h2>
                </div>
                <p class="section-desc">
                    Awalnya Aliyyah Homestay rumah pribadi yang kemudian dikembangkan menjadi tempat penginapan, Aliyyah Homestay menghadirkan suasana menginap yang tenang dengan pemandangan kebun dan area hijau yang memberikan kenyamanan bagi para tamu. Aliyyah Homestay lokasinya strategis dan mudah untuk menuju jalan utama, pusat perbelanjaan, tempat wisata, dan berbagai fasilitas umum lainnya.
                </p>
                <div class="line-divider"></div>
            </div>
        </section>

        <section class="visi-misi-section container text-center">
            <h3>Visi</h3>
            <p>Menjadi homestay pilihan utama yang mengutamakan kualitas pelayanan yang nyaman, aman, dan berkesan dengan menjunjung nilai kearifan lokal hingga menyentuh hati pelanggan.</p>
            
            <h3>Misi</h3>
            <div style="text-align: center;">
                <ul class="misi-list">
                    <li>Menyediakan pelayanan penyediaan yang ramah dan solutif.</li>
                    <li>Menyediakan informasi yang jelas and kompeten.</li>
                    <li>Meningkatkan nilai mutu kepuasan pelanggan.</li>
                </ul>
            </div>

            <div class="slogan-box">
                <p>Aliyyah Homestay berkomitmen penuh memberikan pelayanan serta</p>
                <h4>"Nyaman seperti di Rumah Sendiri"</h4>
                <p>melalui pelayanan prima, ramah, mengutamakan kenyamanan.</p>
            </div>
            <div class="line-divider"></div>
        </section>

        <section class="container text-center">
            <h2 class="section-title">Fasilitas Kami</h2>
            <div class="fasilitas-grid">
                <div class="fasilitas-item">
                    <img src="wf.png" alt="WiFi">
                    <p>WiFi</p>
                </div>
                <div class="fasilitas-item">
                    <img src="ac.png" alt="AC">
                    <p>AC</p>
                </div>
                <div class="fasilitas-item">
                    <img src="tv.png" alt="TV">
                    <p>TV</p>
                </div>
                <div class="fasilitas-item">
                    <img src="dpr.png" alt="Dapur">
                    <p>Dapur</p>
                </div>
                <div class="fasilitas-item">
                    <img src="mbl.png" alt="Area Outdoor">
                    <p>Area Parkir</p>
                </div>
            </div>
            
            <div class="gallery-row">
                <img src="1.jpeg" alt="Outdoor Teras">
                <img src="2.jpeg" alt="Ruang Tamu">
                <img src="3.jpeg" alt="Halaman Samping">
                <img src="4.jpeg" alt="Ruang Tamu2">
                <img src="5.jpeg" alt="Dapur">
                <img src="6.jpeg" alt="Kamar Mandi">
            </div>
            <div class="line-divider"></div>
        </section>

        <section class="container text-center">
            <h2 class="section-title">Galeri Foto Kamar</h2>
            <div class="gallery-kamar-row">
                <img src="km1.jpg" alt="Kamar 1">
                <img src="km2.jpg" alt="Kamar 2">
                <img src="km3.jpg" alt="Kamar 3">
                <img src="km4.jpg" alt="Kamar 4">
                <img src="km5.jpg" alt="Kamar 5">
            </div>
            <div class="line-divider"></div>
        </section>

        <section class="hubungi-section container text-center">
            <h2 class="section-title">Hubungi Kami</h2>
            <p>Silakan hubungi kami untuk mendapatkan informasi lebih lanjut atau reservasi kamar.</p>
            
            <div class="contact-container">
                
                <div class="map-wrapper">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.6663474944185!2d106.82458402453061!3d-6.1754030105124516!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f5d2e764b12d%3A0x3d2ad6e1e0e9bcc8!2sMonumen%20Nasional!5e0!3m2!1sid!2sid!4v1783790062175!5m2!1sid!2sid" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>

                <div class="contact-details">
                    <div class="contact-item">
                        <img src="maps.png" alt="Alamat">
                        <div>
                            <p>Merdeka Square, Jalan Lapangan Monas, RT.5/RW.2, Gambir, Kecamatan Gambir, Kota Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10110</p>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <img src="wa.png" alt="WhatsApp">
                        <div>
                            <p>(Admin)</p>
                            <p>0123-4567-8910</p>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <img src="email.png" alt="Email">
                        <div>
                            <p>aliyyahhomestay@gmail.com</p>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <img src="ig.png" alt="Instagram">
                        <div>
                            <p>@aliyyahhomestay</p>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <footer>
            <div class="container footer-grid">
                <div class="footer-logo">
                    <img src="lg.png" alt="Aliyyah Homestay Logo">
                </div>
                <div class="footer-col">
                    <h5>Menu</h5>
                    <ul>
                        <li><a href="<?php echo $is_logged_in ? 'KAMAR/KAMAR.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kamar</a></li>
                        <li><a href="<?php echo $is_logged_in ? 'RESERVASI/RESERVASI.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Reservasi</a></li>
                        <li><a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Tentang Kami</a></li>
                        <li><a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kontak</a></li>
                        <?php if ($is_logged_in): ?>
                            <li><a href="AKUN/AKUN.php">Akun</a></li>
                        <?php else: ?>
                            <li><a href="LOGIN.php">Login</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="footer-col">
                    <h5>Hubungi Kami</h5>
                    <a href="https://maps.app.goo.gl/Wpk14U7K7kgg7Z4r8" target="_blank" class="footer-contact-item">
                        <img src="maps-pt.png" alt="Alamat">
                        <p>Merdeka Square, Jalan Lapangan Monas, RT.5/RW.2, Gambir, Kecamatan Gambir, Kota Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10110</p>
                    </a>
                    <a href="mailto:aliyyahhomestay@gmail.com" class="footer-contact-item">
                        <img src="email-pt.png" alt="Email">
                        <p>aliyyahhomestay@gmail.com</p>
                    </a>
                    <a href="https://wa.me/6281211047300" target="_blank" class="footer-contact-item">
                        <img src="wa-pt.png" alt="WhatsApp">
                        <p>0123-4567-8910</p>
                    </a>
                    <a href="https://instagram.com/aliyyahhomestay" target="_blank" class="footer-contact-item">
                        <img src="ig-pt.png" alt="Instagram">
                        <p>@aliyyahhomestay</p>
                    </a>
                </div>
            </div>
        </footer>

    </div>

    <div class="modal-overlay" id="authWarningModal">
        <div class="modal-card">
            <div class="error-icon-wrapper">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" style="width: 35px; height: 35px; color: #a83232;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <h3>Maaf</h3>
            <p style="margin: 20px 0; font-size: 14.5px; color: #555; font-weight: 500;">silakan melakukan login/ registrasi dulu</p>
            <button class="btn-submit" onclick="closeModal('authWarningModal')" style="margin-bottom: 0;">Tutup</button>
        </div>
    </div>

    <script>
        function showAuthWarning(event) {
            event.preventDefault();
            document.getElementById('authWarningModal').style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        document.addEventListener("DOMContentLoaded", function() {
            console.log("Website Aliyyah Homestay siap digunakan.");
        });
    </script>
</body>
</html>