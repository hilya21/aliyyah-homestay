<?php
session_start();
include '../KONEKSI.php';

$pesan_error = '';
$folder_upload = 'uploads/';


$id_kamar = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_kamar <= 0) {
    header("Location: DAFTAR_KAMAR.php?error=id_tidak_valid");
    exit;
}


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

        
        $stmt_lama = $conn->prepare("SELECT foto FROM kamar WHERE id_kamar = ?");
        $stmt_lama->bind_param("i", $id_kamar);
        $stmt_lama->execute();
        $foto_lama = $stmt_lama->get_result()->fetch_assoc()['foto'] ?? '';
        $stmt_lama->close();

        $nama_foto_utama = $foto_lama;

        
        if (isset($_FILES['foto_utama']) && $_FILES['foto_utama']['error'] === UPLOAD_ERR_OK) {
            $ekstensi = strtolower(pathinfo($_FILES['foto_utama']['name'], PATHINFO_EXTENSION));
            $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ekstensi, $ekstensi_diizinkan)) {
                $pesan_error = "Format foto utama harus JPG, JPEG, PNG, atau WEBP.";
            } else {
                $nama_baru = 'km_' . time() . '_' . uniqid() . '.' . $ekstensi;
                if (move_uploaded_file($_FILES['foto_utama']['tmp_name'], $folder_upload . $nama_baru)) {
                    
                    if ($foto_lama !== '' && file_exists($folder_upload . $foto_lama)) {
                        @unlink($folder_upload . $foto_lama);
                    }
                    $nama_foto_utama = $nama_baru;
                } else {
                    $pesan_error = "Gagal mengunggah foto utama baru.";
                }
            }
        }

        if ($pesan_error === '') {
            $stmt = $conn->prepare("
                UPDATE kamar
                SET nama_kamar = ?, jenis = ?, harga = ?, kapasitas = ?, stok = ?, deskripsi = ?, foto = ?, status = ?
                WHERE id_kamar = ?
            ");
            $stmt->bind_param(
                "ssiiisssi",
                $nama_kamar,
                $jenis,
                $harga,
                $kapasitas,
                $stok,
                $deskripsi,
                $nama_foto_utama,
                $status,
                $id_kamar
            );

            if ($stmt->execute()) {
                $stmt->close();

                
                if (!empty($_POST['hapus_galeri']) && is_array($_POST['hapus_galeri'])) {
                    $stmt_hapus = $conn->prepare("SELECT foto FROM galeri WHERE id_galeri = ? AND id_kamar = ?");
                    $stmt_del = $conn->prepare("DELETE FROM galeri WHERE id_galeri = ? AND id_kamar = ?");

                    foreach ($_POST['hapus_galeri'] as $id_galeri) {
                        $id_galeri = (int) $id_galeri;
                        $stmt_hapus->bind_param("ii", $id_galeri, $id_kamar);
                        $stmt_hapus->execute();
                        $hasil = $stmt_hapus->get_result()->fetch_assoc();
                        if ($hasil && file_exists($folder_upload . $hasil['foto'])) {
                            @unlink($folder_upload . $hasil['foto']);
                        }
                        $stmt_del->bind_param("ii", $id_galeri, $id_kamar);
                        $stmt_del->execute();
                    }
                    $stmt_hapus->close();
                    $stmt_del->close();
                }

                if (!empty($_FILES['foto_tambahan']['name'][0])) {
                    $stmt_galeri = $conn->prepare("INSERT INTO galeri (id_kamar, foto, judul) VALUES (?, ?, ?)");
                    $judul_default = 'Foto Tambahan';

                    foreach ($_FILES['foto_tambahan']['tmp_name'] as $index => $tmp_name) {
                        if ($_FILES['foto_tambahan']['error'][$index] === UPLOAD_ERR_OK) {
                            $nama_asli = $_FILES['foto_tambahan']['name'][$index];
                            $ekstensi = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
                            $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

                            if (in_array($ekstensi, $ekstensi_diizinkan)) {
                                $nama_file = 'gal_' . time() . '_' . uniqid() . '.' . $ekstensi;
                                if (move_uploaded_file($tmp_name, $folder_upload . $nama_file)) {
                                    $stmt_galeri->bind_param("iss", $id_kamar, $nama_file, $judul_default);
                                    $stmt_galeri->execute();
                                }
                            }
                        }
                    }
                    $stmt_galeri->close();
                }

                header("Location: DAFTAR_KAMAR.php?sukses=edit");
                exit;
            } else {
                $pesan_error = "Gagal menyimpan perubahan: " . $stmt->error;
            }
        }
    }
}


