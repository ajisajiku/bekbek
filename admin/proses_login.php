<?php
// 1. Memulai Session
session_start();

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

// --- Fungsi untuk redirect dengan pesan error ---
function redirect_with_error($message) {
    $_SESSION['login_error'] = $message;
    header('Location: index.php');
    exit();
}

// --- Pastikan request adalah POST ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// 2. Menerima data dari form
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    redirect_with_error('Username dan password tidak boleh kosong.');
}

// 3. Koneksi ke database dan proses verifikasi
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 4. Cari user berdasarkan email dan role 'admin_eureka'
    $stmt = $pdo->prepare("SELECT id, nama_lengkap, password, role FROM users WHERE email = ? AND role = 'admin_eureka'");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 5. Verifikasi password dan role
    if ($user && password_verify($password, $user['password'])) {
        // Jika verifikasi berhasil
        unset($_SESSION['login_error']); // Hapus pesan error jika ada

        // 6. Set session dan redirect ke dashboard
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['user_role'] = $user['role']; // Simpan role juga
        
        header('Location: dashboard.php');
        exit();
    } else {
        // Jika email tidak ditemukan, password salah, atau role bukan admin_eureka
        redirect_with_error('Email atau password salah, atau Anda tidak memiliki akses admin.');
    }

} catch (PDOException $e) {
    // Jika terjadi error pada koneksi atau query database
    // Sebaiknya error ini dicatat (logged) di lingkungan produksi, bukan ditampilkan ke user
    redirect_with_error('Terjadi masalah dengan database. Silakan coba lagi nanti.');
}

?>
