<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header('Location: index.php');
    exit;
}

$nama_admin = $_SESSION['nama_lengkap'] ?? 'Admin'; // Ambil nama dari session

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="../style.css"> <!-- Sesuaikan path ke style.css -->
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f0f2f5;
            margin: 0;
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background-color: #2c3e50; /* Darker shade for sidebar */
            color: white;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #ecf0f1;
        }
        .sidebar ul {
            list-style-type: none;
            padding: 0;
            flex-grow: 1;
        }
        .sidebar ul li {
            margin-bottom: 10px;
        }
        .sidebar ul li a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .sidebar ul li a:hover, .sidebar ul li a.active {
            background-color: #34495e; /* Slightly lighter on hover/active */
        }
        .main-content {
            flex-grow: 1;
            padding: 20px;
            background-color: #ecf0f1; /* Light background for content */
        }
        .header-bar {
            background-color: #ffffff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .header-bar h1 {
            margin: 0;
            color: #2c3e50;
        }
        .user-info {
            display: flex;
            align-items: center;
        }
        .user-info span {
            margin-right: 15px;
            color: #34495e;
            font-weight: 600;
        }
        .user-info a {
            text-decoration: none;
            background-color: #e74c3c; /* Red for logout */
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .user-info a:hover {
            background-color: #c0392b;
        }
        .content-area {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="kelola_tes.php">Kelola Master Tes</a></li>
            <li><a href="kelola_norma_iq.php">Kelola Norma IQ</a></li>
            <li><a href="konfirmasi_pembayaran.php">Konfirmasi Pembayaran</a></li>
            <li><a href="laporan_tes_admin.php">Laporan Hasil Tes</a></li>
            <li><a href="laporan_konsolidasi.php">Laporan Konsolidasi</a></li>
            <li><a href="kelola_pengguna.php">Kelola Pengguna</a></li>
            <li><a href="pengaturan_tampilan.php">Pengaturan Tampilan</a></li>
        </ul>
        <div style="margin-top: auto; text-align: center;">
            <a href="logout.php" style="background-color: #e74c3c; padding: 10px 20px; border-radius: 5px; color: white; text-decoration: none;">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header-bar">
            <h1>Dashboard Admin</h1>
            <div class="user-info">
                <span>Selamat Datang, <strong><?php echo htmlspecialchars($nama_admin); ?></strong>!</span>
            </div>
        </div>

        <div class="content-area">
            <h3>Ringkasan Sistem</h3>
            <p>Di sini Anda dapat melihat ringkasan statistik atau informasi penting lainnya.</p>
            <ul>
                <li>Total Tes: [Jumlah Tes]</li>
                <li>Total Subtes: [Jumlah Subtes]</li>
                <li>Total Soal: [Jumlah Soal]</li>
                <li>Total Pengguna: [Jumlah Pengguna]</li>
            </ul>
            <p>Gunakan menu navigasi di samping untuk mengelola berbagai aspek sistem.</p>
        </div>
    </div>
</body>
</html>