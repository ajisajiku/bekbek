<?php
session_start();

// Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

// Pastikan ini adalah request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Metode request tidak valid.");
}

// Ambil data dari form
$mode = $_POST['mode'] ?? 'add';
$id = $_POST['id'] ?? null;
$test_id = $_POST['test_id'] ?? null; // Tambahkan ini
$nama_subtes = $_POST['nama_subtes'] ?? '';
$instruksi = $_POST['instruksi'] ?? '';
$urutan = $_POST['urutan'] ?? 0;

// Validasi sederhana
if (empty($nama_subtes) || empty($instruksi) || !is_numeric($urutan)) {
    die("Semua field harus diisi dengan benar.");
}

// Penanganan Upload Gambar
$new_image_path = null;
if (isset($_FILES['instruksi_gambar']) && $_FILES['instruksi_gambar']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../img_instruksi/'; // Folder untuk gambar instruksi
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_info = pathinfo($_FILES['instruksi_gambar']['name']);
    $file_ext = strtolower($file_info['extension']);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($file_ext, $allowed_ext)) {
        $unique_name = uniqid('instruksi_', true) . '.' . $file_ext;
        $target_file = $upload_dir . $unique_name;
        if (move_uploaded_file($_FILES['instruksi_gambar']['tmp_name'], $target_file)) {
            $new_image_path = 'img_instruksi/' . $unique_name; // Path relatif dari root proyek
        }
    }
}

// Koneksi dan proses database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=psi;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($mode === 'edit' && !empty($id)) {
        // --- MODE UPDATE ---
        $sql = "UPDATE subtests SET test_id = ?, nama_subtes = ?, instruksi = ?, urutan = ?";
        $params = [$test_id, $nama_subtes, $instruksi, $urutan];

        if ($new_image_path) {
            $sql .= ", instruksi_gambar = ?";
            $params[] = $new_image_path;
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

    } else {
        // --- MODE TAMBAH ---
        $sql = "INSERT INTO subtests (test_id, nama_subtes, instruksi, urutan, instruksi_gambar) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$test_id, $nama_subtes, $instruksi, $urutan, $new_image_path]);
    }

    // Redirect kembali ke halaman kelola subtes
    header("Location: kelola_subtes.php?test_id=" . $test_id);
    exit;

} catch (PDOException $e) {
    // Tangani error duplikasi (jika ada constraint UNIQUE)
    if ($e->errorInfo[1] == 1062) {
        die("Error: Nama subtes atau nomor urut sudah ada. Silakan gunakan yang lain.");
    } else {
        die("Operasi database gagal: " . $e->getMessage());
    }
}

?>
