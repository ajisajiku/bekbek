<?php
session_start();

// Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

require_once '../config.php'; // Untuk koneksi database
require_once '../fpdf/fpdf.php'; // Library FPDF

// Load analyzer functions
require_once '../analysis/iq_analyzer.php';
require_once '../analysis/rmib_analyzer.php';
require_once '../analysis/holland_analyzer.php';
require_once '../analysis/gaya_belajar_analyzer.php';

// --- Fungsi untuk mendapatkan interpretasi skor IQ (dari lihat_hasil.php) ---
function getInterpretasiIQ($skor_iq) {
    if ($skor_iq === null) return "Tidak dapat diinterpretasikan";
    if ($skor_iq >= 130) return "Very Superior (Sangat Cerdas)";
    if ($skor_iq >= 120) return "Superior (Cerdas)";
    if ($skor_iq >= 110) return "High Average (Di Atas Rata-rata)";
    if ($skor_iq >= 90) return "Average (Rata-rata)";
    if ($skor_iq >= 80) return "Low Average (Di Bawah Rata-rata)";
    if ($skor_iq >= 70) return "Borderline (Ambang Batas)";
    return "Extremely Low (Jauh di Bawah Rata-rata)";
}

// --- Kelas PDF kustom untuk header/footer (opsional, bisa disesuaikan) ---
class PDF extends FPDF
{
    protected $userName;

    function setUserName($name) {
        $this->userName = $name;
    }

    function Header()
    {
        $this->SetFont('Arial','B',12);
        $this->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Laporan Konsolidasi Psikotes'),0,0,'L');
        if ($this->userName) {
            $this->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Klien: ' . $this->userName),0,0,'R');
        }
        $this->Ln(15);
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Halaman ' . $this->PageNo() . '/{nb}'),0,0,'C');
    }

    // Fungsi untuk menambahkan baris baru dengan tinggi tertentu
    function AddLine($height = 5) {
        $this->Ln($height);
    }

    // Fungsi untuk menambahkan judul bagian
    function AddSectionTitle($title) {
        $this->AddPage(); // Setiap bagian tes dimulai di halaman baru
        $this->SetFont('Arial','B',14);
        $this->Cell(0,10,iconv('UTF-8', 'windows-1252', $title),0,1,'L');
        $this->Ln(5);
    }

    // Fungsi untuk menambahkan sub-judul
    function AddSubTitle($title) {
        $this->SetFont('Arial','B',12);
        $this->Cell(0,8,iconv('UTF-8', 'windows-1252', $title),0,1,'L');
        $this->Ln(3);
    }

    // Fungsi untuk menambahkan teks biasa
    function AddText($text, $fontStyle = '', $fontSize = 10, $lineHeight = 6) {
        $this->SetFont('Arial',$fontStyle,$fontSize);
        $this->MultiCell(0,$lineHeight,iconv('UTF-8', 'windows-1252', $text));
        $this->Ln(2);
    }

    // Fungsi untuk menambahkan tabel sederhana
    function AddTable($header, $data, $colWidths) {
        // Header
        $this->SetFont('Arial','B',10);
        foreach($header as $i => $col) {
            $this->Cell($colWidths[$i],7,iconv('UTF-8', 'windows-1252', $col),1,0,'C');
        }
        $this->Ln();

        // Data
        $this->SetFont('Arial','',10);
        foreach($data as $row) {
            foreach($row as $i => $col) {
                $this->Cell($colWidths[$i],6,iconv('UTF-8', 'windows-1252', $col),1,0,'L');
            }
            $this->Ln();
        }
        $this->Ln(5);
    }
}

<?php
session_start();

// Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

require_once '../config.php'; // Untuk koneksi database
require_once '../fpdf/fpdf.php'; // Library FPDF

// Load analyzer functions
require_once '../analysis/iq_analyzer.php';
require_once '../analysis/rmib_analyzer.php';
require_once '../analysis/holland_analyzer.php';
require_once '../analysis/gaya_belajar_analyzer.php';

