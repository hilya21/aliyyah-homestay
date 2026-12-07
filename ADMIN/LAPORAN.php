<?php
session_start();
include '../KONEKSI.php';

$start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($conn, $_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($conn, $_GET['end_date']) : '';

$where_clause = "";
if (!empty($start_date) && !empty($end_date)) {
    $where_clause = "WHERE r.checkin BETWEEN '$start_date' AND '$end_date'";
}

$query = $conn->query("
    SELECT r.*, u.nama AS nama_tamu, k.nama_kamar, p.tanggal AS tgl_bayar 
    FROM reservasi r
    JOIN user u ON r.id_user = u.id_user
    JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN pembayaran p ON r.id_reservasi = p.id_reservasi
    $where_clause
    ORDER BY r.checkin DESC
");

$total_pendapatan = 0;
$total_transaksi_berhasil = 0;
$total_transaksi_batal = 0; 
$semua_data = [];

if ($query && $query->num_rows > 0) {
    while ($row = $query->fetch_assoc()) {
        $semua_data[] = $row;
        $status_lower = strtolower($row['status'] ?? '');
        
        if ($status_lower === 'selesai' || $status_lower === 'dikonfirmasi') {
            $total_pendapatan += $row['total_harga'];
            $total_transaksi_berhasil++;
        } 
        elseif ($status_lower === 'dibatalkan' || $status_lower === 'batal') {
            $total_transaksi_batal++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Aliyyah Homestay</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #fafafa; display: flex; min-height: 100vh; width: 100%; overflow-x: hidden; }

        .sidebar { width: 250px; background-color: #ffffff; display: flex; flex-direction: column; position: fixed; top: 0; bottom: 0; left: 0; z-index: 1000; border-right: 1px solid #e9ecef; transition: transform 0.3s ease; }
        .sidebar.hide { transform: translateX(-100%); }
        .sidebar.show { transform: translateX(0); box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 30px 20px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 15px; }
        .sidebar-brand img { max-width: 180px; height: auto; width: 100%; }
        .sidebar-brand span { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 700; color: #4a2820; }
        
        .sidebar-menu { list-style: none; padding: 0; flex-grow: 1; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 15px 25px; color: #555555; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s ease; }
        .sidebar-menu li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; color: #777; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background-color: #fdf6f0; color: #4a2820; border-left: 4px solid #4a2820; }
        .sidebar-menu li.active a i, .sidebar-menu li a:hover i { color: #4a2820; }

        .main-container { margin-left: 250px; flex-grow: 1; display: flex; flex-direction: column; width: calc(100% - 250px); min-width: 0; transition: margin-left 0.3s ease, width 0.3s ease; }
        .main-container.full-width { margin-left: 0; width: 100%; }
        .top-bar { padding: 20px 30px 0 30px; }
        .toggle-sidebar-btn { background: none; border: none; color: #333; font-size: 24px; cursor: pointer; transition: color 0.2s; }
        .toggle-sidebar-btn:hover { color: #4a2820; }

        .content-body { padding: 20px 30px 40px 30px; width: 100%; min-width: 0; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .page-title { font-family: 'Montserrat', sans-serif; color: #4a2820; font-size: 22px; font-weight: 800; }
        
        /* Tambahan CSS untuk teks periode */
        .print-periode { font-size: 15px; color: #666; font-weight: 600; margin-top: 5px; }

        .summary-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border: 1px solid #eaeaea; display: flex; align-items: center; gap: 20px; }
        .card-icon { width: 60px; height: 60px; background: #fdf6f0; color: #4a2820; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 24px; }
        .card-info h4 { font-size: 14px; color: #777; font-weight: 600; margin-bottom: 5px; }
        .card-info h2 { font-size: 24px; color: #2b1710; font-weight: 800; font-family: 'Montserrat', sans-serif; }

        .filter-section { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #eaeaea; }
        .filter-form { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group label { font-size: 13px; font-weight: 600; color: #555; }
        .form-group input { padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; outline: none; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-family: 'Montserrat', sans-serif; transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; }
        .btn-primary { background: #4a2820; color: #fff; }
        .btn-primary:hover { background: #5c3d2e; }
        .btn-reset { background: #e0e0e0; color: #333; }
        .btn-reset:hover { background: #ccc; }
        .btn-print { background: #4a2820; color: #fff; }
        .btn-print:hover { background: #5c3d2e; }

        .table-responsive { background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow-x: auto; border-radius: 6px; width: 100%; }
        table { width: 100%; border-collapse: collapse; min-width: 1250px; } 
        th { background-color: #4a2820; color: #ffffff; font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 12px; padding: 16px 12px; }
        td { padding: 15px 12px; font-size: 14px; font-weight: 600; color: #2b1710; border-bottom: 1px solid #eeeeee; text-align: center; }
        tr:nth-child(even) td { background-color: #fafafa; }
        
        .badge-status { font-weight: 700; font-size: 12px; padding: 4px 8px; border-radius: 4px; }
        .badge-menunggu { background: #fef08a; color: #854d0e; }
        .badge-dikonfirmasi, .badge-selesai { background: #bbf7d0; color: #166534; }
        .badge-dibatalkan { background: #fecaca; color: #991b1b; }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .main-container, .main-container.full-width { margin-left: 0; width: 100%; }
            .content-body { padding: 15px 20px 40px 20px; }
        }

        
        @media print {
            
            @page { size: landscape; margin: 10mm; }

            .sidebar, .top-bar, .filter-section, .btn-print, .toggle-sidebar-btn { 
                display: none !important; 
            }
            .main-container { 
                margin-left: 0 !important; 
                width: 100% !important; 
            }
            .content-body { padding: 0 !important; }
            body { background: #fff !important; }
            
            
            .table-responsive { 
                box-shadow: none !important; 
                border: 1px solid #ddd; 
                overflow: visible !important; 
            }
            table { 
                min-width: 100% !important; 
                width: 100% !important; 
            }
            th, td {
                padding: 8px 5px !important; 
                font-size: 11px !important; 
            }
            
            .card { border: 1px solid #000; box-shadow: none; padding: 15px; }
            .card-icon { width: 40px; height: 40px; font-size: 18px; }
            .card-info h2 { font-size: 18px; }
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
        <li><a href="DATA_RESERVASI.php"><i class="fa-solid fa-calendar-check"></i> Data Reservasi</a></li>
        <li class="active"><a href="LAPORAN.php"><i class="fa-solid fa-file-invoice-dollar"></i> Laporan</a></li>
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
            <div>
                <h2 class="page-title">Laporan Keuangan & Reservasi</h2>
                <!-- Teks Periode ini ditambahkan agar muncul di judul halaman saat dicetak -->
                <?php if (!empty($start_date) && !empty($end_date)): ?>
                    <p class="print-periode">Periode: <?= date('d/m/Y', strtotime($start_date)) ?> sampai <?= date('d/m/Y', strtotime($end_date)) ?></p>
                <?php else: ?>
                    <p class="print-periode">Periode: Semua Waktu</p>
                <?php endif; ?>
            </div>
            <button onclick="window.print()" class="btn btn-print"><i class="fa-solid fa-print"></i> Cetak Laporan</button>
        </div>

        <div class="summary-cards">
            <div class="card">
                <div class="card-icon"><i class="fa-solid fa-wallet"></i></div>
                <div class="card-info">
                    <h4>Total Pendapatan (Sukses)</h4>
                    <h2>Rp. <?= number_format($total_pendapatan, 0, ',', '.'); ?></h2>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa-solid fa-chart-line"></i></div>
                <div class="card-info">
                    <h4>Reservasi Sukses</h4>
                    <h2><?= $total_transaksi_berhasil; ?> Transaksi</h2>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon icon-batal"><i class="fa-solid fa-circle-xmark"></i></div>
                <div class="card-info">
                    <h4>Reservasi Dibatalkan</h4>
                    <h2><?= $total_transaksi_batal; ?> Transaksi</h2>
                </div>
            </div>
        </div>

        <div class="filter-section">
            <form action="LAPORAN.php" method="GET" class="filter-form">
                <div class="form-group">
                    <label>Mulai Tanggal Check-in</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date); ?>" required>
                </div>
                <div class="form-group">
                    <label>Sampai Tanggal</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date); ?>" required>
                </div>
                <div class="form-group" style="flex-direction: row; align-items: flex-end;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="LAPORAN.php" class="btn btn-reset">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="4%">NO</th>
                        <th width="11%">KODE RESERVASI</th>
                        <th width="11%">TGL PESAN</th>
                        <th width="12%">NAMA TAMU</th>
                        <th width="11%">KAMAR</th>
                        <th width="9%">CHECK-IN</th>
                        <th width="9%">CHECK-OUT</th>
                        <th width="11%">TGL BAYAR</th>
                        <th width="12%">TOTAL HARGA</th>
                        <th width="10%">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (count($semua_data) > 0) {
                        $no = 1;
                        foreach ($semua_data as $row) {
                            $status = $row['status'] ?? 'Menunggu';
                            $status_lower = strtolower($status);
                            
                            if ($status_lower === 'menunggu') { $badge_class = 'badge-menunggu'; } 
                            elseif ($status_lower === 'dikonfirmasi' || $status_lower === 'selesai') { $badge_class = 'badge-selesai'; $status = 'Selesai'; } 
                            else { $badge_class = 'badge-dibatalkan'; $status = 'Dibatalkan'; }
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td class="font-bold" style="color: #4a2820;"><?= htmlspecialchars($row['kode_reservasi']); ?></td>
                            <td style="font-size: 12px; color: #555;">
                                <?= !empty($row['tanggal_pesan']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($row['tanggal_pesan']))) : '-'; ?>
                            </td>
                            <td class="font-bold"><?= htmlspecialchars($row['nama_tamu']); ?></td>
                            <td><?= htmlspecialchars($row['nama_kamar']); ?></td>
                            <td><?= htmlspecialchars($row['checkin']); ?></td>
                            <td><?= htmlspecialchars($row['checkout']); ?></td>
                            <td style="font-size: 12px; color: #666;">
                                <?= !empty($row['tgl_bayar']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($row['tgl_bayar']))) : '-'; ?>
                            </td>
                            <td class="font-bold" style="color:#4a2820;">Rp. <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge-status <?= $badge_class; ?>"><?= htmlspecialchars($status); ?></span>
                            </td>
                        </tr>
                        <?php
                        }
                    } else {
                        echo "<tr><td colspan='10' style='padding: 30px;'>Tidak ada data laporan pada rentang tanggal tersebut.</td></tr>";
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