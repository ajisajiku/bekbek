<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Pastikan ini adalah request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: daftar_tes.php"); // Redirect jika bukan POST
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$test_id = $_POST['test_id'] ?? null;
$token_code = trim($_POST['token_code'] ?? '');
$user_id = $_SESSION['user_id'];

if (empty($test_id) || empty($token_code)) {
    $_SESSION['token_error'] = "ID Tes atau Kode Token tidak boleh kosong.";
    header("Location: gunakan_token_user.php?id=" . $test_id);
    exit();
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Cari token
    $stmt = $pdo->prepare("SELECT id, test_id, pembeli_user_id, status FROM tokens WHERE token_code = ?");
    $stmt->execute([$token_code]);
    $token = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token) {
        $_SESSION['token_error'] = "Kode Token tidak ditemukan.";
        header("Location: gunakan_token_user.php?id=" . $test_id);
        exit();
    }

    // 2. Verifikasi test_id
    if ($token['test_id'] != $test_id) {
        $_SESSION['token_error'] = "Kode Token tidak berlaku untuk tes ini.";
        header("Location: gunakan_token_user.php?id=" . $test_id);
        exit();
    }

    // 3. Verifikasi status token
    if ($token['status'] !== 'tersedia') {
        $_SESSION['token_error'] = "Kode Token sudah tidak tersedia atau sudah terpakai.";
        header("Location: gunakan_token_user.php?id=" . $test_id);
        exit();
    }

    // 4. Verifikasi kepemilikan token (jika token sudah dibeli oleh user lain)
    // Jika token memiliki pembeli_user_id dan itu bukan user yang sedang login
    if ($token['pembeli_user_id'] !== null && $token['pembeli_user_id'] != $user_id) {
        $_SESSION['token_error'] = "Kode Token ini sudah terdaftar untuk pengguna lain.";
        header("Location: gunakan_token_user.php?id=" . $test_id);
        exit();
    }

    // --- Token Valid: Buat Sesi Tes, Update Status, dan Redirect ---
    $pdo->beginTransaction();

    // 1. Buat entri baru di user_tests
    // Ambil nama lengkap user yang sedang login untuk digunakan sebagai nama peserta
    $stmt_get_user_name = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id = ?");
    $stmt_get_user_name->execute([$user_id]);
    $user_info = $stmt_get_user_name->fetch(PDO::FETCH_ASSOC);
    $nama_peserta = $user_info ? $user_info['nama_lengkap'] : 'Peserta Terdaftar';

    $stmt_insert_user_test = $pdo->prepare("
        INSERT INTO user_tests (user_id, test_id, token_id, nama_peserta, status)
        VALUES (?, ?, ?, ?, 'belum_mulai')
    ");
    $stmt_insert_user_test->execute([$user_id, $test_id, $token['id'], $nama_peserta]);
    $user_test_id = $pdo->lastInsertId();

    // 2. Update status token dan pastikan pembeli_user_id ter-set
    $update_stmt = $pdo->prepare("UPDATE tokens SET status = 'sedang_dikerjakan', pembeli_user_id = ? WHERE id = ?");
    $update_stmt->execute([$user_id, $token['id']]);

    $pdo->commit();

    // 3. Simpan semua data sesi yang diperlukan
    $_SESSION['current_test_id'] = $test_id;
    $_SESSION['current_user_test_id'] = $user_test_id;
    $_SESSION['nama_peserta_tes'] = $nama_peserta;
    $_SESSION['current_session_id'] = $user_test_id; // Konsisten dengan alur anonim

    // Redirect ke halaman utama tes
    header("Location: test_execution_page.php");
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['token_error'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: gunakan_token_user.php?id=" . $test_id);
    exit();
}

?>
