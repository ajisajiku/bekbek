<?php
session_start();

// Periksa apakah pengguna sudah login dan memiliki role yang sesuai
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'klien_institusi') {
    header("Location: login.php");
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

require_once 'template/header.php';
$user_id = $_SESSION['user_id'];
?>
<?php
$tokens = [];
$error_message = '';
$all_tests = [];
$summary_data = [];

// --- Pengaturan Filter dan Tab ---
$filter_test_id = $_GET['test_id'] ?? 'all';
$active_status_tab = $_GET['status'] ?? 'all'; // default ke 'all'

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Ambil data untuk ringkasan token
    $stmt_summary = $pdo->prepare("
        SELECT 
            ts.nama_tes, 
            t.status, 
            COUNT(t.id) as jumlah
        FROM tokens t
        JOIN tests ts ON t.test_id = ts.id
        WHERE t.pembeli_user_id = ?
        GROUP BY ts.nama_tes, t.status
        ORDER BY ts.nama_tes, t.status
    ");
    $stmt_summary->execute([$user_id]);
    $summary_raw = $stmt_summary->fetchAll(PDO::FETCH_ASSOC);

    // Proses data ringkasan ke format yang lebih mudah digunakan
    foreach ($summary_raw as $row) {
        if (!isset($summary_data[$row['nama_tes']])) {
            $summary_data[$row['nama_tes']] = [
                'tersedia' => 0,
                'sedang_dikerjakan' => 0,
                'terpakai' => 0,
                'total' => 0
            ];
        }
        $summary_data[$row['nama_tes']][$row['status']] = (int)$row['jumlah'];
        $summary_data[$row['nama_tes']]['total'] += (int)$row['jumlah'];
    }

    // 2. Ambil semua jenis tes untuk dropdown filter
    $stmt_tests = $pdo->query("SELECT id, nama_tes FROM tests ORDER BY nama_tes ASC");
    $all_tests = $stmt_tests->fetchAll(PDO::FETCH_ASSOC);

    // 3. Bangun query utama untuk daftar token dengan filter
    $sql = "
        SELECT t.token_code, t.status, ts.nama_tes
        FROM tokens t
        JOIN tests ts ON t.test_id = ts.id
        WHERE t.pembeli_user_id = :user_id
    ";
    $params = ['user_id' => $user_id];

    if (!empty($filter_test_id) && $filter_test_id !== 'all') {
        $sql .= " AND t.test_id = :test_id";
        $params['test_id'] = $filter_test_id;
    }
    if ($active_status_tab !== 'all') {
        $sql .= " AND t.status = :status";
        $params['status'] = $active_status_tab;
    }

    $sql .= " ORDER BY t.tanggal_pembelian DESC";

    // --- Pagination Logic ---
    $results_per_page = 10; // Jumlah token per halaman
    $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($current_page - 1) * $results_per_page;

    // Query untuk mendapatkan total token (tanpa LIMIT/OFFSET)
    $stmt_total = $pdo->prepare("SELECT COUNT(t.id) FROM tokens t JOIN tests ts ON t.test_id = ts.id WHERE t.pembeli_user_id = :user_id" . (isset($params['test_id']) ? " AND t.test_id = :test_id" : "") . (isset($params['status']) ? " AND t.status = :status" : ""));
    $stmt_total->execute($params);
    $total_tokens = $stmt_total->fetchColumn();
    $total_pages = ceil($total_tokens / $results_per_page);

    // Tambahkan LIMIT dan OFFSET ke query utama
    $sql .= " LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':limit', $results_per_page, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    
    // Bind other parameters
    foreach ($params as $key => $value) {
        if ($key !== 'limit' && $key !== 'offset') {
            $stmt->bindValue(':' . $key, $value);
        }
    }
    $stmt->execute();
    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>
        

        <div class="kelola-token-wrapper">
        <!-- 1. Ringkasan Token -->
        <h2 style="margin-top: 30px;">Ringkasan Token</h2>
        <div class="table-responsive"> <!-- Added for mobile scrolling -->
            <table class="summary-table">
            <thead>
                <tr>
                    <th>Jenis Tes</th>
                    <th>Tersedia</th>
                    <th>Sedang Dikerjakan</th>
                    <th>Terpakai</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($summary_data)): ?>
                    <tr><td colspan="5">Tidak ada data token.</td></tr>
                <?php else:
                    $totals = ['tersedia' => 0, 'sedang_dikerjakan' => 0, 'terpakai' => 0, 'total' => 0];
                    foreach ($summary_data as $nama_tes => $counts):
                        $totals['tersedia'] += $counts['tersedia'];
                        $totals['sedang_dikerjakan'] += $counts['sedang_dikerjakan'];
                        $totals['terpakai'] += $counts['terpakai'];
                        $totals['total'] += $counts['total'];
                ?>
                        <tr>
                            <td><?php echo htmlspecialchars($nama_tes); ?></td>
                            <td><?php echo $counts['tersedia']; ?></td>
                            <td><?php echo $counts['sedang_dikerjakan']; ?></td>
                            <td><?php echo $counts['terpakai']; ?></td>
                            <td><strong><?php echo $counts['total']; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="background-color: #f2f2f2; font-weight: bold;">
                        <td>GRAND TOTAL</td>
                        <td><?php echo $totals['tersedia']; ?></td>
                        <td><?php echo $totals['sedang_dikerjakan']; ?></td>
                        <td><?php echo $totals['terpakai']; ?></td>
                        <td><?php echo $totals['total']; ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div> <!-- Close table-responsive for summary table -->

        <h2 style="margin-top: 30px;">Daftar Token</h2>

        <!-- 2. Kontrol Filter dan Tab -->
        <div class="controls-container">
            <div class="filter-container">
                <form action="kelola_token.php" method="GET" class="d-flex flex-column flex-md-row align-items-md-center">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($active_status_tab); ?>">
                    <label for="test_id" class="fw-bold me-2 mb-2 mb-md-0">Filter Jenis Tes:</label>
                    <select name="test_id" id="test_id" class="form-select flex-grow-1" onchange="this.form.submit()">
                        <option value="all">Semua Tes</option>
                        <?php foreach ($all_tests as $test): ?>
                            <option value="<?php echo htmlspecialchars($test['id']); ?>" <?php echo ($filter_test_id == $test['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($test['nama_tes']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn-copy ms-md-2 mt-2 mt-md-0">Filter</button></noscript>
                    <a href="kelola_token.php" class="ms-md-2 mt-2 mt-md-0 text-decoration-none">Reset Filter</a>
                </form>
            </div>
            <div class="tab-nav d-flex flex-wrap justify-content-center">
                <a href="?status=all&test_id=<?php echo htmlspecialchars($filter_test_id); ?>" class="<?php echo $active_status_tab === 'all' ? 'active' : ''; ?>">Semua</a>
                <a href="?status=tersedia&test_id=<?php echo htmlspecialchars($filter_test_id); ?>" class="<?php echo $active_status_tab === 'tersedia' ? 'active' : ''; ?>">Tersedia</a>
                <a href="?status=sedang_dikerjakan&test_id=<?php echo htmlspecialchars($filter_test_id); ?>" class="<?php echo $active_status_tab === 'sedang_dikerjakan' ? 'active' : ''; ?>">Dikerjakan</a>
                <a href="?status=terpakai&test_id=<?php echo htmlspecialchars($filter_test_id); ?>" class="<?php echo $active_status_tab === 'terpakai' ? 'active' : ''; ?>">Terpakai</a>
            </div>
        </div>

        <p style="margin-top: 20px;"><a href="export_pdf.php?status=<?php echo htmlspecialchars($active_status_tab); ?>&test_id=<?php echo htmlspecialchars($filter_test_id); ?>" class="btn-export">Cetak</a></p>

        <?php if (!empty($error_message)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <!-- 3. Tabel Daftar Token -->
        <?php if (count($tokens) > 0): ?>
            <div class="table-responsive"> <!-- Added for mobile scrolling -->
                <table>
                <thead>
                    <tr>
                        <th>Kode Token</th>
                        <th>Jenis Tes</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tokens as $token): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($token['token_code']); ?></td>
                            <td><?php echo htmlspecialchars($token['nama_tes']); ?></td>
                            <td class="status-<?php echo htmlspecialchars(str_replace(' ', '_', $token['status'])); ?>">
                                <?php echo htmlspecialchars(ucfirst($token['status'])); ?>
                            </td>
                            <td>
                                <button class="btn-copy" onclick="copyToClipboard('<?php echo htmlspecialchars($token['token_code']); ?>')">Salin Token</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div> <!-- Close table-responsive for main token list table -->
        <?php else: ?>
            <p style="margin-top: 20px;">Tidak ada token yang cocok dengan kriteria filter saat ini.</p>
        <?php endif; ?>

        <!-- Pagination Links -->
        <?php if ($total_pages > 1) { ?>
            <div class="pagination" style="margin-top: 30px; text-align: center;">
                <?php
                    $base_url = "kelola_token.php";
                    $base_url .= "?status=" . htmlspecialchars($active_status_tab);
                    $base_url .= "&test_id=" . htmlspecialchars($filter_test_id);
                ?>
                <a href="<?php echo $base_url; ?>&page=1" class="page-link <?php echo ($current_page == 1) ? 'disabled' : ''; ?>">First</a>
                <a href="<?php echo $base_url; ?>&page=<?php echo max(1, $current_page - 1); ?>" class="page-link <?php echo ($current_page == 1) ? 'disabled' : ''; ?>">Previous</a>
                
                <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                    <a href="<?php echo $base_url; ?>&page=<?php echo $i; ?>" class="page-link <?php echo ($current_page == $i) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php } ?>

                <a href="<?php echo $base_url; ?>&page=<?php echo min($total_pages, $current_page + 1); ?>" class="page-link <?php echo ($current_page == $total_pages) ? 'disabled' : ''; ?>">Next</a>
                <a href="<?php echo $base_url; ?>&page=<?php echo $total_pages; ?>" class="page-link <?php echo ($current_page == $total_pages) ? 'disabled' : ''; ?>">Last</a>
            </div>
        <?php } ?>

        <p style="margin-top: 30px;"><a href="dashboard_user.php">Kembali ke Dashboard</a></p>
        </div>

    <script src="kelola_token.js"></script>
<?php
require_once 'template/footer.php';
?>