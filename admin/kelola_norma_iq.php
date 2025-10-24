<?php
session_start();

// Periksa otentikasi dan otorisasi admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php");
    exit();
}

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$norma_data = [];
$error_message = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil semua data norma, diurutkan untuk keterbacaan
    $stmt = $pdo->query("SELECT id, jumlah_benar, umur_bawah_bulan, umur_atas_bulan, skor_iq FROM iq_norms ORDER BY umur_bawah_bulan, jumlah_benar ASC");
    $norma_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Norma Penilaian IQ</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .container {
            max-width: 900px;
            margin-top: 30px;
        }
        .table-actions {
            display: flex;
            gap: 10px;
        }
        .action-link.edit { color: #ffc107; }
        .action-link.delete { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Kelola Norma Penilaian IQ</h2>
        <p style="text-align: center; margin-bottom: 20px;">
            <a href="dashboard.php" class="action-link">Kembali ke Dashboard</a>
        </p>
        <p style="text-align: center; margin-bottom: 30px;">
            <a href="form_norma_iq.php" class="action-button">+ Tambah Data Norma Baru</a>
        </p>

        <?php if ($error_message): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <?php if (isset($_SESSION['success_message'])): ?>
            <p class="success-message"><?php echo htmlspecialchars($_SESSION['success_message']); ?></p>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Jumlah Benar</th>
                    <th>Umur Bawah</th>
                    <th>Umur Atas</th>
                    <th>Skor IQ</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($norma_data) > 0): ?>
                    <?php foreach ($norma_data as $norma): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($norma['jumlah_benar']); ?></td>
                            <td><?php 
                                $bawah_tahun = floor($norma['umur_bawah_bulan'] / 12);
                                $bawah_bulan = $norma['umur_bawah_bulan'] % 12;
                                echo htmlspecialchars($bawah_tahun . ' thn ' . $bawah_bulan . ' bln'); 
                            ?></td>
                            <td><?php 
                                $atas_tahun = floor($norma['umur_atas_bulan'] / 12);
                                $atas_bulan = $norma['umur_atas_bulan'] % 12;
                                echo htmlspecialchars($atas_tahun . ' thn ' . $atas_bulan . ' bln'); 
                            ?></td>
                            <td><?php echo htmlspecialchars($norma['skor_iq']); ?></td>
                            <td class="table-actions">
                                <a href="form_norma_iq.php?id=<?php echo $norma['id']; ?>" class="action-link edit">Edit</a>
                                <a href="hapus_norma_iq.php?id=<?php echo $norma['id']; ?>" class="action-link delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?');">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">Belum ada data norma yang ditambahkan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
