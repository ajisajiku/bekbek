<?php
session_start();

// 1. Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

// 2. Validasi ID Soal dari URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Error: ID Soal tidak valid.");
}
$soal_id = $_GET['id'];

// 3. Koneksi ke Database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=psi;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Sebelum menghapus, kita perlu tahu subtest_id untuk redirect kembali
    $stmt = $pdo->prepare("SELECT subtest_id FROM questions WHERE id = ?");
    $stmt->execute([$soal_id]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$question) {
        die("Soal tidak ditemukan.");
    }
    $subtest_id = $question['subtest_id'];

    // Hapus soal. Jawaban terkait akan terhapus otomatis karena ON DELETE CASCADE.
    $stmt_delete = $pdo->prepare("DELETE FROM questions WHERE id = ?");
    $stmt_delete->execute([$soal_id]);

    // Redirect kembali ke halaman kelola soal yang benar
    header("Location: kelola_soal.php?id=" . $subtest_id);
    exit;

} catch (PDOException $e) {
    die("Operasi database gagal: " . $e->getMessage());
}

?>
