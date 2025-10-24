<?php
session_start();

// Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header('Location: index.php');
    exit;
}

// --- Inisialisasi Variabel ---
$mode = 'add';
$page_title = 'Tambah Subtes Baru';
$subtest_data = ['id' => '', 'nama_subtes' => '', 'instruksi' => '', 'urutan' => '', 'test_id' => '']; // Tambahkan test_id

$current_test_id = $_GET['test_id'] ?? null; // Ambil test_id dari URL untuk mode tambah

// --- Deteksi Mode & Ambil Data (jika mode edit) ---
if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $mode = 'edit';
    $page_title = 'Edit Subtes';
    $subtest_id = $_GET['id'];

    try {
        $pdo = new PDO("mysql:host=localhost;dbname=psi;charset=utf8", 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $pdo->prepare("SELECT * FROM subtests WHERE id = ?");
        $stmt->execute([$subtest_id]);
        $subtest_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subtest_data) die('Subtes tidak ditemukan.');
        $current_test_id = $subtest_data['test_id']; // Ambil test_id dari data subtes jika mode edit

    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
} else {
    // Jika mode tambah, pastikan test_id ada
    if (!$current_test_id) {
        die("Error: ID Tes tidak valid untuk menambah subtes.");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f0f2f5; margin: 20px; }
        .container { max-width: 700px; margin: 0 auto; padding: 20px; background-color: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #003d7a; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; margin-bottom: 5px; }
        input[type="text"], input[type="number"], textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        textarea { min-height: 120px; }
        .btn { display: inline-block; text-decoration: none; background-color: #007bff; color: white; padding: 10px 20px; border-radius: 5px; border: none; cursor: pointer; font-size: 16px; }
        .btn:hover { background-color: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo $page_title; ?></h1>

        <form action="simpan_subtes.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="mode" value="<?php echo $mode; ?>">
            <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($current_test_id); ?>"> <!-- Tambahkan ini -->
            <?php if ($mode === 'edit'): ?>
                <input type="hidden" name="id" value="<?php echo $subtest_data['id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="nama_subtes">Nama Subtes</label>
                <input type="text" id="nama_subtes" name="nama_subtes" value="<?php echo htmlspecialchars($subtest_data['nama_subtes']); ?>" required>
            </div>

            <div class="form-group">
                <label for="instruksi">Instruksi (Teks)</label>
                <textarea id="instruksi" name="instruksi" required><?php echo htmlspecialchars($subtest_data['instruksi']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="instruksi_gambar">Instruksi (Gambar, Opsional)</label>
                <?php if ($mode === 'edit' && !empty($subtest_data['instruksi_gambar'])) : ?>
                    <p>Gambar saat ini: <br><img src="../<?php echo htmlspecialchars($subtest_data['instruksi_gambar']); ?>" alt="Gambar Instruksi" style="max-width: 250px; border-radius: 5px; margin-top: 5px;"></p>
                    <label>Ganti gambar (kosongkan jika tidak ingin diubah):</label>
                <?php endif; ?>
                <input type="file" id="instruksi_gambar" name="instruksi_gambar" accept="image/*">
            </div>

            <div class="form-group">
                <label for="urutan">Nomor Urut</label>
                <input type="number" id="urutan" name="urutan" value="<?php echo htmlspecialchars($subtest_data['urutan']); ?>" required>
            </div>

            <button type="submit" class="btn">Simpan</button>
            <a href="kelola_subtes.php?test_id=<?php echo htmlspecialchars($current_test_id); ?>" style="margin-left: 10px;">Batal</a>
        </form>
    </div>
</body>
</html>
