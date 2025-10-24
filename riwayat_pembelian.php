<?php 
$page_title = 'Riwayat Pembelian';
require_once 'template/header.php';

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$user_id = $_SESSION['user_id'];
$riwayat_pembelian = [];
$error_message = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        SELECT p.id AS pembelian_id, p.tanggal_dibuat, t.nama_tes, p.total_transfer, p.status
        FROM pembelian p
        JOIN tests t ON p.test_id = t.id
        WHERE p.user_id = ? ORDER BY p.tanggal_dibuat DESC
    ");
    $stmt->execute([$user_id]);
    $riwayat_pembelian = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

function getStatusBadgeClass($status) {
    switch ($status) {
        case 'berhasil':
            return 'bg-success';
        case 'pending':
            return 'bg-warning text-dark';
        case 'menunggu_konfirmasi':
            return 'bg-info text-dark';
        case 'gagal':
        case 'dibatalkan':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
}

?>

    <div class="col-12">
        <h1 class="h3">Riwayat Pembelian Anda</h1>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"> <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (count($riwayat_pembelian) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Jenis Tes</th>
                                <th scope="col">Total Transfer</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayat_pembelian as $pembelian): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(date('d M Y, H:i', strtotime($pembelian['tanggal_dibuat']))); ?></td>
                                    <td><?php echo htmlspecialchars($pembelian['nama_tes']); ?></td>
                                    <td>Rp <?php echo number_format($pembelian['total_transfer'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($pembelian['status']); ?>">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $pembelian['status']))); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($pembelian['status'] === 'pending'): ?>
                                            <a href="instruksi_pembayaran.php?id_pembelian=<?php echo htmlspecialchars($pembelian['pembelian_id']); ?>" class="btn btn-primary btn-sm">Lanjutkan Pembayaran</a>
                                        <?php elseif ($pembelian['status'] === 'berhasil'): ?>
                                            <a href="token_saya.php" class="btn btn-success btn-sm">Lihat Token</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">Anda belum pernah melakukan pembelian.</div>
            <?php endif; ?>
        </div>
    </div>

<?php 
require_once 'template/footer.php'; 
?>
