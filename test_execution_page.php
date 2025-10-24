<?php
session_start();

// Periksa apakah sesi tes sedang berlangsung
// Ini adalah halaman pengerjaan tes yang sebenarnya, di mana app.js akan memuat konten.
// Akses harus melalui proses_tes_siswa.php atau proses_token_user.php

if (!isset($_SESSION['current_test_id']) || !isset($_SESSION['current_user_test_id'])) {
    // Jika tidak ada sesi tes aktif, arahkan kembali ke halaman mulai tes siswa
    $_SESSION['error_message'] = "Tidak ada sesi tes yang sedang berlangsung. Silakan mulai tes dari awal.";
    header("Location: mulai_tes_siswa.php");
    exit();
}

$test_id = $_SESSION['current_test_id'];
$user_test_id = $_SESSION['current_user_test_id'];
$nama_peserta_tes = $_SESSION['nama_peserta_tes'] ?? 'Peserta';

// --- Konfigurasi Database (jika diperlukan di sini, misal untuk menampilkan nama tes)
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$test_name = 'Tes Psikologi';
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->prepare("SELECT nama_tes FROM tests WHERE id = ?");
    $stmt->execute([$test_id]);
    $test_info = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($test_info) {
        $test_name = $test_info['nama_tes'];
    }
} catch (PDOException $e) {
    // Handle error, but don't stop the page from loading
    error_log("Database error in test_execution_page.php: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengerjaan Tes: <?php echo htmlspecialchars($test_name); ?></title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f0f2f5;
            margin: 0;
            padding: 20px;
        }
        .test-header {
            background-color: #ffffff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            text-align: center;
        }
        .test-header h1 {
            color: #003d7a;
            margin: 0;
        }
        .test-header p {
            color: #555;
            margin-top: 5px;
        }
        #konten-tes {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            min-height: 400px; /* Placeholder height */
        }
        .navigasi {
            text-align: center;
            margin-top: 20px;
        }
        .navigasi button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.2s ease;
        }
        .navigasi button:hover {
            background-color: #0056b3;
        }
        /* RMIB Sortable List Styles */
        .rmib-list {
            list-style-type: decimal;
            padding-left: 40px;
            max-width: 500px;
            margin: 20px auto;
        }
        .rmib-item {
            padding: 10px 15px;
            margin-bottom: 8px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            cursor: grab;
            user-select: none;
        }
        .rmib-item:active {
            cursor: grabbing;
        }
        .sortable-ghost {
            opacity: 0.4;
            background: #c8ebfb;
        }
    </style>
</head>
<body>
    <div class="test-header">
        <h1><?php echo htmlspecialchars($test_name); ?></h1>
        <p>Selamat Mengerjakan, <?php echo htmlspecialchars($nama_peserta_tes); ?>!</p>
    </div>

    <div id="konten-tes">
        <!-- Konten soal akan dimuat oleh app.js di sini -->
        Memuat soal...
    </div>

    <div class="navigasi">
        <button id="navBtn">Selanjutnya</button>
    </div>

    <script src="app.js"></script>
</body>
</html>
