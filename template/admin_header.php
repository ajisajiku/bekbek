<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin_eureka') {
    header("Location: /PSI/login.php");
    exit();
}

// Include database connection
require_once __DIR__ . '/../config.php';

// Function to get site setting
function getSiteSetting($setting_name, $pdo) {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_name = ?");
    $stmt->execute([$setting_name]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        return $result['setting_value'];
    }
    return null;
}

$global_background_url = getSiteSetting('background_image_url', $pdo);
$background_style = '';
if ($global_background_url) {
    $background_style = 'background-image: url(\'/PSI/' . htmlspecialchars($global_background_url) . '\'); background-size: cover; background-attachment: fixed; background-position: center center;';
}

$page_title = $page_title ?? 'Admin Dashboard';


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Admin PSI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* body { background-color: #f8f9fa; } */ /* Removed hardcoded background-color */
    </style>
</head>
<body style="<?php echo htmlspecialchars($background_style); ?>">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/PSI/admin/dashboard.php">Admin Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="/PSI/admin/dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/PSI/admin/kelola_tes.php">Kelola Tes</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/PSI/admin/kelola_pengguna.php">Pengguna</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/PSI/admin/laporan_tes_admin.php">Laporan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/PSI/admin/pengaturan_tampilan.php">Pengaturan Tampilan</a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="/PSI/index.php" target="_blank">Lihat Situs</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarAdminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php echo htmlspecialchars($_SESSION['user_email'] ?? 'Admin'); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarAdminDropdown">
                        <li><a class="dropdown-item" href="/PSI/logout.php">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container mt-4">
