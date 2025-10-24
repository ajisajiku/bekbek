<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Periksa apakah test_id diterima
if (!isset($_POST['test_id']) || !is_numeric($_POST['test_id']) || !isset($_POST['jumlah_token']) || !is_numeric($_POST['jumlah_token'])) {
    $_SESSION['error_message'] = "Data pembelian tidak valid.";
    header("Location: daftar_tes.php");
    exit();
}

$test_id = (int)$_POST['test_id'];
$jumlah_token_dibeli = (int)$_POST['jumlah_token'];

if ($jumlah_token_dibeli < 1) {
    $_SESSION['error_message'] = "Jumlah token minimal 1.";
    header("Location: halaman_pembelian.php?test_id=" . $test_id);
    exit();
}
$user_id = $_SESSION['user_id'];

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Cek apakah sudah ada transaksi pending untuk user_id dan test_id ini
    $stmt_check_existing_pending = $pdo->prepare("
        SELECT id
        FROM pembelian
        WHERE user_id = ? AND test_id = ? AND status = 'pending'
        LIMIT 1
    ");
    $stmt_check_existing_pending->execute([$user_id, $test_id]);
    $existing_pending_pembelian = $stmt_check_existing_pending->fetch(PDO::FETCH_ASSOC);

    if ($existing_pending_pembelian) {
        // Jika ditemukan, redirect ke instruksi_pembayaran.php dengan id transaksi yang sudah ada
        header("Location: instruksi_pembayaran.php?id_pembelian=" . $existing_pending_pembelian['id']);
        exit();
    }

    // Ambil harga_token dari tabel tests
    $stmt = $pdo->prepare("SELECT harga_token FROM tests WHERE id = ?");
    $stmt->execute([$test_id]);
    $test = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$test) {
        $_SESSION['error_message'] = "Tes tidak ditemukan.";
        header("Location: daftar_tes.php");
        exit();
    }

    $harga_satuan_token = $test['harga_token'];
    $jumlah_pembayaran = $harga_satuan_token * $jumlah_token_dibeli;

    // Generate kode_unik (3 digit acak)
    $kode_unik = rand(100, 999);

    // Hitung total_transfer
    $total_transfer = $jumlah_pembayaran + $kode_unik;

    // Simpan data transaksi ke tabel pembelian
    $stmt = $pdo->prepare("
        INSERT INTO pembelian (user_id, test_id, jumlah_pembayaran, jumlah_token_dibeli, kode_unik, total_transfer, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $test_id, $jumlah_pembayaran, $jumlah_token_dibeli, $kode_unik, $total_transfer, 'pending']);

    $id_pembelian = $pdo->lastInsertId();

    // Logika pengecekan transaksi pending lainnya
    $stmt_check_pending = $pdo->prepare("
        SELECT COUNT(*)
        FROM pembelian
        WHERE user_id = ?
        AND test_id = ?
        AND status = 'pending'
        AND id != ?
    ");
    $stmt_check_pending->execute([$user_id, $test_id, $id_pembelian]);
    $other_pending_transactions = $stmt_check_pending->fetchColumn();

    if ($other_pending_transactions > 0) {
        $_SESSION['flash_message'] = "Info: Kami melihat Anda memiliki transaksi lain untuk tes ini yang belum selesai. Anda bisa melanjutkannya dari halaman <a href='riwayat_pembelian.php'>Riwayat Pembelian Anda</a>.";
    }

    // Redirect ke instruksi_pembayaran.php
    header("Location: instruksi_pembayaran.php?id_pembelian=" . $id_pembelian);
    exit();

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: daftar_tes.php");
    exit();
}
?>