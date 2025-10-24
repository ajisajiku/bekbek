### Panduan Menambahkan Jenis Tes Baru

Menambahkan jenis tes baru (misalnya "Tes Kepribadian") melibatkan perubahan di beberapa file kunci. Ikuti langkah-langkah ini secara berurutan.

#### File Kunci yang Perlu Diperhatikan:
-   **Admin:** `form_soal.php`, `simpan_soal.php`
-   **Frontend:** `app.js`
-   **Backend (Processing):** `save_test_progress.php`, `proses_hasil_tes.php`
-   **Backend (Analysis):** folder `analysis/`
-   **Tampilan Hasil:** `laporan_tes.php`, `laporan_detail.php` (atau file laporan baru)

---

#### Langkah 1: Persiapan Database & Admin

1.  **Buat Tes Baru di Admin**:
    *   Masuk sebagai admin, pergi ke "Kelola Tes" dan buat tes baru (misal: "Tes Kepribadian").
    *   **PENTING**: Saat membuat tes, Anda akan melihat kolom `analyzer_script`. Isi ini dengan nama file PHP yang **akan Anda buat nanti** untuk menganalisis tes ini. Contoh: `kepribadian_analyzer.php`.
    *   Buat juga "Subtes" untuk tes baru ini.

2.  **Cek Struktur Jawaban**:
    *   Pikirkan bagaimana jawaban untuk tes baru ini akan disimpan.
    *   Apakah hanya jawaban benar/salah (seperti tes IQ)? Anda tidak perlu mengubah database.
    *   Apakah menggunakan skor (seperti Gaya Belajar)? Anda bisa menggunakan kolom `score_value` yang sudah ada di tabel `user_answers`.
    *   Jika formatnya benar-benar baru (misal: jawaban teks bebas yang panjang), Anda mungkin perlu `ALTER TABLE user_answers` untuk menambah kolom baru.

#### Langkah 2: Sesuaikan Form Input Soal

Tujuan: Agar admin bisa menginput soal untuk tes baru dengan benar.

1.  **Buka `admin/form_soal.php`**:
    *   Cari blok `<?php if ($test_type === 'IQ'): ?>`.
    *   Tambahkan blok `elseif` baru untuk tes Anda. Contoh: `elseif ($test_type === 'KEPRIBADIAN')`.
    *   Di dalam blok ini, buat HTML untuk form input jawaban yang sesuai dengan tes baru Anda. Jika tidak perlu input jawaban dari admin (seperti Gaya Belajar), cukup tampilkan pesan informatif.

2.  **Buka `admin/simpan_soal.php`**:
    *   Jika tes baru Anda memerlukan input jawaban khusus dari admin, Anda mungkin perlu menyesuaikan skrip ini agar bisa menyimpannya. Jika tidak (seperti Gaya Belajar), Anda tidak perlu melakukan apa-apa di sini.

#### Langkah 3: Sesuaikan Tampilan Pengerjaan Tes

Tujuan: Agar pengguna bisa mengerjakan tes baru dengan antarmuka yang benar.

1.  **Buka `app.js`**:
    *   Cari baris `const isGayaBelajar = ...`. Tambahkan deteksi untuk tes baru Anda. Contoh: `const isKepribadian = subtes.nama_tes && subtes.nama_tes.toLowerCase().includes('kepribadian');`
    *   **Di fungsi `tampilkanKonten()`**: Tambahkan blok `if (isKepribadian)` untuk membuat HTML pilihan jawaban yang akan dilihat pengguna.
    *   **Di fungsi `catatJawaban()`**: Tambahkan blok `if (isKepribadian)` untuk merekam jawaban pengguna dengan format yang benar (apakah itu `answer_ids` atau `score`, atau format baru lainnya).

#### Langkah 4: Sesuaikan Penyimpanan Progres

Tujuan: Memastikan jawaban dari `app.js` tersimpan ke database saat tes berjalan.

1.  **Buka `save_test_progress.php`**:
    *   Cari blok `foreach ($all_answers as $jawaban)`.
    *   Di dalamnya, tambahkan logika untuk mengenali format jawaban tes baru Anda dan menyimpannya ke tabel `user_answers` dengan benar. Anda bisa meniru blok `if (isset($jawaban['score']))` yang sudah ada.

#### Langkah 5: Buat Logika Analisis

Tujuan: Memproses semua jawaban di akhir tes untuk menghasilkan laporan.

1.  **Buat File Analyzer Baru**:
    *   Di dalam folder `analysis/`, buat file PHP baru yang namanya sama persis dengan yang Anda masukkan di Langkah 1 (misal: `kepribadian_analyzer.php`).
    *   Di dalam file ini, buat satu fungsi utama bernama `function analyze($data_untuk_analyzer, $session_id)`.
    *   Isi fungsi ini dengan logika untuk menghitung skor/hasil akhir berdasarkan data jawaban yang diterima. Fungsi ini harus mengembalikan sebuah array (contoh: `['tipe_kepribadian' => 'Introvert', 'skor_extraversion' => 20]`).

2.  **Buka `proses_hasil_tes.php`**:
    *   Cari baris `const is_gaya_belajar = ...`. Tambahkan deteksi untuk tes baru Anda.
    *   Tambahkan blok `if` baru yang mengambil data dari `user_answers` sesuai format tes baru Anda, lalu siapkan array `$data_untuk_analyzer` untuk dikirim ke fungsi `analyze` Anda.

#### Langkah 6: Tampilkan Laporan Hasil

Tujuan: Agar pengguna bisa melihat hasil akhirnya.

1.  **Buka `laporan_tes.php`**:
    *   Cari blok `<?php ... $detail_link = ... ?>`.
    *   Tambahkan `elseif` untuk tes baru Anda dan arahkan `$detail_link` ke file PHP yang akan menampilkan laporan (misal: `laporan_kepribadian.php`).

2.  **Buat File Laporan Baru**:
    *   Buat file `laporan_kepribadian.php` (atau nama apa pun yang Anda tentukan).
    *   Anda bisa meniru `laporan_detail.php`. Skrip ini akan mengambil hasil analisis dari tabel `hasil_tes` dan menampilkannya dalam format HTML yang Anda inginkan.

---
