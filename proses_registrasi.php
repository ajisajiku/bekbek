<?php
// Konfigurasi Database (sesuaikan jika perlu)
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

// Inisialisasi variabel pesan error
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Validasi input
    if (empty($nama_lengkap) || empty($email) || empty($password)) {
        $error_message = "Semua kolom harus diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid.";
    } else {
        try {
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Cek apakah email sudah terdaftar
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = "Email sudah terdaftar. Silakan gunakan email lain.";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Role default adalah 'pasien_individu'
                $role = 'pasien_individu';

                // Masukkan data pengguna baru ke database
                $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_lengkap, $email, $hashed_password, $role]);

                // Redirect ke halaman login setelah registrasi berhasil
                header("Location: login.php");
                exit();
            }
        } catch (PDOException $e) {
            $error_message = "Terjadi kesalahan database: " . $e->getMessage();
        }
    }
}

// Jika ada error, tampilkan kembali form registrasi dengan pesan error
if (!empty($error_message)) {
    // Anda bisa mengarahkan kembali ke registrasi.php dengan pesan error
    // Atau menampilkannya di halaman ini.
    // Untuk kesederhanaan, kita akan menampilkannya di sini.
    echo "<!DOCTYPE html>
<html lang=\"id\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>Registrasi Gagal</title>
    <link rel=\"stylesheet\" href=\"style.css\">
</head>
<body>
    <div class=\"container\">
        <h2>Registrasi Gagal</h2>
        <p style=\"color: red;\">" . htmlspecialchars($error_message) . "</p>
        <p><a href=\"registrasi.php\">Kembali ke halaman registrasi</a></p>
    </div>
</body>
</html>";
}
?>