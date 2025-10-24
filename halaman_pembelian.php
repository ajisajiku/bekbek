<?php
$page_title = 'Pembelian Token';
require_once 'template/header.php';

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Periksa apakah test_id diterima
if (!isset($_GET['test_id']) || !is_numeric($_GET['test_id'])) {
    $_SESSION['error_message'] = "ID Tes tidak valid.";
    header("Location: daftar_tes.php");
    exit();
}

$test_id = (int)$_GET['test_id'];
$test_data = null;
$error_message = '';

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil detail tes
    $stmt = $pdo->prepare("SELECT id, nama_tes, harga_token FROM tests WHERE id = ?");
    $stmt->execute([$test_id]);
    $test_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$test_data) {
        $_SESSION['error_message'] = "Tes tidak ditemukan.";
        header("Location: daftar_tes.php");
        exit();
    }

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>

        <h2>Pembelian Token</h2>

        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <p class="error-message"><?php echo htmlspecialchars($_SESSION['error_message']); ?></p>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if ($test_data): ?>
            <div class="test-info">
                <p><strong>Nama Tes:</strong> <?php echo htmlspecialchars($test_data['nama_tes']); ?></p>
                <p><strong>Harga Satuan Token:</strong> Rp <span id="harga_satuan"><?php echo number_format($test_data['harga_token'], 0, ',', '.'); ?></span></p>
            </div>

            <form action="mulai_pembelian.php" method="POST">
                <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($test_data['id']); ?>">
                
                <div class="form-group">
                    <label for="jumlah_token">Jumlah Token:</label>
                    <input type="number" id="jumlah_token" name="jumlah_token" value="1" min="1" required>
                </div>
                
                <div class="total-price">
                    Total Harga: Rp <span id="total_harga"></span>
                </div>
                
                <div class="button-group">
                    <button type="submit">Lanjutkan ke Pembayaran</button>
                </div>
            </form>
        <?php else: ?>
            <p class="error-message">Detail tes tidak dapat dimuat.</p>
        <?php endif; ?>

<?php
require_once 'template/footer.php';
?>
<script src="halaman_pembelian.js"></script>