// --- Fungsi untuk mendapatkan interpretasi skor IQ (dari lihat_hasil.php) ---
function getInterpretasiIQ($skor_iq) {
    if ($skor_iq === null) return "Tidak dapat diinterpretasikan";
    if ($skor_iq >= 130) return "Very Superior (Sangat Cerdas)";
    if ($skor_iq >= 120) return "Superior (Cerdas)";
    if ($skor_iq >= 110) return "High Average (Di Atas Rata-rata)";
    if ($skor_iq >= 90) return "Average (Rata-rata)";
    if ($skor_iq >= 80) return "Low Average (Di Bawah Rata-rata)";
    if ($skor_iq >= 70) return "Borderline (Ambang Batas)";
    return "Extremely Low (Jauh di Bawah Rata-rata)";
}

// --- Kelas PDF kustom untuk header/footer (opsional, bisa disesuaikan) ---
class PDF extends FPDF
{
    protected $userName;
    protected $chartImages = []; // Untuk menyimpan path gambar chart yang dihasilkan

    function setUserName($name) {
        $this->userName = $name;
    }

    function Header()
    {
        $this->SetFont('Arial','B',12);
        $this->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Laporan Konsolidasi Psikotes'),0,0,'L');
        if ($this->userName) {
            $this->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Klien: ' . $this->userName),0,0,'R');
        }
        $this->Ln(15);
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Halaman ' . $this->PageNo() . '/{nb}'),0,0,'C');
    }

    // Fungsi untuk menambahkan baris baru dengan tinggi tertentu
    function AddLine($height = 5) {
        $this->Ln($height);
    }

    // Fungsi untuk menambahkan judul bagian
    function AddSectionTitle($title) {
        $this->AddPage(); // Setiap bagian tes dimulai di halaman baru
        $this->SetFont('Arial','B',14);
        $this->Cell(0,10,iconv('UTF-8', 'windows-1252', $title),0,1,'L');
        $this->Ln(5);
    }

    // Fungsi untuk menambahkan sub-judul
    function AddSubTitle($title) {
        $this->SetFont('Arial','B',12);
        $this->Cell(0,8,iconv('UTF-8', 'windows-1252', $title),0,1,'L');
        $this->Ln(3);
    }

    // Fungsi untuk menambahkan teks biasa
    function AddText($text, $fontStyle = '', $fontSize = 10, $lineHeight = 6) {
        $this->SetFont('Arial',$fontStyle,$fontSize);
        $this->MultiCell(0,$lineHeight,iconv('UTF-8', 'windows-1252', $text));
        $this->Ln(2);
    }

    // Fungsi untuk menambahkan tabel sederhana
    function AddTable($header, $data, $colWidths) {
        // Header
        $this->SetFont('Arial','B',10);
        foreach($header as $i => $col) {
            $this->Cell($colWidths[$i],7,iconv('UTF-8', 'windows-1252', $col),1,0,'C');
        }
        $this->Ln();

        // Data
        $this->SetFont('Arial','',10);
        foreach($data as $row) {
            foreach($row as $i => $col) {
                $this->Cell($colWidths[$i],6,iconv('UTF-8', 'windows-1252', $col),1,0,'L');
            }
            $this->Ln();
        }
        $this->Ln(5);
    }

    // Fungsi untuk menambahkan gambar chart
    function AddChartImage($imagePath) {
        if (file_exists($imagePath)) {
            $this->Image($imagePath, $this->GetX(), $this->GetY(), 180); // Lebar 180mm, tinggi otomatis
            $this->Ln(10);
            $this->chartImages[] = $imagePath; // Simpan path untuk cleanup
        } else {
            $this->AddText("Gagal memuat gambar chart: " . basename($imagePath));
        }
    }

    // Destructor untuk membersihkan gambar chart sementara
    function __destruct() {
        foreach ($this->chartImages as $image) {
            if (file_exists($image)) {
                unlink($image);
            }
        }
    }
}

// --- Helper untuk generate dan embed chart ---
function generateAndEmbedChart($pdf, $chartTitle, $labels, $values, $sortOrder = 'none', $filenamePrefix = 'chart') {
    $chart_url = 'http://localhost/PSI/admin/generate_chart.php?' . http_build_query([
        'title' => $chartTitle,
        'labels' => json_encode(array_values($labels)), // Pastikan labels adalah array numerik
        'values' => json_encode(array_values($values)), // Pastikan values adalah array numerik
        'sort' => $sortOrder,
        'filename' => $filenamePrefix
    ]);

    // Ambil path gambar yang dihasilkan dari generate_chart.php
    $image_relative_path = @file_get_contents($chart_url);

    if ($image_relative_path) {
        // Path absolut untuk FPDF Image()
        $image_absolute_path = __DIR__ . '/' . $image_relative_path;
        $pdf->AddChartImage($image_absolute_path);
    } else {
        $pdf->AddText("Gagal membuat chart untuk: " . $chartTitle);
        error_log("Failed to generate chart from URL: " . $chart_url);
    }
}


