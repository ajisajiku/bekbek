<?php
session_start();

// Opsional: Cek status login admin jika diperlukan
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
//     http_response_code(403); // Forbidden
//     echo json_encode(['error' => 'Akses ditolak.']);
//     exit();
// }

header('Content-Type: application/json');

$test_id = $_GET['test_id'] ?? null;

if (!$test_id || !filter_var($test_id, FILTER_VALIDATE_INT)) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'ID Tes tidak valid.']);
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT id, nama_subtes FROM subtests WHERE test_id = ? ORDER BY urutan ASC");
    $stmt->execute([$test_id]);
    $subtests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($subtests);

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}

?>
