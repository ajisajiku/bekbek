<?php
// 1. Selalu mulai session di awal
session_start();

// 2. Hapus semua variabel session
$_SESSION = array(); // Atau bisa juga menggunakan session_unset();

// 3. Hancurkan session
session_destroy();

// 4. Redirect ke halaman login
header("Location: index.php");
exit;
?>
