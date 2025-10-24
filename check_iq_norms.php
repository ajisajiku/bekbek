<?php
// --- Konfigurasi Database ---
$db_host = 'localhost';
$db_name = 'psi';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Daftar isi tabel iq_norms:\n";
    echo "---------------------------------\n";
    $stmt = $pdo->query("SELECT id, jumlah_benar, rentang_umur, skor_iq FROM iq_norms ORDER BY rentang_umur, jumlah_benar ASC");
    $norms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($norms) {
        foreach ($norms as $norm) {
            echo "ID: " . $norm['id'] . " | Jumlah Benar: " . $norm['jumlah_benar'] . " | Rentang Umur: " . $norm['rentang_umur'] . " | Skor IQ: " . $norm['skor_iq'] . "\n";
        }
    } else {
        echo "Tabel iq_norms kosong.\n";
    }
    echo "---------------------------------\n";

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage() . "\n");
}
?>