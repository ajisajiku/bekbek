<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php");
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$message = '';
$message_type = ''; // success or error

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- Handle POST request (Tambah/Edit) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $id = $_POST['id'] ?? null;
        $nama_tes = trim($_POST['nama_tes']);
        $deskripsi_singkat = trim($_POST['deskripsi_singkat']);
        $harga_token = floatval($_POST['harga_token']);
        $analyzer_script = trim($_POST['analyzer_script'] ?? '');

        if (empty($nama_tes) || empty($deskripsi_singkat) || !is_numeric($harga_token)) {
            $message = "Semua kolom harus diisi dengan benar.";
            $message_type = "error";
        } else {
            if ($id) {
                // Update data
                $stmt = $pdo->prepare("UPDATE tests SET nama_tes = ?, deskripsi_singkat = ?, harga_token = ?, analyzer_script = ? WHERE id = ?");
                $stmt->execute([$nama_tes, $deskripsi_singkat, $harga_token, $analyzer_script, $id]);
                $message = "Tes berhasil diperbarui.";
                $message_type = "success";
            } else {
                // Insert data baru
                $stmt = $pdo->prepare("INSERT INTO tests (nama_tes, deskripsi_singkat, harga_token, analyzer_script) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_tes, $deskripsi_singkat, $harga_token, $analyzer_script]);
                $message = "Tes baru berhasil ditambahkan.";
                $message_type = "success";
            }
        }
    }

    // --- Handle GET request (Hapus) ---
    if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['action']) && $_GET['action'] == 'delete') {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM tests WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Tes berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "ID Tes tidak ditemukan untuk dihapus.";
            $message_type = "error";
        }
    }

} catch (PDOException $e) {
    $message = "Terjadi kesalahan database: " . $e->getMessage();
    $message_type = "error";
} catch (Exception $e) {
    $message = "Terjadi kesalahan: " . $e->getMessage();
    $message_type = "error";
}

// Simpan pesan ke session untuk ditampilkan di kelola_tes.php
if (!empty($message)) {
    $_SESSION['form_message'] = $message;
    $_SESSION['form_message_type'] = $message_type;
}

header("Location: kelola_tes.php");
exit();
?>
