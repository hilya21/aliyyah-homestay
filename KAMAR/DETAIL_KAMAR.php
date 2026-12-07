<?php
session_start();
include '../KONEKSI.php';

$is_logged_in = isset($_SESSION['user_id']);


$id_kamar = isset($_GET['id']) ? intval($_GET['id']) : 0;


$query = "SELECT * FROM kamar WHERE id_kamar = $id_kamar LIMIT 1";
$result = $conn->query($query);


if ($result && $result->num_rows > 0) {
    $kamar = $result->fetch_assoc();
} else {
    $kamar = [
        'id_kamar' => 0,
        'nama_kamar' => 'Kamar Double',
        'harga' => 550000,
        'kapasitas' => 2,
        'deskripsi' => 'Kamar luas dengan interior semi modern yang cukup untuk 2 tamu, di lengkapi dengan fasilitas yang cukup memadai.',
        'foto' => 'km5.jpg' 
    ];
}

$harga = number_format($kamar['harga'], 0, ',', '.');


$query_galeri = "SELECT foto FROM galeri WHERE id_kamar = $id_kamar";
$result_galeri = $conn->query($query_galeri);
$foto_tambahan = [];
if ($result_galeri && $result_galeri->num_rows > 0) {
    while ($row_galeri = $result_galeri->fetch_assoc()) {
        $foto_tambahan[] = $row_galeri['foto'];
    }
}


$review_query = "SELECT r.*, u.nama AS nama_user 
                  FROM review r 
                  JOIN user u ON r.id_user = u.id_user 
                  WHERE r.id_kamar = $id_kamar 
                  ORDER BY r.tanggal DESC";
$review_result = $conn->query($review_query);


