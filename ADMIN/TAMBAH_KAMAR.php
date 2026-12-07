<?php
session_start();
include '../KONEKSI.php';

$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_kamar = trim($_POST['nama_kamar'] ?? '');
    $jenis      = trim($_POST['jenis'] ?? '');
    $harga      = (int) ($_POST['harga'] ?? 0);
    $kapasitas  = (int) ($_POST['kapasitas'] ?? 0);
    $stok       = (int) ($_POST['stok'] ?? 0);
    $deskripsi  = trim($_POST['deskripsi'] ?? '');
    $status     = trim($_POST['status'] ?? 'Tersedia');

    
    if ($nama_kamar === '' || $jenis === '' || $harga <= 0) {
        $pesan_error = "Nama kamar, jenis, dan harga wajib diisi dengan benar.";
    } else {

        $folder_upload = 'uploads/';

        
        if (!is_dir($folder_upload)) {
            mkdir($folder_upload, 0777, true);
        }

        $nama_foto_utama = '';

        
        if (isset($_FILES['foto_utama']) && $_FILES['foto_utama']['error'] === UPLOAD_ERR_OK) {
            $ekstensi = strtolower(pathinfo($_FILES['foto_utama']['name'], PATHINFO_EXTENSION));
            $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ekstensi, $ekstensi_diizinkan)) {
                $pesan_error = "Format foto utama harus JPG, JPEG, PNG, atau WEBP.";
            } else {
                $nama_foto_utama = 'km_' . time() . '_' . uniqid() . '.' . $ekstensi;
                if (!move_uploaded_file($_FILES['foto_utama']['tmp_name'], $folder_upload . $nama_foto_utama)) {
                    $pesan_error = "Gagal mengunggah foto utama. Pastikan folder 'uploads' ada dan bisa ditulis.";
                }
            }
        } else {
            $pesan_error = "Foto utama wajib diunggah.";
        }

        
        if ($pesan_error === '') {
            $stmt = $conn->prepare("
                INSERT INTO kamar (nama_kamar, jenis, harga, kapasitas, stok, deskripsi, foto, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param(
                "ssiiisss",
                $nama_kamar,
                $jenis,
                $harga,
                $kapasitas,
                $stok,
                $deskripsi,
                $nama_foto_utama,
                $status
            );

            if ($stmt->execute()) {
                $id_kamar_baru = $stmt->insert_id;
                $stmt->close();

                
                if (!empty($_FILES['foto_tambahan']['name'][0])) {
                    
                    $stmt_galeri = $conn->prepare("INSERT INTO galeri (id_kamar, foto) VALUES (?, ?)");

                    foreach ($_FILES['foto_tambahan']['tmp_name'] as $index => $tmp_name) {
                        if ($_FILES['foto_tambahan']['error'][$index] === UPLOAD_ERR_OK) {
                            $nama_asli = $_FILES['foto_tambahan']['name'][$index];
                            $ekstensi = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
                            $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

                            if (in_array($ekstensi, $ekstensi_diizinkan)) {
                                $nama_file = 'gal_' . time() . '_' . uniqid() . '.' . $ekstensi;
                                if (move_uploaded_file($tmp_name, $folder_upload . $nama_file)) {
                                    $stmt_galeri->bind_param("is", $id_kamar_baru, $nama_file);
                                    $stmt_galeri->execute();
                                }
                            }
                        }
                    }
                    $stmt_galeri->close();
                }

                header("Location: DAFTAR_KAMAR.php?sukses=tambah");
                exit;
            } else {
                $pesan_error = "Gagal menyimpan data kamar: " . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kamar - Aliyyah Homestay</title>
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
        .sidebar-brand img { max-width: 120px; height: auto; }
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
        input[type="text"], input[type="number"], select, textarea { 
            width: 100%; 
            padding: 12px 14px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            color: #2b1710; 
            max-width: 100%; 
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #4a2820; }
        input[type="file"] { width: 100%; padding: 10px; border: 1px dashed #c9a898; border-radius: 6px; background-color: #fdf6f0; font-size: 13px; color: #4a2820; max-width: 100%; }
        .hint { font-size: 12px; color: #888; margin-top: 6px; word-wrap: break-word; }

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
        <li class="active"><a href="DAFTAR_KAMAR.php"><i class="fa-solid fa-bed"></i> Daftar Kamar</a></li>
        <li><a href="DATA_USER.php"><i class="fa-solid fa-users"></i> Data User</a></li>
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
            <h2 class="page-title">Tambah Kamar</h2>
            <a href="DAFTAR_KAMAR.php" class="btn-kembali"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        </div>

        <div class="form-card">
            <?php if ($pesan_error): ?>
                <div class="alert-error"><?= htmlspecialchars($pesan_error); ?></div>
            <?php endif; ?>

            <form action="TAMBAH_KAMAR.php" method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label for="nama_kamar">Nama Kamar</label>
                    <input type="text" id="nama_kamar" name="nama_kamar" placeholder="Contoh: Kamar Standard" value="<?= htmlspecialchars($_POST['nama_kamar'] ?? ''); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="jenis">Jenis Kamar</label>
                        <select id="jenis" name="jenis" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="Standard">Standard</option>
                            <option value="Keluarga">Keluarga</option>
                            <option value="Double">Double</option>
                            <option value="Deluxe">Deluxe</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="Tersedia">Tersedia</option>
                            <option value="Penuh">Penuh</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="harga">Harga / Malam (Rp)</label>
                        <input type="number" id="harga" name="harga" placeholder="Contoh: 300000" min="0" value="<?= htmlspecialchars($_POST['harga'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="kapasitas">Kapasitas (orang)</label>
                        <input type="number" id="kapasitas" name="kapasitas" placeholder="Contoh: 2" min="1" value="<?= htmlspecialchars($_POST['kapasitas'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="stok">Stok Kamar</label>
                        <input type="number" id="stok" name="stok" placeholder="Contoh: 5" min="0" value="<?= htmlspecialchars($_POST['stok'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" placeholder="Tuliskan deskripsi singkat kamar..."><?= htmlspecialchars($_POST['deskripsi'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="foto_utama">Foto Utama</label>
                    <input type="file" id="foto_utama" name="foto_utama" accept=".jpg,.jpeg,.png,.webp" required>
                    <div class="hint">Format: JPG, JPEG, PNG, atau WEBP. Foto ini akan jadi foto utama kamar.</div>
                </div>

                <div class="form-group">
                    <label for="foto_tambahan">Foto Tambahan (Opsional)</label>
                    <input type="file" id="foto_tambahan" name="foto_tambahan[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                    <div class="hint">Bisa pilih lebih dari satu foto sekaligus untuk galeri kamar.</div>
                </div>

                <button type="submit" class="btn-simpan"><i class="fa-solid fa-floppy-disk"></i> Simpan Kamar</button>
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