// --- Fungsi Render Tes IQ ---
function renderIqTest($pdf, $hasil_data, $user_data, $pdo) {
    $pdf->AddSectionTitle("Hasil Tes IQ");

    $pdf->AddSubTitle("Informasi Tes");
    $pdf->AddText("Tanggal Tes: " . $hasil_data['tanggal_selesai']);
    $pdf->AddText("Nama Tes: " . $hasil_data['nama_tes']);
    $pdf->AddLine();

    if (isset($hasil_data['skor_iq'])) {
        $pdf->AddSubTitle("Skor IQ");
        $pdf->AddText("Skor IQ: " . $hasil_data['skor_iq'], 'B', 12);
        $pdf->AddText("Interpretasi: " . getInterpretasiIQ($hasil_data['skor_iq']), '', 10);
        $pdf->AddLine();

        $pdf->AddSubTitle("Detail Analisis");
        $pdf->AddText("Jumlah Jawaban Benar: " . $hasil_data['jumlah_benar']);
        $pdf->AddText("Total Soal: " . $hasil_data['total_soal']);
        $pdf->AddText("Umur Terdeteksi: " . $hasil_data['umur_terdeteksi_tahun_bulan']);
        $pdf->AddText("Rentang Umur Norma: " . $hasil_data['rentang_umur_terdeteksi']);
    } else {
        $pdf->AddText("Data skor IQ tidak lengkap atau tidak ditemukan.");
    }
    $pdf->AddLine(10);
}

