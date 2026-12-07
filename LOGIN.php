<?php
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

include 'KONEKSI.php';
require 'SECRETS.php'; // berisi email, sandi aplikasi, dan token (TIDAK diunggah ke GitHub)

$error_message = "";
$login_success = false;
$is_admin = false;
$is_logged_in = isset($_SESSION['user_id']);
$show_modal_verify = false;
$show_modal_error = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // ===== LOGIN =====
    if (isset($_POST['nama']) && isset($_POST['password'])) {
        $nama = trim($_POST['nama']);
        $password_input = $_POST['password'];

        // Cek di tabel user (prepared statement)
        $stmt = $conn->prepare("SELECT * FROM user WHERE nama = ? LIMIT 1");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $result_user = $stmt->get_result();

        if ($result_user && $result_user->num_rows > 0) {
            $user = $result_user->fetch_assoc();
            if ($password_input === $user['password']) {
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['nama'] = $user['nama'];
                $login_success = true;
            } else {
                $error_message = "Password salah!";
            }
        } else {
            // Kalau bukan user, cek di tabel admin
            $stmt = $conn->prepare("SELECT * FROM admin WHERE nama = ? LIMIT 1");
            $stmt->bind_param("s", $nama);
            $stmt->execute();
            $result_admin = $stmt->get_result();

            if ($result_admin && $result_admin->num_rows > 0) {
                $admin = $result_admin->fetch_assoc();
                if ($password_input === $admin['password']) {
                    $_SESSION['user_id'] = $admin['id_admin'];
                    $login_success = true;
                    $is_admin = true;
                } else {
                    $error_message = "Password salah!";
                }
            } else {
                $error_message = "Nama pengguna tidak ditemukan!";
            }
        }
    }

    // ===== MINTA KODE OTP =====
    elseif (isset($_POST['action']) && $_POST['action'] == 'request_otp') {
        $method  = ($_POST['otp_method'] == 'email') ? 'email' : 'nohp';
        $contact = trim($_POST['contact']);
        $column  = ($method == 'email') ? 'email' : 'no_hp'; // hanya dua nilai ini yang boleh

        $stmt = $conn->prepare("SELECT id_user FROM user WHERE $column = ? LIMIT 1");
        $stmt->bind_param("s", $contact);
        $stmt->execute();
        $res_cek = $stmt->get_result();

        if ($res_cek && $res_cek->num_rows > 0) {
            $otp_acak = random_int(100000, 999999);

            // Disimpan sebagai "pending" dulu. Baru jadi reset_target setelah OTP benar.
            $_SESSION['pending_target'] = $contact;
            $_SESSION['otp_code'] = $otp_acak;
            $_SESSION['otp_time'] = time();
            $_SESSION['otp_attempts'] = 0;
            unset($_SESSION['reset_target']);

            if ($method == 'email') {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = SMTP_USER;
                    $mail->Password   = SMTP_PASS;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port       = 465;

                    $mail->setFrom(SMTP_USER, 'Aliyyah Homestay');
                    $mail->addAddress($contact);
                    $mail->isHTML(true);
                    $mail->Subject = 'Kode OTP untuk Atur Ulang Kata Sandi';
                    $mail->Body    = "Halo,<br><br>" .
                        "Kami menerima permintaan untuk mengatur ulang kata sandi (password) pada akun Anda.<br><br>" .
                        "Untuk melanjutkan, silakan gunakan kode satu kali pakai (OTP) berikut: <br><br>" .
                        "<b>[Kode OTP: " . $otp_acak . "]</b><br><br>" .
                        "Kode ini bersifat rahasia dan berlaku 10 menit. Jangan bagikan kode ini kepada siapa pun.<br><br>" .
                        "Salam,<br>" .
                        "Tim Aliyyah Homestay";
                    $mail->send();
                    $show_modal_verify = true;
                } catch (Exception $e) {
                    echo "<script>alert('Gagal mengirim email. Silakan coba lagi.');</script>";
                }
            } else {
                // Kirim lewat WhatsApp (Fonnte)
                $target = $contact;
                if (substr($target, 0, 1) == '0') {
                    $target = '62' . substr($target, 1);
                }

                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.fonnte.com/send',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => array(
                        'target' => $target,
                        'message' => "Permintaan reset kata sandi diterima. Gunakan kode verifikasi untuk mengatur ulang kata sandi. Jika Anda tidak merasa melakukan permintaan ini, abaikan pesan tersebut. Kode: " . $otp_acak,
                    ),
                    CURLOPT_HTTPHEADER => array(
                        "Authorization: " . FONNTE_TOKEN
                    ),
                ));
                curl_exec($curl);
                curl_close($curl);
                $show_modal_verify = true;
            }
        } else {
            echo "<script>alert('Data tidak terdaftar di sistem!');</script>";
        }
    }

    // ===== VERIFIKASI OTP (dicek di server, bukan di browser) =====
    elseif (isset($_POST['action']) && $_POST['action'] == 'verify_otp') {
        $otp_input = trim($_POST['otp']);
        $masih_berlaku = isset($_SESSION['otp_code'], $_SESSION['otp_time'])
                         && (time() - $_SESSION['otp_time']) <= 600
                         && ($_SESSION['otp_attempts'] ?? 0) < 5;

        if ($masih_berlaku && hash_equals((string)$_SESSION['otp_code'], $otp_input)) {
            $_SESSION['reset_target'] = $_SESSION['pending_target'];
            unset($_SESSION['pending_target'], $_SESSION['otp_time'], $_SESSION['otp_attempts']);
            header('Location: RESET_PASSWORD.php');
            exit;
        } else {
            $_SESSION['otp_attempts'] = ($_SESSION['otp_attempts'] ?? 0) + 1;
            $show_modal_error = true;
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
    <title>Aliyyah Homestay - Login</title>
    <style>
        /* --- GENERAL STYLES & RESET --- */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        html, body {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            overflow-x: hidden;
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container { width: 100%; max-width: 1200px; padding: 0 40px; margin: 0 auto; }
        img { max-width: 100%; }

        header { width: 100%; background: #fff; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
        .header-content { display: flex; justify-content: space-between; align-items: center; height: 90px; transition: all 0.3s ease; }
        .logo img { height: 120px; width: auto; display: block; object-fit: contain; margin: 0; transition: all 0.3s ease; }
        
        nav ul { display: flex; list-style: none; gap: 50px; transition: all 0.3s ease; }
        nav ul li a { text-decoration: none; color: #5c3d2e; font-size: 17px; font-weight: 500; padding-bottom: 6px; border-bottom: 2px solid transparent; transition: all 0.2s ease; white-space: nowrap; }
        nav ul li a:hover, nav ul li a.active { font-weight: 700; border-bottom: 2px solid; }

        .login-section { flex: 1; display: flex; justify-content: center; align-items: center; padding: 60px 20px; width: 100%; box-sizing: border-box; }
        .login-card { width: 100%; max-width: 500px; background: #ffffff; border: 1px solid #f2f2f2; border-radius: 12px; padding: 40px 45px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015); text-align: center; box-sizing: border-box; }
        .login-card .brand-logo { height: 110px; width: auto; max-width: 100%; margin-bottom: 20px; object-fit: contain; }
        
        .login-card h3 { font-family: 'Montserrat', sans-serif; font-size: 32px; color: #4a2820; font-weight: 700; margin-bottom: 12px; }
        .login-card h4 { font-family: 'Montserrat', sans-serif; font-size: 16px; color: #4a2820; font-weight: 400; margin-bottom: 35px; letter-spacing: 0.3px; }
        
        .alert-danger { background-color: #fce8e6; color: #a83232; font-size: 13.5px; padding: 10px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #f5c2bc; text-align: center; font-family: 'Montserrat', sans-serif; word-wrap: break-word; }
        
        .input-field { position: relative; margin-bottom: 20px; display: flex; align-items: center; width: 100%; }
        .input-field svg:first-child { position: absolute; left: 18px; width: 22px; height: 22px; color: #4a2820; pointer-events: none; stroke-width: 1.8; flex-shrink: 0; }
        .input-field input, .input-field select { width: 100%; padding: 16px 20px 16px 55px; background-color: #ffffff; border: 1px solid #dcdcdc; border-radius: 8px; font-size: 15px; outline: none; color: #333333; font-family: 'Montserrat', sans-serif; box-sizing: border-box; }
        .input-field select { padding-left: 20px; -webkit-appearance: none; -moz-appearance: none; appearance: none; }
        .input-field input::placeholder { color: #a3918d; font-weight: 400; }
        .input-field input:focus, .input-field select:focus { border-color: #4a2820; box-shadow: 0 0 0 3px rgba(74, 40, 32, 0.1); }
        
        .toggle-password { position: absolute; right: 18px; width: 22px; height: 22px; color: #4a2820; cursor: pointer; z-index: 5; stroke-width: 1.8; flex-shrink: 0; }
        
        .btn-submit { width: 100%; padding: 16px; background-color: #5c2d22; color: #ffffff; border: none; border-radius: 8px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 15px; margin-bottom: 25px; display: block; font-family: 'Montserrat', sans-serif; letter-spacing: 0.5px; box-sizing: border-box; }
        .btn-submit:hover { background-color: #4a2820; }
        .btn-cancel { background-color: #e0e0e0; color: #333; margin-bottom: 0; }
        .btn-cancel:hover { background-color: #cccccc; }
        
        .register-redirect { font-size: 14px; color: #4a2820; text-decoration: underline; font-weight: 500; word-wrap: break-word; display: inline-block; }
        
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

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 20px; box-sizing: border-box; }
        .modal-card { background: white; padding: 40px 30px; border-radius: 12px; max-width: 420px; width: 100%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.15); box-sizing: border-box; }
        .modal-card h3 { font-family: 'Montserrat', sans-serif; color: #4a2820; font-size: 20px; font-weight: 700; margin-bottom: 10px; word-wrap: break-word; }
        .modal-card p { font-size: 13.5px; color: #555; margin-bottom: 25px; line-height: 1.5; word-wrap: break-word; }
        
        .error-icon-wrapper { width: 70px; height: 70px; border-radius: 50%; background: #fce8e6; border: 3px solid #f5c2bc; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; flex-shrink: 0; }
        .error-icon-wrapper svg { width: 35px; height: 35px; color: #a83232; }
        
        .success-icon-wrapper { width: 85px; height: 85px; border-radius: 50%; border: 5px solid #5c2d22; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; flex-shrink: 0; }

        @media (max-width: 992px) { /* Mode Tablet */
            .container { padding: 0 20px; }
            
            .header-content { flex-direction: row; height: 75px; }
            .logo img { height: 80px; }
            nav ul { gap: 20px; }
            nav ul li a { font-size: 15px; }

            .footer-grid { grid-template-columns: auto 1fr 1fr; gap: 20px; }
            .footer-logo img { height: 120px; }
        }

        @media (max-width: 768px) { /* Mode HP / Mobile */
            .header-content { flex-direction: row; height: 60px; padding: 0 10px; justify-content: space-between; }
            .logo img { height: 50px; }
            nav ul { gap: 12px; flex-wrap: nowrap; } 
            nav ul li a { font-size: 12px; padding-bottom: 2px; }
            
            .login-card { padding: 30px 20px; }
            .login-card h3 { font-size: 26px; }
            .login-card h4 { font-size: 14px; }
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

        @media (max-width: 480px) { /* Mode Layar HP Sangat Kecil */
            nav ul { gap: 8px; }
            nav ul li a { font-size: 10px; }
            .logo img { height: 40px; }

            .login-card h3 { font-size: 22px; }
            .btn-submit { font-size: 14px; padding: 14px; }
            .input-field input, .input-field select { font-size: 14px; padding-left: 45px; }
            .input-field svg:first-child { left: 14px; width: 18px; height: 18px; }
            .toggle-password { right: 14px; width: 18px; height: 18px; }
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
            <div class="logo"><img src="lg.png" alt="Aliyyah Homestay"></div>
            <nav>
                <ul>
                    <li><a href="<?php echo $is_logged_in ? 'BERANDA.php' : '#'; ?>" <?php if (!$is_logged_in) echo 'onclick="showAuthWarning(event)"'; ?>>Beranda</a></li>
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
            <h3>Selamat Datang</h3>
            <h4>Masuk Untuk Melanjutkan Ke Akun Anda</h4>
            <?php if (!empty($error_message)): ?><div class="alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
            
            <form id="loginForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="input-field">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                    <input type="text" name="nama" placeholder="Masukkan Nama" required>
                </div>
                
                <div class="input-field" style="margin-bottom: 10px;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <input type="password" id="passwordInput" name="password" placeholder="Masukkan Password" required>
                    
                    <svg id="iconEyeOpen" class="toggle-password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg id="iconEyeClosed" class="toggle-password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </div>
                
                <div style="text-align: right; margin-bottom: 20px;">
                    <a href="#" onclick="openModal('modalRequestOTP'); return false;" style="font-family: 'Montserrat', sans-serif; font-size: 13.5px; color: #4a2820; font-weight: 600; text-decoration: none; transition: 0.2s;">Lupa Kata Sandi?</a>
                </div>
                
                <button type="submit" class="btn-submit">Login</button>
            </form>
            <a href="REGISTRASI.php" class="register-redirect">Belum Punya Akun? Registrasi Sekarang</a>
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
            <button class="btn-submit" onclick="closeModal('authWarningModal')" style="margin-bottom: 0;">Tutup</button>
        </div>
    </div>

    <div class="modal-overlay" id="modalRequestOTP">
        <div class="modal-card">
            <h3>Lupa Password</h3>
            <p style="margin-bottom: 15px;">Pilih metode pengiriman kode verifikasi OTP.</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="request_otp">
                
                <div class="input-field" style="margin-bottom: 15px;">
                    <select name="otp_method" id="otpMethod" onchange="updatePlaceholder()">
                        <option value="email">Kirim lewat Email</option>
                        <option value="nohp">Kirim lewat No HP (WhatsApp)</option>
                    </select>
                </div>

                <div class="input-field" style="margin-bottom: 25px;">
                    <input type="text" id="contactInput" name="contact" placeholder="Masukkan Email Anda" required style="padding-left: 20px;">
                </div>

                <button type="submit" class="btn-submit" style="margin-bottom: 10px;">Kirim Kode OTP</button>
                <button type="button" class="btn-submit btn-cancel" onclick="closeModal('modalRequestOTP')">Batal</button>
            </form>
        </div>
    </div>

    <!-- Verifikasi OTP: dikirim ke server dan dicek di PHP -->
    <div class="modal-overlay" id="modalVerifyOTP" <?php if ($show_modal_verify) echo 'style="display: flex;"'; ?>>
        <div class="modal-card">
            <h3>Verifikasi OTP</h3>
            <p>Masukkan kode OTP 6 digit yang telah dikirimkan.</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="verify_otp">
                <div class="input-field" style="margin-bottom: 25px;">
                    <input type="text" id="otpInput" name="otp" placeholder="Masukkan Kode OTP" maxlength="6" inputmode="numeric" required style="text-align: center; font-weight: bold; letter-spacing: 5px; padding-left: 0;">
                </div>
                <button type="submit" class="btn-submit" style="margin-bottom: 10px;">Verifikasi Sekarang</button>
                <button type="button" class="btn-submit btn-cancel" onclick="closeModal('modalVerifyOTP')">Batal</button>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalErrorOTP" <?php if ($show_modal_error) echo 'style="display: flex;"'; ?>>
        <div class="modal-card">
            <div class="error-icon-wrapper">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </div>
            <h3 style="color: #a83232;">Verifikasi Gagal!</h3>
            <p>Kode OTP yang Anda masukkan salah atau sudah kadaluarsa.</p>
            <button class="btn-submit" onclick="retryOTP()" style="margin-bottom: 0;">Coba Lagi</button>
        </div>
    </div>

    <?php if ($login_success && !$is_admin): ?>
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
        function showAuthWarning(event) {
            event.preventDefault();
            openModal('authWarningModal');
        }

        function updatePlaceholder() {
            var method = document.getElementById('otpMethod').value;
            var input = document.getElementById('contactInput');
            if (method === 'email') {
                input.type = 'email';
                input.placeholder = 'Masukkan Email Anda';
            } else {
                input.type = 'tel';
                input.placeholder = 'Masukkan No HP Anda (cth: 081234xxx)';
            }
        }

        const iconEyeOpen = document.getElementById('iconEyeOpen');
        const iconEyeClosed = document.getElementById('iconEyeClosed');
        const passwordInput = document.getElementById('passwordInput');

        function togglePasswordVisibility() {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            iconEyeOpen.style.display = isPassword ? 'block' : 'none';
            iconEyeClosed.style.display = isPassword ? 'none' : 'block';
        }

        iconEyeOpen.addEventListener('click', togglePasswordVisibility);
        iconEyeClosed.addEventListener('click', togglePasswordVisibility);

        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function retryOTP() {
            closeModal('modalErrorOTP');
            openModal('modalVerifyOTP');
        }

        <?php if ($login_success): ?>
            <?php if ($is_admin): ?>
                window.location.replace('ADMIN/DAFTAR_KAMAR.php');
            <?php else: ?>
                setTimeout(function() {
                    window.location.replace('BERANDA.php');
                }, 3000);
            <?php endif; ?>
        <?php endif; ?>
    </script>
</body>
</html>