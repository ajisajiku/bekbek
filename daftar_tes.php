<?php 
$page_title = 'Daftar Tes';
require_once 'template/header.php'; 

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

    $stmt = $pdo->query("SELECT id, nama_tes, deskripsi_singkat, harga_token FROM tests ORDER BY nama_tes ASC");
    $tests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}
?>

    <div class="col-12 text-center mb-4">
        <h1>Pilih Tes Psikologi</h1>
        <p class="lead">Pilih tes yang ingin Anda ikuti dari daftar di bawah ini.</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if (count($tests) > 0): ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($tests as $test): ?>
                <div class="col">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($test['nama_tes']); ?></h5>
                            <p class="card-text flex-grow-1 text-muted"><?php echo nl2br(htmlspecialchars($test['deskripsi_singkat'])); ?></p>
                            <p class="card-text fs-5 fw-bold text-primary">Rp <?php echo number_format($test['harga_token'], 0, ',', '.'); ?></p>
                            <a href="halaman_pembelian.php?test_id=<?php echo $test['id']; ?>" class="btn btn-primary mt-auto">Beli Token</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info" role="alert">
                Belum ada tes yang tersedia saat ini. Silakan kembali lagi nanti.
            </div>
        </div>
    <?php endif; ?>

<?php 
require_once 'template/footer.php'; 
?>
