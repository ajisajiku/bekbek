<?php 
$page_title = 'Token Saya';
require_once 'template/header.php';

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$user_id = $_SESSION['user_id'];
$tokens = [];

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        SELECT t.id AS token_id, t.token_code, t.status, t.test_id, ts.nama_tes
        FROM tokens t
        JOIN tests ts ON t.test_id = ts.id
        WHERE t.pembeli_user_id = ? ORDER BY t.id DESC
    ");
    $stmt->execute([$user_id]);
    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: dashboard_user.php");
    exit();
}

function getStatusBadgeClass($status) {
    switch ($status) {
        case 'tersedia':
            return 'bg-success';
        case 'sedang_dikerjakan':
            return 'bg-primary';
        case 'terpakai':
            return 'bg-secondary';
        default:
            return 'bg-dark';
    }
}
?>

    <div class="col-12">
        <h1 class="h3">Token Tes Anda</h1>
        <p class="text-muted">Gunakan token yang tersedia untuk memulai tes.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (count($tokens) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Tes</th>
                                <th>Kode Token</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tokens as $token): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($token['nama_tes']); ?></td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($token['token_code']); ?>" readonly id="token-<?php echo $token['token_id']; ?>">
                                            <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo htmlspecialchars($token['token_code']); ?>')">Salin</button>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($token['status']); ?>">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $token['status']))); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($token['status'] === 'tersedia'): ?>
                                            <a href="gunakan_token_user.php?token=<?php echo htmlspecialchars($token['token_code']); ?>" class="btn btn-primary btn-sm">Gunakan</a>
                                        <?php elseif ($token['status'] === 'sedang_dikerjakan'): ?>
                                            <a href="test_execution_page.php" class="btn btn-info btn-sm">Lanjutkan</a>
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
                <div class="alert alert-info mb-0">
                    Anda belum memiliki token. <a href="daftar_tes.php" class="alert-link">Beli Token Sekarang</a>.
                </div>
            <?php endif; ?>
        </div>
    </div>

<script src="token_saya.js"></script>
<?php
require_once 'template/footer.php';
?>
