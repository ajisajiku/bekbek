<?php
session_start();
include '../config.php';

header('Content-Type: application/json');

// Periksa apakah pengguna sudah login dan merupakan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([]);
    exit();
}

$userId = $_GET['user_id'] ?? 0;

if ($userId == 0) {
    echo json_encode([]);
    exit();
}

// Ambil data tes yang telah diselesaikan oleh pengguna
// Asumsi: tabel `hasil_tes` memiliki `user_id`, `session_id`, `test_id`, `created_at`
//         tabel `tes` memiliki `id` dan `nama_tes`
$stmt = $conn->prepare("
    SELECT 
        ht.session_id, 
        t.nama_tes, 
        DATE_FORMAT(ht.created_at, '%d-%m-%Y %H:%i') AS tanggal_selesai
    FROM 
        hasil_tes ht
    JOIN 
        tes t ON ht.test_id = t.id
    WHERE 
        ht.user_id = ?
    ORDER BY 
        ht.created_at DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$tests = [];
while ($row = $result->fetch_assoc()) {
    $tests[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode($tests);
?>
