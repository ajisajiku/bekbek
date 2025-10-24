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

    // Mulai transaksi
    $pdo->beginTransaction();

    // 1. Ambil data pembelian
    $stmt = $pdo->prepare("SELECT user_id, test_id, jumlah_token_dibeli FROM pembelian WHERE id = ? AND status = 'menunggu_konfirmasi'");
    $stmt->execute([$pembelian_id]);
    $pembelian_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pembelian_data) {
        throw new Exception("Data pembelian tidak ditemukan atau status bukan 'menunggu_konfirmasi'.");
    }

    $user_id = $pembelian_data['user_id'];
    $test_id = $pembelian_data['test_id'];

    // 2. Ubah status di tabel pembelian menjadi 'berhasil'
    $stmt = $pdo->prepare("UPDATE pembelian SET status = 'berhasil' WHERE id = ?");
    $stmt->execute([$pembelian_id]);

    $jumlah_token_dibeli = $pembelian_data['jumlah_token_dibeli'];
    $tokens_generated = 0;

    for ($i = 0; $i < $jumlah_token_dibeli; $i++) {
        // 3. Buat kode token baru yang unik
        $token_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 10)); // Contoh: 10 karakter alfanumerik

        // Pastikan token_code unik
        $check_token_stmt = $pdo->prepare("SELECT COUNT(*) FROM tokens WHERE token_code = ?");
        $attempts = 0;
        do {
            if ($attempts > 5) { // Batasi percobaan untuk menghindari infinite loop
                throw new Exception("Gagal membuat token unik setelah beberapa percobaan.");
            }
            $check_token_stmt->execute([$token_code]);
            if ($check_token_stmt->fetchColumn() > 0) {
                $token_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));
            }
            $attempts++;
        } while ($check_token_stmt->fetchColumn() > 0);

        // 4. Simpan token baru ke dalam tabel tokens
        $stmt_insert_token = $pdo->prepare("
            INSERT INTO tokens (token_code, test_id, pembeli_user_id, status)
            VALUES (?, ?, ?, 'tersedia')
        ");
        $stmt_insert_token->execute([$token_code, $test_id, $user_id]);
        $tokens_generated++;
    }

    // Commit transaksi
    $pdo->commit();

    $_SESSION['success_message'] = "Pembayaran berhasil dikonfirmasi dan token telah dibuat.";
    header("Location: konfirmasi_pembayaran.php");
    exit();

} catch (Exception $e) {
    // Rollback transaksi jika terjadi kesalahan
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error_message_admin'] = "Gagal mengkonfirmasi pembayaran: " . $e->getMessage();
    header("Location: konfirmasi_pembayaran.php");
    exit();
} catch (PDOException $e) {
    // Rollback transaksi jika terjadi kesalahan PDO
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error_message_admin'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: konfirmasi_pembayaran.php");
    exit();
}
?>