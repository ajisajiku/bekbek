<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Pastikan ini adalah request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = "Metode request tidak valid.";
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

if (empty($id_pembelian) || !is_numeric($id_pembelian)) {
    $_SESSION['error_message'] = "ID Pembelian tidak valid.";
    header("Location: riwayat_pembelian.php");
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

    // Verifikasi pembelian milik user yang sedang login dan statusnya 'pending'
    $stmt_check = $pdo->prepare("SELECT id FROM pembelian WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt_check->execute([$id_pembelian, $user_id]);
    if (!$stmt_check->fetch()) {
        throw new Exception("Pembelian tidak ditemukan, bukan milik Anda, atau statusnya bukan 'pending'.");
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
    $stmt_update = $pdo->prepare("UPDATE pembelian SET bukti_transfer = ?, status = 'menunggu_konfirmasi' WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt_update->execute([$uploaded_file_name, $id_pembelian, $user_id]);

    $_SESSION['success_message'] = "Bukti transfer berhasil diunggah. Pembayaran Anda sedang menunggu konfirmasi.";
    header("Location: riwayat_pembelian.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: riwayat_pembelian.php");
    exit();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan: " . $e->getMessage();
    header("Location: riwayat_pembelian.php");
    exit();
}

?>
