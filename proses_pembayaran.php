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
$user_id = $_POST['user_id'] ?? null;

if (empty($test_id) || empty($user_id)) {
    $_SESSION['payment_error'] = "Data tes atau pengguna tidak valid.";
    header("Location: beli_token.php?id=" . $test_id);
    exit();
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- Simulasi Pembayaran ---
    // Di sini Anda akan mengintegrasikan dengan gateway pembayaran sungguhan.
    // Untuk tujuan demo, kita asumsikan pembayaran selalu berhasil.
    $payment_successful = true;

    if ($payment_successful) {
        // Generate token unik
        $token_code = strtoupper(bin2hex(random_bytes(5))); // Contoh: 10 karakter alfanumerik

        // Masukkan token ke database
        $stmt = $pdo->prepare("INSERT INTO tokens (token_code, test_id, pembeli_user_id, status, tanggal_pembelian) VALUES (?, ?, ?, 'tersedia', NOW())");
        $stmt->execute([$token_code, $test_id, $user_id]);

        $_SESSION['payment_success'] = "Pembelian token berhasil! Kode token Anda: <strong>" . htmlspecialchars($token_code) . "</strong>. Anda bisa menggunakannya untuk memulai tes.";
        header("Location: dashboard_user.php"); // Redirect ke dashboard pengguna
        exit();

    } else {
        $_SESSION['payment_error'] = "Pembayaran gagal. Silakan coba lagi.";
        header("Location: beli_token.php?id=" . $test_id);
        exit();
    }

} catch (PDOException $e) {
    $_SESSION['payment_error'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: beli_token.php?id=" . $test_id);
    exit();
} catch (Exception $e) {
    $_SESSION['payment_error'] = "Terjadi kesalahan: " . $e->getMessage();
    header("Location: beli_token.php?id=" . $test_id);
    exit();
}

?>
