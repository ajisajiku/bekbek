<?php
session_start();
include '../config.php';

header('Content-Type: application/json');

// Periksa apakah pengguna sudah login dan merupakan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([]);
    exit();
}

$searchTerm = $_GET['term'] ?? '';

if (strlen($searchTerm) < 3) {
    echo json_encode([]);
    exit();
}

$stmt = $conn->prepare("SELECT id, nama, email FROM users WHERE nama LIKE ? OR email LIKE ? LIMIT 10");
$searchParam = '%' . $searchTerm . '%';
$stmt->bind_param("ss", $searchParam, $searchParam);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode($users);
?>
