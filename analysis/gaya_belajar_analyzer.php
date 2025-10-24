<?php
// analysis/gaya_belajar_analyzer.php

/**
 * Menganalisis jawaban tes Gaya Belajar untuk menentukan gaya belajar utama.
 *
 * @param PDO $pdo Objek koneksi PDO (tidak digunakan langsung dalam analisis ini, tapi untuk konsistensi).
 * @param array $jawaban_pengguna Array jawaban dari pengguna. Format: [['question_id' => 1, 'jawaban' => 'A'], ...]
 * @param int $user_test_id ID dari user_tests (tidak digunakan di sini, tapi ada untuk konsistensi).
 * @return array Hasil analisis. Contoh: ['gaya_belajar_utama' => 'Visual', 'skor' => ['Visual'=>10, 'Auditori'=>8, 'Kinestetik'=>7]]
 */
function analyze(PDO $pdo, $jawaban_pengguna, $user_test_id)
{
    // Inisialisasi skor untuk setiap gaya belajar
    $skor = [
