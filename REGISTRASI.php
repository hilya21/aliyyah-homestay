<?php
session_start();
include 'KONEKSI.php';

$is_logged_in = isset($_SESSION['user_id']);
$error_message = "";
$is_registration_success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama     = trim($_POST['nama']);
    $no_hp    = trim($_POST['no_hp']);
    $alamat   = trim($_POST['alamat']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Cek apakah nama atau email sudah terdaftar (prepared statement)
    $cek = $conn->prepare("SELECT id_user FROM user WHERE nama = ? OR email = ? LIMIT 1");
    $cek->bind_param("ss", $nama, $email);
    $cek->execute();
    $cek->store_result();

    if ($cek->num_rows > 0) {
        $error_message = "Nama atau Email sudah terdaftar! Gunakan yang lain.";
    } else {
        // Simpan user baru
        $simpan = $conn->prepare("INSERT INTO user (nama, no_hp, alamat, email, password) VALUES (?, ?, ?, ?, ?)");
        $simpan->bind_param("sssss", $nama, $no_hp, $alamat, $email, $password);

        if ($simpan->execute()) {
            $is_registration_success = true;
            $is_logged_in = true;

            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['nama'] = $nama;
        } else {
            $error_message = "Gagal mendaftar. Silakan coba lagi.";
        }
        $simpan->close();
    }
    $cek->close();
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
    <title>Aliyyah Homestay - Registrasi Desktop</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        html, body { margin: 0; padding: 0; box-sizing: border-box; overflow-x: hidden; width: 100%; min-height: 100vh; display: flex; flex-direction: column; background-color: #ffffff; }
        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        img { max-width: 100%; }
        .text-center { text-align: center; }

        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
        .header-content { display: flex; justify-content: space-between; align-items: center; height: 90px; transition: all 0.3s ease; }
        .logo img { height: 120px; width: auto; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        .login-section { flex: 1; display: flex; justify-content: center; align-items: center; padding: 60px 20px; }
        .login-card { width: 100%; max-width: 460px; background: #ffffff; border: 1px solid #f2f2f2; border-radius: 12px; padding: 40px 35px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015); text-align: center; }
        .login-card .brand-logo { height: 130px; width: auto; margin-bottom: 15px; object-fit: contain; }
        .login-card h3 { font-family: 'Montserrat', sans-serif; font-size: 22px; color: #4a2820; font-weight: 700; margin-bottom: 25px; }
        
        .alert-danger { background-color: #fce8e6; color: #a83232; font-size: 13.5px; padding: 10px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #f5c2bc; }

        .input-field { position: relative; margin-bottom: 16px; display: flex; align-items: center; }
        .input-field svg { position: absolute; left: 15px; width: 20px; height: 20px; color: #4a2820; pointer-events: none; }
        .input-field input { width: 100%; padding: 14px 15px 14px 50px; background-color: #ffffff; border: 1px solid #dcdcdc; border-radius: 6px; font-size: 13.5px; outline: none; transition: all 0.2s ease; color: #333333; }
        .input-field input::placeholder { color: #b3b3b3; }
        .input-field input:focus { border-color: #4a2820; box-shadow: 0 0 0 3px rgba(74, 40, 32, 0.1); }
        
        .input-field .toggle-password { position: absolute; right: 15px; left: auto; cursor: pointer; pointer-events: auto; transition: color 0.2s; }
        .input-field .toggle-password:hover { color: #5c3d2e; }

        .btn-submit { width: 100%; padding: 14px; background-color: #5c2d22; color: #ffffff; border: none; border-radius: 6px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; margin-bottom: 20px; transition: background 0.2s; }
        .btn-submit:hover { background-color: #4a2820; }
        .register-redirect { font-size: 14px; color: #4a2820; text-decoration: underline; font-weight: 500; }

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

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-card { background: white; padding: 40px 30px; border-radius: 12px; max-width: 420px; width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .modal-card h3 { font-family: 'Montserrat', sans-serif; color: #4a2820; font-size: 20px; font-weight: 700; margin-bottom: 10px; }
        .modal-card p { font-size: 13.5px; color: #555; margin-bottom: 25px; line-height: 1.5; }
        .error-icon-wrapper { width: 70px; height: 70px; border-radius: 50%; background: #fce8e6; border: 3px solid #f5c2bc; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; }
        .success-icon-wrapper { width: 85px; height: 85px; border-radius: 50%; border: 5px solid #5c2d22; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; }

        @media (max-width: 992px) { /* Mode Tablet */
            .container { padding: 0 20px; }
            
            .header-content { flex-direction: row; height: 75px; }
            .logo img { height: 80px; }
            nav ul { gap: 20px; }
            nav ul li a { font-size: 15px; }

            .footer-grid { grid-template-columns: auto 1fr 1fr; gap: 20px; }
            .footer-logo img { height: 120px; }
        }

        @media (max-width: 768px) { /* Mode HP Besar */
            .header-content { flex-direction: row; height: 60px; padding: 0 10px; justify-content: space-between; }
            .logo img { height: 50px; }
            nav ul { gap: 12px; flex-wrap: nowrap; } 
            nav ul li a { font-size: 12px; padding-bottom: 2px; }
            
            .login-card { padding: 30px 20px; }
            .login-card h3 { font-size: 20px; margin-bottom: 20px; }
            .login-card .brand-logo { height: 100px; }
            .modal-card { padding: 30px 20px; }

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
            nav ul { gap: 8px; }
            nav ul li a { font-size: 10px; }
            .logo img { height: 40px; }

            .login-card h3 { font-size: 18px; }
            .btn-submit { font-size: 14px; padding: 12px; }
            .input-field input { font-size: 13px; padding: 12px 15px 12px 45px; }
            .input-field svg { left: 12px; width: 18px; height: 18px; }
            .register-redirect { font-size: 13px; }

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
            <div class="logo">
                <img src="lg.png" alt="Aliyyah Homestay">
            </div>
            <nav>
                <ul>
                    <li>
                        <a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" 
                           <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Beranda</a>
                    </li>
                    <li><a href="<?php echo $is_logged_in ? 'KAMAR/KAMAR.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kamar</a></li>
                    <li><a href="<?php echo $is_logged_in ? 'RESERVASI/RESERVASI.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Reservasi</a></li>
                    <?php if ($is_logged_in): ?>
                        <li><a href="AKUN/AKUN.php">Akun</a></li>
                    <?php else: ?>
                        <li><a href="LOGIN.php" class="active">Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="login-section">
        <div class="login-card">
            <img src="lg.png" alt="Aliyyah Homestay" class="brand-logo">
            <h3>Registrasi Akun Anda</h3>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                    <input type="text" name="nama" placeholder="Masukkan Nama" value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>" required>
                </div>

                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-2.824-1.722-5.114-4.014-6.837-6.837l1.293-.97.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                    </svg>
                    <input type="tel" name="no_hp" placeholder="Masukkan No. Hp" value="<?php echo isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : ''; ?>" required>
                </div>

                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21.75h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21.75h8.25" />
                    </svg>
                    <input type="text" name="alamat" placeholder="Masukkan Alamat" value="<?php echo isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?>" required>
                </div>

                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25H4.25a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5H4.25A2.25 2.25 0 0 0 2.25 6.75m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                    <input type="email" name="email" placeholder="Masukkan Email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>

                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <input type="password" id="passwordInput" name="password" placeholder="Masukkan Password" required>
                    
                    <div id="togglePasswordBtn" class="toggle-password">
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="position: static; display: block; width: 20px; height: 20px;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12c1.387 4.178 5.324 7.178 9.963 7.178 2.133 0 4.12-.619 5.8-1.686m3.98-4.223a10.477 10.477 0 0 0 1.934-3.777C20.22 7.722 16.283 4.5 11.644 4.5c-2.133 0-4.12.619-5.8 1.686M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 19.5 4.5 4.5" />
                        </svg>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Registrasi Sekarang</button>
            </form>

            <a href="LOGIN.php" class="register-redirect">Kembali Ke Login</a>
        </div>
    </main>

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

    <?php if ($is_registration_success): ?>
    <div class="modal-overlay" id="successModal" style="display: flex;">
        <div class="modal-card" style="max-width: 500px; padding: 50px 30px;">
            <div class="success-icon-wrapper">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="4" stroke="#5c2d22" style="width: 45px; height: 45px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>
            <h3 style="font-family: 'Montserrat', sans-serif; font-size: 24px; color: #5c2d22; font-weight: 700; margin-bottom: 15px;">Selamat Kamu Sudah Login</h3>
            <p style="font-size: 15px; color: #333; font-weight: 500; line-height: 1.5; margin: 0;">Selamat Datang, Silahkan Lakukan Pemesanan<br>Pada Menu Kamar dan Menu Reservasi</p>
        </div>
    </div>
    <script>
        // Setelah 3 detik, arahkan ke Beranda
        setTimeout(function() {
            window.location.href = 'BERANDA.php';
        }, 3000);
    </script>
    <?php endif; ?>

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
                    <li>
                        <a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" 
                           <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Tentang Kami</a>
                    </li>
                    <li>
                        <a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" 
                           <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Kontak</a>
                    </li>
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
        document.addEventListener("DOMContentLoaded", function() {
            const passwordInput = document.getElementById('passwordInput');
            const togglePasswordBtn = document.getElementById('togglePasswordBtn');
            const eyeIcon = document.getElementById('eyeIcon');

            const eyeOpenPath = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            `;

            const eyeClosedPath = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12c1.387 4.178 5.324 7.178 9.963 7.178 2.133 0 4.12-.619 5.8-1.686m3.98-4.223a10.477 10.477 0 0 0 1.934-3.777C20.22 7.722 16.283 4.5 11.644 4.5c-2.133 0-4.12.619-5.8 1.686M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 19.5 4.5 4.5" />
            `;

            togglePasswordBtn.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text'; 
                    eyeIcon.innerHTML = eyeOpenPath; // Mata Melek
                } else {
                    passwordInput.type = 'password'; 
                    eyeIcon.innerHTML = eyeClosedPath; // Mata Dicoret
                }
            });
        });

        function showAuthWarning(event) {
            event.preventDefault(); 
            document.getElementById('authWarningModal').style.display = 'flex';
        }
    </script>
</body>
</html>