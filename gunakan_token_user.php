<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id']) && !isset($_SESSION['anonymous_session_active'])) {
    header('Location: login.php');
    exit();
}

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$test_id = $_GET['id'] ?? $_SESSION['current_test_id'] ?? null;
$test_name = 'Tes Tidak Ditemukan';
$error_message = '';

if (!$test_id) {
    $error_message = "ID Tes tidak valid.";
} else {
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT nama_tes FROM tests WHERE id = ?");
        $stmt->execute([$test_id]);
        $test = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($test) {
            $test_name = $test['nama_tes'];
        } else {
            $error_message = "Tes dengan ID tersebut tidak ditemukan.";
        }

    } catch (PDOException $e) {
        $error_message = "Terjadi kesalahan database: " . $e->getMessage();
    }
}

// Ambil pesan error dari session jika ada
if (isset($_SESSION['token_error'])) {
    $error_message = $_SESSION['token_error'];
    unset($_SESSION['token_error']);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mulai Tes: <?php echo htmlspecialchars($test_name); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container {
            max-width: 600px;
            margin-top: 50px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-size: 1.2em;
            font-weight: bold;
        }
        .form-group input[type="text"] {
            width: 80%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1em;
            text-align: center;
        }
        .btn-submit {
            background-color: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            transition: background-color 0.2s ease;
        }
        .btn-submit:hover {
            background-color: #218838;
        }
        .error-message {
            color: red;
            margin-top: 15px;
            font-weight: bold;
        }
        .btn-paste {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.2s ease;
        }
        .btn-paste:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Mulai Tes: <?php echo htmlspecialchars($test_name); ?></h1>

        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <?php if ($test_id && empty($error_message)): ?>
            <form action="proses_token_user.php" method="POST">
                <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($test_id); ?>">
                <div class="form-group">
                    <label for="token_code">Masukkan Kode Token Anda:</label>
                    <div style="display: flex; justify-content: center; align-items: center; gap: 10px;">
                        <input type="text" id="token_code" name="token_code" placeholder="Contoh: ABCDE12345" required style="width: 70%;">
                        <button type="button" class="btn-paste" onclick="pasteFromClipboard()">Tempel</button>
                    </div>
                </div>
                <button type="submit" class="btn-submit">Verifikasi & Mulai Tes</button>
            </form>
        <?php else: ?>
            <p>Silakan kembali ke <a href="daftar_tes.php">daftar tes</a> untuk memilih tes yang valid.</p>
        <?php endif; ?>
    </div>

    <script>
        async function pasteFromClipboard() {
            try {
                const text = await navigator.clipboard.readText();
                document.getElementById('token_code').value = text;
            } catch (err) {
                console.error('Gagal menempel teks: ', err);
                alert('Gagal menempel kode token. Pastikan Anda memberikan izin akses clipboard.');
            }
        }
    </script>
</body>
</html>
