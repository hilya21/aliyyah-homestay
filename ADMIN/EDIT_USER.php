<?php
session_start();
include '../KONEKSI.php';

$pesan_error = '';
$folder_upload = '../';

$id_user = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_user <= 0) {
    header("Location: DATA_USER.php?error=id_tidak_valid");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $email === '') {
        $pesan_error = "Nama dan email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = "Format email tidak valid.";
    } else {

        
        $stmt_cek = $conn->prepare("SELECT id_user FROM user WHERE email = ? AND id_user != ?");
        $stmt_cek->bind_param("si", $email, $id_user);
        $stmt_cek->execute();
        $stmt_cek->store_result();
        if ($stmt_cek->num_rows > 0) {
            $pesan_error = "Email ini sudah dipakai user lain.";
        }
        $stmt_cek->close();

        if ($pesan_error === '') {

           
            $stmt_lama = $conn->prepare("SELECT foto FROM user WHERE id_user = ?");
            $stmt_lama->bind_param("i", $id_user);
            $stmt_lama->execute();
            $foto_lama = $stmt_lama->get_result()->fetch_assoc()['foto'] ?? '';
            $stmt_lama->close();

            $nama_foto = $foto_lama;

            if (!is_dir($folder_upload)) {
                mkdir($folder_upload, 0777, true);
            }

            
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ekstensi = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensi, $ekstensi_diizinkan)) {
                    $pesan_error = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
                } else {
                    $nama_baru = 'user_' . time() . '_' . uniqid() . '.' . $ekstensi;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $folder_upload . $nama_baru)) {
                        if ($foto_lama !== '' && file_exists($folder_upload . $foto_lama)) {
                            @unlink($folder_upload . $foto_lama);
                        }
                        $nama_foto = $nama_baru;
                    } else {
                        $pesan_error = "Gagal mengunggah foto baru.";
                    }
                }
            }

            if ($pesan_error === '') {
                if ($password !== '') {
                    
                    $stmt = $conn->prepare("
                        UPDATE user SET nama = ?, email = ?, password = ?, no_hp = ?, alamat = ?, foto = ?
                        WHERE id_user = ?
                    ");
                    $stmt->bind_param("ssssssi", $nama, $email, $password, $no_hp, $alamat, $nama_foto, $id_user);
                } else {
                    
                    $stmt = $conn->prepare("
                        UPDATE user SET nama = ?, email = ?, no_hp = ?, alamat = ?, foto = ?
                        WHERE id_user = ?
                    ");
                    $stmt->bind_param("sssssi", $nama, $email, $no_hp, $alamat, $nama_foto, $id_user);
                }

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: DATA_USER.php?sukses=edit");
                    exit;
                } else {
                    $pesan_error = "Gagal menyimpan perubahan: " . $stmt->error;
                }
            }
        }
    }
}


$stmt = $conn->prepare("SELECT * FROM user WHERE id_user = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: DATA_USER.php?error=user_tidak_ditemukan");
    exit;
}

