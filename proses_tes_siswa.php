<?php
session_start();

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

// Ambil data dari form
$nama_peserta = trim($_POST['nama_peserta'] ?? '');
$info_tambahan = trim($_POST['info_tambahan'] ?? '');
    $kode_token = trim($_POST['kode_token'] ?? '');
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? null; // Ambil tanggal lahir
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? null; // Ambil jenis kelamin

// Validasi input dasar
    if (empty($nama_peserta) || empty($kode_token) || empty($tanggal_lahir) || empty($jenis_kelamin)) {
        $_SESSION['error_message'] = "Nama Lengkap, Tanggal Lahir, Jenis Kelamin, dan Kode Token harus diisi.";
        header("Location: mulai_tes_siswa.php");
        exit();
    }

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Cari token di database
    $stmt = $pdo->prepare("SELECT id, test_id, pembeli_user_id, status FROM tokens WHERE token_code = ?");
    $stmt->execute([$kode_token]);
    $token_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token_data) {
        // Token tidak ditemukan
        $_SESSION['error_message'] = "Kode Token tidak valid.";
        header("Location: mulai_tes_siswa.php");
        exit();
    }

    $token_id = $token_data['id'];
    $test_id = $token_data['test_id'];
    $user_id_pembeli = $token_data['pembeli_user_id'];
    $token_status = $token_data['status'];

    // Cek status token
    if ($token_status === 'tersedia') {
        // Mulai transaksi
        $pdo->beginTransaction();

        // Buat entri baru di user_tests (test_sessions)
        $stmt_insert_user_test = $pdo->prepare("
            INSERT INTO user_tests (user_id, test_id, token_id, nama_peserta, info_tambahan, tanggal_lahir_peserta, jenis_kelamin_peserta, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'belum_mulai')
            ");
            $stmt_insert_user_test->execute([$user_id_pembeli, $test_id, $token_id, $nama_peserta, $info_tambahan, $tanggal_lahir, $jenis_kelamin]);
            $user_test_id = $pdo->lastInsertId();

        // Ubah status token menjadi 'sedang_dikerjakan'
        $stmt_update_token = $pdo->prepare("UPDATE tokens SET status = 'sedang_dikerjakan' WHERE id = ?");
        $stmt_update_token->execute([$token_id]);

        // Commit transaksi
        $pdo->commit();

        // Simpan sesi tes
        $_SESSION['current_test_id'] = $test_id;
        $_SESSION['current_user_test_id'] = $user_test_id;
        $_SESSION['nama_peserta_tes'] = $nama_peserta;
        $_SESSION['anonymous_session_active'] = true; // Tandai sesi anonim aktif
        $_SESSION['current_session_id'] = $user_test_id; // Simpan ID sesi tes

        header("Location: test_execution_page.php");
        exit();

    } elseif ($token_status === 'sedang_dikerjakan') {
        // Kasus melanjutkan tes
        // Cari sesi tes yang sedang berlangsung untuk token ini
        $stmt_get_user_test = $pdo->prepare("
            SELECT id, nama_peserta
            FROM user_tests
            WHERE token_id = ? AND status = 'belum_mulai'
            ORDER BY tanggal_mulai DESC LIMIT 1
        ");
        $stmt_get_user_test->execute([$token_id]);
        $user_test_data = $stmt_get_user_test->fetch(PDO::FETCH_ASSOC);

        if ($user_test_data) {
            // Simpan sesi tes yang sudah ada
            $_SESSION['current_test_id'] = $test_id;
            $_SESSION['current_user_test_id'] = $user_test_data['id'];
            $_SESSION['nama_peserta_tes'] = $user_test_data['nama_peserta']; // Gunakan nama peserta dari sesi yang ada
            $_SESSION['anonymous_session_active'] = true; // Tandai sesi anonim aktif
            $_SESSION['current_session_id'] = $user_test_data['id']; // Simpan ID sesi tes

            header("Location: test_execution_page.php");
            exit();
        } else {
            // Token sedang dikerjakan, tetapi tidak ada sesi tes yang 'belum_mulai' yang ditemukan
            // Ini bisa terjadi jika sesi sudah selesai tapi token belum diupdate ke 'terpakai'
            $_SESSION['error_message'] = "Token sedang dikerjakan, tetapi sesi tes tidak dapat dilanjutkan. Silakan hubungi administrator.";
            header("Location: mulai_tes_siswa.php");
            exit();
        }

    } else {
        // Status 'terpakai' atau status lain yang tidak valid
        $_SESSION['error_message'] = "Kode Token sudah terpakai atau tidak valid.";
        header("Location: mulai_tes_siswa.php");
        exit();
    }

} catch (Exception $e) {
    // Rollback transaksi jika terjadi kesalahan
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error_message'] = "Terjadi kesalahan: " . $e->getMessage();
    header("Location: mulai_tes_siswa.php");
    exit();
} catch (PDOException $e) {
    // Rollback transaksi jika terjadi kesalahan PDO
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error_message'] = "Terjadi kesalahan database: " . $e->getMessage();
    header("Location: mulai_tes_siswa.php");
    exit();
}
?>
