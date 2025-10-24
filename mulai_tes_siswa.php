<?php
$page_title = 'Mulai Tes Siswa';
require_once 'template/header.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Tidak ada pengecekan login di sini karena ini mungkin digunakan oleh siswa yang tidak memiliki akun
// Namun, jika Anda ingin membatasi akses, tambahkan pengecekan session di sini.

$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);

?>

        <div class="mulai-tes-siswa-card">
        <h2>Mulai Tes Siswa</h2>

        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="proses_tes_siswa.php" method="POST">
            <div class="form-group">
                <label for="nama_peserta">Nama Lengkap:</label>
                <input type="text" id="nama_peserta" name="nama_peserta" required>
            </div>
            
            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir:</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
            </div>
            
            <div class="form-group">
                <label>Jenis Kelamin:</label><br>
                <input type="radio" id="laki_laki" name="jenis_kelamin" value="Laki-laki" required>
                <label for="laki_laki">Laki-laki</label><br>
                <input type="radio" id="perempuan" name="jenis_kelamin" value="Perempuan">
                <label for="perempuan">Perempuan</label>
            </div>
            
            <div class="form-group">
                <label for="info_tambahan">Info Tambahan (misalnya Kelas):</label>
                <input type="text" id="info_tambahan" name="info_tambahan">
            </div>
            
            <div class="form-group">
                <label for="kode_token">Kode Token:</label>
                <input type="text" id="kode_token" name="kode_token" required>
            </div>
            
            <div class="button-group">
                <button type="submit">Mulai Tes</button>
            </div>
        </form>
</div>

<?php
require_once 'template/footer.php';
?>