<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Periksa apakah role pengguna adalah 'klien_institusi'
// Hanya klien institusi yang bisa mengekspor token yang mereka beli
if ($_SESSION['user_role'] !== 'klien_institusi') {
    $_SESSION['error_message'] = "Anda tidak memiliki akses untuk mengekspor token.";
    header("Location: dashboard_user.php"); // Redirect ke dashboard umum
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$user_id = $_SESSION['user_id'];

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil semua token yang statusnya 'tersedia' untuk user ini
    $stmt = $pdo->prepare("SELECT token_code FROM tokens WHERE pembeli_user_id = ? AND status = 'tersedia' ORDER BY id ASC");
    $stmt->execute([$user_id]);
    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set header untuk download CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="tokens_tersedia.csv"');

    // Buka output stream
    $output = fopen('php://output', 'w');

    // Tulis header CSV
    fputcsv($output, ['No', 'Kode Token']);

    // Tulis data token
    $no = 1;
    foreach ($tokens as $token) {
        fputcsv($output, [$no++, $token['token_code']]);
    }

    // Tutup output stream
    fclose($output);
    exit();

} catch (PDOException $e) {
    // Handle database error
    $_SESSION['error_message'] = "Terjadi kesalahan database saat mengekspor token: " . $e->getMessage();
    header("Location: kelola_token.php");
    exit();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan saat mengekspor token: " . $e->getMessage();
    header("Location: kelola_token.php");
    exit();
}
?>
