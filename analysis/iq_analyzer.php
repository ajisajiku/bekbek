<?php

/**
 * Menganalisis jawaban tes untuk menghasilkan skor IQ.
 *
 * @param PDO $pdo Objek koneksi PDO.
 * @param array $daftar_jawaban Array jawaban dari pengguna. Contoh: [['question_id' => 1, 'answer_ids' => [10]], ['question_id' => 2, 'answer_ids' => [15]]]
 * @param int $session_id ID dari sesi tes (user_test_id).
 * @return array Hasil analisis, contoh: ['skor_iq' => 120, 'jumlah_benar' => 25]
 */
function analyze(PDO $pdo, $daftar_jawaban, $session_id)
{
    $jumlah_benar = 0;

    // 1. Hitung jumlah jawaban yang benar
    if (!empty($daftar_jawaban)) {
        $answer_ids = array_reduce($daftar_jawaban, function ($carry, $item) {
            return array_merge($carry, $item['answer_ids']);
        }, []);

        if (!empty($answer_ids)) {
            $placeholders = implode(',', array_fill(0, count($answer_ids), '?'));
            $stmt_correct = $pdo->prepare("SELECT COUNT(*) FROM answers WHERE id IN ($placeholders) AND is_correct = 1");
            $stmt_correct->execute($answer_ids);
            $jumlah_benar = $stmt_correct->fetchColumn();
        }
    }

    // 2. Ambil data tanggal lahir peserta dan test_id
    $stmt_user_test = $pdo->prepare("SELECT tanggal_lahir_peserta, test_id FROM user_tests WHERE id = ?");
    $stmt_user_test->execute([$session_id]);
    $user_test_data = $stmt_user_test->fetch(PDO::FETCH_ASSOC);

    if (empty($user_test_data['tanggal_lahir_peserta'])) {
        return ['error' => 'Tanggal lahir peserta tidak ditemukan untuk sesi ini.'];
    }

    try {
        $dob = new DateTime($user_test_data['tanggal_lahir_peserta']);
        $today = new DateTime();
        $age_interval = $today->diff($dob);
        $umur_peserta_total_bulan = ($age_interval->y * 12) + $age_interval->m;
    } catch (Exception $e) {
        return ['error' => 'Format tanggal lahir peserta tidak valid: ' . $e->getMessage()];
    }

    if ($umur_peserta_total_bulan <= 0) {
        return ['error' => 'Umur peserta tidak valid (kurang dari atau sama dengan 0 bulan).'];
    }

    // 3. Ambil total soal dari test_id
    $stmt_total = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE test_id = ?");
    $stmt_total->execute([$user_test_data['test_id']]);
    $total_soal = $stmt_total->fetchColumn();

    // 4. Query ke tabel iq_norms untuk mendapatkan skor IQ (menggunakan skema kolom yang benar)
    $stmt_iq = $pdo->prepare("SELECT skor_iq, CONCAT(umur_bawah_bulan, '-', umur_atas_bulan) as rentang FROM iq_norms WHERE jumlah_benar = ? AND ? BETWEEN umur_bawah_bulan AND umur_atas_bulan");
    $stmt_iq->execute([$jumlah_benar, $umur_peserta_total_bulan]);
    $norm_result = $stmt_iq->fetch(PDO::FETCH_ASSOC);

    $skor_iq = $norm_result ? $norm_result['skor_iq'] : null;
    $rentang_umur_terdeteksi = $norm_result ? $norm_result['rentang'] : 'Tidak ditemukan';

    // 5. Kembalikan hasil
    return [
        'skor_iq' => $skor_iq ? (int)$skor_iq : null,
        'jumlah_benar' => (int)$jumlah_benar,
        'total_soal' => (int)$total_soal,
        'umur_terdeteksi_bulan' => (int)$umur_peserta_total_bulan,
        'umur_terdeteksi_tahun_bulan' => $age_interval->y . ' tahun ' . $age_interval->m . ' bulan',
        'rentang_umur_terdeteksi' => $rentang_umur_terdeteksi
    ];
}

?>