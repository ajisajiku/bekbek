<?php
session_start();

// Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header('Location: index.php');
    exit;
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$test_id = $_GET['test_id'] ?? null;
$test_name = 'Tes Tidak Ditemukan';
$subtests = [];

if (!$test_id) {
    die("Error: ID Tes tidak valid.");
}

// Koneksi ke Database
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil nama tes
    $stmt_test = $pdo->prepare("SELECT nama_tes FROM tests WHERE id = ?");
    $stmt_test->execute([$test_id]);
    $test_data = $stmt_test->fetch(PDO::FETCH_ASSOC);
    if ($test_data) {
        $test_name = $test_data['nama_tes'];
    } else {
        die("Error: Tes dengan ID tersebut tidak ditemukan.");
    }

    // Ambil subtes berdasarkan test_id
    $stmt_subtests = $pdo->prepare("SELECT id, nama_subtes, urutan FROM subtests WHERE test_id = ? ORDER BY urutan ASC");
    $stmt_subtests->execute([$test_id]);
    $subtests = $stmt_subtests->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Master Subtes</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f0f2f5; margin: 0; }
        .container { max-width: 900px; margin: 20px auto; padding: 20px; background-color: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #003d7a; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        .btn { text-decoration: none; color: white; padding: 10px 15px; border-radius: 5px; transition: background-color 0.2s; }
        .btn-primary { background-color: #007bff; }
        .btn-primary:hover { background-color: #0056b3; }
        .btn-edit { background-color: #5bc0de; font-size: 14px; padding: 5px 10px; }
        .btn-edit:hover { background-color: #31b0d5; }
        .btn-delete { background-color: #d9534f; font-size: 14px; padding: 5px 10px; }
        .btn-delete:hover { background-color: #c9302c; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #ddd; vertical-align: middle; }
        th { background-color: #f8f9fa; }
        tr:hover { background-color: #f1f1f1; }
        .actions a { margin-right: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>Kelola Subtes untuk: <?php echo htmlspecialchars($test_name); ?></h1>
            <a href="kelola_tes.php" class="btn btn-primary" style="background-color:#6c757d;">Kembali ke Kelola Master Tes</a>
        </div>

        <a href="form_subtes.php?test_id=<?php echo $test_id; ?>" class="btn btn-primary">+ Tambah Subtes Baru</a>

        <table>
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama Subtes</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($subtests)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;">Belum ada data subtes.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($subtests as $subtest): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($subtest['urutan']); ?></td>
                            <td><?php echo htmlspecialchars($subtest['nama_subtes']); ?></td>
                            <td class="actions">
                                <a href="form_subtes.php?id=<?php echo $subtest['id']; ?>&test_id=<?php echo $test_id; ?>" class="btn btn-edit">Edit</a>
                                <a href="hapus_subtes.php?id=<?php echo $subtest['id']; ?>&test_id=<?php echo $test_id; ?>" class="btn btn-delete" onclick="return confirm('Anda yakin ingin menghapus subtes ini? Menghapus subtes akan menghapus SEMUA soal dan jawaban di dalamnya.');">Hapus</a>
                                <a href="kelola_soal.php?id=<?php echo $subtest['id']; ?>&test_id=<?php echo $test_id; ?>" class="btn btn-primary">Kelola Soal</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
