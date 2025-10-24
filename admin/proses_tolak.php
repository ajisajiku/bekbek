<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php"); // Redirect ke halaman login admin
    exit();
}

// Periksa apakah pembelian_id diterima
if (!isset($_POST['pembelian_id']) || !is_numeric($_POST['pembelian_id'])) {
    $_SESSION['error_message_admin'] = "ID Pembelian tidak valid.";
    header("Location: konfirmasi_pembayaran.php");
    exit();
}

$pembelian_id = (int)$_POST['pembelian_id'];

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Update status di tabel pembelian menjadi 'gagal'
    $stmt = $pdo->prepare("UPDATE pembelian SET status = 'gagal' WHERE id = ? AND status = 'menunggu_konfirmasi'");
    $stmt->execute([$pembelian_id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success_message'] = "Pembayaran berhasil ditolak.";
    } else {
        $_SESSION['error_message_admin'] = "Gagal menolak pembayaran atau status sudah berubah.";
    }
    
    header("Location: konfirmasi_pembayaran.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['error_message_admin'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: konfirmasi_pembayaran.php");
    exit();
}
?>
