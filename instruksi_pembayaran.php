<?php
$page_title = 'Instruksi Pembayaran';
require_once 'template/header.php';

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Periksa apakah id_pembelian diterima
if (!isset($_GET['id_pembelian']) || !is_numeric($_GET['id_pembelian'])) {
    $_SESSION['error_message'] = "ID Pembelian tidak valid.";
    header("Location: dashboard_user.php"); // Atau halaman yang sesuai
    exit();
}

$id_pembelian = (int)$_GET['id_pembelian'];
$user_id = $_SESSION['user_id'];

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$pembelian_data = null;

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil detail pembelian
    $stmt = $pdo->prepare("SELECT * FROM pembelian WHERE id = ? AND user_id = ?");
    $stmt->execute([$id_pembelian, $user_id]);
    $pembelian_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pembelian_data) {
        $_SESSION['error_message'] = "Data pembelian tidak ditemukan atau Anda tidak memiliki akses.";
        header("Location: dashboard_user.php");
        exit();
    }

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: dashboard_user.php");
    exit();
}

?>

        <h2>Instruksi Pembayaran</h2>

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="flash-message">
                <p><?php echo $_SESSION['flash_message']; ?></p>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <p class="error-message"><?php echo htmlspecialchars($_SESSION['error_message']); ?></p>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="payment-details">
            <p>Silakan lakukan transfer sejumlah:</p>
            <h3>Total Transfer: Rp <?php echo number_format($pembelian_data['total_transfer'], 0, ',', '.'); ?></h3>
            <p>Ke rekening tujuan berikut:</p>
            <div class="bank-info">
                <h3>Informasi Rekening Bank</h3>
                <p><strong>Bank:</strong> Bank Central Asia (BCA)</p>
                <p><strong>Nomor Rekening:</strong> 1234567890</p>
                <p><strong>Atas Nama:</strong> PT Eureka Psikologi Indonesia</p>
            </div>

            <div class="warning-message">
                <p><strong>PENTING:</strong> Untuk menjaga reservasi Anda, mohon selesaikan pembayaran dan unggah bukti dalam 1x24 jam dari waktu transaksi dibuat. Transaksi yang melebihi batas waktu akan dibatalkan secara otomatis.</p>
            </div>

            <p>Pastikan jumlah yang ditransfer sesuai dengan <strong>Total Transfer</strong> di atas untuk mempermudah proses verifikasi.</p>
            <p>Setelah melakukan transfer, mohon unggah bukti transfer Anda di bawah ini.</p>
        </div>

        <div class="upload-form">
            <h3>Unggah Bukti Transfer</h3>
            <form action="upload_bukti_transfer.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id_pembelian" value="<?php echo htmlspecialchars($id_pembelian); ?>">
                <input type="file" name="bukti_transfer" accept="image/*" required>
                <button type="submit">Unggah Bukti</button>
            </form>
        </div>

        <a href="dashboard_user.php" class="back-link">Kembali ke Dashboard</a>

<?php
require_once 'template/footer.php';
?>