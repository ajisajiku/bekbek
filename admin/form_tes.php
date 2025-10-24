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

$test_id = $_GET['id'] ?? null;
$test = null;
$error_message = '';
$form_title = "Tambah Tes Baru";

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($test_id) {
        $form_title = "Edit Tes";
        $stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
        $stmt->execute([$test_id]);
        $test = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$test) {
            $error_message = "Tes tidak ditemukan.";
            $test_id = null; // Reset test_id jika tidak ditemukan
        }
    }

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $form_title; ?></title>
    <link rel="stylesheet" href="../style.css"> <!-- Sesuaikan path ke style.css -->
    <style>
        .container {
            max-width: 600px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group textarea {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .button-group {
            margin-top: 20px;
        }
        .button-group button {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .button-group button:hover {
            background-color: #0056b3;
        }
        .button-group a {
            margin-left: 10px;
            text-decoration: none;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><?php echo $form_title; ?></h2>
        <?php if (!empty($error_message)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="simpan_tes.php" method="POST">
            <?php if ($test_id): ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($test['id']); ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="nama_tes">Nama Tes:</label>
                <input type="text" id="nama_tes" name="nama_tes" value="<?php echo htmlspecialchars($test['nama_tes'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="deskripsi_singkat">Deskripsi Singkat:</label>
                <textarea id="deskripsi_singkat" name="deskripsi_singkat" required><?php echo htmlspecialchars($test['deskripsi_singkat'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label for="harga_token">Harga Token:</label>
                <input type="number" id="harga_token" name="harga_token" step="0.01" value="<?php echo htmlspecialchars($test['harga_token'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="analyzer_script">Nama Skrip Analisis:</label>
                <input type="text" id="analyzer_script" name="analyzer_script" value="<?php echo htmlspecialchars($test['analyzer_script'] ?? ''); ?>">
                <small class="form-text text-muted">Contoh: iq_analyzer.php (Kosongkan jika tidak ada analisis khusus)</small>
            </div>
            <div class="button-group">
                <button type="submit">Simpan</button>
                <a href="kelola_tes.php">Batal</a>
            </div>
        </form>
    </div>
</body>
</html>
