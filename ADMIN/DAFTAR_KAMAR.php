<?php
session_start();
include '../KONEKSI.php';


$query = $conn->query("
    SELECT k.*, GROUP_CONCAT(g.foto SEPARATOR ',') AS daftar_foto_tambahan
    FROM kamar k
    LEFT JOIN galeri g ON k.id_kamar = g.id_kamar
    GROUP BY k.id_kamar
    ORDER BY k.id_kamar ASC
");


function cari_path_foto($nama_file) {
    $nama_file = trim($nama_file);
    if (empty($nama_file)) return '';
    
    
    $folder_kemungkinan = ['uploads/', '../galeri/', '../', '../uploads/', '../images/', '../img/', '../foto/', '../kamar/'];
    
    foreach ($folder_kemungkinan as $folder) {
        if (file_exists($folder . $nama_file)) {
            return $folder . $nama_file; 
        }
    }
    
    
    return '../' . $nama_file;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Aliyyah Homestay</title>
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
            z-index: 100;
            border-right: 1px solid #e9ecef;
            transition: transform 0.3s ease;
        }

        .sidebar.hide { transform: translateX(-100%); }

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

        .table-responsive {
            background: #fff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
            overflow-x: auto;
            border-radius: 6px;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            
            background-color: #4a2820; 
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            padding: 16px 12px;
            text-align: center;
        }

        td {
            padding: 15px 12px;
            font-size: 16px;
            font-weight: 600;
            color: #2b1710;
            border-bottom: 1px solid #eeeeee;
            vertical-align: middle;
            background-color: #ffffff;
        }

       
        tr:nth-child(even) td {
            background-color: #fafafa;
        }
        
        tr:hover td {
            background-color: #f2f2f2;
        }

        .text-center { text-align: center; }
        .font-bold { font-weight: 700; color: #2b1710; }

        .deskripsi-text {
            width: 100%;
            max-width: 250px;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.5;
            color: #2b1710;
            text-align: left;
            word-wrap: break-word; 
            white-space: normal;
        }

        
        .gallery-container {
            display: flex;
            gap: 8px;
            flex-wrap: nowrap;
            justify-content: flex-start;
            align-items: center;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            max-width: 220px;
            width: 100%;
            padding-bottom: 4px;
            margin: 0 auto;
            scrollbar-width: thin;
        }

        .gallery-container::-webkit-scrollbar {
            height: 5px;
        }

        .gallery-container::-webkit-scrollbar-thumb {
            background: #c9a898;
            border-radius: 10px;
        }

        .img-kamar {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border: 1px solid #ccc;
            border-radius: 4px;
            flex-shrink: 0;
            scroll-snap-align: start;
            max-width: 100%; 
        }

        .img-kamar.utama {
            border: 1px solid #ccc;
        }

        .foto-kosong {
            color: #dc3545;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            padding: 6px;
            border: 1px dashed #dc3545;
            border-radius: 4px;
        }

        
        .badge-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-tersedia {
            background-color: #e6f7ec;
            color: #1d7a3e;
            border: 1px solid #1d7a3e;
        }

        .badge-penuh {
            background-color: #fdeaea;
            color: #c0392b;
            border: 1px solid #c0392b;
        }

        .badge-stok {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            font-weight: 600;
            color: #666;
        }

        
        .btn-tambah {
            display: inline-flex;
            align-items: center;
            background-color: #4a2820; 
            color: #fff;
            padding: 10px 18px;
            border-radius: 4px;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            font-weight: 600;
            transition: opacity 0.2s;
        }

        .btn-tambah:hover { opacity: 0.85; }

        .action-buttons {
            display: flex;
            gap: 6px;
            justify-content: center;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #4a2820;
            color: #ffffff;
            padding: 6px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 12px;
            font-weight: 600;
            transition: opacity 0.2s;
        }

        .btn-action:hover { opacity: 0.85; }

        @media (max-width: 992px) {
            .sidebar { 
                width: 85vw; 
                max-width: 280px; 
            }
            .main-container {
                margin-left: 0;
                width: 100%;
            }
            .content-body { 
                padding: 20px 16px 40px 16px; 
            }
        }
        @media (max-width: 600px) {
            .page-header { 
                flex-direction: column; 
                align-items: flex-start; 
                gap: 12px; 
            }
            .page-title { font-size: 19px; }
            th { font-size: 11px; padding: 12px 8px; }
            td { font-size: 14px; padding: 12px 8px; }
            
            .gallery-container { 
                max-width: 140px; 
            }
            .img-kamar { 
                width: 80px; 
                height: 80px; 
            }
            .deskripsi-text {
                max-width: 160px;
            }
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
            <h2 class="page-title">Data Kamar</h2>
            <a href="TAMBAH_KAMAR.php" class="btn-tambah">+ Tambah Kamar</a>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="4%">NO</th>
                        <th width="13%">NAMA KAMAR</th>
                        <th width="19%">DESKRIPSI</th>
                        <th width="11%">HARGA / MALAM</th>
                        <th width="9%">JENIS</th>
                        <th width="11%">STATUS</th>
                        <th width="11%">FASILITAS UTAMA</th>
                        <th width="14%">GAMBAR</th>
                        <th width="8%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($query && $query->num_rows > 0) {
                        $no = 1;
                        while ($row = $query->fetch_assoc()) {
                            $jenis = isset($row['jenis']) ? $row['jenis'] : '-';
                            $status = isset($row['status']) ? $row['status'] : 'Tersedia';
                            $stok = isset($row['stok']) ? $row['stok'] : 0;
                            $fasilitas = "Balkon, AC, Free Wi-Fi, TV";
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            <td class="font-bold text-center"><?= htmlspecialchars($row['nama_kamar']); ?></td>
                            <td>
                                <div class="deskripsi-text">
                                    <?= htmlspecialchars($row['deskripsi']); ?>
                                </div>
                            </td>
                            <td class="font-bold text-center" style="color: #4a2820;">
                                Rp. <?= number_format($row['harga'], 0, ',', '.'); ?>
                            </td>
                            <td class="text-center"><?= htmlspecialchars($jenis); ?></td>
                            <td class="text-center">
                                <?php if (strtolower($status) === 'tersedia'): ?>
                                    <span class="badge-status badge-tersedia">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge-status badge-penuh">Penuh</span>
                                <?php endif; ?>
                                <span class="badge-stok">Stok: <?= (int)$stok; ?></span>
                            </td>
                            <td class="text-center" style="font-size: 12px; color: #555;"><?= $fasilitas; ?></td>
                            
                            <td>
                                <div class="gallery-container">
                                    <?php
                                    $ada_foto = false;

                                    
                                    if (!empty($row['foto'])) {
                                        $ada_foto = true;
                                        $path_asli = cari_path_foto($row['foto']);
                                        echo '<img src="'.$path_asli.'" class="img-kamar utama" title="Foto Utama" onerror="this.outerHTML=\'<span class=\\\'foto-kosong\\\'>Foto Hilang</span>\'">';
                                    }

                                    if (!empty($row['daftar_foto_tambahan'])) {
                                        $ada_foto = true;
                                        $fotos = explode(',', $row['daftar_foto_tambahan']);
                                        foreach ($fotos as $f) {
                                            if (trim($f) === '') continue;
                                            $path_tambahan = cari_path_foto($f);
                                            echo '<img src="'.$path_tambahan.'" class="img-kamar" title="Foto Tambahan" onerror="this.style.display=\'none\'">';
                                        }
                                    }

                                    if (!$ada_foto) {
                                        echo '<span class="foto-kosong">Kosong</span>';
                                    }
                                    ?>
                                </div>
                            </td>
                            
                            <td class="text-center">
                                <div class="action-buttons">
                                    <a href="EDIT_KAMAR.php?id=<?= $row['id_kamar']; ?>" class="btn-action">Edit</a>
                                    <a href="HAPUS_KAMAR.php?id=<?= $row['id_kamar']; ?>" class="btn-action" onclick="return confirm('Hapus kamar ini?')">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php 
                        }
                    } else {
                        echo "<tr><td colspan='9' class='text-center' style='padding: 30px;'>Data kamar masih kosong.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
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
        sidebar.classList.toggle('hide');
        container.classList.toggle('full-width');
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