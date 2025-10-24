<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php"); // Redirect ke halaman login admin
    exit();
}

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$pembelian_data = [];
$error_message = '';
$filter_status = $_GET['filter'] ?? 'menunggu_konfirmasi'; // Default filter

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "
        SELECT 
            p.id AS pembelian_id,
            u.nama_lengkap AS nama_pembeli,
            t.nama_tes,
            p.jumlah_token_dibeli,
            p.total_transfer,
            p.bukti_transfer,
            p.tanggal_dibuat,
            p.status
        FROM 
            pembelian p
        JOIN 
            users u ON p.user_id = u.id
        JOIN 
            tests t ON p.test_id = t.id
    ";

    $params = [];
    if ($filter_status !== 'all') {
        $sql .= " WHERE p.status = ?";
        $params[] = $filter_status;
    }

    $sql .= " ORDER BY p.tanggal_dibuat DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pembelian_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran Admin</title>
    <link rel="stylesheet" href="../style.css"> <!-- Sesuaikan path CSS jika perlu -->
    <style>
        .container {
            max-width: 1200px;
            margin-top: 30px;
        }
        h2 {
            text-align: center;
            color: #003d7a;
            margin-bottom: 30px;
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
            font-weight: bold;
        }
        .no-data-message {
            text-align: center;
            margin-top: 30px;
            font-size: 1.1em;
            color: #555;
        }
        .action-button {
            background-color: #28a745;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.2s ease;
        }
        .action-button:hover {
            background-color: #218838;
        }
        .view-bukti-link {
            color: #007bff;
            text-decoration: none;
        }
        .view-bukti-link:hover {
            text-decoration: underline;
        }
        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 20px;
        }
        .success-message {
            color: green;
            text-align: center;
            margin-bottom: 20px;
        }
        .filter-links .action-link {
            padding: 5px 10px;
            border: 1px solid #007bff;
            border-radius: 5px;
            text-decoration: none;
            color: #007bff;
            transition: background-color 0.2s ease;
        }
        .filter-links .action-link:hover {
            background-color: #e7f3ff;
        }
        .filter-links .action-link.active {
            background-color: #007bff;
            color: white;
        }
        .action-button.btn-tolak {
            background-color: #dc3545;
        }
        .action-button.btn-tolak:hover {
            background-color: #c82333;
        }
        .status-pending { color: #ffc107; font-weight: bold; }
        .status-menunggu_konfirmasi { color: #17a2b8; font-weight: bold; }
        .status-berhasil { color: #28a745; font-weight: bold; }
        .status-gagal { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Manajemen Pembelian</h2>
        <p style="text-align: center; margin-bottom: 20px;"><a href="dashboard.php" class="action-link">Kembali ke Dashboard Admin</a></p>

        <div class="filter-links" style="text-align: center; margin-bottom: 20px;">
            <a href="konfirmasi_pembayaran.php?filter=menunggu_konfirmasi" class="action-link <?php echo ($filter_status === 'menunggu_konfirmasi') ? 'active' : ''; ?>">Menunggu Konfirmasi</a> |
            <a href="konfirmasi_pembayaran.php?filter=all" class="action-link <?php echo ($filter_status === 'all') ? 'active' : ''; ?>">Riwayat Lengkap</a>
        </div>

        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['success_message'])): ?>
            <p class="success-message"><?php echo htmlspecialchars($_SESSION['success_message']); ?></p>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message_admin'])): // Menggunakan nama session yang berbeda untuk admin
            echo '<p class="error-message">' . htmlspecialchars($_SESSION['error_message_admin']) . '</p>';
            unset($_SESSION['error_message_admin']);
        endif; ?>

        <?php if (count($pembelian_data) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID Pembelian</th>
                        <th>Pembeli</th>
                        <th>Nama Tes</th>
                        <th>Jumlah Token</th>
                        <th>Total Transfer</th>
                        <th>Status</th>
                        <th>Tanggal Dibuat</th>
                        <th>Bukti Transfer</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pembelian_data as $pembelian): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($pembelian['pembelian_id']); ?></td>
                            <td><?php echo htmlspecialchars($pembelian['nama_pembeli']); ?></td>
                            <td><?php echo htmlspecialchars($pembelian['nama_tes']); ?></td>
                            <td><?php echo htmlspecialchars($pembelian['jumlah_token_dibeli']); ?></td>
                            <td>Rp <?php echo number_format($pembelian['total_transfer'], 0, ',', '.'); ?></td>
                            <td>
                                <?php
                                    $status_class = '';
                                    switch ($pembelian['status']) {
                                        case 'pending': $status_class = 'status-pending'; break;
                                        case 'menunggu_konfirmasi': $status_class = 'status-menunggu_konfirmasi'; break;
                                        case 'berhasil': $status_class = 'status-berhasil'; break;
                                        case 'gagal': $status_class = 'status-gagal'; break;
                                    }
                                    $display_status = str_replace('_', ' ', $pembelian['status']);
                                    echo '<span class="' . $status_class . '">' . htmlspecialchars(ucwords($display_status)) . '</span>';
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($pembelian['tanggal_dibuat']); ?></td>
                            <td>
                                <?php if (!empty($pembelian['bukti_transfer'])): ?>
                                    <a href="../img_bukti_transfer/<?php echo htmlspecialchars($pembelian['bukti_transfer']); ?>" target="_blank" class="view-bukti-link">Lihat Bukti</a>
                                <?php else: ?>
                                    Belum Diunggah
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($pembelian['status'] === 'menunggu_konfirmasi'): ?>
                                    <form action="proses_konfirmasi_pembayaran.php" method="POST" style="display: inline-block; margin-right: 5px;">
                                        <input type="hidden" name="pembelian_id" value="<?php echo htmlspecialchars($pembelian['pembelian_id']); ?>">
                                        <button type="submit" class="action-button">Konfirmasi</button>
                                    </form>
                                    <form action="proses_tolak.php" method="POST" style="display: inline-block;">
                                        <input type="hidden" name="pembelian_id" value="<?php echo htmlspecialchars($pembelian['pembelian_id']); ?>">
                                        <button type="submit" class="action-button btn-tolak">Tolak</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-data-message">Tidak ada pembayaran yang menunggu konfirmasi saat ini.</p>
        <?php endif; ?>
    </div>
</body>
</html>