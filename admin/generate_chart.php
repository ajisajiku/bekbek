<?php
// admin/generate_chart.php

// Pastikan hanya diakses dari server atau dengan otorisasi yang tepat
// Untuk tujuan demo, kita tidak melakukan otorisasi penuh di sini,
// tapi dalam produksi, ini harus dilindungi.

// Sertakan pChart library
// Asumsi pChart berada di direktori root proyek, misalnya C:\xampp\htdocs\PSI\pchart
require_once '../../pchart/class/pData.class.php';
require_once '../../pchart/class/pDraw.class.php';
require_once '../../pchart/class/pImage.class.php';

// Fungsi untuk membersihkan nama file agar aman
function sanitize_filename($filename) {
    $filename = preg_replace('/[^a-z0-9_\-.]/', '', strtolower($filename));
    return $filename;
}

// Ambil parameter dari request
$chartType = $_GET['type'] ?? 'bar'; // bar, pie
$chartTitle = $_GET['title'] ?? 'Chart';
$dataLabels = json_decode($_GET['labels'] ?? '[]', true);
$dataValues = json_decode($_GET['values'] ?? '[]', true);
$sortOrder = $_GET['sort'] ?? 'none'; // asc, desc
$filename = sanitize_filename($_GET['filename'] ?? 'chart') . '_' . uniqid() . '.png';
$outputPath = '../../uploads/charts/' . $filename; // Simpan di folder uploads/charts

// Pastikan folder uploads/charts ada
if (!is_dir('../../uploads/charts/')) {
    mkdir('../../uploads/charts/', 0777, true);
}

// Buat objek pData
$MyData = new pData();
$MyData->addPoints($dataValues, "Skor");
$MyData->setAxisName(0, "Skor");
$MyData->addPoints($dataLabels, "Labels");
$MyData->setAbscissa("Labels");

// Urutkan data jika diminta
if ($sortOrder === 'asc') {
    $MyData->sortPoints(0, SORT_ASC, 0);
} elseif ($sortOrder === 'desc') {
    $MyData->sortPoints(0, SORT_DESC, 0);
}

// Buat objek pImage
$myPicture = new pImage(700, 230, $MyData);
$myPicture->setFontProperties(array("FontName"=>"../../pchart/fonts/Forgotte.ttf","FontSize"=>9,"R"=>0,"G"=>0,"B"=>0));
$myPicture->setGraphArea(60,40,670,190);
$myPicture->drawGradientArea(60,40,670,190,DIRECTION_HORIZONTAL,array("StartR"=>240,"StartG"=>240,"StartB"=>240,"EndR"=>180,"EndG"=>180,"EndB"=>180,"Alpha"=>100));
$myPicture->drawRectangle(60,40,670,190,array("R"=>0,"G"=>0,"B"=>0));

$myPicture->drawText(350,25,iconv('UTF-8', 'windows-1252', $chartTitle),array("FontSize"=>11,"Align"=>TEXT_POS_TOPMIDDLE));

$myPicture->setShadow(TRUE,array("X"=>1,"Y"=>1,"R"=>50,"G"=>50,"B"=>50,"Alpha"=>20));

// Gambar chart
$myPicture->drawScale(array("DrawSubTicks"=>TRUE,"Mode"=>SCALE_MODE_START0));
$myPicture->setShadow(FALSE);
$myPicture->autoMarginRatio = 0.5;

$myPicture->drawBarChart(array("DisplayValues"=>TRUE,"DisplayColor"=>DISPLAY_AUTO,"Rounded"=>TRUE,"Surrounding"=>30));

// Render the picture (save to file)
$myPicture->render($outputPath);

// Output the relative path to the image
echo '../uploads/charts/' . $filename;

?>
