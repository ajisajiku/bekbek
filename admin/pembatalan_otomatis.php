<?php

// Ini adalah skrip yang dirancang untuk dijalankan sebagai Cron Job, bukan diakses langsung melalui browser.
// Tidak ada session_start() atau pengecekan login.

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Query untuk membatalkan transaksi yang statusnya 'pending' dan sudah lebih dari 24 jam
    $stmt = $pdo->prepare("
        UPDATE pembelian
        SET status = 'gagal'
        WHERE status = 'pending'
        AND tanggal_dibuat < DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $stmt->execute();

    $rows_affected = $stmt->rowCount();

    echo "Proses selesai: " . $rows_affected . " transaksi yang hangus berhasil dibatalkan.\n";

} catch (PDOException $e) {
    // Log error ke stderr atau file log
    file_put_contents('php://stderr', "[CRON ERROR] Database error in pembatalan_otomatis.php: " . $e->getMessage() . "\n");
    echo "Terjadi kesalahan database saat pembatalan otomatis.\n";
} catch (Exception $e) {
    file_put_contents('php://stderr', "[CRON ERROR] General error in pembatalan_otomatis.php: " . $e->getMessage() . "\n");
    echo "Terjadi kesalahan umum saat pembatalan otomatis.\n";
}

?>
