<?php 
$page_title = 'Laporan Hasil Tes';
require_once 'template/header.php';

// Periksa apakah role pengguna adalah 'klien_institusi'
if ($_SESSION['user_role'] !== 'klien_institusi') {
    echo "<div class='alert alert-danger'>Anda tidak memiliki akses ke halaman ini.</div>";
    require_once 'template/footer.php';
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$client_user_id = $_SESSION['user_id'];
$completed_tests = [];
$error_message = '';

// Konfigurasi Paginasi
$limit = 10; // Jumlah item per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$total_records = 0;
$total_pages = 0;

$filter_test_id = $_GET['test_id'] ?? 'all';
$active_status_tab = $_GET['status'] ?? 'all';
$search_query = $_GET['search_query'] ?? ''; // New: Get search query

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Base SQL for counting and fetching
    $base_sql_where = "WHERE tok.pembeli_user_id = :client_user_id AND ts.status = 'selesai'";
    $params = [':client_user_id' => $client_user_id];

    if (!empty($filter_test_id) && $filter_test_id !== 'all') {
        $base_sql_where .= " AND t.id = :test_id";
        $params[':test_id'] = $filter_test_id;
    }
    if (!empty($search_query)) {
        $base_sql_where .= " AND (ts.nama_peserta LIKE :search_query OR t.nama_tes LIKE :search_query)";
        $params[':search_query'] = '%' . $search_query . '%';
    }

    // Hitung total records untuk paginasi
    $stmt_count = $pdo->prepare("
        SELECT COUNT(ts.id)
        FROM user_tests ts
        JOIN tests t ON ts.test_id = t.id
        JOIN tokens tok ON ts.token_id = tok.id
        {$base_sql_where}
    ");
    $stmt_count->execute($params);
    $total_records = $stmt_count->fetchColumn();
    $total_pages = ceil($total_records / $limit);

    // Ambil daftar jenis tes yang unik untuk filter (also needs search_query)
    $stmt_test_types_sql = "
        SELECT DISTINCT t.nama_tes
        FROM user_tests ts
        JOIN tests t ON ts.test_id = t.id
        JOIN tokens tok ON ts.token_id = tok.id
        {$base_sql_where}
        ORDER BY t.nama_tes ASC
    ";
    // Remove search_query from params for this specific query if it's not needed for DISTINCT test types
    // Or, if it should filter the distinct types too, keep it. For now, let's assume it should filter.
    $stmt_test_types = $pdo->prepare($stmt_test_types_sql);
    $stmt_test_types->execute($params);
    $test_types = $stmt_test_types->fetchAll(PDO::FETCH_COLUMN);


    // Ambil data tes yang sudah selesai
    $stmt_sql = "
        SELECT
            ts.id AS session_id, ts.nama_peserta AS nama_pengguna_tes, ts.info_tambahan,
            t.nama_tes, ts.tanggal_mulai AS start_time, ts.status, ts.skor AS score, ts.test_id
        FROM user_tests ts
        JOIN tests t ON ts.test_id = t.id
        JOIN tokens tok ON ts.token_id = tok.id
        {$base_sql_where}
        ORDER BY ts.tanggal_mulai DESC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($stmt_sql);
    // Bind parameters for main query
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $completed_tests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>

    <div class="laporan-tes-wrapper">
    <div class="col-12">
        <h1 class="h3">Laporan Hasil Tes</h1>
        <p class="text-muted">Berikut adalah daftar semua tes yang telah diselesaikan menggunakan token yang Anda beli.</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"> <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="laporan_tes.php" method="GET" class="mb-3">
                <div class="row">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <input type="text" id="searchInput" name="search_query" class="form-control" placeholder="Cari berdasarkan nama peserta atau jenis tes..." value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <select id="testTypeFilter" name="test_id" class="form-select">
                            <option value="">Filter Jenis Tes</option>
                            <?php foreach ($test_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo ($filter_test_id == $type) ? 'selected' : ''; ?>><?php echo htmlspecialchars($type); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </form>
            <?php if (count($completed_tests) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Peserta</th>
                                <th>Info Tambahan</th>
                                <th>Jenis Tes</th>
                                <th>Tanggal Pengerjaan</th>
                                <th>Skor Ringkas</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($completed_tests as $test_session): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($test_session['nama_pengguna_tes']); ?></td>
                                    <td><?php echo htmlspecialchars($test_session['info_tambahan'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($test_session['nama_tes']); ?></td>
                                    <td><?php echo htmlspecialchars(date('d M Y, H:i', strtotime($test_session['start_time']))); ?></td>
                                    <td><span class="font-monospace"><?php echo htmlspecialchars($test_session['score'] ?? 'N/A'); ?></span></td>
                                    <td>
                                        <?php
                                            // Logika ini dipertahankan untuk kompatibilitas, meskipun kedua halaman laporan sudah diperbaiki
                                            $detail_link = "laporan_detail.php?session_id=" . $test_session['session_id'];
                                            if ($test_session['test_id'] == 1) { // Asumsi ID Tes IQ adalah 1
                                                $detail_link = "lihat_hasil.php?id=" . $test_session['session_id'];
                                            }
                                        ?>
                                        <a href="<?php echo $detail_link; ?>" class="btn btn-primary btn-sm">Lihat Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls -->
                <nav aria-label="Page navigation example">
                    <ul class="pagination justify-content-center mt-4">
                        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a></li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php else: ?>
                <div class="alert alert-info mb-0">Belum ada tes yang diselesaikan menggunakan token Anda.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
    </div>

<?php 
require_once 'template/footer.php'; 
?>
<script src="laporan_tes.js"></script>
