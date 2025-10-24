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

// Inisialisasi variabel
$norma = [
    'id' => '',
    'jumlah_benar' => '',
    'skor_iq' => ''
];
$page_title = "Tambah Data Norma IQ";
$error_message = '';

// Inisialisasi variabel untuk form
$umur_bawah_tahun = '';
$umur_bawah_bulan = '';
$umur_atas_tahun = '';
$umur_atas_bulan = '';

// Cek apakah ini mode Edit
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $page_title = "Edit Data Norma IQ";
    $norma_id = $_GET['id'];

    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT * FROM iq_norms WHERE id = ?");
        $stmt->execute([$norma_id]);
        $norma = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$norma) {
            $_SESSION['error_message'] = "Data norma tidak ditemukan.";
            header("Location: kelola_norma_iq.php");
            exit();
        }

        // Konversi total bulan kembali ke tahun dan bulan untuk tampilan form
        $umur_bawah_tahun = floor($norma['umur_bawah_bulan'] / 12);
        $umur_bawah_bulan = $norma['umur_bawah_bulan'] % 12;
        $umur_atas_tahun = floor($norma['umur_atas_bulan'] / 12);
        $umur_atas_bulan = $norma['umur_atas_bulan'] % 12;

    } catch (PDOException $e) {
        $error_message = "Terjadi kesalahan database: " . $e->getMessage();
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .container {
            max-width: 600px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><?php echo $page_title; ?></h2>
        <p style="text-align: center; margin-bottom: 20px;">
            <a href="kelola_norma_iq.php" class="action-link">Batal dan Kembali</a>
        </p>

        <?php if ($error_message): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="simpan_norma_iq.php" method="POST">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($norma['id']); ?>">
            
            <div class="form-group">
                <label for="jumlah_benar">Jumlah Benar:</label>
                <input type="number" id="jumlah_benar" name="jumlah_benar" value="<?php echo htmlspecialchars($norma['jumlah_benar']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Umur Bawah:</label>
                <input type="number" id="umur_bawah_tahun" name="umur_bawah_tahun" value="<?php echo htmlspecialchars($umur_bawah_tahun); ?>" required min="0"> Tahun
                <input type="number" id="umur_bawah_bulan" name="umur_bawah_bulan" value="<?php echo htmlspecialchars($umur_bawah_bulan); ?>" required min="0" max="11"> Bulan
            </div>
            
            <div class="form-group">
                <label>Umur Atas:</label>
                <input type="number" id="umur_atas_tahun" name="umur_atas_tahun" value="<?php echo htmlspecialchars($umur_atas_tahun); ?>" required min="0"> Tahun
                <input type="number" id="umur_atas_bulan" name="umur_atas_bulan" value="<?php echo htmlspecialchars($umur_atas_bulan); ?>" required min="0" max="11"> Bulan
            </div>
            
            <div class="form-group">
                <label for="skor_iq">Skor IQ:</label>
                <input type="number" id="skor_iq" name="skor_iq" value="<?php echo htmlspecialchars($norma['skor_iq']); ?>" required>
            </div>
            
            <div class="button-group">
                <button type="submit" class="action-button">Simpan Data</button>
            </div>
        </form>
    </div>
</body>
</html>