if ($kamar['kapasitas'] == 1) {
    $jml_kasur = '1 Single Bed';
} elseif ($kamar['kapasitas'] == 2) {
    $jml_kasur = '1 Double Bed';
} elseif ($kamar['kapasitas'] == 3 || $kamar['kapasitas'] == 4) {
    $jml_kasur = '1 Single Bed, 1 Double Bed';
} elseif ($kamar['kapasitas'] == 5 || $kamar['kapasitas'] == 6) {
    $jml_kasur = '2 Double Bed';
} else {
    $jml_kasur = '2 Double Bed';
}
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
    <title>Aliyyah Homestay - Detail Kamar</title>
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

        
        .detail-section { padding: 40px 0; max-width: 900px; margin: 0 auto; width: 100%; }
        .page-title { font-family: 'Montserrat', sans-serif; font-size: 24px; color: #4a2820; margin-bottom: 25px; font-weight: 700; text-align: center; }
        
        
        .gallery-wrapper { max-width: 750px; margin: 0 auto 30px auto; width: 100%; }
        
        
        .main-img-container { width: 100%; height: auto; max-height: 500px; border-radius: 12px; overflow: hidden; margin-bottom: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); display: flex; justify-content: center; align-items: center; background: #f0f0f0; }
        .main-img-container img { width: 100%; height: auto; max-height: 500px; max-width: 100%; object-fit: contain; transition: opacity 0.3s ease; }
        
        
        .thumbnail-container { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px; width: 100%; }
        .thumbnail-container::-webkit-scrollbar { height: 6px; }
        .thumbnail-container::-webkit-scrollbar-thumb { background: #c9a898; border-radius: 10px; }
        
        .thumb-img { width: 100px; height: 75px; max-width: 100%; border-radius: 8px; object-fit: cover; cursor: pointer; opacity: 0.6; transition: all 0.3s ease; border: 2px solid transparent; flex-shrink: 0; }
        .thumb-img:hover { opacity: 0.9; }
        .thumb-img.active { opacity: 1; border-color: #5c3d2e; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
        
        
        .room-title { text-align: center; font-family: 'Montserrat', sans-serif; font-size: 32px; font-weight: 700; color: #111; margin-bottom: 15px; word-wrap: break-word; }
        
        .features-inline { display: flex; justify-content: center; align-items: center; gap: 30px; flex-wrap: wrap; margin-bottom: 25px; width: 100%; }
        .feature-item { display: flex; align-items: center; gap: 8px; font-size: 13.5px; color: #555; font-weight: 500; white-space: nowrap; }
        .feature-item img, .feature-item svg { width: 18px; height: 18px; max-width: 100%; object-fit: contain; color: #555; }
        
        .price-detail { text-align: center; font-family: 'Montserrat', sans-serif; font-size: 34px; font-weight: 700; color: #4a2820; margin-bottom: 30px; }
        .price-detail span { font-size: 16px; font-weight: 500; color: #222; }
        
        
        .action-buttons { display: flex; justify-content: center; gap: 20px; margin-bottom: 40px; flex-wrap: wrap; width: 100%; }
        .btn-pesan { display: inline-block; padding: 12px 35px; background: #5c3d2e; color: white; text-decoration: none; border-radius: 6px; font-weight: 600; border: 2px solid #5c3d2e; transition: 0.3s; font-family: 'Montserrat', sans-serif; text-align: center; }
        .btn-pesan:hover { background: #4a2820; border-color: #4a2820; }
        .btn-chat { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 35px; background: #fff; color: #5c3d2e; text-decoration: none; border-radius: 6px; font-weight: 600; border: 2px solid #dfd5d2; transition: 0.3s; font-family: 'Montserrat', sans-serif; text-align: center; }
        .btn-chat:hover { background: #fafafa; border-color: #5c3d2e; }
        .btn-chat svg { width: 18px; height: 18px; max-width: 100%; }

        
        .divider { width: 100%; max-width: 800px; height: 1px; background: #eaeaea; margin: 35px auto; }
        
        
        .section-heading { text-align: center; font-family: 'Montserrat', sans-serif; font-size: 20px; font-weight: 700; color: #222; margin-bottom: 20px; word-wrap: break-word; }
        .desc-text { text-align: center; max-width: 700px; margin: 0 auto; color: #555; line-height: 1.6; font-size: 14px; font-weight: 400; word-wrap: break-word; padding: 0 15px; }
        
        
        .fasilitas-grid { display: grid; grid-template-columns: 1fr 1fr; max-width: 500px; margin: 0 auto; row-gap: 20px; column-gap: 30px; width: 100%; padding: 0 15px; }
        .fasilitas-item { color: #555; font-size: 14px; text-align: center; word-wrap: break-word; }
        
        
        .peraturan-wrapper { display: flex; justify-content: center; width: 100%; padding: 0 15px; }
        .peraturan-list { color: #555; font-size: 14px; line-height: 2.2; max-width: 550px; text-align: left; padding-left: 20px; word-wrap: break-word; }
        
        
        .rating-container { display: flex; justify-content: center; gap: 25px; flex-wrap: wrap; margin-bottom: 40px; width: 100%; padding: 0 15px; }
        .review-card { background: #ffffff; border: 1px solid #eaeaea; border-radius: 8px; padding: 25px 20px; width: 320px; max-width: 100%; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.015); }
        .review-name { font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 16px; margin-bottom: 5px; color: #111; word-wrap: break-word; }
        .review-score { font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 20px; margin-bottom: 5px; color: #111; }
        .stars { color: #f2b01e; margin-bottom: 12px; font-size: 16px; letter-spacing: 2px; }
        .review-text { font-size: 13px; color: #666; font-style: italic; line-height: 1.5; word-wrap: break-word; }
        
        
        .back-link { display: block; text-align: center; color: #333; font-weight: 600; text-decoration: underline; font-size: 14px; font-family: 'Montserrat', sans-serif; transition: 0.2s; margin-bottom: 20px; }
        .back-link:hover { color: #5c3d2e; }

        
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
            
            .main-img-container { height: auto; max-height: 400px; }
            .main-img-container img { max-height: 400px; }
        }
        
        @media (max-width: 768px) {
            .container { padding: 0 10px; }
            .header-content { min-height: 60px; }
            .logo img { max-height: 60px; }
            nav ul { gap: 15px; }
            nav ul li a { font-size: 11px; padding-bottom: 2px; }
            
            .detail-section { padding: 20px 0; }
            .page-title { font-size: 20px; margin-bottom: 15px; }
            .room-title { font-size: 24px; padding: 0 10px; }
            .price-detail { font-size: 26px; }
            
            .action-buttons { flex-direction: column; gap: 15px; padding: 0 20px; }
            .btn-pesan, .btn-chat { width: 100%; }
            .fasilitas-grid { grid-template-columns: 1fr; gap: 15px; }
            
            .main-img-container { height: auto; max-height: 300px; }
            .main-img-container img { max-height: 300px; }
            
            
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
            
            .features-inline { flex-direction: column; gap: 10px; align-items: center; }
            .price-detail { font-size: 22px; }
            .main-img-container { max-height: 250px; }
            .main-img-container img { max-height: 250px; }
            .thumb-img { width: 80px; height: 60px; }
            
            
            .footer-grid { grid-template-columns: 20% 35% 45%; gap: 10px; }
            .footer-logo img { max-height: 50px; }
            .footer-col h5 { font-size: 9px; margin-bottom: 5px; }
            .footer-col ul li, .footer-col p { font-size: 7.5px; }
            .footer-contact-item { gap: 4px; margin-bottom: 5px; }
            .footer-contact-item img { height: 10px; margin-top: 0; }
        }

       
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-card { background: white; padding: 30px; border-radius: 12px; max-width: 90%; width: 400px; text-align: center; box-sizing: border-box; }
        .error-icon-wrapper { width: 70px; height: 70px; max-width: 100%; border-radius: 50%; background: #fce8e6; border: 3px solid #f5c2bc; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; }
        .error-icon-wrapper svg { max-width: 100%; height: auto; }
        .btn-tutup { display: block; width: 100%; padding: 12px; background: #5c3d2e; color: white; text-align: center; text-decoration: none; border-radius: 6px; margin-top: 5px; font-weight: 600; border: none; cursor: pointer; transition: 0.3s; }
        .btn-tutup:hover { background: #4a2820; }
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

    <main class="container detail-section">
        
        <h1 class="page-title">Detail Kamar Yang Kamu Mau</h1>
        
        <div class="gallery-wrapper">
            <div class="main-img-container">
                <img id="mainImage" src="../<?php echo $kamar['foto']; ?>" alt="<?php echo htmlspecialchars($kamar['nama_kamar']); ?>" onerror="this.src='../uploads/default.jpg'">
            </div>
            
            <div class="thumbnail-container">
                <img src="../<?php echo $kamar['foto']; ?>" class="thumb-img active" onclick="changeImage(this, '../<?php echo $kamar['foto']; ?>')">
                
                <?php foreach ($foto_tambahan as $ft): 
                    $nama_file = trim($ft);
                    $img_src = '../ADMIN/uploads/' . $nama_file;
                ?>
                    <img src="<?php echo $img_src; ?>" class="thumb-img" onclick="changeImage(this, '<?php echo $img_src; ?>')" onerror="this.onerror=null; this.src='../default-profile.png';">
                <?php endforeach; ?>
            </div>
        </div>
        
        <h2 class="room-title"><?php echo htmlspecialchars($kamar['nama_kamar']); ?></h2>
        
        <div class="features-inline">
            <div class="feature-item">
                <img src="../orng.png" alt="Orang"> <?php echo $kamar['kapasitas']; ?> Orang
            </div>
            <div class="feature-item">
                <img src="../ksr.png" alt="Kasur"> <?php echo $jml_kasur; ?>
            </div>
            <div class="feature-item">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                </svg>
                Free WiFi
            </div>
            <div class="feature-item">
                <img src="../acc.png" alt="AC"> AC
            </div>
        </div>

        <div class="price-detail">
            Rp. <?php echo $harga; ?> <span>/malam</span>
        </div>

        <div class="action-buttons">
            <a href="../RESERVASI/FORM_RESERVASI.php?id=<?php echo $kamar['id_kamar']; ?>" class="btn-pesan" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Pesan Sekarang</a>
            <a href="https://wa.me/6281211047300" class="btn-chat" target="_blank">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.76c0 1.6 1.123 2.994 2.707 3.227 1.068.157 2.148.279 3.238.364.466.037.893.281 1.153.671L12 21l2.652-3.978c.26-.39.687-.634 1.153-.67 1.09-.086 2.17-.208 3.238-.365 1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                </svg>
                Chat Admin
            </a>
        </div>

        <div class="divider"></div>

        <h3 class="section-heading">Deskripsi</h3>
        <p class="desc-text">
            <?php echo nl2br(htmlspecialchars($kamar['deskripsi'])); ?>
        </p>

        <div class="divider"></div>

        <h3 class="section-heading">Fasilitas</h3>
        <div class="fasilitas-grid">
            <div class="fasilitas-item">Kamar Mandi Dalam</div>
            <div class="fasilitas-item">AC</div>
            <div class="fasilitas-item">Dapur Bersama</div>
            <div class="fasilitas-item">Wi-Fi Gratis</div>
            <div class="fasilitas-item">Parkir Gratis</div>
        </div>

        <div class="divider"></div>

        <h3 class="section-heading">Peraturan Selama Menginap</h3>
        <div class="peraturan-wrapper">
            <ol class="peraturan-list">
                <li>Pelanggan dilarang membawa senjata tajam atau barang apapun yang dapat membahayakan orang lain.</li>
                <li>Jam check-out maksimal pukul 12:00 siang</li>
                <li>Jam check-in minimal pukul 12:00 siang</li>
                <li>Pelanggan dilarang merusak fasilitas homestay</li>
                <li>Segala jenis kehilangan milik tanggung jawab pribadi</li>
            </ol>
        </div>

        <div class="divider"></div>

        <h3 class="section-heading">Rating Pelanggan</h3>
        <div class="rating-container">
            <?php if ($review_result && $review_result->num_rows > 0): ?>
                <?php while ($review = $review_result->fetch_assoc()): ?>
                    <?php
                        $rating = intval($review['rating']);
                        $bintang = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                    ?>
                    <div class="review-card">
                        <div class="review-name"><?php echo htmlspecialchars($review['nama_user']); ?></div>
                        <div class="review-score"><?php echo $rating; ?>/5</div>
                        <div class="stars"><?php echo $bintang; ?></div>
                        <div class="review-text">"<?php echo htmlspecialchars($review['ulasan']); ?>"</div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="desc-text">Belum ada ulasan untuk kamar ini.</p>
            <?php endif; ?>
        </div>

        <a href="../KAMAR/KAMAR.php" class="back-link">Kembali Ke Menu</a>

    </main>

    <div class="modal-overlay" id="authWarningModal">
        <div class="modal-card">
            <div class="error-icon-wrapper">
                <svg xmlns="http://www.w3.org/2000/svg" width="35" height="35" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" style="color: #a83232;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <h3 style="font-family: 'Montserrat', sans-serif; font-weight: 700;">Akses Terbatas!</h3>
            <p style="margin: 20px 0; color: #555; font-size: 14px;">Silakan melakukan login/registrasi terlebih dahulu sebelum memesan kamar.</p>
            <button class="btn-tutup" onclick="closeModal('authWarningModal')">Tutup</button>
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
                    <p>MMerdeka Square, Jalan Lapangan Monas, RT.5/RW.2, Gambir, Kecamatan Gambir, Kota Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10110</p>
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

    <script>
        
        function changeImage(element, src) {
            
            document.getElementById('mainImage').src = src;
            
            
            var thumbs = document.getElementsByClassName('thumb-img');
            for (var i = 0; i < thumbs.length; i++) {
                thumbs[i].classList.remove('active');
            }
            
            
            element.classList.add('active');
        }

        function closeModal(id) { 
            document.getElementById(id).style.display = 'none'; 
        }
        
        function showAuthWarning(event) { 
            event.preventDefault(); 
            document.getElementById('authWarningModal').style.display = 'flex'; 
        }
    </script>
</body>
</html>