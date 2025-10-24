<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: index.php"); // Redirect ke halaman login admin
    exit();
}

// Periksa apakah ID pengguna diterima
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message_admin'] = "ID Pengguna tidak valid.";
    header("Location: kelola_pengguna.php");
    exit();
}

$user_id = (int)$_GET['id'];
$user_data = null;
$error_message = '';

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil data pengguna
    $stmt = $pdo->prepare("SELECT id, nama_lengkap, email, role FROM users WHERE id = ? AND role != 'admin_eureka'");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_data) {
        $_SESSION['error_message_admin'] = "Pengguna tidak ditemukan atau tidak dapat diedit.";
        header("Location: kelola_pengguna.php");
        exit();
    }

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengguna</title>
    <link rel="stylesheet" href="../style.css"> <!-- Sesuaikan path CSS jika perlu -->
    <style>
        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            color: #003d7a;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23007bff%22%20d%3D%22M287%2C197.3L159.3%2C69.7c-4.7-4.7-12.3-4.7-17%2C0L5.4%2C197.3c-4.7%2C4.7-4.7%2C12.3%2C0%2C17l19.7%2C19.7c4.7%2C4.7%2C12.3%2C4.7%2C17%2C0l108.9-108.9l108.9%2C108.9c4.7%2C4.7%2C12.3%2C4.7%2C17%2C0l19.7-19.7C291.7%2C209.6%2C291.7%2C202%2C287%2C197.3z%22%2F%3E%3C%2Fsvg%3E');
            background-repeat: no-repeat;
            background-position: right 0.7em top 50%, 0 0;
            background-size: 0.65em auto, 100%;
        }
        .button-group {
            text-align: center;
            margin-top: 20px;
        }
        .button-group button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.2s ease;
        }
        .button-group button:hover {
            background-color: #0056b3;
        }
        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 20px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Pengguna</h2>

        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message_admin'])): ?>
            <p class="error-message"><?php echo htmlspecialchars($_SESSION['error_message_admin']); ?></p>
            <?php unset($_SESSION['error_message_admin']); ?>
        <?php endif; ?>

        <?php if ($user_data): ?>
            <form action="simpan_pengguna.php" method="POST">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_data['id']); ?>">
                
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap:</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user_data['nama_lengkap']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="role">Role:</label>
                    <select id="role" name="role" required>
                        <option value="pasien_individu" <?php echo ($user_data['role'] === 'pasien_individu') ? 'selected' : ''; ?>>Pasien Individu</option>
                        <option value="klien_institusi" <?php echo ($user_data['role'] === 'klien_institusi') ? 'selected' : ''; ?>>Klien Institusi</option>
                    </select>
                </div>
                
                <div class="button-group">
                    <button type="submit">Simpan Perubahan</button>
                </div>
            </form>
        <?php else: ?>
            <p class="error-message">Data pengguna tidak dapat dimuat.</p>
        <?php endif; ?>

        <a href="kelola_pengguna.php" class="back-link">Kembali ke Kelola Pengguna</a>
    </div>
</body>
</html>
