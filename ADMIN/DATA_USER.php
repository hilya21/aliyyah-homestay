<?php
session_start();
include '../KONEKSI.php';

$query = $conn->query("SELECT * FROM user ORDER BY id_user DESC");


function cari_path_foto($nama_file) {
    $nama_file = trim($nama_file);
    if (empty($nama_file)) return '';
    
    
    $folder_kemungkinan = ['../', '../uploads/', '../images/', '../img/', '../foto/', '../profil/'];
    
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
    <title>Data User - Aliyyah Homestay</title>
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
            background-color: #f8f9fa;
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
            min-width: 0; 
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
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
            -webkit-overflow-scrolling: touch;
            border-radius: 6px;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px; 
        }

        th {
            background-color: #4a2820; 
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 13px;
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

        tr:nth-child(even) td { background-color: #fafafa; }
        tr:hover td { background-color: #f2f2f2; }

        .text-center { text-align: center; }
        .font-bold { font-weight: 700; color: #2b1710; } 

        .img-profil {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border-radius: 4px; 
            border: 1px solid #ccc;
            flex-shrink: 0; 
            max-width: 100%;
        }

        .foto-kosong {
            color: #dc3545;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            padding: 6px;
            border: 1px dashed #dc3545;
            border-radius: 4px;
            white-space: nowrap;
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
            font-size: 14px;
            font-weight: 600;
            transition: opacity 0.2s;
            white-space: nowrap;
        }

        .btn-tambah:hover { opacity: 0.85; }

        .action-buttons {
            display: flex;
            gap: 6px;
            justify-content: center;
            flex-wrap: wrap;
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
            font-size: 13px;
            font-weight: 600;
            transition: opacity 0.2s;
            white-space: nowrap;
        }

        .btn-action:hover { opacity: 0.85; }

       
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
            }
        }

        @media (max-width: 768px) {
            .top-bar { 
                padding: 15px 20px 0 20px; 
            }
            .page-header { 
                flex-direction: column; 
                align-items: flex-start; 
                gap: 12px; 
            }
            .page-title { 
                font-size: 20px; 
            }
            th { 
                font-size: 11px; 
                padding: 12px 8px; 
            }
            td { 
                font-size: 14px; 
                padding: 12px 8px; 
            }
            .img-profil { 
                width: 75px; 
                height: 75px; 
            }
            .btn-action { 
                padding: 5px 10px; 
                font-size: 11px; 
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
            <h2 class="page-title">Kelola Data User</h2>
            <a href="TAMBAH_USER.php" class="btn-tambah">+ Tambah User</a>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="4%">NO</th>
                        <th width="12%">FOTO</th>
                        <th width="16%" style="text-align: left;">NAMA</th>
                        <th width="15%" style="text-align: left;">EMAIL</th>
                        <th width="12%" style="text-align: left;">PASSWORD</th>
                        <th width="12%">NOMOR HP</th>
                        <th width="20%" style="text-align: left;">ALAMAT</th>
                        <th width="9%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($query && $query->num_rows > 0) {
                        $no = 1;
                        while ($row = $query->fetch_assoc()) {
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            
                            <td class="text-center">
                                <?php
                                if (!empty($row['foto'])) {
                                    $path_foto = cari_path_foto($row['foto']);
                                    echo '<img src="'.$path_foto.'" class="img-profil" title="Foto Profil" onerror="this.outerHTML=\'<span class=\\\'foto-kosong\\\'>Hilang</span>\'">';
                                } else {
                                    echo '<span class="foto-kosong">Kosong</span>';
                                }
                                ?>
                            </td>

                            <td class="font-bold"><?= htmlspecialchars($row['nama']); ?></td>
                            <td><?= htmlspecialchars($row['email']); ?></td>
                            
                            <td><?= htmlspecialchars($row['password']); ?></td>
                            
                            <td class="text-center"><?= htmlspecialchars($row['no_hp']); ?></td>
                            
                            <td><?= htmlspecialchars($row['alamat']); ?></td>
                            
                            <td class="text-center">
                                <div class="action-buttons">
                                    <a href="EDIT_USER.php?id=<?= $row['id_user']; ?>" class="btn-action">Edit</a>
                                    <a href="HAPUS_USER.php?id=<?= $row['id_user']; ?>" class="btn-action" onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php 
                        }
                    } else {
                        echo "<tr><td colspan='8' class='text-center' style='padding: 30px;'>Belum ada data user terdaftar.</td></tr>";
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