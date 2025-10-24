<?php
session_start();

// 1. Cek status login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Metode request tidak valid.");
}

// 2. Koneksi ke Database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=psi;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// 3. Terima data dari POST
$mode = $_POST['mode'] ?? 'add';
$soal_id = $_POST['soal_id'] ?? null;
$subtest_id = $_POST['subtest_id'];
$test_id = $_POST['test_id']; // Diperlukan untuk redirect
$urutan = $_POST['urutan'];
$soal_text = $_POST['soal_text'] ?? '';
$test_type = $_POST['test_type'] ?? ''; // Ambil jenis tes dari hidden input

// --- Persiapan Data Spesifik per Jenis Tes ---
$choices_json = null;
if ($test_type === 'RMIB' && isset($_POST['rmib_choices'])) {
    // Filter out empty choices before encoding
    $filtered_choices = array_filter($_POST['rmib_choices'], 'trim');
    if (!empty($filtered_choices)) {
        $choices_json = json_encode($filtered_choices, JSON_UNESCAPED_UNICODE);
    }
}
$holland_category = ($test_type === 'HOLLAND' && isset($_POST['holland_category'])) ? $_POST['holland_category'] : null;

$jawaban_texts = $_POST['jawaban_text'] ?? [];
$jawaban_ids = $_POST['jawaban_id'] ?? [];
$correct_indexes = $_POST['is_correct'] ?? [];
$score_values = $_POST['score_value'] ?? [];

$new_image_path = null;

// 4. Penanganan Upload Gambar (jika ada)
if (isset($_FILES['soal_gambar']) && $_FILES['soal_gambar']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../img_soal/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $file_ext = strtolower(pathinfo($_FILES['soal_gambar']['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($file_ext, $allowed_ext)) {
        $unique_name = uniqid('soal_', true) . '.' . $file_ext;
        $target_file = $upload_dir . $unique_name;
        if (move_uploaded_file($_FILES['soal_gambar']['tmp_name'], $target_file)) {
            $new_image_path = 'img_soal/' . $unique_name;
        }
    }
}

$pdo->beginTransaction();
try {
    // 5. Logika Database (INSERT/UPDATE Soal)
    if ($mode === 'edit' && !empty($soal_id)) {
        // --- UPDATE ---
        $sql = "UPDATE questions SET subtest_id = ?, urutan = ?, soal_text = ?, choices_json = ?, holland_category = ?";
        $params = [$subtest_id, $urutan, $soal_text, $choices_json, $holland_category];
        
        if ($new_image_path) {
            $sql .= ", soal_gambar = ?";
            $params[] = $new_image_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $soal_id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        // --- INSERT ---
        $sql = "INSERT INTO questions (subtest_id, urutan, soal_text, soal_gambar, choices_json, holland_category) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$subtest_id, $urutan, $soal_text, $new_image_path, $choices_json, $holland_category]);
        $soal_id = $pdo->lastInsertId();
    }

    // 6. Menyimpan Jawaban (HANYA untuk tes yang memiliki jawaban di tabel `answers`)
    if (!in_array($test_type, ['RMIB', 'GAYA_BELAJAR', 'HOLLAND'])) {
        $stmt_update = $pdo->prepare("UPDATE answers SET jawaban_text = ?, is_correct = ?, score_value = ? WHERE id = ?");
        $stmt_insert = $pdo->prepare("INSERT INTO answers (question_id, jawaban_text, is_correct, score_value) VALUES (?, ?, ?, ?)");
        $processed_answer_ids = [];

        foreach ($jawaban_texts as $index => $text) {
            if (empty(trim($text))) continue;

            $jawaban_id = $jawaban_ids[$index] ?? null;
            $is_correct = 0;
            $score = 0;

            if ($test_type === 'IQ') {
                $is_correct = in_array((string)$index, $correct_indexes, true) ? 1 : 0;
            } elseif ($test_type === 'GAYA_BELAJAR') {
                $score = isset($score_values[$index]) && is_numeric($score_values[$index]) ? (int)$score_values[$index] : 0;
            }

            if ($mode === 'edit' && !empty($jawaban_id)) {
                $stmt_update->execute([$text, $is_correct, $score, $jawaban_id]);
                $processed_answer_ids[] = $jawaban_id;
            } else {
                $stmt_insert->execute([$soal_id, $text, $is_correct, $score]);
                $processed_answer_ids[] = $pdo->lastInsertId();
            }
        }

        // Hapus jawaban lama yang tidak lagi digunakan di mode edit
        if ($mode === 'edit') {
            $stmt_old_ids = $pdo->prepare("SELECT id FROM answers WHERE question_id = ?");
            $stmt_old_ids->execute([$soal_id]);
            $old_ids = $stmt_old_ids->fetchAll(PDO::FETCH_COLUMN);
            $ids_to_delete = array_diff($old_ids, $processed_answer_ids);

            if (!empty($ids_to_delete)) {
                $in_clause = implode(',', array_fill(0, count($ids_to_delete), '?'));
                $stmt_delete = $pdo->prepare("DELETE FROM answers WHERE id IN ($in_clause)");
                $stmt_delete->execute(array_values($ids_to_delete));
            }
        }
    }

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Operasi database gagal: " . $e->getMessage());
}

// 7. Redirect kembali
header("Location: kelola_soal.php?test_id=" . $test_id . "&id=" . $subtest_id);
exit;