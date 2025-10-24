<?php
// analysis/holland_analyzer.php

/**
 * Menganalisis jawaban tes Holland untuk menghasilkan kode Holland dan skor mentah.
 * Fungsi ini dirancang untuk dipanggil oleh proses_hasil_tes.php.
 *
 * @param PDO $pdo Objek koneksi PDO.
 * @param array $jawaban_pengguna Array jawaban dari pengguna. Format: [['question_id' => 1, 'jawaban' => 'Ya'], ...]
 * @param int $user_test_id ID dari user_tests (tidak digunakan di sini, tapi ada untuk konsistensi).
 * @return array Hasil analisis. Contoh: ['kode_holland' => 'RIA', 'skor' => ['R'=>5, 'I'=>4, ...]]
 */
function analyze(PDO $pdo, $jawaban_pengguna, $user_test_id)
{
    // 1. Siapkan variabel skor, dimulai dari 0.
    $skor = [
        'R' => 0, // Realistic
        'I' => 0, // Investigative
        'A' => 0, // Artistic
        'S' => 0, // Social
        'E' => 0, // Enterprising
        'C' => 0, // Conventional
    ];

    // 2. Filter jawaban, ambil hanya yang dijawab "Ya".
    $ids_jawaban_ya = [];
    foreach ($jawaban_pengguna as $jawaban) {
        if (isset($jawaban['jawaban']) && $jawaban['jawaban'] === 'Ya') {
            $ids_jawaban_ya[] = $jawaban['question_id'];
        }
    }

    if (empty($ids_jawaban_ya)) {
        return ['kode_holland' => '---', 'skor' => $skor];
    }

    try {
        // 3. Query ke tabel questions untuk mencari tahu holland_category dari semua soal yang dijawab "Ya".
        $in_clause = implode(',', array_fill(0, count($ids_jawaban_ya), '?'));
        $stmt = $pdo->prepare("SELECT holland_category FROM questions WHERE id IN ($in_clause)");
        $stmt->execute($ids_jawaban_ya);
        $hasil_kategori = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 4. Tambahkan 1 poin ke variabel skor yang sesuai.
        foreach ($hasil_kategori as $kategori) {
            if (array_key_exists($kategori, $skor)) {
                $skor[$kategori]++;
            }
        }

        // 5. Tentukan tiga kategori dengan skor tertinggi.
        arsort($skor); // Urutkan skor dari tertinggi ke terendah, dengan mempertahankan key.
        $tiga_teratas = array_slice(array_keys($skor), 0, 3);
        $kode_holland = implode('', $tiga_teratas);

        // Kembalikan skor ke urutan aslinya (R, I, A, S, E, C) untuk konsistensi chart
        ksort($skor);

        // 6. Kembalikan hasilnya dalam format yang akan disimpan sebagai JSON.
        return [
            'kode_holland' => $kode_holland,
            'skor' => $skor
        ];

    } catch (PDOException $e) {
        return ['error' => 'Query di analyzer gagal: ' . $e->getMessage()];
    }
}