<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
include '../KONEKSI.php';

$is_logged_in = isset($_SESSION['user_id']);
if (!$is_logged_in) {
    echo "<script>alert('Silakan login terlebih dahulu untuk melakukan reservasi.'); window.location.href='LOGIN.php';</script>";
    exit;
}

$id_user = $_SESSION['user_id'];
$id_kamar = isset($_GET['id']) ? intval($_GET['id']) : 0;

$user_query = $conn->query("SELECT * FROM user WHERE id_user = $id_user LIMIT 1");
$user_data = ($user_query && $user_query->num_rows > 0) ? $user_query->fetch_assoc() : ['nama' => '', 'email' => '', 'no_telp' => ''];

$query = "SELECT * FROM kamar WHERE id_kamar = $id_kamar LIMIT 1";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    $kamar = $result->fetch_assoc();
} else {
    $kamar = [
        'id_kamar' => $id_kamar,
        'nama_kamar' => 'Kamar Double',
        'harga' => 550000,
        'kapasitas' => 3,
        'foto' => 'km5.jpg'
    ];
}

$harga = number_format($kamar['harga'], 0, ',', '.');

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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_reservasi'])) {
    
    $checkin = $conn->real_escape_string($_POST['checkin']);
    $checkout = $conn->real_escape_string($_POST['checkout']);
    $jumlah_tamu = intval($_POST['jumlah_tamu']);
    
    // MENGAMBIL DAN MENANGKAP PILIHAN METODE PEMBAYARAN DARI FORM
    $metode = isset($_POST['metode_pembayaran']) ? $conn->real_escape_string($_POST['metode_pembayaran']) : 'Transfer Bank';
    
    $date_in = new DateTime($checkin);
    $date_out = new DateTime($checkout);
    $interval = $date_in->diff($date_out);
    $lama_menginap = $interval->days;
    
    if ($lama_menginap <= 0) {
        $lama_menginap = 1;
    }

    $harga_kamar_total = $kamar['harga'] * $lama_menginap;
    
    $persen_diskon = 0;
    if ($lama_menginap >= 7) {
        $persen_diskon = 0.10; 
    } elseif ($lama_menginap > 2) {
        $persen_diskon = 0.05; 
    }
    $nominal_diskon = $harga_kamar_total * $persen_diskon;
    $harga_setelah_diskon = $harga_kamar_total - $nominal_diskon;
    
    $biaya_layanan = $harga_setelah_diskon * 0.03;
    $pajak = $harga_setelah_diskon * 0.10;
    
    $total_harga = $harga_setelah_diskon + $biaya_layanan + $pajak;
    
    $kode_reservasi = "RES" . time() . rand(10, 99);
    $status = "Menunggu Pembayaran"; // Status awal
    
    $tanggal_sekarang = date('Y-m-d H:i:s'); 

    // MENAMBAHKAN KOLOM METODE DAN NILAINYA ($metode) KE DALAM PERINTAH INSERT
    $insert_query = "INSERT INTO reservasi 
                     (kode_reservasi, id_user, id_kamar, checkin, checkout, jumlah_tamu, lama_menginap, total_harga, status, tanggal_pesan, metode) 
                     VALUES 
                     ('$kode_reservasi', $id_user, $id_kamar, '$checkin', '$checkout', $jumlah_tamu, $lama_menginap, $total_harga, '$status', '$tanggal_sekarang', '$metode')";
    
    if ($conn->query($insert_query)) {
        $id_reservasi_baru = $conn->insert_id; 
        echo "<script>window.location.href='KONFIRMASI_PEMBAYARAN.php?id=" . $id_reservasi_baru . "';</script>";
    } else {
        echo "<script>alert('Terjadi kesalahan saat memproses reservasi: " . $conn->error . "');</script>";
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
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Mogra&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aliyyah Homestay - Form Reservasi</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #fafafa; overflow-x: hidden; width: 100%; }
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        img { max-width: 100%; height: auto; }
        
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

        .page-header { padding: 40px 0 20px; width: 100%; }
        .page-title { font-family: 'Montserrat', sans-serif; font-size: 26px; color: #4a2820; font-weight: 700; margin-bottom: 30px; word-wrap: break-word; }
        
        .reservation-grid { display: grid; grid-template-columns: 1fr 1.3fr; gap: 30px; margin-bottom: 60px; align-items: start; width: 100%; }
        .card { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.015); border: 1px solid #eaeaea; margin-bottom: 30px; width: 100%; overflow: hidden; }
        
        .room-preview { text-align: center; }
        .room-preview img { width: 100%; max-width: 350px; height: auto; max-height: 250px; object-fit: cover; border-radius: 8px; margin-bottom: 20px; display: block; margin-left: auto; margin-right: auto; }
        .room-preview h3 { font-family: 'Montserrat', sans-serif; font-size: 18px; font-weight: 700; color: #111; margin-bottom: 8px; word-wrap: break-word; }
        .room-preview p { font-size: 13px; color: #555; margin-bottom: 15px; word-wrap: break-word; }
        .room-preview .price { font-family: 'Montserrat', sans-serif; font-size: 24px; font-weight: 700; color: #4a2820; word-wrap: break-word; }
        .room-preview .price span { font-size: 14px; font-weight: 500; color: #555; }
        
        .cost-detail h4 { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; margin-bottom: 20px; color: #111; }
        .cost-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 13px; color: #555; flex-wrap: wrap; gap: 5px; }
        .cost-row.green { color: #3b8a4f; }
        .cost-row.bold { font-weight: 700; color: #111; margin-top: 15px; padding-top: 15px; border-top: 1px solid #eaeaea; font-size: 14px; }
        .cost-note { font-size: 11px; color: #888; margin-top: 10px; display: block; line-height: 1.4; }

        .form-warning { color: #d94545; font-size: 12px; font-weight: 600; margin-bottom: 20px; display: block; }
        .form-inputs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; width: 100%; }
        .form-group { display: flex; flex-direction: column; width: 100%; }
        .form-group label { font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 700; margin-bottom: 8px; color: #111; }
        
        .input-icon-wrapper { position: relative; display: flex; align-items: center; width: 100%; }
        .input-icon-wrapper svg { position: absolute; left: 15px; width: 16px; height: 16px; color: #777; max-width: 100%; }
        .input-icon-wrapper input, .input-icon-wrapper select { width: 100%; padding: 12px 15px 12px 40px; border: 1px solid #e0e0e0; border-radius: 6px; font-size: 13px; color: #333; outline: none; transition: 0.2s; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; box-sizing: border-box; }
        .input-icon-wrapper input:focus, .input-icon-wrapper select:focus { border-color: #5c3d2e; }
        
        .payment-card h4 { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; margin-bottom: 20px; color: #111; }
        .payment-option { display: flex; align-items: center; padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 12px; cursor: pointer; transition: 0.2s; width: 100%; box-sizing: border-box; }
        .payment-option:hover { border-color: #5c3d2e; background-color: #fcfbfb; }
        .payment-option input[type="radio"] { margin-right: 15px; accent-color: #5c3d2e; transform: scale(1.2); flex-shrink: 0; }
        .payment-info { display: flex; flex-direction: column; min-width: 0; }
        .payment-info strong { font-size: 14px; color: #111; word-wrap: break-word; }
        .payment-info span { font-size: 11px; color: #777; margin-top: 2px; word-wrap: break-word; }

        .action-btns { display: flex; gap: 15px; margin-top: 30px; width: 100%; flex-wrap: wrap; }
        .btn-submit { flex: 1; padding: 14px; background: #5c3d2e; color: white; text-align: center; border-radius: 6px; font-weight: 600; border: none; cursor: pointer; transition: 0.3s; font-family: 'Montserrat', sans-serif; font-size: 14px; min-width: 120px; }
        .btn-submit:hover { background: #4a2820; }
        
        .btn-cancel { flex: 1; padding: 14px; background: #fff; color: #5c3d2e; text-align: center; border-radius: 6px; font-weight: 600; border: 1px solid #5c3d2e; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; transition: 0.3s; font-family: 'Montserrat', sans-serif; font-size: 14px; min-width: 120px; }
        .btn-cancel:hover { background: #fafafa; }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 20px; }
        .modal-card { background: white; padding: 30px; border-radius: 12px; max-width: 100%; width: 400px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); box-sizing: border-box; }
        .error-icon-wrapper { width: 70px; height: 70px; max-width: 100%; border-radius: 50%; background: #fce8e6; border: 3px solid #f5c2bc; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; }
        .btn-tutup { display: block; width: 100%; padding: 12px; background: #5c3d2e; color: white; text-align: center; text-decoration: none; border-radius: 6px; margin-top: 5px; font-weight: 600; border: none; cursor: pointer; transition: 0.3s; font-family: 'Montserrat', sans-serif; font-size: 14px; }
        .btn-tutup:hover { background: #4a2820; }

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
            
            .reservation-grid { grid-template-columns: 1fr; }
            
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
            
            .page-title { font-size: 20px; margin-bottom: 20px; padding: 0 10px; }
            .card { padding: 20px 15px; margin-bottom: 20px; }
            
            .form-inputs-grid { grid-template-columns: 1fr; gap: 15px; }
            .action-btns { flex-direction: column; gap: 10px; }
            .btn-submit, .btn-cancel { width: 100%; }
            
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
            
            .room-preview .price { font-size: 20px; }
            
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
                    <li><a href="../KAMAR/KAMAR.php" class="active">Kamar</a></li>
                    <li><a href="RESERVASI.php">Reservasi</a></li>
                    <li><a href="../AKUN/AKUN.php">Akun</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <h1 class="page-title">Silahkan Melakukan Pengisian Reservasi</h1>
        </div>
        
        <form action="" method="POST" onsubmit="return validasiForm()" novalidate>
            <div class="reservation-grid">
                
                <div class="column-left">
                    <div class="card room-preview">
                        <img src="../<?php echo $kamar['foto']; ?>" alt="<?php echo $kamar['nama_kamar']; ?>">
                        <h3>1x <?php echo $kamar['nama_kamar']; ?></h3>
                        <p><?php echo $kamar['kapasitas']; ?> Orang, <?php echo $jml_kasur; ?>, Free Wifi, AC</p>
                        <div class="price">Rp. <?php echo $harga; ?> <span>/malam</span></div>
                    </div>

                    <div class="card cost-detail">
                        <h4>Rincian Biaya</h4>
                        <div class="cost-row">
                            <span id="label_kamar_malam">Harga Kamar<br><small>(1 kamar x 1 malam)</small></span>
                            <span id="text_harga_kamar">Rp. <?php echo $harga; ?></span>
                        </div>
                        <div class="cost-row green">
                            <span id="label_diskon">Diskon</span>
                            <span id="text_diskon">Rp. -</span>
                        </div>
                        <div class="cost-row">
                            <span>Biaya Layanan</span>
                            <span id="text_biaya_layanan">Rp. <?php echo number_format($kamar['harga'] * 0.03, 0, ',', '.'); ?></span>
                        </div>
                        <div class="cost-row">
                            <span>Pajak dan Biaya Lainnya</span>
                            <span id="text_pajak">Rp. <?php echo number_format($kamar['harga'] * 0.10, 0, ',', '.'); ?></span>
                        </div>
                        <div class="cost-row bold">
                            <span>Total Biaya</span>
                            <span id="text_total_biaya">Rp. <?php echo number_format($kamar['harga'] + ($kamar['harga'] * 0.13), 0, ',', '.'); ?></span>
                        </div>
                        <span class="cost-note">Termasuk di dalam harga : Biaya Layanan 3%, Pajak dan Lainnya 10%</span>
                    </div>
                </div>

                <div class="column-right">
                    <div class="card">
                        <span class="form-warning">*Harap Isi Data Secara Lengkap</span>
                        
                        <div class="form-inputs-grid">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <div class="input-icon-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                                    <input type="text" name="nama" value="<?php echo htmlspecialchars($user_data['nama'] ?? ''); ?>" placeholder="Masukkan Nama Lengkap">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Email</label>
                                <div class="input-icon-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" placeholder="Masukkan Alamat Email">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>No. Telephone</label>
                                <div class="input-icon-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-2.896-1.596-5.069-3.769-6.665-6.665l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                                    <input type="text" name="no_telp" value="<?php echo htmlspecialchars($user_data['no_telp'] ?? ''); ?>" placeholder="Masukkan Nomor Telephone">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Jumlah Tamu</label>
                                <div class="input-icon-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                                    <select name="jumlah_tamu">
                                        <option value="" disabled selected>Pilih Jumlah Tamu</option>
                                        <?php for($i=1; $i<=$kamar['kapasitas']; $i++): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?> Orang</option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Check-in</label>
                                <div class="input-icon-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                    <input type="date" name="checkin" id="checkin" onchange="hitungTotal()">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Check-out</label>
                                <div class="input-icon-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                    <input type="date" name="checkout" id="checkout" onchange="hitungTotal()">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card payment-card">
                        <h4>Metode Pembayaran</h4>

                        <!-- NILAI VALUE DIUBAH MENJADI 'QRIS' DAN 'Transfer Bank' AGAR TEPAT SASARAN -->
                        <label class="payment-option">
                            <input type="radio" name="metode_pembayaran" value="QRIS">
                            <div class="payment-info">
                                <strong>QRIS</strong>
                                <span>Scan Cepat via E-Wallet / M-Banking</span>
                            </div>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="metode_pembayaran" value="Transfer Bank">
                            <div class="payment-info">
                                <strong>Transfer Bank</strong>
                                <span>Transfer ke rekening BCA</span>
                            </div>
                        </label>

                        <div class="action-btns">
                            <button type="submit" name="submit_reservasi" class="btn-submit">Bayar Sekarang</button>
                            <a href="../KAMAR/DETAIL_KAMAR.php?id=<?php echo $id_kamar; ?>" class="btn-cancel">Batalkan Reservasi</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <div class="modal-overlay" id="customAlertModal">
        <div class="modal-card">
            <div class="error-icon-wrapper">
                <svg xmlns="http://www.w3.org/2000/svg" width="35" height="35" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" style="color: #a83232;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <p id="customAlertText" style="margin: 20px 0; color: #555; font-size: 14px;"></p>
            <button class="btn-tutup" type="button" onclick="closeCustomAlert()">Tutup</button>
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

    <script>
        const hargaPerMalam = <?php echo $kamar['harga']; ?>;

        function formatRupiah(angka) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka).replace('Rp', 'Rp. ');
        }

        function hitungTotal() {
            let checkin = document.getElementById('checkin').value;
            let checkout = document.getElementById('checkout').value;

            if (checkin && checkout) {
                let d1 = new Date(checkin);
                let d2 = new Date(checkout);
                let timeDiff = d2.getTime() - d1.getTime();
                let daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));

                if (daysDiff <= 0) {
                    daysDiff = 1; 
                }
                let hargaKamar = hargaPerMalam * daysDiff;
                
                let persenDiskon = 0;
                let labelDiskon = "Diskon";
                
                if (daysDiff >= 7) {
                    persenDiskon = 0.10; // Diskon 10%
                    labelDiskon = "Diskon (10%)";
                } else if (daysDiff > 2) {
                    persenDiskon = 0.05; // Diskon 5%
                    labelDiskon = "Diskon (5%)";
                }

                let nominalDiskon = hargaKamar * persenDiskon;
                let hargaSetelahDiskon = hargaKamar - nominalDiskon;

                let biayaLayanan = hargaSetelahDiskon * 0.03;
                let pajak = hargaSetelahDiskon * 0.10;
                let totalBiaya = hargaSetelahDiskon + biayaLayanan + pajak;
                
                document.getElementById('label_kamar_malam').innerHTML = `Harga Kamar<br><small>(1 kamar x ${daysDiff} malam)</small>`;
                document.getElementById('text_harga_kamar').innerText = formatRupiah(hargaKamar);
                
                document.getElementById('label_diskon').innerText = labelDiskon;
                if (nominalDiskon > 0) {
                    document.getElementById('text_diskon').innerText = "- " + formatRupiah(nominalDiskon);
                } else {
                    document.getElementById('text_diskon').innerText = "Rp. -";
                }

                document.getElementById('text_biaya_layanan').innerText = formatRupiah(biayaLayanan);
                document.getElementById('text_pajak').innerText = formatRupiah(pajak);
                document.getElementById('text_total_biaya').innerText = formatRupiah(totalBiaya);
            }
        }

        function showCustomAlert(message) {
            document.getElementById('customAlertText').innerText = message;
            document.getElementById('customAlertModal').style.display = 'flex';
        }

        function closeCustomAlert() {
            document.getElementById('customAlertModal').style.display = 'none';
        }
        
        function validasiForm() {
            let nama = document.querySelector('input[name="nama"]').value.trim();
            let email = document.querySelector('input[name="email"]').value.trim();
            let no_telp = document.querySelector('input[name="no_telp"]').value.trim();
            let jumlah_tamu = document.querySelector('select[name="jumlah_tamu"]').value;
            let checkin = document.querySelector('input[name="checkin"]').value;
            let checkout = document.querySelector('input[name="checkout"]').value;
            let metode_pembayaran = document.querySelector('input[name="metode_pembayaran"]:checked');

            if (nama === "") {
                showCustomAlert("Silahkan isi nama");
                return false;
            }

            if (email === "") {
                showCustomAlert("Silahkan isi email");
                return false;
            }
            
            let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showCustomAlert("Mohon isi dengan format email yang benar contoh : nama@gmail.com");
                return false;
            }

            if (no_telp === "") {
                showCustomAlert("Silahkan isi No telepon");
                return false;
            }
            
            let phoneRegex = /^[0-9]+$/;
            if (!phoneRegex.test(no_telp)) {
                showCustomAlert("Mohon isi No Telepon dengan format angka contoh : 089123456789");
                return false;
            }

            if (jumlah_tamu === "" || jumlah_tamu === null) {
                showCustomAlert("Silahkan isi jumlah tamu terlebih dahulu");
                return false;
            }

            if (checkin === "") {
                showCustomAlert("Silahkan isi tanggal check in");
                return false;
            }

            if (checkout === "") {
                showCustomAlert("Silahkan isi tanggal check out");
                return false;
            }
      
            if (!metode_pembayaran) {
                showCustomAlert("Mohon pilih metode pembayaran untuk melanjutkan pembayaran");
                return false;
            }

            return true; 
        }
    </script>
</body>
</html>