<?php
session_start(); // Start the session

// Mengatur header untuk output JSON
header('Content-Type: application/json');

// Periksa apakah test_id ada di session
if (!isset($_SESSION['current_test_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => true, 'message' => 'Test ID not found in session.']);
    exit();
}
$current_test_id = $_SESSION['current_test_id'];
error_log("get_test_data.php: current_test_id = " . $current_test_id);

// --- Konfigurasi Database ---
// Sebaiknya, simpan informasi ini di file konfigurasi terpisah di luar root web.
$db_host = 'localhost';
$db_name = 'psi'; // Nama database yang Anda berikan
$db_user = 'root';  // Nama pengguna yang Anda berikan
$db_pass = '';      // Kosongkan jika tidak ada password (umum di XAMPP default)

// Array untuk menampung hasil akhir
$output = [];

try {
    // --- Koneksi ke Database menggunakan PDO ---
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    // Mengatur mode error PDO ke exception untuk penanganan error yang lebih baik
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Mengatur mode fetch default ke associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // --- Query untuk mengambil semua data subtes berdasarkan test_id ---
    $stmt_subtests = $pdo->prepare("SELECT s.*, t.nama_tes FROM subtests s JOIN tests t ON s.test_id = t.id WHERE s.test_id = ? ORDER BY s.urutan ASC");
    $stmt_subtests->execute([$current_test_id]);
    $subtests = $stmt_subtests->fetchAll();
    error_log("get_test_data.php: Jumlah subtes ditemukan = " . count($subtests));

    // --- Loop melalui setiap subtes untuk mengambil soal dan jawabannya ---
    foreach ($subtests as &$subtest) { // Perhatikan '&' untuk referensi
        $subtest_id = $subtest['id'];
        $subtest['questions'] = [];

        // --- Query untuk mengambil soal berdasarkan subtest_id dan test_id ---
        $stmt_questions = $pdo->prepare("SELECT * FROM questions WHERE subtest_id = ? ORDER BY urutan ASC");
        $stmt_questions->execute([$subtest_id]);
        $questions = $stmt_questions->fetchAll();

        foreach ($questions as &$question) { // Perhatikan '&' untuk referensi
            $question_id = $question['id'];
            $question['answers'] = [];

            // --- Query untuk mengambil jawaban berdasarkan question_id ---
            $stmt_answers = $pdo->prepare("SELECT id, jawaban_text, is_correct FROM answers WHERE question_id = ?");
            $stmt_answers->execute([$question_id]);
            $answers = $stmt_answers->fetchAll();
            
            // Mengubah nilai is_correct menjadi boolean
            foreach ($answers as &$answer) {
                $answer['is_correct'] = (bool)$answer['is_correct'];
            }

            $question['answers'] = $answers;
            $subtest['questions'][] = $question;
        }
        // Tidak perlu $output[] = $subtest; karena $subtest sudah diubah secara referensi
    }

    // --- Mencetak hasil akhir sebagai JSON ---
    echo json_encode($subtests, JSON_PRETTY_PRINT); // Menggunakan $subtests langsung

} catch (PDOException $e) {
    // --- Penanganan Error Koneksi/Query ---
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => true, 'message' => 'Koneksi atau query database gagal: ' . $e->getMessage()]);
}

?>
