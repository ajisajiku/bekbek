<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php");
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$tests = [];
$error_message = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT id, nama_tes, deskripsi_singkat, harga_token, analyzer_script FROM tests ORDER BY nama_tes ASC");
    $tests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Master Tes</title>
    <link rel="stylesheet" href="../style.css"> <!-- Sesuaikan path ke style.css -->
    <style>
        .container {
            max-width: 900px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .action-links a {
            margin-right: 10px;
            text-decoration: none;
            color: #007bff;
        }
        .action-links a.delete {
            color: #dc3545;
        }
        .add-button {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Kelola Master Tes</h2>
        <?php if (!empty($error_message)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <a href="form_tes.php" class="add-button">Tambah Tes Baru</a>

        <?php if (count($tests) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Tes</th>
                        <th>Deskripsi Singkat</th>
                        <th>Harga Token</th>
                        <th>Skrip Analisis</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tests as $test): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($test['id']); ?></td>
                            <td><?php echo htmlspecialchars($test['nama_tes']); ?></td>
                            <td><?php echo htmlspecialchars($test['deskripsi_singkat']); ?></td>
                            <td>Rp <?php echo number_format($test['harga_token'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($test['analyzer_script'] ?? '-'); ?></td>
                            <td class="action-links">
                                <a href="form_tes.php?id=<?php echo $test['id']; ?>">Edit</a>
                                <a href="simpan_tes.php?action=delete&id=<?php echo $test['id']; ?>" class="delete" onclick="return confirm('Apakah Anda yakin ingin menghapus tes ini?');">Hapus</a>
                                <a href="kelola_subtes.php?test_id=<?php echo $test['id']; ?>">Kelola Subtes</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada data tes.</p>
        <?php endif; ?>

        <p><a href="dashboard.php">Kembali ke Dashboard Admin</a></p>
    </div>
</body>
</html>
