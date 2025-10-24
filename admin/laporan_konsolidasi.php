<?php
session_start();
include '../config.php';

// Periksa apakah pengguna sudah login dan merupakan admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header('Location: proses_login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Konsolidasi</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        #user-search-results {
            border: 1px solid #ccc;
            max-height: 200px;
            overflow-y: auto;
            position: absolute;
            background-color: white;
            width: calc(100% - 22px);
        }
        #user-search-results div {
            padding: 8px;
            cursor: pointer;
        }
        #user-search-results div:hover {
            background-color: #f0f0f0;
        }
        .test-selection-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .test-selection-table th, .test-selection-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .test-selection-table th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Laporan Konsolidasi</h1>
        <p>Fitur ini memungkinkan Anda untuk menggabungkan beberapa hasil tes dari seorang pengguna ke dalam satu laporan PDF.</p>

        <div class="card">
            <h2>1. Pilih Pengguna</h2>
            <div>
                <select id="select-user" class="form-control">
                    <option value="">-- Pilih Pengguna --</option>
                </select>
            </div>
        </div>

        <div class="card" id="test-selection-section" style="display:none;">
            <h2>2. Pilih Tes untuk Digabungkan</h2>
            <form id="consolidation-form" action="export_konsolidasi_pdf.php" method="POST" target="_blank">
                <input type="hidden" name="user_id" id="selected-user-id">
                <div id="test-list-container">
                    <p>Pilih seorang pengguna untuk melihat daftar tes yang telah diselesaikan.</p>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 20px;">Buat Laporan Gabungan (PDF)</button>
            </form>
        </div>
    </div>

    <script src="laporan_konsolidasi.js"></script>
</body>
</html>
