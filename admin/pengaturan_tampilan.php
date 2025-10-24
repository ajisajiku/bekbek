<?php
session_start();

// --- Autentikasi & Otorisasi Admin ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: /PSI/login.php");
    exit();
}

require_once __DIR__ . '/../config.php';

$feedback_message = '';
$feedback_class = '';

// --- Logika Pemrosesan Form (POST Request) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    try {
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $allowed_img_ext = ['png', 'jpg', 'jpeg', 'gif', 'svg'];

        // 1. Handle Upload Logo
        if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $file_ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_img_ext)) {
                $new_filename = 'logo.' . $file_ext;
                $target_file = $upload_dir . $new_filename;
                
                // Hapus logo lama jika ada dengan ekstensi berbeda
                foreach ($allowed_img_ext as $ext) {
                    if (file_exists($upload_dir . 'logo.' . $ext)) {
                        unlink($upload_dir . 'logo.' . $ext);
                    }
                }

                if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $target_file)) {
                    $logo_path_for_db = 'uploads/' . $new_filename;
                    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_name = 'logo_path'");
                    $stmt->execute([$logo_path_for_db]);
                } else {
                    throw new Exception("Gagal memindahkan file logo yang diunggah.");
                }
            } else {
                throw new Exception("Format file logo tidak diizinkan.");
            }
        }

        // 2. Handle Upload Hero Background File
        if (isset($_FILES['hero_background_file']) && $_FILES['hero_background_file']['error'] === UPLOAD_ERR_OK) {
            $file_ext = strtolower(pathinfo($_FILES['hero_background_file']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_img_ext)) {
                $new_filename = 'hero_bg.' . $file_ext;
                $target_file = $upload_dir . $new_filename;
                
                // Hapus background lama jika ada dengan ekstensi berbeda
                foreach ($allowed_img_ext as $ext) {
                    if (file_exists($upload_dir . 'hero_bg.' . $ext)) {
                        unlink($upload_dir . 'hero_bg.' . $ext);
                    }
                }

                if (move_uploaded_file($_FILES['hero_background_file']['tmp_name'], $target_file)) {
                    $hero_bg_path_for_db = 'uploads/' . $new_filename;
                    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_name = 'hero_background_url'");
                    $stmt->execute([$hero_bg_path_for_db]);
                } else {
                    throw new Exception("Gagal memindahkan file background yang diunggah.");
                }
            }
        } elseif (isset($_POST['remove_hero_background']) && $_POST['remove_hero_background'] === '1') {
            // Hapus background jika checkbox dicentang
            $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = NULL WHERE setting_name = 'hero_background_url'");
            $stmt->execute();
            // Hapus file fisik
            $current_bg_path_from_db = $current_settings['hero_background_url'] ?? null;
            if ($current_bg_path_from_db && file_exists('../' . $current_bg_path_from_db)) {
                unlink('../' . $current_bg_path_from_db);
            }
        } elseif (isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1') {
            // Hapus logo jika tombol diklik
            $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = NULL WHERE setting_name = 'logo_path'");
            $stmt->execute();
            // Hapus file fisik
            $current_logo_path_from_db = $current_settings['logo_path'] ?? null;
            if ($current_logo_path_from_db && file_exists('../' . $current_logo_path_from_db)) {
                unlink('../' . $current_logo_path_from_db);
            }
        }

        // 3. Handle Upload Global Background File
        if (isset($_FILES['global_background_file']) && $_FILES['global_background_file']['error'] === UPLOAD_ERR_OK) {
            $file_ext = strtolower(pathinfo($_FILES['global_background_file']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_img_ext)) {
                $new_filename = 'global_bg.' . $file_ext;
                $target_file = $upload_dir . $new_filename;
                
                // Hapus background lama jika ada dengan ekstensi berbeda
                foreach ($allowed_img_ext as $ext) {
                    if (file_exists($upload_dir . 'global_bg.' . $ext)) {
                        unlink($upload_dir . 'global_bg.' . $ext);
                    }
                }

                if (move_uploaded_file($_FILES['global_background_file']['tmp_name'], $target_file)) {
                    $global_bg_path_for_db = 'uploads/' . $new_filename;
                    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_name = 'background_image_url'");
                    $stmt->execute([$global_bg_path_for_db]);
                } else {
                    throw new Exception("Gagal memindahkan file background global yang diunggah.");
                }
            }
        } elseif (isset($_POST['remove_global_background']) && $_POST['remove_global_background'] === '1') {
            // Hapus background global jika checkbox dicentang
            $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = NULL WHERE setting_name = 'background_image_url'");
            $stmt->execute();
            // Hapus file fisik
            $current_global_bg_path_from_db = $current_settings['background_image_url'] ?? null;
            if ($current_global_bg_path_from_db && file_exists('../' . $current_global_bg_path_from_db)) {
                unlink('../' . $current_global_bg_path_from_db);
            }
        }

        // 4. Handle Marquee Text
        if (isset($_POST['marquee_text'])) {
            $new_marquee_text = trim($_POST['marquee_text']);
            $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_name = 'marquee_text'");
            $stmt->execute([$new_marquee_text]);
        }

        $feedback_message = "Pengaturan berhasil disimpan!";
        $feedback_class = "alert-success";

        // Re-fetch settings after successful update to show immediate preview
        $stmt = $pdo->query("SELECT setting_name, setting_value FROM site_settings");
        $current_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $logo_path = $current_settings['logo_path'] ?? null;
        $hero_background_url = $current_settings['hero_background_url'] ?? null;
        $global_background_url = $current_settings['background_image_url'] ?? null;

        header("Location: pengaturan_tampilan.php?status=success");
        exit();

    } catch (Exception $e) {
        var_dump($e->getMessage()); // Debugging line
        $feedback_message = "Terjadi kesalahan: " . $e->getMessage();
        $feedback_class = "alert-danger";
    }
}

