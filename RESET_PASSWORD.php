<?php
session_start();
include 'KONEKSI.php';

// Variabel untuk navigasi header/footer
$is_logged_in = isset($_SESSION['user_id']);
$error_message = "";

// Proteksi: user harus sudah melewati proses OTP
if (!isset($_SESSION['reset_target'])) {
    echo "<script>alert('Akses ditolak. Silakan ulangi proses lupa password.'); window.location.href='LOGIN.php';</script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    $target = $_SESSION['reset_target'];

    if ($password_baru !== $konfirmasi_password) {
        $error_message = "Password tidak sama!";
    } else {
        // Update password di database (prepared statement)
        $stmt = $conn->prepare("UPDATE user SET password = ? WHERE email = ? OR no_hp = ?");
        $stmt->bind_param("sss", $password_baru, $target, $target);

        if ($stmt->execute()) {
            // Hapus sesi reset agar halaman ini tidak bisa dipakai ulang
            unset($_SESSION['reset_target']);
            unset($_SESSION['otp_code']);

            echo "<script>alert('Password Anda berhasil diperbarui. Silakan login.'); window.location.href='LOGIN.php';</script>";
            exit;
        } else {
            $error_message = "Terjadi kesalahan sistem.";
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
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Mogra&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Aliyyah Homestay</title>
    <style>
        /* --- GENERAL STYLES & RESET --- */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        html, body { margin: 0; padding: 0; box-sizing: border-box; overflow-x: hidden; width: 100%; min-height: 100vh; display: flex; flex-direction: column; background-color: #ffffff; }
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        img { max-width: 100%; }

        /* --- HEADER & NAV --- */
        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
        .header-content { display: flex; justify-content: space-between; align-items: center; height: 90px; transition: all 0.3s ease; }
        .logo img { height: 120px; width: auto; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        /* --- LOGIN CARD STYLES (Dipakai untuk Reset Password) --- */
        .login-section { flex: 1; display: flex; justify-content: center; align-items: center; padding: 60px 20px; }
        .login-card { width: 100%; max-width: 500px; background: #ffffff; border: 1px solid #f2f2f2; border-radius: 12px; padding: 40px 45px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015); text-align: center; }
        .login-card .brand-logo { height: 110px; width: auto; margin-bottom: 20px; object-fit: contain; }
        
        .login-card h3 { font-family: 'Montserrat', sans-serif; font-size: 32px; color: #4a2820; font-weight: 700; margin-bottom: 12px; }
        .login-card h4 { font-family: 'Montserrat', sans-serif; font-size: 16px; color: #4a2820; font-weight: 400; margin-bottom: 35px; letter-spacing: 0.3px; }
        
        .alert-danger { background-color: #fce8e6; color: #a83232; font-size: 13.5px; padding: 10px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #f5c2bc; text-align: center; font-family: 'Montserrat', sans-serif; }
        
        .input-field { position: relative; margin-bottom: 20px; display: flex; align-items: center; }
        .input-field svg:first-child { position: absolute; left: 18px; width: 22px; height: 22px; color: #4a2820; pointer-events: none; stroke-width: 1.8; }
        .input-field input { width: 100%; padding: 16px 50px 16px 55px; background-color: #ffffff; border: 1px solid #dcdcdc; border-radius: 8px; font-size: 15px; outline: none; color: #333333; font-family: 'Montserrat', sans-serif; }
        .input-field input::placeholder { color: #a3918d; font-weight: 400; }
        .input-field input:focus { border-color: #4a2820; box-shadow: 0 0 0 3px rgba(74, 40, 32, 0.1); }
        
        .toggle-password { position: absolute; right: 18px; width: 22px; height: 22px; color: #4a2820; cursor: pointer; z-index: 5; stroke-width: 1.8; }
        
        .btn-submit { width: 100%; padding: 16px; background-color: #5c2d22; color: #ffffff; border: none; border-radius: 8px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 15px; margin-bottom: 25px; display: block; font-family: 'Montserrat', sans-serif; letter-spacing: 0.5px; transition: 0.3s; }
        .btn-submit:hover { background-color: #4a2820; }
        
        /* --- FOOTER --- */
        footer { width: 100%; background-color: #4a2820; margin-top: auto; padding: 20px 0; position: relative; overflow: hidden; }
        .footer-grid { display: grid; grid-template-columns: auto 1fr 1.5fr; gap: 40px; align-items: center; transition: all 0.3s ease; }
        .footer-logo { display: flex; align-items: center; height: 100px; justify-content: center; }
        .footer-logo img { height: 200px; max-width: 220px; filter: brightness(0) invert(1); object-fit: contain; display: block; margin: 0; flex-shrink: 0; transition: all 0.3s ease; }
        
        .footer-col h5 { font-size: 15px; font-weight: 700; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.8px; color: #d7ccc8; }
        .footer-col ul { list-style: none; }
        .footer-col ul li { margin-bottom: 6px; color: #dfd5d2; font-size: 14px; cursor: pointer; transition: color 0.2s; }
        .footer-col ul li:hover { color: #ffffff; }
        .footer-col ul li a { color: inherit; text-decoration: none; display: inline-block; width: 100%; }
        
        .footer-col p { margin-bottom: 0; color: #dfd5d2; font-size: 14px; transition: color 0.2s; }
        .footer-contact-item { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; text-decoration: none; }
        a.footer-contact-item:hover p { color: #ffffff; }
        .footer-contact-item img { height: 16px; width: auto; object-fit: contain; }
        .footer-contact-item p { word-break: break-word; }

        /* --- MODAL (OVERLAY & CARD) --- */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-card { background: white; padding: 40px 30px; border-radius: 12px; max-width: 420px; width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .modal-card h3 { font-family: 'Montserrat', sans-serif; color: #4a2820; font-size: 20px; font-weight: 700; margin-bottom: 10px; }
        .modal-card p { font-size: 13.5px; color: #555; margin-bottom: 25px; line-height: 1.5; }
        .error-icon-wrapper { width: 70px; height: 70px; border-radius: 50%; background: #fce8e6; border: 3px solid #f5c2bc; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; }

        /* =========================================
           --- MEDIA QUERIES (RESPONSIVE HEADER & FOOTER DIKUNCI HORIZONTAL) ---
           ========================================= */
        @media (max-width: 992px) { /* Mode Tablet */
            .container { padding: 0 20px; }
            
            /* Header Tetap Horizontal */
            .header-content { flex-direction: row; height: 75px; }
            .logo img { height: 80px; }
            nav ul { gap: 20px; }
            nav ul li a { font-size: 15px; }

            /* Footer Tetap Horizontal */
            .footer-grid { grid-template-columns: auto 1fr 1fr; gap: 20px; }
            .footer-logo img { height: 120px; }
        }

        @media (max-width: 768px) { /* Mode HP Besar */
            /* HEADER: Mengunci Horizontal */
            .header-content { flex-direction: row; height: 60px; padding: 0 10px; justify-content: space-between; }
            .logo img { height: 50px; }
            nav ul { gap: 12px; flex-wrap: nowrap; } 
            nav ul li a { font-size: 12px; padding-bottom: 2px; }
            
            /* KONTEN TENGAH */
            .login-card { padding: 40px 25px; }
            .login-card h3 { font-size: 26px; }
            .modal-card { padding: 30px 20px; }

            /* FOOTER: Mengunci Horizontal 3 Kolom */
            .footer-grid { grid-template-columns: 25% 35% 40%; gap: 10px; padding: 10px 0; text-align: left; }
            .footer-logo { height: auto; justify-content: flex-start; }
            .footer-logo img { height: 70px; max-width: 100%; object-fit: contain; }
            .footer-col h5 { font-size: 11px; margin-bottom: 8px; }
            .footer-col ul li { font-size: 10px; margin-bottom: 4px; }
            .footer-contact-item { gap: 6px; margin-bottom: 6px; align-items: flex-start; }
            .footer-contact-item img { height: 14px; margin-top: 1px; }
            .footer-contact-item p { font-size: 9px; line-height: 1.4; }
        }

        @media (max-width: 480px) { /* Mode HP Kecil */
            /* Header di HP Kecil */
            nav ul { gap: 8px; }
            nav ul li a { font-size: 10px; }
            .logo img { height: 40px; }

            /* Form & Tombol di HP Kecil */
            .login-card h3 { font-size: 22px; }
            .login-card h4 { font-size: 13px; }
            .btn-submit { font-size: 14px; padding: 14px; }
            .input-field input { font-size: 14px; padding: 14px 45px 14px 45px; }
            .input-field svg:first-child { left: 14px; width: 18px; height: 18px; }
            .toggle-password { right: 14px; width: 18px; height: 18px; }

            /* Footer di HP Kecil */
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

    <header>
        <div class="container header-content">
            <div class="logo"><img src="lg.png" alt="Aliyyah Homestay"></div>
            <nav>
                <ul>
                    <li><a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Beranda</a></li>
                    <li><a href="<?php echo $is_logged_in ? 'KAMAR/KAMAR.PHP' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kamar</a></li>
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

    <main class="login-section">
        <div class="login-card">
            <img src="lg.png" alt="Aliyyah Homestay" class="brand-logo">
            <h3>Reset Password Baru</h3>
            <h4>Silakan buat kata sandi baru untuk akun Anda</h4>
            
            <?php if (isset($error_message) && !empty($error_message)): ?>
                <div class="alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <input type="password" id="passwordInput1" name="password_baru" placeholder="Password Baru" required>
                    <svg id="iconEyeOpen1" class="toggle-password" onclick="togglePasswordVisibility('passwordInput1', 'iconEyeOpen1', 'iconEyeClosed1')" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg id="iconEyeClosed1" class="toggle-password" onclick="togglePasswordVisibility('passwordInput1', 'iconEyeOpen1', 'iconEyeClosed1')" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </div>
                
                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <input type="password" id="passwordInput2" name="konfirmasi_password" placeholder="Konfirmasi Password" required>
                    <svg id="iconEyeOpen2" class="toggle-password" onclick="togglePasswordVisibility('passwordInput2', 'iconEyeOpen2', 'iconEyeClosed2')" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg id="iconEyeClosed2" class="toggle-password" onclick="togglePasswordVisibility('passwordInput2', 'iconEyeOpen2', 'iconEyeClosed2')" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </div>
                <button type="submit" class="btn-submit">Ubah Password</button>
            </form>
        </div>
    </main>

    <!-- Modal Warning (Jika Belum Login & Menekan Menu) -->
    <div class="modal-overlay" id="authWarningModal">
        <div class="modal-card">
            <div class="error-icon-wrapper">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" style="width: 35px; height: 35px; color: #a83232;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <h3>Maaf</h3>
            <p style="margin: 20px 0; font-size: 14.5px; color: #555; font-weight: 500;">silakan melakukan login/ registrasi dulu</p>
            <button class="btn-submit" onclick="document.getElementById('authWarningModal').style.display='none'" style="margin-bottom: 0;">Tutup</button>
        </div>
    </div>

    <footer>
        <div class="container footer-grid">
            <div class="footer-logo">
                <img src="lg.png" alt="Aliyyah Homestay Logo">
            </div>
            <div class="footer-col">
                <h5>Menu</h5>
                <ul>
                    <li><a href="<?php echo $is_logged_in ? 'KAMAR/KAMAR.PHP' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kamar</a></li>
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
    
    <script>
        // JS Untuk Show/Hide Password
        function togglePasswordVisibility(inputId, eyeOpenId, eyeClosedId) {
            const input = document.getElementById(inputId);
            const open = document.getElementById(eyeOpenId);
            const closed = document.getElementById(eyeClosedId);
            if (input.type === 'password') {
                input.type = 'text';
                open.style.display = 'block';
                closed.style.display = 'none';
            } else {
                input.type = 'password';
                open.style.display = 'none';
                closed.style.display = 'block';
            }
        }

        // Fungsi JavaScript untuk menampilkan pop-up pembatasan auth
        function showAuthWarning(event) {
            event.preventDefault(); // Mencegah navigasi / refresh halaman
            document.getElementById('authWarningModal').style.display = 'flex';
        }
    </script>
</body>
</html>