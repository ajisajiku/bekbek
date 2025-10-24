<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

// Redirect to login if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /PSI/login.php");
    exit();
}


$user_role = $_SESSION['user_role'] ?? 'user';
// Halaman yang menyertakan header ini bisa mendefinisikan $page_title sebelumnya
$page_title = $page_title ?? 'Aplikasi Psikotes';

// Define marquee_text here
$marquee_text = getSiteSetting('marquee_text', $pdo);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - PSI</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/PSI/style.css">
    <style>
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.05);
        }
        main {
            min-height: 80vh;
        }
    </style>
</head>
<body style="<?php echo htmlspecialchars($background_style); ?>">

<!-- Mobile Header (visible on small screens only) - Scrolls with content -->
<?php if ($user_role !== 'admin_eureka'): ?>
<div class="d-lg-none" style="background-color: #f8f9fa; padding: 5px 0; text-align: center; border-bottom: 1px solid #e9ecef;">
  <div class="container-fluid d-flex justify-content-between align-items-center">
    <a class="navbar-brand" href="/PSI/index.php"><img src="/PSI/uploads/logo.jpg" alt="Logo" style="max-height: 30px;"> Meureka untuk anda</a>
    <!-- Placeholder for potential mobile-specific elements if needed -->
  </div>
</div>
<?php endif; ?>

<!-- Mobile Fixed Icon Navigation (visible on small screens only) -->
<?php if ($user_role !== 'admin_eureka'): ?>
<nav id="mobileFixedIconNav" class="navbar navbar-light bg-white fixed-top d-lg-none">
  <div class="container-fluid">
    <div class="d-flex flex-row justify-content-around w-100">
        <?php
        // Define $current_page for user_nav_links.php
        $current_page = basename($_SERVER['PHP_SELF']);
        ob_start(); // Start output buffering
        include __DIR__ . '/user_nav_links.php';
        $mobile_nav_links_html = ob_get_clean(); // Get content and clean buffer

        // Process the HTML to extract icons and links for mobile
        // This is a simplified example and might need more robust parsing
        $dom = new DOMDocument();
        @$dom->loadHTML($mobile_nav_links_html); // @ to suppress warnings for malformed HTML
        $xpath = new DOMXPath($dom);
        $links = $xpath->query('//a');

        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $icon = $xpath->query('.//i', $link)->item(0);
            $active_class = strpos($link->getAttribute('class'), 'active') !== false ? 'active' : '';

            if ($icon) {
                echo '<a href="' . htmlspecialchars($href) . '" class="text-center text-decoration-none px-3 ' . $active_class . '" style="font-size: 0.75em; color: #007bff;">';
                echo '<i class="' . htmlspecialchars($icon->getAttribute('class')) . ' d-block mb-1" style="font-size: 1.5em;"></i>';
                // Optionally add a small label below the icon
                // echo '<span class="d-block">' . htmlspecialchars(trim(str_replace($icon->C14N(), '', $link->nodeValue))) . '</span>';
                echo '</a>';
            }
        }
        ?>
    </div>
  </div>
</nav>
<?php endif; ?>

<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top d-none d-lg-flex">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/PSI/index.php"><img src="/PSI/uploads/logo.jpg" alt="Logo" style="max-height: 40px;"></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($user_role === 'admin_eureka'): ?>
                    <!-- Menu Admin -->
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
                <?php endif; ?>
            </ul>
            <?php
            $marquee_text = getSiteSetting('marquee_text', $pdo);
            if ($marquee_text):
            ?>
            <span class="d-none d-md-block"> <!-- Hide on small screens -->
                <marquee behavior="scroll" direction="left" scrollamount="3" style="color: #007bff; font-weight: bold; width: 800px;"><?php echo htmlspecialchars($marquee_text); ?></marquee>
            </span>
            <?php endif; ?>
            <ul class="navbar-nav">
                 <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php echo htmlspecialchars($_SESSION['user_email'] ?? 'Akun'); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <?php if ($user_role !== 'admin_eureka'): ?>
                            <li><a class="dropdown-item" href="/PSI/dashboard_user.php">Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="/PSI/logout.php">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container mt-4">
    <div class="row"> <!-- Removed justify-content-center -->
        <?php if ($user_role !== 'admin_eureka'): ?>
            <?php include __DIR__ . '/user_sidebar.php'; ?>
        <?php endif; ?>
        <div class="col-lg-9"> <!-- Changed col-lg-10 col-xl-9 to col-lg-9 -->