// --- Ambil Data Pengaturan untuk Ditampilkan di Form ---
$current_settings = [];
if ($pdo) {
    $stmt = $pdo->query("SELECT setting_name, setting_value FROM site_settings");
    $current_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$logo_path = $current_settings['logo_path'] ?? null;
$hero_background_url = $current_settings['hero_background_url'] ?? null;
$global_background_url = $current_settings['background_image_url'] ?? null;

$page_title = "Pengaturan Tampilan";
require_once '../template/admin_header.php';
?>

<div class="container">
    <h1 class="h3 mb-4">Pengaturan Tampilan Landing Page</h1>

    <?php if ($feedback_message): ?>
        <div class="alert <?php echo $feedback_class; ?>"><?php echo $feedback_message; ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="pengaturan_tampilan.php" enctype="multipart/form-data">
                
                <!-- Pengaturan Logo -->
                <div class="mb-4">
                    <label for="logo_file" class="form-label"><strong>Logo Perusahaan</strong></label>
                    <p class="text-muted small">Unggah file logo baru (disarankan format .png atau .svg transparan). Logo akan diganti namanya menjadi `logo.ext`.</p>
                    <input class="form-control" type="file" id="logo_file" name="logo_file" accept="image/*">
                    <?php if ($logo_path && file_exists('../' . $logo_path)): ?>
                        <div class="mt-3">
                            <p>Logo Saat Ini:</p>
                            <img src="../<?php echo htmlspecialchars($logo_path) . '?t=' . time(); ?>" alt="Logo Saat Ini" style="max-height: 60px; background-color: #f0f0f0; padding: 5px; border-radius: 4px;">
                            <div class="mt-2">
                                <button type="submit" name="remove_logo" value="1" class="btn btn-danger btn-sm">Hapus Logo</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <hr class="my-4">

                <!-- Pengaturan Background -->
                <div class="mb-4">
                    <label for="hero_background_file" class="form-label"><strong>Gambar Background Hero Section</strong></label>
                    <p class="text-muted small">Unggah gambar background baru untuk Hero Section (disarankan format .jpg, .png, .gif).</p>
                    <input class="form-control" type="file" id="hero_background_file" name="hero_background_file" accept="image/*">
                    <?php if ($hero_background_url && file_exists('../' . $hero_background_url)): ?>
                        <div class="mt-3">
                            <p>Background Saat Ini:</p>
                            <img src="../<?php echo htmlspecialchars($hero_background_url) . '?t=' . time(); ?>" alt="Background Saat Ini" style="max-height: 100px; width: auto; border-radius: 4px; border: 1px solid #ddd;">
                            <div class="mt-2">
                                <button type="submit" name="remove_hero_background" value="1" class="btn btn-danger btn-sm">Hapus Background Hero</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <hr class="my-4">

                <!-- Pengaturan Background Global -->
                <div class="mb-4">
                    <label for="global_background_file" class="form-label"><strong>Gambar Background Global</strong></label>
                    <p class="text-muted small">Unggah gambar background baru yang akan diterapkan ke semua halaman aplikasi.</p>
                    <input class="form-control" type="file" id="global_background_file" name="global_background_file" accept="image/*">
                    <?php if ($global_background_url && file_exists('../' . $global_background_url)): ?>
                        <div class="mt-3">
                            <p>Background Global Saat Ini:</p>
                            <img src="../<?php echo htmlspecialchars($global_background_url) . '?t=' . time(); ?>" alt="Background Global Saat Ini" style="max-height: 100px; width: auto; border-radius: 4px; border: 1px solid #ddd;">
                            <div class="mt-2">
                                <button type="submit" name="remove_global_background" value="1" class="btn btn-danger btn-sm">Hapus Background Global</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <hr class="my-4">

                <!-- Pengaturan Teks Marquee -->
                <div class="mb-4">
                    <label for="marquee_text" class="form-label"><strong>Teks Bergerak (Marquee)</strong></label>
                    <p class="text-muted small">Teks yang akan bergerak dari kanan ke kiri di bagian header.</p>
                    <input type="text" class="form-control" id="marquee_text" name="marquee_text" value="<?php echo htmlspecialchars($current_settings['marquee_text'] ?? ''); ?>">
                </div>

                <hr class="my-4">

                <button type="submit" name="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </form>
        </div>
    </div>
</div>

<?php
require_once '../template/admin_footer.php';
?>
