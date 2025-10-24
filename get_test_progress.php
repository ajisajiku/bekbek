<?php
session_start();

header('Content-Type: application/json');

// Periksa apakah sesi tes sedang berlangsung
if (!isset($_SESSION['current_user_test_id'])) {
    http_response_code(400);
    echo json_encode(['error' => true, 'message' => 'Sesi tes tidak aktif.']);
    exit();
}

$user_test_id = $_SESSION['current_user_test_id'];

// Konfigurasi Database
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Ambil progres dari tabel user_tests
    $stmt_progress = $pdo->prepare("
        SELECT current_subtest_index, current_question_index
        FROM user_tests
        WHERE id = ?
    ");
    $stmt_progress->execute([$user_test_id]);
    $progress_data = $stmt_progress->fetch();

    if (!$progress_data) {
        http_response_code(404);
        echo json_encode(['error' => true, 'message' => 'Progres tes tidak ditemukan.']);
        exit();
    }

    // Ambil jawaban yang sudah dicatat dari tabel user_answers
    $stmt_answers = $pdo->prepare("
        SELECT question_id, selected_answer_id, jawaban_essay
        FROM user_answers
        WHERE user_test_id = ?
    ");
    $stmt_answers->execute([$user_test_id]);
    $saved_answers = $stmt_answers->fetchAll();

    // Format jawaban agar sesuai dengan struktur jawabanPasien di app.js
    $jawaban_pasien_formatted = [];
    foreach ($saved_answers as $answer) {
        // Asumsi: jika selected_answer_id ada, itu adalah pilihan ganda/radio
        // Jika jawaban_essay ada, itu adalah essay
        // Perlu disesuaikan jika ada tipe soal lain atau kombinasi
        if ($answer['selected_answer_id'] !== null) {
            // Untuk soal pilihan ganda/radio, selected_answer_id adalah ID jawaban
            // app.js menyimpan answer_ids sebagai array, jadi kita buat array 1 elemen
            $jawaban_pasien_formatted[] = [
                'question_id' => (int)$answer['question_id'],
                'answer_ids' => [(int)$answer['selected_answer_id']]
            ];
        } elseif ($answer['jawaban_essay'] !== null) {
            // Untuk soal essay
            $jawaban_pasien_formatted[] = [
                'question_id' => (int)$answer['question_id'],
                'jawaban_essay' => $answer['jawaban_essay']
            ];
        }
    }

    echo json_encode([
        'error' => false,
        'subtesSekarang' => (int)$progress_data['current_subtest_index'],
        'soalSekarang' => (int)$progress_data['current_question_index'],
        'jawabanPasien' => $jawaban_pasien_formatted
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => 'Server error: ' . $e->getMessage()]);
}

?>