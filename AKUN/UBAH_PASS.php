<?php
session_start();

if (!isset($_SESSION['user_id'])) { 
    header("Location: ../LOGIN.php"); 
    exit(); 
}

$status_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    include '../KONEKSI.php';
    
    if (!isset($koneksi)) {
        if (isset($conn)) { $koneksi = $conn; }
        elseif (isset($db)) { $koneksi = $db; }
        elseif (isset($connect)) { $koneksi = $connect; }
    }

    $user_id          = $_SESSION['user_id'];
    $old_password     = $_POST['old_password'];
    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

 
    if ($new_password !== $confirm_password) {
        $status_message = "match_error";
    } else {
        
        $query = "SELECT password FROM user WHERE id_user = ?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $db_password = $row['password'];

            
            if ($old_password === $db_password) {
                
               
                $update_query = "UPDATE user SET password = ? WHERE id_user = ?";
                $update_stmt = $koneksi->prepare($update_query);
                $update_stmt->bind_param("si", $new_password, $user_id);

                if ($update_stmt->execute()) {
                    $status_message = "success";
                } else {
                    $status_message = "failed";
                }
            } else {
                $status_message = "wrong_old";
            }
        } else {
            $status_message = "failed";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- WAJIB: Link Font Awesome untuk menampilkan icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - Aliyyah Homestay</title>
    <style>
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #fafafa; overflow-x: hidden; width: 100%; }
        
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; box-sizing: border-box; flex: 1; }
        img { max-width: 100%; height: auto; }

       
        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); border-bottom: 1px solid #eaeaea; }
        .header-content { display: flex; justify-content: space-between; align-items: center; min-height: 90px; transition: all 0.3s ease; }
        .logo img { max-height: 80px; width: auto; max-width: 100%; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; flex-wrap: nowrap; align-items: center; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        /* PERBAIKAN: Membungkus form agar posisi absolute tombol kembali menjadi akurat */
        .content-wrapper { flex: 1; padding: 50px 0; width: 100%; position: relative; }
        
        .form-container { width: 100%; max-width: 500px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); box-sizing: border-box; border: 1px solid #eaeaea; }
        .page-title { font-size: 24px; color: #4a2820; font-weight: 700; margin-bottom: 30px; text-align: center; word-wrap: break-word; }
        
        .form-group { margin-bottom: 20px; width: 100%; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 8px; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #e8e8e8; border-radius: 8px; font-size: 15px; outline: none; box-sizing: border-box; }
        .form-group input:focus { border-color: #b85c38; }

        
        .password-wrapper { position: relative; display: flex; align-items: center; width: 100%; }
        .password-wrapper input { padding-right: 45px; }
        .toggle-password { position: absolute; right: 15px; cursor: pointer; display: flex; align-items: center; justify-content: center; background: none; border: none; padding: 0; flex-shrink: 0; }
        .toggle-password svg { width: 20px; height: 20px; fill: none; stroke: #888888; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; transition: stroke 0.2s; }
        .toggle-password:hover svg { stroke: #5c3d2e; }

        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: 600; border: 1px solid transparent; word-wrap: break-word; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        .alert-success { background-color: #d4edda; color: #155724; border-color: #c3e6cb; }

        .btn-group { display: flex; gap: 15px; margin-top: 30px; width: 100%; }
        .btn { flex: 1; padding: 13px; font-size: 15px; font-weight: 600; border-radius: 8px; cursor: pointer; text-align: center; text-decoration: none; border: none; box-sizing: border-box; transition: background-color 0.3s; }
        .btn-save { background-color: #5c2d22; color: #ffffff;}
        .btn-save:hover { background-color: #4a2820; }
        .btn-cancel { background-color: #e0e0e0; color: #333; }
        .btn-cancel:hover { background-color: #cccccc; }

        /* --- CSS TOMBOL KEMBALI --- */
        .btn-back-container {
            position: absolute;
            top: 20px;
            left: 40px;
            z-index: 10;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background-color: #ffffff;
            color: #5c3d2e;
            border: 1px solid #5c3d2e;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-back:hover {
            background-color: #5c3d2e;
            color: #ffffff;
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
            
            .btn-back-container { left: 20px; }
        }

        @media (max-width: 768px) { 
            .container { padding: 0 10px; }
            .header-content { min-height: 60px; }
            .logo img { max-height: 60px; }
            nav ul { gap: 15px; }
            nav ul li a { font-size: 11px; padding-bottom: 2px; }
            
            .content-wrapper { padding: 30px 0; }
            .form-container { margin: 40px auto; padding: 25px 20px; } /* Sesuaikan agar tidak menabrak tombol back */
            .page-title { font-size: 22px; }
            
            
            .footer-grid { grid-template-columns: auto 1fr 1.5fr; gap: 15px; }
            .footer-logo img { max-height: 80px; }
            .footer-col h5 { font-size: 11px; margin-bottom: 8px; }
            .footer-col ul li, .footer-col p { font-size: 9px; }
            .footer-contact-item { gap: 6px; margin-bottom: 8px; }
            .footer-contact-item img { height: 12px; margin-top: 1px; }

            
            .btn-group { flex-direction: column; gap: 10px; }
            
            .btn-back-container { left: 10px; top: 10px; }
            .btn-back { font-size: 12px; padding: 8px 14px; }
        }

        @media (max-width: 480px) { 
            .logo img { max-height: 40px; }
            nav ul { gap: 10px; }
            nav ul li a { font-size: 9px; border-bottom-width: 1px; }
            
            .form-container { margin: 20px auto; padding: 20px 15px; }
            .page-title { font-size: 20px; }
            
            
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

    <!-- KONTEN UTAMA DIBUNGKUS MAIN -->
    <main class="content-wrapper">
        
        <!-- TOMBOL KEMBALI KE AKUN -->
        <div class="btn-back-container">
            <a href="AKUN.php" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Akun
            </a>
        </div>

        <div class="container">
            <div class="form-container">
                <h2 class="page-title">Ubah Password</h2>
                
                <?php if ($status_message === 'match_error'): ?>
                    <div class="alert alert-danger">Konfirmasi password baru tidak cocok!</div>
                <?php elseif ($status_message === 'wrong_old'): ?>
                    <div class="alert alert-danger">Password lama yang Anda masukkan salah!</div>
                <?php elseif ($status_message === 'failed'): ?>
                    <div class="alert alert-danger">Gagal memperbarui password. Periksa database Anda.</div>
                <?php elseif ($status_message === 'success'): ?>
                    <div class="alert alert-success">Password Anda berhasil diperbarui!</div>
                    <meta http-equiv="refresh" content="2;url=../BERANDA.php?page=akun">
                <?php endif; ?>

                <form action="" method="POST">
                    
                    <div class="form-group">
                        <label>Password Lama</label>
                        <div class="password-wrapper">
                            <input type="password" name="old_password" id="oldPassword" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('oldPassword', 'eyeOld')">
                                <svg id="eyeOld" viewBox="0 0 24 24">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" name="new_password" id="newPassword" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('newPassword', 'eyeNew')">
                                <svg id="eyeNew" viewBox="0 0 24 24">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Konfirmasi Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" name="confirm_password" id="confirmPassword" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword', 'eyeConfirm')">
                                <svg id="eyeConfirm" viewBox="0 0 24 24">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="btn-group">
                        <a href="AKUN.php?page=akun" class="btn btn-cancel">Batal</a>
                        <button type="submit" class="btn btn-save">Perbarui Password</button>
                    </div>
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
                    <li><a href="../RESERVASI/RESERVASI.php">Reservasi</a></li>
                    <li><a href="../BERANDA.php">Tentang Kami</a></li>
                    <li><a href="../BERANDA.php">Kontak</a></li>
                    <li><a href="AKUN.php">Akun</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h5>Hubungi Kami</h5>
                <a href="https://maps.app.goo.gl/Wpk14U7K7kgg7Z4r8" target="_blank" class="footer-contact-item">
                    <img src="../maps-pt.png" alt="Alamat">
                    <p>Merdeka Square, Jalan Lapangan Monas, RT.5/RW.2, Gambir, Kota Jakarta Pusat 10110</p>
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
        function togglePassword(inputId, eyeId) {
            const passwordInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(eyeId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            }
        }
        
        <?php if ($status_message === 'success'): ?>
            alert("Password berhasil diperbarui!");
        <?php elseif ($status_message === 'match_error'): ?>
            alert("Gagal: Konfirmasi password baru tidak cocok.");
        <?php elseif ($status_message === 'wrong_old'): ?>
            alert("Gagal: Password lama yang Anda masukkan salah.");
        <?php elseif ($status_message === 'failed'): ?>
            alert("Gagal: Terjadi kesalahan sistem.");
        <?php endif; ?>
    </script>
</body>
</html>