<?php
session_start();

// 1. Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

// 2. Validasi ID Subtes dari URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Error: ID Subtes tidak valid.");
}
$subtest_id = $_GET['id'];

// 3. Koneksi dan proses hapus
try {
    $pdo = new PDO("mysql:host=localhost;dbname=psi;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Hapus subtes. Soal dan jawaban terkait akan terhapus otomatis (ON DELETE CASCADE)
    $stmt = $pdo->prepare("DELETE FROM subtests WHERE id = ?");
    $stmt->execute([$subtest_id]);

    // Redirect kembali ke halaman kelola subtes
    header("Location: kelola_subtes.php");
    exit;

} catch (PDOException $e) {
    die("Operasi database gagal: " . $e->getMessage());
}

?>
