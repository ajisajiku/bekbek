<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['current_user_test_id']) || !isset($_SESSION['current_test_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tidak ada sesi tes yang sedang berlangsung.']);
    exit();
}

$user_test_id = $_SESSION['current_user_test_id'];
$test_id = $_SESSION['current_test_id'];

$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$pdo = null;
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    $stmt_test_info = $pdo->prepare("SELECT nama_tes, analyzer_script FROM tests WHERE id = ?");
    $stmt_test_info->execute([$test_id]);
    $test_info = $stmt_test_info->fetch(PDO::FETCH_ASSOC);

    if (!$test_info) {
        throw new Exception("Informasi tes tidak ditemukan.");
    }
    $nama_tes = $test_info['nama_tes'];
    $nama_file_analisis = $test_info['analyzer_script'];

    $data_untuk_analyzer = [];
    $is_gaya_belajar = stripos($nama_tes, 'Gaya Belajar') !== false;
    $is_rmib = stripos($nama_tes, 'RMIB') !== false;
    $is_holland = stripos($nama_tes, 'Holland') !== false;

    // Ambil data jawaban mentah tergantung jenis tes
    if ($is_gaya_belajar) {
        $stmt_answers = $pdo->prepare("SELECT question_id, score_value FROM user_answers WHERE user_test_id = ?");
        $stmt_answers->execute([$user_test_id]);
        $all_answers = $stmt_answers->fetchAll(PDO::FETCH_ASSOC);
        foreach ($all_answers as $ans) {
            $data_untuk_analyzer[] = ['question_id' => (int)$ans['question_id'], 'score' => (int)$ans['score_value']];
        }
    } elseif ($is_rmib || $is_holland) { // RMIB dan Holland sama-sama mengambil dari session
        if (isset($_SESSION['jawaban_terakhir'])) {
            $data_untuk_analyzer = json_decode($_SESSION['jawaban_terakhir'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Gagal memproses data jawaban dari session.");
            }
        } else {
            throw new Exception("Data jawaban tidak ditemukan di session.");
        }
    } else { // Asumsi default adalah tes IQ
        $stmt_answers = $pdo->prepare("SELECT question_id, selected_answer_id FROM user_answers WHERE user_test_id = ?");
        $stmt_answers->execute([$user_test_id]);
        $all_answers = $stmt_answers->fetchAll(PDO::FETCH_ASSOC);
        $grouped_answers = [];
        foreach ($all_answers as $ans) {
            $grouped_answers[$ans['question_id']][] = $ans['selected_answer_id'];
        }
        foreach ($grouped_answers as $qid => $aids) {
            $data_untuk_analyzer[] = ['question_id' => $qid, 'answer_ids' => $aids];
        }
    }

    $final_score_summary = null;
    $hasil_analisis = null;

    if (!empty($nama_file_analisis) && file_exists(__DIR__ . '/analysis/' . $nama_file_analisis)) {
        require_once __DIR__ . '/analysis/' . $nama_file_analisis;
        
        if (function_exists('analyze')) {
            $analysis_result = analyze($data_untuk_analyzer, $user_test_id);

            // Standardize RMIB result by wrapping it
            if ($is_rmib) {
                $hasil_analisis = ['skor_akhir' => $analysis_result];
            } else {
                $hasil_analisis = $analysis_result;
            }

            if (isset($hasil_analisis) && !isset($hasil_analisis['error'])) {
                // Tambahkan tipe tes dan skor ringkas berdasarkan jenisnya
                if ($is_rmib) {
                    $hasil_analisis['test_type'] = 'RMIB';
                    $top_3 = array_slice(array_keys($hasil_analisis['skor_akhir']), 0, 3);
                    $final_score_summary = implode(', ', $top_3);
                } elseif ($is_gaya_belajar) {
                    $hasil_analisis['test_type'] = 'GAYA_BELAJAR';
                    $final_score_summary = $hasil_analisis['gaya_belajar_utama'] ?? null;
                } elseif ($is_holland) {
                    $hasil_analisis['test_type'] = 'HOLLAND';
                    $final_score_summary = $hasil_analisis['kode_holland'] ?? null;
                } else {
                    $hasil_analisis['test_type'] = 'IQ';
                    $final_score_summary = $hasil_analisis['skor_iq'] ?? null;
                }

                $hasil_json = json_encode($hasil_analisis);
                $stmt_insert_hasil = $pdo->prepare("INSERT INTO hasil_tes (user_test_id, hasil_json) VALUES (?, ?) ON DUPLICATE KEY UPDATE hasil_json = VALUES(hasil_json)");
                $stmt_insert_hasil->execute([$user_test_id, $hasil_json]);

            } else {
                throw new Exception('Analisis gagal: ' . ($hasil_analisis['error'] ?? 'Unknown error'));
            }
        } else {
            throw new Exception("Fungsi 'analyze' tidak ditemukan di skrip: " . $nama_file_analisis);
        }
    } else {
        throw new Exception("Skrip analyzer '$nama_file_analisis' tidak ditemukan untuk test_id: $test_id");
    }

    $stmt_update_user_test = $pdo->prepare("UPDATE user_tests SET status = 'selesai', skor = ?, tanggal_selesai = NOW() WHERE id = ?");
    $stmt_update_user_test->execute([$final_score_summary, $user_test_id]);

    $stmt_get_token_id = $pdo->prepare("SELECT token_id FROM user_tests WHERE id = ?");
    $stmt_get_token_id->execute([$user_test_id]);
    $token_id = $stmt_get_token_id->fetchColumn();
    if ($token_id) {
        $stmt_update_token = $pdo->prepare("UPDATE tokens SET status = 'terpakai' WHERE id = ?");
        $stmt_update_token->execute([$token_id]);
    }

    $pdo->commit();

    unset($_SESSION['current_user_test_id'], $_SESSION['current_test_id'], $_SESSION['jawaban_terakhir']);

    echo json_encode(['success' => true, 'message' => 'Tes berhasil diselesaikan.']);

} catch (PDOException | Exception $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit();
}
