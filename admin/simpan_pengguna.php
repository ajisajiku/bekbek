<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php"); // Redirect ke halaman login admin
    exit();
}

// Periksa apakah data POST diterima
if (!isset($_POST['user_id'], $_POST['nama_lengkap'], $_POST['email'], $_POST['role'])) {
    $_SESSION['error_message_admin'] = "Data tidak lengkap.";
    header("Location: kelola_pengguna.php");
    exit();
}

$user_id = (int)$_POST['user_id'];
$nama_lengkap = trim($_POST['nama_lengkap']);
$email = trim($_POST['email']);
$role = $_POST['role'];

// Validasi role
$allowed_roles = ['pasien_individu', 'klien_institusi'];
if (!in_array($role, $allowed_roles)) {
    $_SESSION['error_message_admin'] = "Role tidak valid.";
    header("Location: form_pengguna.php?id=" . $user_id);
    exit();
}

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Periksa apakah pengguna yang diedit bukan admin_eureka
    $stmt_check_admin = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt_check_admin->execute([$user_id]);
    $current_user_role = $stmt_check_admin->fetchColumn();

    if ($current_user_role === 'admin_eureka') {
        $_SESSION['error_message_admin'] = "Tidak dapat mengedit pengguna dengan role admin_eureka.";
        header("Location: kelola_pengguna.php");
        exit();
    }

    // Update data pengguna
    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, role = ? WHERE id = ?");
    $stmt->execute([$nama_lengkap, $email, $role, $user_id]);

    $_SESSION['success_message'] = "Data pengguna berhasil diperbarui.";
    header("Location: kelola_pengguna.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['error_message_admin'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: form_pengguna.php?id=" . $user_id);
    exit();
}
?>
