<?php
session_start();

// 1. Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header('Location: index.php');
    exit;
}

// --- Konfigurasi & Inisialisasi ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$mode = 'add';
$page_title = 'Tambah Soal Baru';
$soal_id = null;
$subtest_id = null;
$selected_test_id = null;
$test_type = null;
$soal_data = ['soal_text' => '', 'soal_gambar' => '', 'urutan' => ''];
$answers_data = [];
$rmib_choices = [];
$subtests_for_selected_test = [];
$all_tests = [];

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Selalu ambil semua tes untuk dropdown utama
    $stmt_tests = $pdo->query("SELECT id, nama_tes FROM tests ORDER BY nama_tes ASC");
    $all_tests = $stmt_tests->fetchAll(PDO::FETCH_ASSOC);

    // 2. Tentukan Test ID yang relevan (dari mode edit atau tambah)
    if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
        $mode = 'edit';
        $soal_id = $_GET['id'];
        // Ambil test_id dari soal yang diedit
        $stmt_get_test_id = $pdo->prepare("SELECT s.test_id FROM questions q JOIN subtests s ON q.subtest_id = s.id WHERE q.id = ?");
        $stmt_get_test_id->execute([$soal_id]);
        $selected_test_id = $stmt_get_test_id->fetchColumn();
    } elseif (isset($_GET['test_id']) && filter_var($_GET['test_id'], FILTER_VALIDATE_INT)) {
        $mode = 'add';
        $selected_test_id = $_GET['test_id'];
    }

    // 3. Jika Test ID diketahui, tentukan Jenis Tes dan ambil data terkait
    if ($selected_test_id) {
        $stmt_test_info = $pdo->prepare("SELECT nama_tes FROM tests WHERE id = ?");
        $stmt_test_info->execute([$selected_test_id]);
        $nama_tes = $stmt_test_info->fetchColumn();

        if (stripos($nama_tes, 'IQ') !== false || stripos($nama_tes, 'CFIT') !== false) $test_type = 'IQ';
        elseif (stripos($nama_tes, 'Gaya Belajar') !== false) $test_type = 'GAYA_BELAJAR';
        elseif (stripos($nama_tes, 'RMIB') !== false) $test_type = 'RMIB';
        elseif (stripos($nama_tes, 'Holland') !== false) $test_type = 'HOLLAND';

        // Ambil subtes untuk dropdown
        $stmt_subtests = $pdo->prepare("SELECT id, nama_subtes FROM subtests WHERE test_id = ? ORDER BY urutan ASC");
        $stmt_subtests->execute([$selected_test_id]);
        $subtests_for_selected_test = $stmt_subtests->fetchAll(PDO::FETCH_ASSOC);
    }

    // 4. Ambil data spesifik untuk Mode Edit
    if ($mode === 'edit' && $soal_id) {
        $page_title = 'Edit Soal';
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$soal_id]);
        $soal_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$soal_data) die('Soal tidak ditemukan.');

        $subtest_id = $soal_data['subtest_id'];

        if ($test_type === 'IQ') {
            $stmt_answers = $pdo->prepare("SELECT * FROM answers WHERE question_id = ? ORDER BY id ASC");
            $stmt_answers->execute([$soal_id]);
            $answers_data = $stmt_answers->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($test_type === 'RMIB' && isset($soal_data['choices_json'])) {
            $rmib_choices = json_decode($soal_data['choices_json'], true) ?? [];
        }
    } elseif ($mode === 'add' && $selected_test_id) {
        $subtest_id = $_GET['subtest_id'] ?? null;
    } else {
        $page_title = 'Pilih Tes untuk Membuat Soal';
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f0f2f5; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; background-color: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #003d7a; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; margin-bottom: 5px; }
        input[type="text"], input[type="number"], textarea, select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { display: inline-block; text-decoration: none; background-color: #007bff; color: white; padding: 10px 20px; border-radius: 5px; border: none; cursor: pointer; font-size: 16px; }
        .answer-group { display: flex; align-items: center; margin-bottom: 10px; gap: 10px; }
        .answer-group input[type="text"] { flex-grow: 1; }
        .answer-group label { display: flex; align-items: center; gap: 5px; white-space: nowrap; margin-bottom: 0; font-weight: normal; }
        .info-box { color: #003d7a; background-color: #e6f2ff; padding: 15px; border-radius: 4px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo htmlspecialchars($page_title); ?></h1>

        <form action="simpan_soal.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="mode" value="<?php echo $mode; ?>">
            <input type="hidden" name="test_type" value="<?php echo htmlspecialchars($test_type); ?>">
            <?php if ($mode === 'edit'): ?>
                <input type="hidden" name="soal_id" value="<?php echo $soal_id; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="test_id">Pilih Tes:</label>
                <select id="test_id" name="test_id" required onchange="this.form.submit()">
                    <option value="">-- Pilih Tes --</option>
                    <?php foreach ($all_tests as $test_option): ?>
                        <option value="<?php echo htmlspecialchars($test_option['id']); ?>"
                            <?php echo ($selected_test_id == $test_option['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($test_option['nama_tes']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <noscript><input type="submit" value="Pilih Tes"></noscript>
            </div>

            <?php if ($selected_test_id): ?>
                <div class="form-group">
                    <label for="subtest_id">Pilih Subtes:</label>
                    <select id="subtest_id" name="subtest_id" required>
                        <option value="">-- Pilih Subtes --</option>
                        <?php foreach ($subtests_for_selected_test as $subtest_option): ?>
                            <option value="<?php echo htmlspecialchars($subtest_option['id']); ?>"
                                <?php echo ($subtest_id == $subtest_option['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subtest_option['nama_subtes']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="urutan">Nomor Urut Soal</label>
                    <input type="number" id="urutan" name="urutan" value="<?php echo htmlspecialchars($soal_data['urutan']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="soal_text">Teks Soal</label>
                    <textarea id="soal_text" name="soal_text"><?php echo htmlspecialchars($soal_data['soal_text']); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="soal_gambar">Gambar Soal (Opsional)</label>
                    <?php if ($mode === 'edit' && !empty($soal_data['soal_gambar'])) : ?>
                        <p>Gambar saat ini: <br><img src="../<?php echo htmlspecialchars($soal_data['soal_gambar']); ?>" style="max-width:200px; border-radius:4px;"></p>
                    <?php endif; ?>
                    <input type="file" id="soal_gambar" name="soal_gambar" accept="image/*">
                </div>

                <hr style="margin: 20px 0;">
                <h3>Pilihan Jawaban</h3>

                <?php if ($test_type === 'IQ'): ?>
                    <p>Beri centang pada jawaban yang benar.</p>
                    <?php for ($i = 0; $i < 6; $i++): 
                        $answer = $answers_data[$i] ?? []; ?>
                        <div class="answer-group">
                            <input type="hidden" name="jawaban_id[<?php echo $i; ?>]" value="<?php echo htmlspecialchars($answer['id'] ?? ''); ?>">
                            <label><?php echo chr(65 + $i); ?>.</label>
                            <input type="text" name="jawaban_text[<?php echo $i; ?>]" placeholder="Teks Jawaban" value="<?php echo htmlspecialchars($answer['jawaban_text'] ?? ''); ?>">
                            <label><input type="checkbox" name="is_correct[]" value="<?php echo $i; ?>" <?php echo !empty($answer['is_correct']) ? 'checked' : ''; ?>> Benar</label>
                        </div>
                    <?php endfor; ?>
                
                <?php elseif ($test_type === 'GAYA_BELAJAR'): ?>
                    <div class="info-box">
                        Untuk Tes Gaya Belajar, admin hanya perlu membuat pernyataan. Pilihan jawaban (Tidak Sesuai, Cukup Sesuai, Sangat Sesuai) akan dibuat secara otomatis saat tes dikerjakan oleh pengguna.
                    </div>

                <?php elseif ($test_type === 'RMIB'): ?>
                    <p>Masukkan 12 nama pekerjaan yang sesuai dengan soal.</p>
                    <?php for ($i = 0; $i < 12; $i++):
                        $label = chr(65 + $i);
                        $value = isset($rmib_choices[$label]) ? htmlspecialchars($rmib_choices[$label]) : '';
                    ?>
                    <div class="form-group">
                        <label for="rmib_choice_<?php echo $label; ?>">Pilihan <?php echo $label; ?></label>
                        <input type="text" id="rmib_choice_<?php echo $label; ?>" name="rmib_choices[<?php echo $label; ?>]" value="<?php echo $value; ?>" placeholder="Nama Pekerjaan <?php echo $label; ?>">
                    </div>
                    <?php endfor; ?>

                <?php elseif ($test_type === 'HOLLAND'): ?>
                    <div class="info-box">
                        Untuk Tes Holland, masukkan teks pernyataan dan pilih kategori Holland yang sesuai. Pengguna akan menjawab "Ya" atau "Tidak" pada saat tes.
                    </div>
                    <div class="form-group">
                        <label for="holland_category">Kategori Holland</label>
                        <select id="holland_category" name="holland_category" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            $holland_categories = ['R', 'I', 'A', 'S', 'E', 'C'];
                            foreach ($holland_categories as $cat): 
                                $selected = (isset($soal_data['holland_category']) && $soal_data['holland_category'] == $cat) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $cat; ?>" <?php echo $selected; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                <?php else: ?>
                    <p style="color: #888;">Pilih jenis tes terlebih dahulu untuk menampilkan form jawaban yang sesuai.</p>
                <?php endif; ?>

                <br>
                <button type="submit" class="btn">Simpan Soal</button>
                <a href="kelola_soal.php?test_id=<?php echo $selected_test_id; ?>&subtest_id=<?php echo $subtest_id; ?>" style="margin-left: 10px;">Batal</a>
            <?php endif; ?>
        </form>
    </div>

    <script>
        // Ganti JS redirect dengan submit form agar lebih reliable
        const testSelect = document.getElementById('test_id');
        if (testSelect) {
            testSelect.addEventListener('change', function() {
                // Saat dropdown diganti, kita submit form untuk reload halaman dengan konteks test_id baru.
                // Ini akan memicu logika PHP di atas untuk menampilkan form yang benar.
                const form = this.closest('form');
                form.method = 'GET';
                form.action = 'form_soal.php';
                form.submit();
            });
        }
    </script>
</body>
</html>