function nilai_user($field, $post_key) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        return htmlspecialchars($_POST[$post_key] ?? '');
    }
    return htmlspecialchars($field ?? '');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Aliyyah Homestay</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { 
            background-color: #fafafa; 
            display: flex; 
            min-height: 100vh; 
            width: 100%;
            overflow-x: hidden; 
        }

        .sidebar { 
            width: 250px; 
            background-color: #ffffff; 
            display: flex; 
            flex-direction: column; 
            position: fixed; 
            top: 0; 
            bottom: 0; 
            left: 0; 
            z-index: 1000; 
            border-right: 1px solid #e9ecef; 
            transition: transform 0.3s ease; 
        }
        .sidebar.hide { transform: translateX(-100%); }
        .sidebar.show { transform: translateX(0); box-shadow: 4px 0 15px rgba(0,0,0,0.1); }

        .sidebar-brand { padding: 30px 20px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 15px; }
        .sidebar-brand img { max-width: 180px; height: auto; }
        .sidebar-brand span { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; color: #4a2820; }
        .sidebar-menu { list-style: none; padding: 0; flex-grow: 1; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 15px 25px; color: #555555; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s ease; }
        .sidebar-menu li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; color: #777; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background-color: #fdf6f0; color: #4a2820; border-left: 4px solid #4a2820; }

        
        .main-container { 
            margin-left: 250px; 
            flex-grow: 1; 
            display: flex; 
            flex-direction: column; 
            width: calc(100% - 250px); 
            min-width: 0; 
            transition: margin-left 0.3s ease, width 0.3s ease; 
        }
        .main-container.full-width { margin-left: 0; width: 100%; }
        
        .top-bar { padding: 20px 30px 0 30px; }
        .toggle-sidebar-btn { background: none; border: none; color: #333; font-size: 24px; cursor: pointer; }
        
        .content-body { 
            padding: 20px 30px 40px 30px; 
            width: 100%;
            max-width: 800px; 
            min-width: 0; 
        }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .page-title { font-family: 'Montserrat', sans-serif; color: #4a2820; font-size: 22px; font-weight: 800; }

        .btn-kembali { display: inline-flex; align-items: center; gap: 6px; background-color: #fff; color: #4a2820; border: 1px solid #4a2820; padding: 9px 16px; border-radius: 4px; text-decoration: none; font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 600; transition: all 0.2s; white-space: nowrap; }
        .btn-kembali:hover { background-color: #4a2820; color: #fff; }

        
        .form-card { 
            background: #fff; 
            border-radius: 8px; 
            box-shadow: 0 1px 4px rgba(0,0,0,0.08); 
            padding: 30px; 
            width: 100%;
            max-width: 100%;
        }
        .alert-error { background-color: #fdeaea; color: #c0392b; border: 1px solid #c0392b; padding: 12px 16px; border-radius: 6px; font-size: 14px; font-weight: 600; margin-bottom: 20px; }

        .form-group { margin-bottom: 20px; width: 100%; }
        .form-row { display: flex; gap: 20px; width: 100%; }
        .form-row .form-group { flex: 1; min-width: 0;  }

        label { display: block; font-size: 14px; font-weight: 700; color: #2b1710; margin-bottom: 8px; }
        input[type="text"], input[type="email"], input[type="password"], textarea { 
            width: 100%; 
            padding: 12px 14px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            color: #2b1710; 
            max-width: 100%;
        }
        input:focus, textarea:focus { outline: none; border-color: #4a2820; }
        input[type="file"] { width: 100%; padding: 10px; border: 1px dashed #c9a898; border-radius: 6px; background-color: #fdf6f0; font-size: 13px; color: #4a2820; max-width: 100%; }
        .hint { font-size: 12px; color: #888; margin-top: 6px; word-wrap: break-word; }

        .password-wrapper { position: relative; width: 100%; max-width: 100%; }
        .password-wrapper input[type="password"],
        .password-wrapper input[type="text"] { padding-right: 44px; width: 100%; }
        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #888;
            font-size: 16px;
            padding: 4px;
        }
        .toggle-password:hover { color: #4a2820; }

        
        .foto-preview-box { display: flex; align-items: center; gap: 15px; margin-bottom: 12px; flex-wrap: wrap; }
        .foto-preview-box img { 
            width: 90px; 
            height: 90px; 
            object-fit: cover; 
            border-radius: 6px; 
            border: 1px solid #ddd; 
            flex-shrink: 0; 
            max-width: 100%; 
        }

        .btn-simpan { 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            background-color: #4a2820; 
            color: #fff; 
            border: none; 
            padding: 13px 28px; 
            border-radius: 6px; 
            font-family: 'Montserrat', sans-serif; 
            font-size: 14px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: opacity 0.2s; 
            justify-content: center;
            width: 100%; 
        }
        .btn-simpan:hover { opacity: 0.88; }
        
        @media (min-width: 601px) {
            .btn-simpan {
                width: auto; 
            }
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .main-container, .main-container.full-width { margin-left: 0; width: 100%; }
            .content-body { padding: 15px 20px 40px 20px; max-width: 100%; }
        }

        
        @media (max-width: 600px) {
            .top-bar { padding: 15px 20px 0 20px; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 12px; }
            .page-title { font-size: 19px; }
            
            .form-row { flex-direction: column; gap: 0; }
            .form-card { padding: 20px; }
            .foto-preview-box img { width: 75px; height: 75px; }
        }
        
            .modal-logout-overlay {
            display: none; 
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.6); 
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-logout-box {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            width: 90%;
            max-width: 350px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            animation: modalMuncul 0.3s ease-out;
        }

        .modal-logout-icon {
            font-size: 40px;
            color: #4a2820;
            margin-bottom: 15px;
        }

        .modal-logout-box h3 {
            font-family: 'Montserrat', sans-serif;
            color: #2b1710;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .modal-logout-box p {
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .modal-logout-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .modal-logout-actions button, 
        .modal-logout-actions a {
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .btn-batal { background: #e0e0e0; color: #333; }
        .btn-batal:hover { background: #d1d1d1; }
        .btn-keluar { background: #4a2820; color: #fff; }
        .btn-keluar:hover { background: #5c3d2e; }

        
        @keyframes modalMuncul {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
    </style>
</head>
<body>

<div class="sidebar hide" id="sidebarPanel">
    <div class="sidebar-brand">
        <img src="../lg.png" alt="Logo" onerror="this.style.display='none'">
        <span>Aliyyah Homestay</span>
    </div>
    <ul class="sidebar-menu">
        <li><a href="DAFTAR_KAMAR.php"><i class="fa-solid fa-bed"></i> Daftar Kamar</a></li>
        <li class="active"><a href="DATA_USER.php"><i class="fa-solid fa-users"></i> Data User</a></li>
        <li><a href="DATA_RESERVASI.php"><i class="fa-solid fa-calendar-check"></i> Data Reservasi</a></li>
        <li><a href="LAPORAN.php"><i class="fa-solid fa-file-invoice-dollar"></i> Laporan</a></li>
        <li><a href="#" onclick="bukaModalLogout(event)"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
    </ul>
</div>

<div class="main-container full-width" id="mainContainer">
    <div class="top-bar">
        <button class="toggle-sidebar-btn" onclick="toggleSidebar()">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <div class="content-body">
        <div class="page-header">
            <h2 class="page-title">Edit User</h2>
            <a href="DATA_USER.php" class="btn-kembali"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        </div>

        <div class="form-card">
            <?php if ($pesan_error): ?>
                <div class="alert-error"><?= htmlspecialchars($pesan_error); ?></div>
            <?php endif; ?>

            <form action="EDIT_USER.php?id=<?= $id_user; ?>" method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="<?= nilai_user($user['nama'], 'nama'); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= nilai_user($user['email'], 'email'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak diganti">
                            <button type="button" class="toggle-password" onclick="togglePassword('password', this)">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp">Nomor HP</label>
                        <input type="text" id="no_hp" name="no_hp" value="<?= nilai_user($user['no_hp'], 'no_hp'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="alamat">Alamat</label>
                        <input type="text" id="alamat" name="alamat" value="<?= nilai_user($user['alamat'], 'alamat'); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Foto Saat Ini</label>
                    <div class="foto-preview-box">
                        <?php if (!empty($user['foto']) && file_exists($folder_upload . $user['foto'])): ?>
                            <img src="<?= $folder_upload . htmlspecialchars($user['foto']); ?>" alt="Foto user">
                        <?php else: ?>
                            <span class="hint">Belum ada foto.</span>
                        <?php endif; ?>
                    </div>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                    <div class="hint">Kosongkan kalau tidak ingin mengganti foto.</div>
                </div>

                <button type="submit" class="btn-simpan"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>

    <div id="modalLogoutKustom" class="modal-logout-overlay">
    <div class="modal-logout-box">
        <div class="modal-logout-icon">
            <i class="fa-solid fa-right-from-bracket"></i>
        </div>
        <h3>Konfirmasi Logout</h3>
        <p>Apakah Anda yakin ingin keluar dari sistem?</p>
        <div class="modal-logout-actions">
            <button class="btn-batal" onclick="tutupModalLogout()">Batal</button>
            <a href="../LOGOUT.php" class="btn-keluar">Ya, Keluar</a>
        </div>
    </div>
</div>
    
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebarPanel');
        const container = document.getElementById('mainContainer');
        
        
        if (window.innerWidth > 992) {
            sidebar.classList.toggle('hide');
            container.classList.toggle('full-width');
        } else {
            sidebar.classList.toggle('show');
        }
    }

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    
    function bukaModalLogout(event) {
        event.preventDefault(); 
        document.getElementById('modalLogoutKustom').style.display = 'flex';
    }

    function tutupModalLogout() {
        document.getElementById('modalLogoutKustom').style.display = 'none';
    }
    
</script>
</body>
</html>