// --- Fungsi Render Tes RMIB ---
function renderRmibTest($pdf, $hasil_data, $pdo) {
    $pdf->AddSectionTitle("Hasil Tes Minat Karir RMIB");

    $pdf->AddSubTitle("Informasi Tes");
    $pdf->AddText("Tanggal Tes: " . $hasil_data['tanggal_selesai']);
    $pdf->AddText("Nama Tes: " . $hasil_data['nama_tes']);
    $pdf->AddLine();

    if (isset($hasil_data['skor_akhir']) && is_array($hasil_data['skor_akhir'])) {
        $pdf->AddSubTitle("Skor Minat Karir");
        $header = ["Kategori Minat", "Skor"];
        $data = [];
        foreach ($hasil_data['skor_akhir'] as $kategori => $skor) {
            $data[] = [$kategori, $skor];
        }
        $pdf->AddTable($header, $data, [80, 30]);

        // --- Generate Chart RMIB ---
        generateAndEmbedChart(
            $pdf,
            "Skor Minat Karir RMIB",
            array_keys($hasil_data['skor_akhir']),
            array_values($hasil_data['skor_akhir']),
            'asc', // RMIB diurutkan ASC karena skor rendah = minat tinggi
            'rmib_chart'
        );
        $pdf->AddLine();


        // Ambil deskripsi untuk 3 kategori teratas dan terbawah
        $deskripsi_top_3_rmib = [];
        $deskripsi_bottom_3_rmib = [];
        $rmib_scores = $hasil_data['skor_akhir'];

        if (!empty($rmib_scores)) {
            // Ambil 3 teratas (skor terendah)
            $top_kategori_names = array_slice(array_keys($rmib_scores), 0, 3);
            // Ambil 3 terbawah (skor tertinggi)
            $bottom_kategori_names = array_slice(array_keys($rmib_scores), -3, 3);
            $bottom_kategori_names = array_reverse($bottom_kategori_names); // Urutkan dari rendah ke tinggi

            $all_names_to_fetch = array_unique(array_merge($top_kategori_names, $bottom_kategori_names));

            if (!empty($all_names_to_fetch)) {
                try {
                    $placeholders = implode(',', array_fill(0, count($all_names_to_fetch), '?'));
                    $stmt_desc = $pdo->prepare("SELECT kategori, deskripsi FROM rmib_kategori WHERE kategori IN ($placeholders)");
                    $stmt_desc->execute($all_names_to_fetch);
                    $fetched_descriptions = $stmt_desc->fetchAll(PDO::FETCH_KEY_PAIR);

                    $case_insensitive_descriptions = [];
                    foreach ($fetched_descriptions as $key => $value) {
                        $case_insensitive_descriptions[trim(strtolower($key))] = $value;
                    }

                    foreach ($top_kategori_names as $kategori) {
                        if (isset($case_insensitive_descriptions[strtolower($kategori)])) {
                            $deskripsi_top_3_rmib[] = ['kategori' => $kategori, 'deskripsi' => $case_insensitive_descriptions[strtolower($kategori)]];
                        }
                    }
                    
                    foreach ($bottom_kategori_names as $kategori) {
                        if (isset($case_insensitive_descriptions[strtolower($kategori)])) {
                            $deskripsi_bottom_3_rmib[] = ['kategori' => $kategori, 'deskripsi' => $case_insensitive_descriptions[strtolower($kategori)]];
                        }
                    }
                } catch (PDOException $e) {
                    error_log("Gagal mengambil deskripsi RMIB: " . $e->getMessage());
                }
            }
        }

        if (!empty($deskripsi_top_3_rmib)) {
            $pdf->AddSubTitle("Minat Karir Utama (Skor Terendah)");
            foreach ($deskripsi_top_3_rmib as $item) {
                $pdf->AddText("-" . $item['kategori'] . ":", 'B');
                $pdf->AddText($item['deskripsi']);
                $pdf->AddLine(2);
            }
        }

        if (!empty($deskripsi_bottom_3_rmib)) {
            $pdf->AddSubTitle("Minat Karir yang Kurang Diminati (Skor Tertinggi)");
            foreach ($deskripsi_bottom_3_rmib as $item) {
                $pdf->AddText("-" . $item['kategori'] . ":", 'B');
                $pdf->AddText($item['deskripsi']);
                $pdf->AddLine(2);
            }
        }

    } else {
        $pdf->AddText("Data skor RMIB tidak lengkap atau tidak ditemukan.");
    }
    $pdf->AddLine(10);
}

// --- Fungsi Render Tes Holland ---
function renderHollandTest($pdf, $hasil_data, $pdo) {
    $pdf->AddSectionTitle("Hasil Tes Minat Karir Holland");

    $pdf->AddSubTitle("Informasi Tes");
    $pdf->AddText("Tanggal Tes: " . $hasil_data['tanggal_selesai']);
    $pdf->AddText("Nama Tes: " . $hasil_data['nama_tes']);
    $pdf->AddLine();

    if (isset($hasil_data['kode_holland']) && isset($hasil_data['skor'])) {
        $pdf->AddSubTitle("Kode Holland");
        $pdf->AddText("Kode Holland Anda adalah: " . $hasil_data['kode_holland'], 'B', 12);
        $pdf->AddLine();

        $pdf->AddSubTitle("Skor Mentah Setiap Tipe");
        $header = ["Tipe", "Skor"];
        $data = [];
        foreach ($hasil_data['skor'] as $tipe => $skor) {
            $data[] = [$tipe, $skor];
        }
        $pdf->AddTable($header, $data, [80, 30]);

        // --- Generate Chart Holland ---
        generateAndEmbedChart(
            $pdf,
            "Skor Tipe Holland",
            array_keys($hasil_data['skor']),
            array_values($hasil_data['skor']),
            'desc', // Holland diurutkan DESC karena skor tinggi = minat tinggi
            'holland_chart'
        );
        $pdf->AddLine();

        // Ambil deskripsi kode Holland
        $deskripsi_kode_holland = '';
        try {
            $stmt_holland_desc = $pdo->prepare("SELECT deskripsi FROM holland_interpretations WHERE kode_holland = ?");
            $stmt_holland_desc->execute([$hasil_data['kode_holland']]);
            $deskripsi_kode_holland = $stmt_holland_desc->fetchColumn();
            if (!$deskripsi_kode_holland) {
                $deskripsi_kode_holland = 'Interpretasi untuk kode ' . $hasil_data['kode_holland'] . ' belum tersedia.';
            }
        } catch (PDOException $e) {
            error_log("Gagal mengambil deskripsi Holland: " . $e->getMessage());
            $deskripsi_kode_holland = 'Terjadi kesalahan saat mengambil interpretasi.';
        }
        $pdf->AddSubTitle("Interpretasi Kode Holland");
        $pdf->AddText($deskripsi_kode_holland);

    } else {
        $pdf->AddText("Data hasil Holland tidak lengkap atau tidak ditemukan.");
    }
    $pdf->AddLine(10);
}

