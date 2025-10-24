<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php");
    exit();
}

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$completed_tests = [];
$error_message = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Query untuk mengambil semua tes yang diselesaikan oleh semua pengguna
    $stmt = $pdo->prepare("
        SELECT 
            ut.id AS user_test_id,
            ut.nama_peserta,
            ut.info_tambahan,
            ut.tanggal_lahir_peserta,
            ut.jenis_kelamin_peserta,
            t.nama_tes,
            ut.tanggal_mulai AS start_time,
            ut.status,
            ut.skor AS score,
            ut.test_id,
            u.nama_lengkap AS nama_pembeli_token
        FROM 
            user_tests ut
        JOIN 
            tests t ON ut.test_id = t.id
        LEFT JOIN 
            tokens tok ON ut.token_id = tok.id
        LEFT JOIN 
            users u ON tok.pembeli_user_id = u.id
        WHERE 
            ut.status = 'selesai'
        ORDER BY 
            ut.tanggal_mulai DESC
    ");
    $stmt->execute();
    $completed_tests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Hasil Tes (Admin)</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .container {
            max-width: 1200px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .btn-detail {
            background-color: #007bff;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            text-decoration: none;
            transition: background-color 0.2s ease;
        }
        .btn-detail:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Laporan Hasil Tes (Admin)</h1>
        <p style="text-align: center; margin-bottom: 20px;">
            <a href="dashboard.php" class="action-link">Kembali ke Dashboard Admin</a>
        </p>

        <?php if (!empty($error_message)): ?>
            <p style="color: red;">
                <?php echo htmlspecialchars($error_message); ?>
            </p>
        <?php endif; ?>

        <?php if (count($completed_tests) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID Sesi</th>
                        <th>Nama Peserta</th>
                        <th>Tgl Lahir</th>
                        <th>Jenis Kelamin</th>
                        <th>Info Tambahan</th>
                        <th>Nama Tes</th>
                        <th>Tanggal Pengerjaan</th>
                        <th>Skor</th>
                        <th>Status</th>
                        <th>Pembeli Token</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($completed_tests as $test_session): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($test_session['user_test_id']); ?></td>
                            <td><?php echo htmlspecialchars($test_session['nama_peserta']); ?></td>
                            <td><?php echo htmlspecialchars($test_session['tanggal_lahir_peserta'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($test_session['jenis_kelamin_peserta'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($test_session['info_tambahan'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($test_session['nama_tes']); ?></td>
                            <td><?php echo htmlspecialchars($test_session['start_time']); ?></td>
                            <td><?php echo htmlspecialchars($test_session['score'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($test_session['status'])); ?></td>
                            <td><?php echo htmlspecialchars($test_session['nama_pembeli_token'] ?? 'Anonim'); ?></td>
                            <td>
                                <?php
                                    $detail_link = "laporan_detail.php?session_id=" . $test_session['user_test_id'];
                                    // Asumsi ID Tes IQ adalah 1
                                    if ($test_session['test_id'] == 1) {
                                        $detail_link = "../lihat_hasil.php?id=" . $test_session['user_test_id'];
                                    }
                                ?>
                                <a href="<?php echo $detail_link; ?>" class="btn-detail">Lihat Hasil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada tes yang diselesaikan.</p>
        <?php endif; ?>
    </div>
</body>
</html>
