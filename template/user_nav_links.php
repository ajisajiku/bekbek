<?php
// This file contains the common navigation links for user sidebar and mobile top nav
// $current_page variable should be defined in the including file

// Ensure $current_page is defined to avoid errors if this file is included directly
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF']);
}
?>
        <a href="/PSI/dashboard_user.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'dashboard_user.php') ? 'active' : ''; ?>">
            <i class="bi bi-speedometer me-2"></i> Dashboard
        </a>
        <a href="/PSI/daftar_tes.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'daftar_tes.php') ? 'active' : ''; ?>">
            <i class="bi bi-journal-text me-2"></i> Daftar Tes
        </a>
        <a href="/PSI/mulai_tes_siswa.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'mulai_tes_siswa.php') ? 'active' : ''; ?>">
            <i class="bi bi-play-circle-fill me-2"></i> Mulai Tes
        </a>
        <a href="/PSI/beli_token.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'beli_token.php' || $current_page == 'halaman_pembelian.php' || $current_page == 'instruksi_pembayaran.php') ? 'active' : ''; ?>">
            <i class="bi bi-credit-card-fill me-2"></i> Beli Token
        </a>
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'klien_institusi'): ?>
        <a href="/PSI/kelola_token.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'kelola_token.php') ? 'active' : ''; ?>">
            <i class="bi bi-key-fill me-2"></i> Kelola Token
        </a>
        <?php else: // Default to individu or if role is not set ?>
        <a href="/PSI/token_saya.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'token_saya.php') ? 'active' : ''; ?>">
            <i class="bi bi-key-fill me-2"></i> Token Saya
        </a>
        <?php endif; ?>
        <a href="/PSI/riwayat_pembelian.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'riwayat_pembelian.php') ? 'active' : ''; ?>">
            <i class="bi bi-clock-history me-2"></i> Riwayat Pembelian
        </a>
        <a href="/PSI/laporan_tes.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'laporan_tes.php' || $current_page == 'laporan_detail.php' || $current_page == 'lihat_hasil.php') ? 'active' : ''; ?>">
            <i class="bi bi-file-earmark-bar-graph-fill me-2"></i> Laporan Tes
        </a>
        <a href="/PSI/logout.php" class="list-group-item list-group-item-action text-danger">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>