// --- Fungsi Render Tes Gaya Belajar ---
function renderGayaBelajarTest($pdf, $hasil_data) {
    $pdf->AddSectionTitle("Hasil Tes Gaya Belajar");

    $pdf->AddSubTitle("Informasi Tes");
    $pdf->AddText("Tanggal Tes: " . $hasil_data['tanggal_selesai']);
    $pdf->AddText("Nama Tes: " . $hasil_data['nama_tes']);
    $pdf->AddLine();

    if (isset($hasil_data['gaya_belajar_utama']) && isset($hasil_data['skor'])) {
        $pdf->AddSubTitle("Gaya Belajar Utama");
        $pdf->AddText("Gaya belajar utama Anda adalah: " . $hasil_data['gaya_belajar_utama'], 'B', 12);
        $pdf->AddLine();

        $pdf->AddSubTitle("Skor Setiap Gaya Belajar");
        $header = ["Gaya Belajar", "Skor"];
        $data = [];
        foreach ($hasil_data['skor'] as $gaya => $skor) {
            $data[] = [$gaya, $skor];
        }
        $pdf->AddTable($header, $data, [80, 30]);

        // --- Generate Chart Gaya Belajar ---
        generateAndEmbedChart(
            $pdf,
            "Skor Gaya Belajar",
            array_keys($hasil_data['skor']),
            array_values($hasil_data['skor']),
            'desc', // Diurutkan DESC untuk menunjukkan gaya dominan
            'gaya_belajar_chart'
        );
        $pdf->AddLine();

        // Deskripsi Gaya Belajar (dari lihat_hasil.php)
        $deskripsi_map = [
            'Visual' => 'Gaya belajar visual berfokus pada penglihatan. Individu dengan gaya ini belajar paling baik melalui gambar, diagram, video, dan demonstrasi. Mereka cenderung lebih mudah mengingat apa yang mereka lihat daripada apa yang mereka dengar.',
            'Auditori' => 'Gaya belajar auditori berfokus pada pendengaran. Individu ini belajar paling baik melalui ceramah, diskusi, mendengarkan rekaman, dan mengulang konsep dengan suara keras. Mereka cenderung mengingat apa yang mereka dengar dan diskusikan.',
            'Kinestetik' => 'Gaya belajar kinestetik berfokus pada gerakan dan sentuhan. Individu ini belajar paling baik dengan melakukan, mempraktikkan, dan terlibat langsung dalam aktivitas fisik. Mereka seringkali sulit untuk duduk diam dalam waktu lama dan lebih suka belajar sambil bergerak.',
            'Visual & Auditori' => 'Anda memiliki kombinasi gaya belajar Visual dan Auditori. Anda dapat belajar secara efektif baik melalui materi visual seperti gambar dan diagram, maupun melalui pendengaran seperti ceramah dan diskusi.',
            'Visual & Kinestetik' => 'Anda memiliki kombinasi gaya belajar Visual dan Kinestetik. Anda belajar paling baik dengan melihat demonstrasi atau contoh, lalu langsung mempraktikkannya sendiri.',
            'Auditori & Kinestetik' => 'Anda memiliki kombinasi gaya belajar Auditori dan Kinestetik. Anda cenderung belajar dengan baik saat mendengarkan penjelasan sambil melakukan aktivitas fisik atau mempraktikkan konsepnya.',
            'Seimbang' => 'Anda memiliki keseimbangan antara ketiga gaya belajar (Visual, Auditori, dan Kinestetik). Ini berarti Anda fleksibel dan dapat beradaptasi dengan berbagai metode pengajaran, baik itu visual, pendengaran, maupun praktik langsung.'
        ];
        $deskripsi_gaya_belajar = $deskripsi_map[$hasil_data['gaya_belajar_utama']] ?? 'Deskripsi untuk gaya belajar ini belum tersedia.';

        $pdf->AddSubTitle("Deskripsi Gaya Belajar");
        $pdf->AddText($deskripsi_gaya_belajar);

    } else {
        $pdf->AddText("Data hasil Gaya Belajar tidak lengkap atau tidak ditemukan.");
    }
    $pdf->AddLine(10);
}

