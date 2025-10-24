<?php 
$page_title = 'Dashboard';
require_once 'template/header.php'; 

// Logika spesifik untuk halaman ini
if ($_SESSION['user_role'] === 'admin_eureka') {
    header("Location: admin/dashboard.php");
    exit();
}

$nama_pengguna = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$user_role = $_SESSION['user_role'] ?? 'pasien_individu';

?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <h3 class="card-title">Selamat Datang, <?php echo htmlspecialchars($nama_pengguna); ?>!</h3>
        <p class="card-text text-muted">Ini adalah pusat kendali akun Anda. Gunakan menu di samping untuk navigasi.</p>
    </div>
</div>

<?php
// Menampilkan notifikasi (alert) dari session
$alert_types = ['payment_success' => 'success', 'success_message' => 'success', 'error_message' => 'danger'];
foreach ($alert_types as $session_key => $alert_class) {
    if (isset($_SESSION[$session_key])) {
        echo '<div class="alert alert-' . $alert_class . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($_SESSION[$session_key]);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION[$session_key]);
    }
}
?>

<div class="card bg-light shadow-sm">
    <div class="card-body">
        <h5 class="card-title">Informasi Akun</h5>
        <p class="card-text"><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
        <p class="card-text"><strong>Peran:</strong> <?php echo htmlspecialchars(str_replace('_', ' ', ucwords($user_role))); ?></p>
        <a href="logout.php" class="btn btn-outline-danger btn-sm mt-2">Logout</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 text-center">
        <h5 class="card-title">Siap untuk memulai tes?</h5>
        <p class="card-text">Klik tombol di bawah untuk memulai tes psikologi Anda.</p>
        <a href="mulai_tes_siswa.php" class="btn btn-primary btn-lg mt-3"><i class="bi bi-play-circle-fill me-2"></i> Mulai Tes Sekarang</a>
    </div>
</div>

<?php 
require_once 'template/footer.php'; 
?>
