<?php

// Script sekali pakai untuk membuat hash password admin.

// Password yang ingin di-hash
$plain_password = 'admin123';

// Membuat hash menggunakan algoritma default yang aman
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

// Menampilkan hash. Salin hash ini untuk dimasukkan ke database.
echo "Password Asli: " . $plain_password . "<br>";
echo "Hasil Hash: " . $hashed_password;

?>