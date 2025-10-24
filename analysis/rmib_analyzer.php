<?php

/**
 * Menganalisis jawaban tes RMIB.
 *
 * @param PDO $pdo Objek koneksi PDO (tidak digunakan langsung dalam analisis ini, tapi untuk konsistensi).
 * @param array $semuaJawaban Array yang berisi semua jawaban dari pengguna untuk tes RMIB.
 * @param int $user_test_id ID tes pengguna (tidak digunakan dalam analisis ini, tapi ada untuk konsistensi).
 * @return array Array asosiatif yang berisi skor total untuk setiap kategori, diurutkan.
 */
function analyze(PDO $pdo, $semuaJawaban, $user_test_id)
{
    // Peta dari kunci pilihan (A-L) ke nama kategori minat
    $petaKategori = [
        'A' => 'Outdoor',
        'B' => 'Mechanical',
        'C' => 'Computational',
        'D' => 'Scientific',
        'E' => 'Persuasive',
        'F' => 'Artistic',
        'G' => 'Literary',
        'H' => 'Musical',
        'I' => 'Social Service',
        'J' => 'Clerical',
        'K' => 'Practical',
        'L' => 'Medical'
    ];

    // Inisialisasi skor untuk setiap kategori dengan 0
    $skorKategori = array_fill_keys(array_values($petaKategori), 0);

    // Iterasi melalui setiap soal yang dijawab oleh pengguna
    foreach ($semuaJawaban as $jawabanSoal) {
        // Pastikan ada data peringkat di dalam jawaban soal ini
        if (isset($jawabanSoal['rmib_rankings']) && is_array($jawabanSoal['rmib_rankings'])) {
            // Iterasi melalui setiap peringkat (A => 5, B => 1, dst.)
            foreach ($jawabanSoal['rmib_rankings'] as $jobKey => $rank) {
                // Cek apakah kunci (A, B, C, dst.) ada di peta kategori
                if (isset($petaKategori[$jobKey])) {
                    $namaKategori = $petaKategori[$jobKey];
                    // Tambahkan skor peringkat ke total skor kategori yang sesuai
                    $skorKategori[$namaKategori] += (int)$rank;
                }
            }
        }
    }

    // Urutkan kategori berdasarkan total skor dari yang terendah ke tertinggi
    // Skor rendah berarti minat tinggi
    asort($skorKategori);

    return $skorKategori;
}
