<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Pastikan ini adalah request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard_user.php"); // Redirect jika bukan POST
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$id_pembelian = $_POST['id_pembelian'] ?? null;
$user_id = $_SESSION['user_id'];

if (empty($id_pembelian)) {
    $_SESSION['error_message'] = "ID Pembelian tidak valid.";
    header("Location: dashboard_user.php"); // Redirect ke dashboard jika ID pembelian tidak valid
    exit();
}

$upload_dir = 'img_bukti_transfer/'; // Direktori untuk menyimpan bukti transfer
$uploaded_file_name = null;

// Buat direktori jika belum ada
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verifikasi pembelian milik user yang sedang login
    $stmt_check = $pdo->prepare("SELECT id FROM pembelian WHERE id = ? AND user_id = ?");
    $stmt_check->execute([$id_pembelian, $user_id]);
    if (!$stmt_check->fetch()) {
        $_SESSION['upload_error'] = "Pembelian tidak ditemukan atau Anda tidak memiliki akses.";
        header("Location: instruksi_pembayaran.php?id=" . $id_pembelian);
        exit();
    }

    // --- Penanganan Upload Gambar Bukti Transfer ---
    if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_OK) {
        $file_info = pathinfo($_FILES['bukti_transfer']['name']);
        $file_ext = strtolower($file_info['extension']);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'pdf']; // Tambahkan PDF jika diperlukan

        if (in_array($file_ext, $allowed_ext)) {
            $unique_name = 'bukti_' . uniqid() . '.' . $file_ext;
            $target_file = $upload_dir . $unique_name;

            if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $target_file)) {
                $uploaded_file_name = $unique_name;
            } else {
                throw new Exception("Gagal mengunggah file.");
            }
        } else {
            throw new Exception("Format file tidak diizinkan. Hanya JPG, JPEG, PNG, GIF, PDF.");
        }
    } else {
        throw new Exception("Tidak ada file yang diunggah atau terjadi kesalahan upload.");
    }

    // Update tabel pembelian
    $stmt_update = $pdo->prepare("UPDATE pembelian SET bukti_transfer = ?, status = 'menunggu_konfirmasi' WHERE id = ?");
    $stmt_update->execute([$uploaded_file_name, $id_pembelian]);

    $_SESSION['success_message'] = "Bukti transfer berhasil diunggah. Pembayaran Anda sedang menunggu konfirmasi.";
    header("Location: dashboard_user.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: instruksi_pembayaran.php?id_pembelian=" . $id_pembelian);
    exit();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan: " . $e->getMessage();
    header("Location: instruksi_pembayaran.php?id_pembelian=" . $id_pembelian);
    exit();
}

?>
