<?php
session_start();
include '../KONEKSI.php';

date_default_timezone_set('Asia/Jakarta');

$batas_waktu = date('Y-m-d H:i:s', time() - 1800); 


$sql_auto_cancel = "UPDATE reservasi 
                    SET status = 'Dibatalkan' 
                    WHERE (LOWER(TRIM(status)) = 'menunggu' OR LOWER(TRIM(status)) = 'booking' OR status IS NULL OR TRIM(status) = '') 
                    AND tanggal_pesan <= '$batas_waktu'";
$conn->query($sql_auto_cancel);
// =========================================================================


$query = $conn->query("
    SELECT r.*, u.nama AS nama_tamu, k.nama_kamar, p.bukti 
    FROM reservasi r
    JOIN user u ON r.id_user = u.id_user
    JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN pembayaran p ON r.id_reservasi = p.id_reservasi
    ORDER BY r.id_reservasi DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Reservasi - Aliyyah Homestay</title>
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
            width: 100%; 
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
            min-width: 1250px; 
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
            font-size: 14px;
            font-weight: 600;
            color: #2b1710;
            border-bottom: 1px solid #eeeeee;
            vertical-align: middle;
            background-color: #ffffff;
            text-align: center;
        }

        tr:nth-child(even) td { background-color: #fafafa; }
        tr:hover td { background-color: #f2f2f2; }

        .font-bold { font-weight: 700; color: #2b1710; }
        .text-date { font-size: 12px; color: #555; } 

        .img-bukti {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #ddd;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            cursor: pointer;
        }
        .img-bukti:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .no-bukti {
            font-size: 12px;
            color: #999;
            font-weight: 500;
            font-style: italic;
        }

       
        .badge-status {
            font-weight: 700;
            font-size: 13px;
            white-space: nowrap; 
        }

        .badge-menunggu { color: #b8860b; }
        .badge-dikonfirmasi, .badge-selesai { color: #1d7a3e; } 
        .badge-dibatalkan { color: #c0392b; }

       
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
            padding: 8px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 12px;
            font-weight: 600;
            color: #ffffff;
            transition: opacity 0.2s;
            white-space: nowrap; 
        }

        .btn-action:hover { opacity: 0.85; }
        .btn-hapus { background-color: #4a2820 }

       
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .main-container, .main-container.full-width {
                margin-left: 0;
                width: 100%;
            }
            .content-body { padding: 15px 20px 40px 20px; }
        }

        @media (max-width: 768px) {
            .top-bar { padding: 15px 20px 0 20px; }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            .page-title { font-size: 20px; }
            th { font-size: 11px; padding: 12px 8px; }
            td { font-size: 12px; padding: 12px 8px; }
            .btn-action { padding: 6px 12px; font-size: 11px; }
            .img-bukti { width: 45px; height: 45px; }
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
        <li><a href="DATA_USER.php"><i class="fa-solid fa-users"></i> Data User</a></li>
        <li class="active"><a href="DATA_RESERVASI.php"><i class="fa-solid fa-calendar-check"></i> Data Reservasi</a></li>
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
            <h2 class="page-title">Data Reservasi</h2>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="4%">NO</th>
                        <th width="11%">TGL PESAN</th>
                        <th width="13%">NAMA TAMU</th>
                        <th width="11%">KAMAR</th>
                        <th width="9%">CHECK-IN</th>
                        <th width="9%">CHECK-OUT</th>
                        <th width="6%">TAMU</th> 
                        <th width="11%">TOTAL HARGA</th>
                        <th width="10%">STATUS</th>
                        <th width="8%">BUKTI</th>
                        <th width="8%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($query && $query->num_rows > 0) {
                        $no = 1;
                        while ($row = $query->fetch_assoc()) {
                            
                            
                            $status = $row['status'] ?? 'Menunggu';
                            $status_lower = strtolower(trim($status));

                            
                            if (!empty($row['bukti']) && $status_lower !== 'dibatalkan') {
                                $status_tampil = 'Selesai';
                                $badge_class = 'badge-selesai';
                            } elseif ($status_lower === 'menunggu' || $status_lower === 'booking') {
                                $status_tampil = 'Menunggu';
                                $badge_class = 'badge-menunggu';
                            } elseif ($status_lower === 'dibatalkan' || $status_lower === 'batal') {
                                $status_tampil = 'Dibatalkan';
                                $badge_class = 'badge-dibatalkan';
                            } else {
                                $status_tampil = ucfirst($status);
                                $badge_class = 'badge-selesai';
                            }
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td class="text-date">
                                <?= date('d M Y', strtotime($row['tanggal_pesan'])); ?><br>
                                <?= date('H:i', strtotime($row['tanggal_pesan'])); ?> WIB
                            </td>
                            <td class="font-bold"><?= htmlspecialchars($row['nama_tamu']); ?></td>
                            <td><?= htmlspecialchars($row['nama_kamar']); ?></td>
                            <td><?= date('d/m/Y', strtotime($row['checkin'])); ?></td>
                            <td><?= date('d/m/Y', strtotime($row['checkout'])); ?></td>
                            
                            
                            <td><?= htmlspecialchars($row['jumlah_tamu']); ?> Org</td>
                            
                            <td class="font-bold" style="color:#4a2820;">Rp. <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge-status <?= $badge_class; ?>"><?= htmlspecialchars($status_tampil); ?></span>
                            </td>
                            
                            <td>
                                <?php if (!empty($row['bukti'])): ?>
                                    <a href="../uploads/<?= htmlspecialchars($row['bukti']); ?>" target="_blank" title="Klik untuk memperbesar">
                                        <img src="../uploads/<?= htmlspecialchars($row['bukti']); ?>" alt="Bukti" class="img-bukti">
                                    </a>
                                <?php else: ?>
                                    <span class="no-bukti">-Kosong-</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="action-buttons">
                                    <a href="PROSES_DATA_RESERVASI.php?id=<?= $row['id_reservasi']; ?>&aksi=hapus" class="btn-action btn-hapus" onclick="return confirm('Yakin ingin menghapus data reservasi ini?');">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php
                        }
                    } else {
                        
                        echo "<tr><td colspan='11' style='padding: 30px; text-align:center; color:#777;'>Belum ada data reservasi.</td></tr>";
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
        event.preventDefault(); // Mencegah halaman melompat ke atas
        document.getElementById('modalLogoutKustom').style.display = 'flex';
    }

    function tutupModalLogout() {
        document.getElementById('modalLogoutKustom').style.display = 'none';
    }
    
</script>
</body>
</html>