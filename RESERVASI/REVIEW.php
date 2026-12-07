<?php
session_start();
include '../KONEKSI.php';


if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu untuk memberikan ulasan.'); window.location.href='../AKUN/LOGIN.php';</script>";
    exit;
}

$id_user = $_SESSION['user_id'];
$id_kamar = isset($_GET['id_kamar']) ? intval($_GET['id_kamar']) : 0;


$query_kamar = $conn->prepare("SELECT nama_kamar, foto FROM kamar WHERE id_kamar = ? LIMIT 1");
$query_kamar->bind_param("i", $id_kamar);
$query_kamar->execute();
$res_kamar = $query_kamar->get_result();

if ($res_kamar->num_rows == 0) {
    echo "<script>alert('Data kamar tidak ditemukan.'); window.location.href='RESERVASI.php';</script>";
    exit;
}
$kamar = $res_kamar->fetch_assoc();

$pesan_error = '';
$pesan_sukses = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $ulasan = trim($_POST['ulasan'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $pesan_error = "Silakan pilih rating bintang terlebih dahulu.";
    } elseif (empty($ulasan)) {
        $pesan_error = "Kolom ulasan tidak boleh kosong.";
    } else {
        
        $stmt = $conn->prepare("INSERT INTO review (id_user, id_kamar, rating, ulasan, tanggal) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiis", $id_user, $id_kamar, $rating, $ulasan);
        
        if ($stmt->execute()) {
            echo "<script>alert('Terima kasih! Ulasan Anda telah berhasil disimpan.'); window.location.href='RESERVASI.php';</script>";
            exit;
        } else {
            $pesan_error = "Gagal menyimpan ulasan: " . $conn->error;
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
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aliyyah Homestay - Tulis Ulasan</title>
    <style>
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #fafafa; overflow-x: hidden; width: 100%; }
        
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; box-sizing: border-box; }
        img { max-width: 100%; height: auto; }

        
        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); border-bottom: 1px solid #eaeaea; }
        .header-content { display: flex; justify-content: space-between; align-items: center; min-height: 90px; transition: all 0.3s ease; }
        .logo img { max-height: 80px; width: auto; max-width: 100%; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; flex-wrap: nowrap; align-items: center; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        
        .page-content { padding: 40px 0 60px; width: 100%; }
        .page-title { color: #4a2820; font-family: 'Montserrat', sans-serif; font-size: 24px; font-weight: 800; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; word-wrap: break-word; }
        .page-title a { color: #4a2820; text-decoration: none; display: flex; flex-shrink: 0; }

        .review-container { max-width: 600px; margin: 0 auto; width: 100%; }
        .review-card { background: #fff; padding: 30px; border-radius: 12px; border: 1px solid #eaeaea; box-shadow: 0 4px 15px rgba(0,0,0,0.02); width: 100%; overflow: hidden; }

        .kamar-preview { display: flex; gap: 15px; align-items: center; padding-bottom: 20px; border-bottom: 1px dashed #eee; margin-bottom: 20px; }
       
        .kamar-preview img { width: 90px; height: 70px; object-fit: cover; border-radius: 6px; flex-shrink: 0; }
        .kamar-preview div { min-width: 0; flex: 1; }
        .kamar-preview h3 { font-family: 'Montserrat', sans-serif; font-size: 16px; color: #111; word-wrap: break-word; margin-top: 2px; }

        .alert-error { background-color: #fdeaea; color: #c0392b; border: 1px solid #c0392b; padding: 12px; border-radius: 6px; font-size: 14px; font-weight: 600; margin-bottom: 20px; text-align: center; word-wrap: break-word; }

        .form-group { margin-bottom: 20px; width: 100%; }
        label { display: block; font-family: 'Montserrat', sans-serif; font-size: 14px; font-weight: 700; color: #2b1710; margin-bottom: 10px; }
        
        
        .stars-rating { display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
        .stars-rating input { display: none; }
        .stars-rating label { font-size: 32px; color: #ddd; cursor: pointer; margin-bottom: 0; transition: color 0.2s; -webkit-tap-highlight-color: transparent; }
        .stars-rating input:checked ~ label,
        .stars-rating label:hover,
        .stars-rating label:hover ~ label { color: #f2b01e; }

        textarea { width: 100%; padding: 14px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; color: #111; min-height: 120px; resize: vertical; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; box-sizing: border-box; }
        textarea:focus { outline: none; border-color: #5c3d2e; box-shadow: 0 0 0 3px rgba(92, 61, 46, 0.1); }

        .btn-submit { width: 100%; padding: 14px; background: #5c3d2e; color: white; border: none; border-radius: 8px; font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 15px; cursor: pointer; transition: background 0.2s; box-sizing: border-box; }
        .btn-submit:hover { background: #4a2820; }

        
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
            
            .page-title { font-size: 20px; }
            .review-card { padding: 25px 20px; }
            
            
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
            
            .page-title { font-size: 18px; }
            .review-card { padding: 20px 15px; }
            .kamar-preview img { width: 70px; height: 55px; }
            .kamar-preview h3 { font-size: 14px; }
            .stars-rating label { font-size: 28px; } 
            
            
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

    <main class="page-content container">
        <div class="page-title">
            <a href="RESERVASI.php">←</a>
            <span>Berikan Ulasan Kamar</span>
        </div>

        <div class="review-container">
            <div class="review-card">
                
                <div class="kamar-preview">
                    <img src="../<?php echo htmlspecialchars($kamar['foto']); ?>" alt="Kamar">
                    <div>
                        <small style="color: #888; font-size: 13px;">Anda mengulas kamar:</small>
                        <h3><?php echo htmlspecialchars($kamar['nama_kamar']); ?></h3>
                    </div>
                </div>

                <?php if ($pesan_error): ?>
                    <div class="alert-error"><?php echo $pesan_error; ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="form-group">
                        <label>Berikan Rating Bintang</label>
                        <div class="stars-rating">
                            <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                            <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                            <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                            <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                            <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ulasan">Tulis Ulasan / Pengalaman Menginap</label>
                        <textarea id="ulasan" name="ulasan" placeholder="Ceritakan bagaimana kenyamanan kamar dan pelayanan kami..."></textarea>
                    </div>

                    <button type="submit" class="btn-submit">Kirim Ulasan</button>
                </form>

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