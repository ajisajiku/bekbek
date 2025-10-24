<?php
session_start();

// Konfigurasi Database (sesuaikan jika perlu)
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "Email dan password harus diisi.";
        header("Location: login.php");
        exit();
    }

    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT id, nama_lengkap, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Login berhasil
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $email; // Tambahkan email ke session

            // Redirect berdasarkan role
            if ($user['role'] === 'admin_eureka') {
                header("Location: admin/dashboard.php"); // Asumsi ada dashboard admin
            } else {
                header("Location: dashboard_user.php"); // Dashboard untuk pasien/klien
            }
            exit();
        } else {
            // Login gagal
            $_SESSION['login_error'] = "Email atau password salah.";
            header("Location: login.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['login_error'] = "Terjadi kesalahan database: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }
}

// Jika diakses langsung tanpa POST, redirect ke halaman login
header("Location: login.php");
exit();
?>
