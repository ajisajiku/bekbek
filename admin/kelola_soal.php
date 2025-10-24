<?php
session_start();

// 1. Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header('Location: index.php');
    exit;
}

// 2. Validasi ID Subtes dan ID Tes dari URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT) || !isset($_GET['test_id']) || !filter_var($_GET['test_id'], FILTER_VALIDATE_INT)) {
    die("Error: ID Subtes atau ID Tes tidak valid.");
}
$subtest_id = $_GET['id'];
$test_id = $_GET['test_id'];

// --- Inisialisasi variabel ---
$subtest_name = '';
$questions = [];

// 3. Koneksi ke Database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=psi;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 4. Ambil nama subtes (pastikan juga terhubung ke test_id yang benar)
    $stmt_subtest = $pdo->prepare("SELECT nama_subtes FROM subtests WHERE id = ? AND test_id = ?");
    $stmt_subtest->execute([$subtest_id, $test_id]);
    $subtest = $stmt_subtest->fetch(PDO::FETCH_ASSOC);

    if (!$subtest) {
        die("Error: Subtes dengan ID tersebut tidak ditemukan untuk tes ini.");
    }
    $subtest_name = $subtest['nama_subtes'];

    // 6. Ambil semua soal untuk subtes ini (pastikan juga terhubung ke test_id yang benar)
    $stmt_questions = $pdo->prepare("SELECT id, soal_text, soal_gambar, urutan FROM questions WHERE subtest_id = ? ORDER BY urutan ASC");
    $stmt_questions->execute([$subtest_id]);
    $questions = $stmt_questions->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Soal - <?php echo htmlspecialchars($subtest_name); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f0f2f5; margin: 0; }
        .container { max-width: 1000px; margin: 20px auto; padding: 20px; background-color: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #003d7a; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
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
        .thumbnail { max-width: 100px; max-height: 50px; border-radius: 4px; }
        .actions a { margin-right: 5px; }
        .empty-state { text-align: center; padding: 40px; background-color: #f9f9f9; border: 1px dashed #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <!-- 4. Tampilkan nama subtes -->
            <h1>Kelola Soal untuk: <em><?php echo htmlspecialchars($subtest_name); ?></em></h1>
            <a href="kelola_subtes.php?test_id=<?php echo $test_id; ?>" class="btn btn-primary" style="background-color:#6c757d;">Kembali ke Kelola Subtes</a>
        </div>

        <!-- 5. Tombol Tambah Soal Baru -->
        <a href="form_soal.php?subtest_id=<?php echo $subtest_id; ?>&test_id=<?php echo $test_id; ?>" class="btn btn-primary">+ Tambah Soal Baru</a>

        <!-- 7. Tampilkan tabel soal -->
        <?php if (empty($questions)): ?>
            <div class="empty-state">
                <p>Belum ada soal untuk subtes ini.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>No. Urut</th>
                        <th>Tampilan Soal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($questions as $q): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($q['urutan']); ?></td>
                            <td>
                                <?php if (!empty($q['soal_gambar'])): ?>
                                    <img src="../<?php echo htmlspecialchars($q['soal_gambar']); ?>" alt="Gambar Soal" class="thumbnail">
                                <?php else: ?>
                                    <?php echo htmlspecialchars(substr($q['soal_text'], 0, 100)) . (strlen($q['soal_text']) > 100 ? '...' : ''); ?>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a href="form_soal.php?id=<?php echo $q['id']; ?>" class="btn btn-edit">Edit</a>
                                <a href="hapus_soal.php?id=<?php echo $q['id']; ?>" class="btn btn-delete" onclick="return confirm('Anda yakin ingin menghapus soal ini? Ini akan menghapus soal beserta semua jawabannya.');">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
