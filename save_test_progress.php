<?php
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['current_user_test_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Sesi tes tidak aktif.']);
    exit();
}

$user_test_id = $_SESSION['current_user_test_id'];

$subtesSekarang = $_POST['subtesSekarang'] ?? null;
$soalSekarang = $_POST['soalSekarang'] ?? null;
// Simpan JSON mentah ke session agar bisa dibaca oleh skrip pemrosesan akhir
$_SESSION['jawaban_terakhir'] = $_POST['jawabanTerakhir'] ?? '[]';
file_put_contents('debug_jawaban.txt', date('Y-m-d H:i:s') . " - Session ID: " . session_id() . "\n" . ($_POST['jawabanTerakhir'] ?? 'EMPTY') . "\n\n", FILE_APPEND); // DEBUG

$all_answers = json_decode($_POST['jawabanTerakhir'] ?? '[]', true);

if ($subtesSekarang === null || $soalSekarang === null || !is_array($all_answers)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap atau tidak valid.']);
    exit();
}

$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$pdo = null;
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    // 1. Update progres index di tabel user_tests
    $stmt_update_progress = $pdo->prepare("
        UPDATE user_tests
        SET current_subtest_index = ?, current_question_index = ?
        WHERE id = ?
    ");
    $stmt_update_progress->execute([$subtesSekarang, $soalSekarang, $user_test_id]);

    // 2. Hapus semua jawaban lama untuk sesi tes ini. Ini cara paling sederhana
    // untuk menangani jawaban yang diubah, maju, atau mundur.
    $stmt_clear_all = $pdo->prepare("DELETE FROM user_answers WHERE user_test_id = ?");
    $stmt_clear_all->execute([$user_test_id]);

    // 3. Masukkan kembali semua jawaban dari state frontend saat ini.
    if (!empty($all_answers)) {
        // Siapkan statement di luar loop untuk efisiensi
        $stmt_insert_id = $pdo->prepare("INSERT INTO user_answers (user_test_id, question_id, selected_answer_id) VALUES (?, ?, ?)");
        $stmt_insert_score = $pdo->prepare("INSERT INTO user_answers (user_test_id, question_id, score_value) VALUES (?, ?, ?)");

        foreach ($all_answers as $jawaban) {
            $question_id = $jawaban['question_id'] ?? null;
            if ($question_id === null) continue;

            // Cek apakah ini jawaban tipe skor (Gaya Belajar)
            if (isset($jawaban['score'])) {
                $stmt_insert_score->execute([$user_test_id, $question_id, $jawaban['score']]);
            } 
            // Cek apakah ini jawaban tipe ID (IQ)
            elseif (isset($jawaban['answer_ids']) && !empty($jawaban['answer_ids'])) {
                foreach ($jawaban['answer_ids'] as $answer_id) {
                    $stmt_insert_id->execute([$user_test_id, $question_id, $answer_id]);
                }
            }
        }
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Progres tes berhasil disimpan.']);
    session_write_close(); // Force session data to be written

} catch (PDOException | Exception $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    // Kirim pesan error yang lebih spesifik untuk debugging
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
