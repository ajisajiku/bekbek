<?php
$page_title = 'Beli Token Tes';
require_once 'template/header.php';

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$test_id = $_GET['test_id'] ?? null;
$test_data = null;
$error_message = '';

if (!$test_id) {
} else {
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT id, nama_tes, deskripsi_singkat, harga_token FROM tests WHERE id = ?");
        $stmt->execute([$test_id]);
        $test_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$test_data) {
            $error_message = "Tes dengan ID tersebut tidak ditemukan.";
        }

    } catch (PDOException $e) {
        $error_message = "Terjadi kesalahan database: " . $e->getMessage();
    }
}

?>

        <h1>Pembelian Token Tes</h1>

        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php elseif ($test_data): ?>
            <div class="test-detail">
                <h2><?php echo htmlspecialchars($test_data['nama_tes']); ?></h2>
                <p><?php echo nl2br(htmlspecialchars($test_data['deskripsi_singkat'])); ?></p>
                <p class="price">Harga Token: Rp <?php echo number_format($test_data['harga_token'], 0, ',', '.'); ?></p>
            </div>

            <div class="payment-form">
                <p>Klik tombol di bawah untuk melanjutkan pembayaran dan mendapatkan token Anda.</p>
                <form action="proses_pembayaran.php" method="POST">
                    <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($test_data['id']); ?>">
                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">
                    <button type="submit" class="btn-pay">Bayar Sekarang</button>
                </form>
            </div>
        <?php else: ?>
            <p>Tekan Untuk Pembelian <a href="daftar_tes.php">daftar tes</a>.</p>
        <?php endif; ?>

<?php
require_once 'template/footer.php';
?>