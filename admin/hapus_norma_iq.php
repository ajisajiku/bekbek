<?php
session_start();

// Periksa otentikasi dan otorisasi admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php");
    exit();
}

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

// Ambil ID dari URL
$id = $_GET['id'] ?? null;

if ($id && is_numeric($id)) {
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("DELETE FROM iq_norms WHERE id = ?");
        $stmt->execute([$id]);

        $_SESSION['success_message'] = "Data norma berhasil dihapus.";

    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Gagal menghapus data: " . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "ID data norma tidak valid.";
}

// Redirect kembali ke halaman kelola
header("Location: kelola_norma_iq.php");
exit();

?>