$stmt = $conn->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
$stmt->bind_param("i", $id_kamar);
$stmt->execute();
$kamar = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$kamar) {
    header("Location: DAFTAR_KAMAR.php?error=kamar_tidak_ditemukan");
    exit;
}


$stmt_galeri = $conn->prepare("SELECT * FROM galeri WHERE id_kamar = ?");
$stmt_galeri->bind_param("i", $id_kamar);
$stmt_galeri->execute();
$daftar_galeri = $stmt_galeri->get_result();
$stmt_galeri->close();


function nilai($kamar_field, $post_key) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        return htmlspecialchars($_POST[$post_key] ?? '');
    }
    return htmlspecialchars($kamar_field ?? '');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kamar - Aliyyah Homestay</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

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

        .sidebar-brand {
            padding: 30px 20px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }

        .sidebar-brand img {
            max-width: 180px;
            height: auto;
        }

        .sidebar-brand span {
            font-family: 'Montserrat', sans-serif;
            font-size: 16px;
            font-weight: 700;
            color: #4a2820;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            flex-grow: 1;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #555555;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .sidebar-menu li a i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
            font-size: 16px;
            color: #777;
        }

        .sidebar-menu li.active a,
        .sidebar-menu li a:hover {
            background-color: #fdf6f0;
            color: #4a2820;
            border-left: 4px solid #4a2820;
        }

        .sidebar-menu li.active a i,
        .sidebar-menu li a:hover i {
            color: #4a2820;
        }

        
        .main-container {
            margin-left: 250px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            width: calc(100% - 250px);
            min-width: 0; 
            transition: margin-left 0.3s ease, width 0.3s ease;
        }

        .main-container.full-width {
            margin-left: 0;
            width: 100%;
        }

        .top-bar {
            padding: 20px 30px 0 30px;
        }

        .toggle-sidebar-btn {
            background: none;
            border: none;
            color: #333;
            font-size: 24px;
            cursor: pointer;
            transition: color 0.2s;
        }

        .toggle-sidebar-btn:hover { color: #4a2820; }

        .content-body {
            padding: 20px 30px 40px 30px;
            width: 100%;
            max-width: 800px; 
            min-width: 0; 
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .page-title {
            font-family: 'Montserrat', sans-serif;
            color: #4a2820;
            font-size: 22px;
            font-weight: 800;
        }

        .btn-kembali {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: #fff;
            color: #4a2820;
            border: 1px solid #4a2820;
            padding: 9px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .btn-kembali:hover { background-color: #4a2820; color: #fff; }

        
        .form-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
            padding: 30px;
            width: 100%;
            max-width: 100%; 
        }

        .alert-error {
            background-color: #fdeaea;
            color: #c0392b;
            border: 1px solid #c0392b;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            width: 100%;
        }

        .form-row {
            display: flex;
            gap: 20px;
            width: 100%;
        }

        .form-row .form-group {
            flex: 1;
            min-width: 0; 
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #2b1710;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            color: #2b1710;
            background-color: #fff;
            max-width: 100%; 
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #4a2820;
        }

        textarea {
            resize: vertical;
            min-height: 90px;
        }

        input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px dashed #c9a898;
            border-radius: 6px;
            background-color: #fdf6f0;
            font-size: 13px;
            color: #4a2820;
            max-width: 100%;
        }

        .hint {
            font-size: 12px;
            color: #888;
            margin-top: 6px;
            word-wrap: break-word;
        }

       
        .foto-preview-box {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 12px;
            flex-wrap: wrap; 
        }

        .foto-preview-box img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #ddd;
            flex-shrink: 0; 
            max-width: 100%;
        }

        .galeri-existing {
            display: flex;
            flex-wrap: wrap; 
            gap: 14px;
            margin-bottom: 16px;
            width: 100%;
        }

        .galeri-item {
            position: relative;
            width: 90px;
            text-align: center;
        }

        .galeri-item img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #ddd;
            flex-shrink: 0;
            max-width: 100%;
        }

        .galeri-item label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            color: #c0392b;
            margin-top: 6px;
            cursor: pointer;
        }

        .galeri-kosong {
            font-size: 13px;
            color: #888;
            margin-bottom: 16px;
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
            width: 100%; 
            justify-content: center;
        }

        .btn-simpan:hover { opacity: 0.88; }

        @media (min-width: 601px) {
            .btn-simpan {
                width: auto; 
            }
        }

        
        @media (max-width: 992px) {
            .sidebar { 
                transform: translateX(-100%); 
            }
            .main-container, .main-container.full-width {
                margin-left: 0;
                width: 100%;
            }
            .content-body { 
                padding: 15px 20px 40px 20px; 
                max-width: 100%; 
            }
        }

        @media (max-width: 600px) {
            .top-bar { padding: 15px 20px 0 20px; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 12px; }
            .page-title { font-size: 19px; }
            
            .form-row { flex-direction: column; gap: 0; }
            .form-card { padding: 20px; }
            
            .galeri-existing { gap: 10px; }
            .galeri-item, .galeri-item img { width: 75px; height: 75px; }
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
            <h2 class="page-title">Edit Kamar</h2>
            <a href="DAFTAR_KAMAR.php" class="btn-kembali"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        </div>

        <div class="form-card">
            <?php if ($pesan_error): ?>
                <div class="alert-error"><?= htmlspecialchars($pesan_error); ?></div>
            <?php endif; ?>

            <form action="EDIT_KAMAR.php?id=<?= $id_kamar; ?>" method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label for="nama_kamar">Nama Kamar</label>
                    <input type="text" id="nama_kamar" name="nama_kamar" value="<?= nilai($kamar['nama_kamar'], 'nama_kamar'); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="jenis">Jenis Kamar</label>
                        <?php $jenis_sekarang = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['jenis'] ?? '') : $kamar['jenis']; ?>
                        <select id="jenis" name="jenis" required>
                            <option value="">-- Pilih Jenis --</option>
                            <?php foreach (['Standard', 'Keluarga', 'Double', 'Deluxe'] as $opsi): ?>
                                <option value="<?= $opsi; ?>" <?= ($jenis_sekarang === $opsi) ? 'selected' : ''; ?>><?= $opsi; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <?php $status_sekarang = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['status'] ?? '') : $kamar['status']; ?>
                        <select id="status" name="status" required>
                            <option value="Tersedia" <?= ($status_sekarang === 'Tersedia') ? 'selected' : ''; ?>>Tersedia</option>
                            <option value="Penuh" <?= ($status_sekarang === 'Penuh') ? 'selected' : ''; ?>>Penuh</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="harga">Harga / Malam (Rp)</label>
                        <input type="number" id="harga" name="harga" min="0" value="<?= nilai($kamar['harga'], 'harga'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="kapasitas">Kapasitas (orang)</label>
                        <input type="number" id="kapasitas" name="kapasitas" min="1" value="<?= nilai($kamar['kapasitas'], 'kapasitas'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="stok">Stok Kamar</label>
                        <input type="number" id="stok" name="stok" min="0" value="<?= nilai($kamar['stok'], 'stok'); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi"><?= nilai($kamar['deskripsi'], 'deskripsi'); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Foto Utama Saat Ini</label>
                    <div class="foto-preview-box">
                        <?php if (!empty($kamar['foto']) && file_exists($folder_upload . $kamar['foto'])): ?>
                            <img src="<?= $folder_upload . htmlspecialchars($kamar['foto']); ?>" alt="Foto utama">
                        <?php else: ?>
                            <span class="hint">Belum ada foto utama.</span>
                        <?php endif; ?>
                    </div>
                    <input type="file" id="foto_utama" name="foto_utama" accept=".jpg,.jpeg,.png,.webp">
                    <div class="hint">Kosongkan kalau tidak ingin mengganti foto utama.</div>
                </div>

                <div class="form-group">
                    <label>Foto Tambahan Saat Ini</label>
                    <?php if ($daftar_galeri->num_rows > 0): ?>
                        <div class="galeri-existing">
                            <?php while ($foto_galeri = $daftar_galeri->fetch_assoc()): ?>
                                <div class="galeri-item">
                                    <?php if (file_exists($folder_upload . $foto_galeri['foto'])): ?>
                                        <img src="<?= $folder_upload . htmlspecialchars($foto_galeri['foto']); ?>" alt="Foto tambahan">
                                    <?php endif; ?>
                                    <label>
                                        <input type="checkbox" name="hapus_galeri[]" value="<?= $foto_galeri['id_galeri']; ?>">
                                        Hapus
                                    </label>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="galeri-kosong">Belum ada foto tambahan.</div>
                    <?php endif; ?>

                    <label for="foto_tambahan">Tambah Foto Baru (Opsional)</label>
                    <input type="file" id="foto_tambahan" name="foto_tambahan[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                    <div class="hint">Bisa pilih lebih dari satu foto sekaligus untuk ditambahkan ke galeri.</div>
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