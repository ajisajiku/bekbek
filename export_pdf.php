<?php
session_start();

// Periksa apakah pengguna sudah login dan memiliki role yang sesuai
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'klien_institusi') {
    header("Location: login.php");
    exit();
}

require('fpdf/fpdf.php'); // Pastikan path ini benar

// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

$user_id = $_SESSION['user_id'];
$tokens = [];
$error_message = '';

// --- Pengaturan Filter ---
$filter_test_id = $_GET['test_id'] ?? 'all';
$active_status_tab = $_GET['status'] ?? 'all';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Bangun query utama untuk daftar token dengan filter
    $sql = "
        SELECT t.token_code, t.status, ts.nama_tes
        FROM tokens t
        JOIN tests ts ON t.test_id = ts.id
        WHERE t.pembeli_user_id = :user_id
    ";
    $params = ['user_id' => $user_id];

    if (!empty($filter_test_id) && $filter_test_id !== 'all') {
        $sql .= " AND t.test_id = :test_id";
        $params['test_id'] = $filter_test_id;
    }
    if ($active_status_tab !== 'all') {
        $sql .= " AND t.status = :status";
        $params['status'] = $active_status_tab;
    }

    $sql .= " ORDER BY t.tanggal_pembelian DESC";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
    // Handle error, perhaps redirect or display a simple error page
    die("Error generating PDF: " . $error_message);
}

// --- FPDF Generation ---
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Laporan Token',0,1,'C');
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,'Status Filter: ' . ucfirst($active_status_tab),0,1);
$pdf->Cell(0,10,'Jenis Tes Filter: ' . ($filter_test_id === 'all' ? 'Semua Tes' : $filter_test_id),0,1); // This might need to be nama_tes if you want the name

$pdf->Ln(10); // Line break

// Table Header
$pdf->SetFont('Arial','B',10);
$pdf->Cell(60,10,'Kode Token',1);
$pdf->Cell(70,10,'Jenis Tes',1);
$pdf->Cell(40,10,'Status',1);
$pdf->Ln();

// Table Data
$pdf->SetFont('Arial','',10);
foreach ($tokens as $token) {
    $pdf->Cell(60,10, $token['token_code'],1);
    $pdf->Cell(70,10, $token['nama_tes'],1);
    $pdf->Cell(40,10, ucfirst($token['status']),1);
    $pdf->Ln();
}

$pdf->Output('D', 'laporan_token.pdf'); // 'D' for download, 'laporan_token.pdf' is the filename
exit();
?>