<?php
session_start();

header('Content-Type: application/json');

// Fungsi untuk mendapatkan koneksi PDO (dari proses_laporan_konsolidasi.php)
function getPDOConnection() {
    $db_host = 'localhost';
    $db_name = 'psi';
    $db_user = 'root';
    $db_pass = '';
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        // Dalam aplikasi nyata, ini harus dicatat (logged), bukan die.
        // Untuk debugging, kita bisa mengembalikan error message.
        return ['error' => "Koneksi database gagal: " . $e->getMessage()];
    }
}

$pdo = getPDOConnection();

// Periksa apakah koneksi PDO berhasil atau ada error
if (!($pdo instanceof PDO)) {
    echo json_encode(['error' => $pdo['error'] ?? 'Koneksi database gagal (unknown error)']);
    exit();
}

// Periksa apakah pengguna sudah login dan merupakan admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    echo json_encode([]);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT id, nama, email FROM users ORDER BY nama ASC");
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($result);
} catch (PDOException $e) {
    echo json_encode(['error' => "Query database gagal: " . $e->getMessage()]);
} finally {
    $pdo = null; // Tutup koneksi PDO
}
?>