// --- Main Logic ---

$user_id = $_POST['user_id'] ?? null;
$session_ids = $_POST['session_ids'] ?? [];

if (!$user_id || empty($session_ids)) {
    die("Parameter tidak lengkap.");
}

// Dapatkan koneksi PDO
// Fungsi untuk mendapatkan koneksi PDO (dari lihat_hasil.php)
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
$pdo = getPDOConnection();

// Ambil data pengguna
$stmt_user = $pdo->prepare("SELECT nama, email FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$user_data = $stmt_user->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    die("Pengguna tidak ditemukan.");
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->setUserName($user_data['nama']);
$pdf->AddPage();

$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,iconv('UTF-8', 'windows-1252', 'Laporan Hasil Psikotes Komprehensif'),0,1,'C');
$pdf->Ln(5);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,7,iconv('UTF-8', 'windows-1252', 'Untuk Klien: ' . $user_data['nama']),0,1,'C');
$pdf->Cell(0,7,iconv('UTF-8', 'windows-1252', 'Email: ' . $user_data['email']),0,1,'C');
$pdf->Ln(15);

// Loop melalui setiap session_id yang dipilih
foreach ($session_ids as $session_id) {
    $stmt_test_data = $pdo->prepare("
        SELECT 
            ht.hasil_json, 
            ht.test_id, 
            t.nama_tes, 
            DATE_FORMAT(ut.tanggal_selesai, '%d-%m-%Y %H:%i') AS tanggal_selesai
        FROM 
            hasil_tes ht
        JOIN 
            tes t ON ht.test_id = t.id
        JOIN
            user_tests ut ON ht.user_test_id = ut.id
        WHERE 
            ht.session_id = ? AND ht.user_id = ?
    ");
    $stmt_test_data->execute([$session_id, $user_id]);
    $test_result = $stmt_test_data->fetch(PDO::FETCH_ASSOC);

    if ($test_result && !empty($test_result['hasil_json'])) {
        $hasil_json_decoded = json_decode($test_result['hasil_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Error decoding JSON for session_id $session_id: " . json_last_error_msg());
            continue;
        }

        // Gabungkan info tambahan ke hasil_json_decoded
        $hasil_json_decoded['nama_tes'] = $test_result['nama_tes'];
        $hasil_json_decoded['tanggal_selesai'] = $test_result['tanggal_selesai'];

        // Tentukan jenis tes dan panggil fungsi render yang sesuai
        $test_name_lower = strtolower($test_result['nama_tes']);

        if (strpos($test_name_lower, 'iq') !== false) {
            renderIqTest($pdf, $hasil_json_decoded, $user_data, $pdo);
        } elseif (strpos($test_name_lower, 'rmib') !== false) {
            renderRmibTest($pdf, $hasil_json_decoded, $pdo);
        } elseif (strpos($test_name_lower, 'holland') !== false) {
            renderHollandTest($pdf, $hasil_json_decoded, $pdo);
        } elseif (strpos($test_name_lower, 'gaya belajar') !== false) {
            renderGayaBelajarTest($pdf, $hasil_json_decoded);
        } else {
            // Handle unknown test types or add a generic section
            $pdf->AddSectionTitle("Hasil Tes: " . $test_result['nama_tes']);
            $pdf->AddText("Data hasil untuk tes ini tidak dapat ditampilkan secara spesifik.");
            $pdf->AddText("Session ID: " . $session_id);
            $pdf->AddText("Hasil mentah: " . print_r($hasil_json_decoded, true)); // Debugging
            $pdf->AddLine(10);
        }
    }
}

// Output PDF
$pdf->Output('laporan_gabungan_' . str_replace(' ', '_', $user_data['nama']) . '.pdf', 'D');

$pdo = null; // Tutup koneksi PDO
?>
