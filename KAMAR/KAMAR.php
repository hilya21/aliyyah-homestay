<?php
session_start();
include '../KONEKSI.php';

$is_logged_in = isset($_SESSION['user_id']);


$query = "SELECT * FROM kamar";
$result = $conn->query($query);


$kamars = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $kamars[] = $row;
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
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght=400;500;600&family=Mogra&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aliyyah Homestay - Kamar</title>
    <style>
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #fafafa; overflow-x: hidden; width: 100%; }
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        
        
        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); border-bottom: 1px solid #eaeaea; }
        .header-content { display: flex; justify-content: space-between; align-items: center; min-height: 90px; transition: all 0.3s ease; }
        
        .logo img { 
            max-height: 120px; 
            width: auto; 
            max-width: 100%; 
            display: block; 
            object-fit: contain; 
            margin: 0; 
            transition: all 0.3s ease; 
        }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; flex-wrap: nowrap; align-items: center; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        
        .kamar-section { padding: 50px 0; width: 100%; overflow: hidden; }
        .section-title { font-size: 32px; color: #4a2820; margin-bottom: 30px; font-weight: 700; }
        
        
        .horizontal-scroll { display: flex; gap: 30px; overflow-x: auto; padding-bottom: 20px; scroll-snap-type: x mandatory; width: 100%; }
        .horizontal-scroll::-webkit-scrollbar { height: 8px; }
        .horizontal-scroll::-webkit-scrollbar-thumb { background: #5c3d2e; border-radius: 10px; }
        .horizontal-scroll::-webkit-scrollbar-track { background: #e8e8e8; border-radius: 10px; }
        
        
        .card-small { flex: 0 0 auto; width: 480px; max-width: 85vw; display: flex; background: white; border: 1px solid #eaeaea; border-radius: 12px; overflow: hidden; scroll-snap-align: start; }
        .card-large { display: flex; background: white; border: 1px solid #eaeaea; border-radius: 12px; overflow: hidden; margin-bottom: 50px; width: 100%; }
        
        .img-wrapper { width: 45%; position: relative; flex-shrink: 0; }
        .img-wrapper img { width: 100%; height: 100%; min-height: 250px; object-fit: cover; display: block; max-width: 100%; }
        
        .card-body { width: 55%; padding: 30px; display: flex; flex-direction: column; justify-content: center; flex-grow: 1; }
        .card-body h3 { font-size: 24px; color: #111; margin-bottom: 15px; font-weight: 700; word-wrap: break-word; }
        
        
        .features-list { list-style: none; margin: 0 0 20px 0; padding: 0; }
        .features-list li { display: flex; align-items: center; gap: 12px; font-size: 15px; color: #555; margin-bottom: 12px; font-weight: 500; }
        .features-list li img { width: 22px; height: 22px; object-fit: contain; flex-shrink: 0; }
        
        
        .price-tag { font-size: 24px; font-weight: 700; color: #4a2820; margin-bottom: 20px; }
        .price-tag span { font-size: 16px; font-weight: 500; color: #222; }
        
        .badge-status { position: absolute; top: 15px; left: 15px; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 6px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); z-index: 10; }
        .badge-tersedia { background-color: #8cb4ff; } 
        .badge-full { background-color: #e57373; } 

        
        .btn-lihat { display: block; width: 100%; padding: 12px; background: #5c3d2e; color: white; text-align: center; text-decoration: none; border-radius: 6px; margin-top: 5px; font-weight: 600; border: 2px solid #5c3d2e; transition: 0.3s; }
        .btn-lihat:hover { background: #4a2820; border-color: #4a2820; }
        .btn-chat { display: block; width: 100%; padding: 12px; background: #fff; color: #5c3d2e; text-align: center; text-decoration: none; border-radius: 6px; margin-top: 10px; font-weight: 600; border: 2px solid #e0e0e0; transition: 0.3s; }
        .btn-chat:hover { background: #fafafa; border-color: #5c3d2e; }

        
        .room-subtitle { font-size: 22px; color: #111; font-weight: 700; margin-bottom: 25px; text-align: center; word-wrap: break-word; }
        .card-large-wrapper { max-width: 850px; margin: 0 auto; width: 100%; }
        .divider { width: 100%; height: 1px; background: #e8e8e8; margin: 50px 0; }

        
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
        .footer-contact-item img { height: 16px; width: auto; object-fit: contain; flex-shrink: 0; margin-top: 3px; }

        
        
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
            
            
            .card-small, .card-large { flex-direction: column; }
            .img-wrapper, .card-body { width: 100%; }
            .img-wrapper img { min-height: 200px; height: 200px; }
            .card-body { padding: 20px; }
            .card-small { width: 85vw; }
            .section-title { font-size: 22px; margin-bottom: 20px; }
            .room-subtitle { font-size: 18px; margin-bottom: 15px; text-align: left; padding: 0 10px; }
            .horizontal-scroll { gap: 15px; }
            
            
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
                    <li><a href="KAMAR.php" class="active">Kamar</a></li>
                    <li><a href="../RESERVASI/RESERVASI.php">Reservasi</a></li>
                    <?php if ($is_logged_in): ?>
                        <li><a href="../AKUN/AKUN.php">Akun</a></li>
                    <?php else: ?>
                        <li><a href="../LOGIN.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container kamar-section">
        
        <h2 class="section-title">Kamar Yang Mungkin Kamu Suka</h2>
        <div class="horizontal-scroll">
            <?php foreach ($kamars as $row): ?>
                <?php 
                    $harga = number_format($row['harga'], 0, ',', '.');
                    $jml_kasur = ($row['kapasitas'] > 2) ? '2' : '1'; 
                ?>
                <div class="card-small">
                    <div class="img-wrapper">
                        <img src="../<?php echo $row['foto']; ?>" alt="<?php echo $row['nama_kamar']; ?>">
                    </div>
                    <div class="card-body">
                        <h3><?php echo $row['nama_kamar']; ?></h3>
                        <ul class="features-list">
                            <li><img src="../orng.png" alt="Orang"> <?php echo $row['kapasitas']; ?> Orang</li>
                            <li><img src="../ksr.png" alt="Kasur"> <?php echo $jml_kasur; ?> Kasur</li>
                            <li><img src="../acc.png" alt="AC"> AC</li>
                        </ul>
                        <div class="price-tag">Rp.<?php echo $harga; ?> <span>/malam</span></div>
                        <a href="DETAIL_KAMAR.php?id=<?php echo $row['id_kamar']; ?>" class="btn-lihat">Lihat Kamar</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="divider"></div>

        <h2 class="section-title text-center" style="text-align: left;">Kamar Yang Cocok Untuk Kamu</h2>
        <br>
        
        <?php foreach ($kamars as $row): ?>
            <?php 
                $harga = number_format($row['harga'], 0, ',', '.');
                $jml_kasur = ($row['kapasitas'] > 2) ? '2' : '1';
                $is_tersedia = (strtolower($row['status']) == 'tersedia');
                $badge_class = $is_tersedia ? 'badge-tersedia' : 'badge-full';
                $badge_text = $is_tersedia ? 'Tersedia' : 'Full Booked';
                $badge_icon = $is_tersedia ? '<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />' : '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />';
            ?>
            <div class="card-large-wrapper">
                <h3 class="room-subtitle">Kamar Standar Untuk <?php echo $row['kapasitas']; ?> Orang</h3>
                <div class="card-large">
                    <div class="img-wrapper">
                        <div class="badge-status <?php echo $badge_class; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <?php echo $badge_icon; ?>
                            </svg>
                            <?php echo $badge_text; ?>
                        </div>
                        <img src="../<?php echo $row['foto']; ?>" alt="<?php echo $row['nama_kamar']; ?>">
                    </div>
                    <div class="card-body">
                        <h3><?php echo $row['nama_kamar']; ?></h3>
                        <ul class="features-list">
                            <li><img src="../orng.png" alt="Orang"> <?php echo $row['kapasitas']; ?> Orang</li>
                            <li><img src="../ksr.png" alt="Kasur"> <?php echo $jml_kasur; ?> Kasur</li>
                            <li><img src="../acc.png" alt="AC"> AC</li>
                        </ul>
                        <div class="price-tag">Rp.<?php echo $harga; ?> <span>/malam</span></div>
                        <a href="DETAIL_KAMAR.php?id=<?php echo $row['id_kamar']; ?>" class="btn-lihat">Lihat Kamar</a>
                        <a href="https://wa.me/6281211047300" class="btn-chat">Chat Admin</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    </main>

    <footer>
        <div class="container footer-grid">
            <div class="footer-logo">
                <img src="../lg.png" alt="Aliyyah Homestay Logo">
            </div>
            <div class="footer-col">
                <h5>Menu</h5>
                <ul>
                    <li><a href="KAMAR.php">Kamar</a></li>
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