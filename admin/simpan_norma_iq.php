<?php
session_start();

// Periksa otentikasi dan otorisasi admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php");
    exit();
}

// Pastikan ini adalah request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kelola_norma_iq.php");
    exit();
}

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

// Ambil data dari form
$id = $_POST['id'] ?? null;
$jumlah_benar = $_POST['jumlah_benar'] ?? null;
$skor_iq = $_POST['skor_iq'] ?? null;

$umur_bawah_tahun = $_POST['umur_bawah_tahun'] ?? null;
$umur_bawah_bulan = $_POST['umur_bawah_bulan'] ?? null;
$umur_atas_tahun = $_POST['umur_atas_tahun'] ?? null;
$umur_atas_bulan = $_POST['umur_atas_bulan'] ?? null;

// Hitung total bulan
$umur_bawah_total_bulan = ($umur_bawah_tahun * 12) + $umur_bawah_bulan;
$umur_atas_total_bulan = ($umur_atas_tahun * 12) + $umur_atas_bulan;

// Validasi dasar
if ($jumlah_benar === null || $skor_iq === null || 
    $umur_bawah_tahun === null || $umur_bawah_bulan === null || 
    $umur_atas_tahun === null || $umur_atas_bulan === null) {
    $_SESSION['error_message'] = "Semua field harus diisi.";
    header("Location: kelola_norma_iq.php");
    exit();
}

// Validasi rentang umur
if ($umur_bawah_total_bulan >= $umur_atas_total_bulan) {
    $_SESSION['error_message'] = "Umur bawah harus lebih kecil dari umur atas.";
    header("Location: kelola_norma_iq.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!empty($id)) {
        // Mode Update
        $stmt = $pdo->prepare("UPDATE iq_norms SET jumlah_benar = ?, umur_bawah_bulan = ?, umur_atas_bulan = ?, skor_iq = ? WHERE id = ?");
        $stmt->execute([$jumlah_benar, $umur_bawah_total_bulan, $umur_atas_total_bulan, $skor_iq, $id]);
        $_SESSION['success_message'] = "Data norma berhasil diperbarui.";
    } else {
        // Mode Insert
        $stmt = $pdo->prepare("INSERT INTO iq_norms (jumlah_benar, umur_bawah_bulan, umur_atas_bulan, skor_iq) VALUES (?, ?, ?, ?)");
        $stmt->execute([$jumlah_benar, $umur_bawah_total_bulan, $umur_atas_total_bulan, $skor_iq]);
        $_SESSION['success_message'] = "Data norma baru berhasil ditambahkan.";
    }

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
}

// Redirect kembali ke halaman kelola
header("Location: kelola_norma_iq.php");
exit();

?>