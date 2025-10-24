<?php
$page_title = 'Detail Laporan Tes'; // Set page title
session_start();

// --- Fungsi untuk mendapatkan koneksi PDO ---
function getPDOConnection() {
    $db_host = 'localhost';
    $db_name = 'psi';
    $db_user = 'root';
    $db_pass = '';
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Koneksi database gagal: " . $e->getMessage());
    }
}

// --- Fungsi untuk mendapatkan interpretasi skor IQ ---
function getInterpretasiIQ($skor_iq) {
    if ($skor_iq >= 130) return "Very Superior (Sangat Cerdas)";
    if ($skor_iq >= 120) return "Superior (Cerdas)";
    if ($skor_iq >= 110) return "High Average (Di Atas Rata-rata)";
    if ($skor_iq >= 90) return "Average (Rata-rata)";
    if ($skor_iq >= 80) return "Low Average (Di Bawah Rata-rata)";
    if ($skor_iq >= 70) return "Borderline (Ambang Batas)";
    return "Extremely Low (Jauh di Bawah Rata-rata)";
}

// 1. Ambil ID dan inisialisasi variabel
$user_test_id = $_GET['session_id'] ?? null;
$hasil_tes = null;
$user_test_info = null;
$error_message = '';
$pdo = null;

if (!$user_test_id || !is_numeric($user_test_id)) {
    $error_message = "ID hasil tes tidak valid atau tidak ditemukan.";
} else {
    try {
        $pdo = getPDOConnection();
        $stmt = $pdo->prepare("
            SELECT ut.nama_peserta, ut.info_tambahan, ut.tanggal_mulai, ut.tanggal_selesai, ut.tanggal_lahir_peserta, ut.jenis_kelamin_peserta, ht.hasil_json
            FROM user_tests ut
            LEFT JOIN hasil_tes ht ON ut.id = ht.user_test_id
            WHERE ut.id = ?
        ");
        $stmt->execute([$user_test_id]);
        $user_test_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user_test_info) {
            $error_message = "Informasi tes pengguna tidak ditemukan.";
        } elseif (empty($user_test_info['hasil_json'])) {
            $error_message = "Hasil tes untuk ID ini tidak ditemukan atau belum diproses.";
        } else {
            $hasil_tes = json_decode($user_test_info['hasil_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error_message = "Gagal memproses data hasil tes.";
                $hasil_tes = null;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Terjadi kesalahan saat mengambil data hasil tes.";
    }
}

$test_type = ($hasil_tes['test_type'] ?? 'UNKNOWN');

// --- Ambil Deskripsi untuk Tes RMIB ---
$deskripsi_top_3_rmib = [];
$deskripsi_bottom_3_rmib = [];
if ($pdo && $test_type === 'RMIB' && isset($hasil_tes['skor_akhir'])) {
    $rmib_scores = $hasil_tes['skor_akhir'];

    if (!empty($rmib_scores)) {
        // Skor sudah diurutkan oleh analyzer (asort), dari minat tertinggi (skor terendah) ke terendah
        $top_kategori_names = array_slice(array_keys($rmib_scores), 0, 3);
        $bottom_kategori_names = array_slice(array_keys($rmib_scores), -3, 3);
        
        // Balik urutan minat terendah agar ditampilkan dari yang paling tidak disukai
        $bottom_kategori_names = array_reverse($bottom_kategori_names);

        $all_names_to_fetch = array_unique(array_merge($top_kategori_names, $bottom_kategori_names));

        if (!empty($all_names_to_fetch)) {
            try {
                $placeholders = implode(',', array_fill(0, count($all_names_to_fetch), '?'));
                $stmt_desc = $pdo->prepare("SELECT kategori, deskripsi FROM rmib_kategori WHERE kategori IN ($placeholders)");
                $stmt_desc->execute($all_names_to_fetch);
                $fetched_descriptions = $stmt_desc->fetchAll(PDO::FETCH_KEY_PAIR);

                // Buat pemetaan nama kategori yang tidak case-sensitive
                $case_insensitive_descriptions = [];
                foreach ($fetched_descriptions as $key => $value) {
                    $case_insensitive_descriptions[trim(strtolower($key))] = $value;
                }

                // Cocokkan dengan top 3
                foreach ($top_kategori_names as $kategori) {
                    if (isset($case_insensitive_descriptions[strtolower($kategori)])) {
                        $deskripsi_top_3_rmib[] = [
                            'kategori' => $kategori,
                            'deskripsi' => $case_insensitive_descriptions[strtolower($kategori)]
                        ];
                    }
                }
                
                // Cocokkan dengan bottom 3
                foreach ($bottom_kategori_names as $kategori) {
                    if (isset($case_insensitive_descriptions[strtolower($kategori)])) {
                        $deskripsi_bottom_3_rmib[] = [
                            'kategori' => $kategori,
                            'deskripsi' => $case_insensitive_descriptions[strtolower($kategori)]
                        ];
                    }
                }

            } catch (PDOException $e) {
                error_log("Gagal mengambil deskripsi RMIB: " . $e->getMessage());
            }
        }
    }
}


// --- Ambil Deskripsi untuk Tes Gaya Belajar ---
$deskripsi_gaya_belajar = '';
$gaya_belajar_utama = $hasil_tes['gaya_belajar_utama'] ?? null;

if ($pdo && $test_type === 'GAYA_BELAJAR' && $gaya_belajar_utama) {
    $deskripsi_map = [
        'Visual' => 'Gaya belajar visual berfokus pada penglihatan. Individu dengan gaya ini belajar paling baik melalui gambar, diagram, video, dan demonstrasi. Mereka cenderung lebih mudah mengingat apa yang mereka lihat daripada apa yang mereka dengar.',
        'Auditori' => 'Gaya belajar auditori berfokus pada pendengaran. Individu ini belajar paling baik melalui ceramah, diskusi, mendengarkan rekaman, dan mengulang konsep dengan suara keras. Mereka cenderung mengingat apa yang mereka dengar dan diskusikan.',
        'Kinestetik' => 'Gaya belajar kinestetik berfokus pada gerakan dan sentuhan. Individu ini belajar paling baik dengan melakukan, mempraktikkan, dan terlibat langsung dalam aktivitas fisik. Mereka seringkali sulit untuk duduk diam dalam waktu lama dan lebih suka belajar sambil bergerak.',
        'Visual & Auditori' => 'Anda memiliki kombinasi gaya belajar Visual dan Auditori. Anda dapat belajar secara efektif baik melalui materi visual seperti gambar dan diagram, maupun melalui pendengaran seperti ceramah dan diskusi.',
        'Visual & Kinestetik' => 'Anda memiliki kombinasi gaya belajar Visual dan Kinestetik. Anda belajar paling baik dengan melihat demonstrasi atau contoh, lalu langsung mempraktikkannya sendiri.',
        'Auditori & Kinestetik' => 'Anda memiliki kombinasi gaya belajar Auditori dan Kinestetik. Anda cenderung belajar dengan baik saat mendengarkan penjelasan sambil melakukan aktivitas fisik atau mempraktikkan konsepnya.',
        'Seimbang' => 'Anda memiliki keseimbangan antara ketiga gaya belajar (Visual, Auditori, dan Kinestetik). Ini berarti Anda fleksibel dan dapat beradaptasi dengan berbagai metode pengajaran, baik itu visual, pendengaran, maupun praktik langsung.'
    ];

    if (isset($deskripsi_map[$gaya_belajar_utama])) {
        $deskripsi_gaya_belajar = $deskripsi_map[$gaya_belajar_utama];
    } else {
        $deskripsi_gaya_belajar = 'Deskripsi untuk gaya belajar ini belum tersedia.';
    }
}


// --- Ambil Deskripsi untuk Tes Holland ---
$deskripsi_kode_holland = '';
if ($pdo && $test_type === 'HOLLAND' && !empty($hasil_tes['kode_holland'])) {
    try {
        $stmt_holland_desc = $pdo->prepare("SELECT deskripsi FROM holland_interpretations WHERE kode_holland = ?");
        $stmt_holland_desc->execute([$hasil_tes['kode_holland']]);
        $deskripsi_kode_holland = $stmt_holland_desc->fetchColumn();
        if (!$deskripsi_kode_holland) {
            $deskripsi_kode_holland = 'Interpretasi untuk kode ' . htmlspecialchars($hasil_tes['kode_holland']) . ' belum tersedia.';
        }
    } catch (PDOException $e) {
        error_log("Gagal mengambil deskripsi Holland: " . $e->getMessage());
        $deskripsi_kode_holland = 'Terjadi kesalahan saat mengambil interpretasi.';
    }
}

// Memuat template body
require_once __DIR__ . '/template/laporan_body.php';

?>