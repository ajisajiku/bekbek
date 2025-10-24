<?php
session_start();

// Jika pengguna sudah login, arahkan ke dashboard yang sesuai
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin_eureka') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: dashboard_user.php");
    }
    exit();
}

// --- Ambil Pengaturan Tampilan dari Database ---
$db_host = 'localhost'; $db_name = 'psi'; $db_user = 'root'; $db_pass = '';
$site_settings = [];
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->query("SELECT setting_name, setting_value FROM site_settings");
    $site_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    error_log("Could not fetch site settings: " . $e->getMessage());
}
$logo_path = $site_settings['logo_path'] ?? null;
$hero_background_url = $site_settings['hero_background_url'] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Psikotes Online Terpercaya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .hero-section {
            background-color: #f8f9fa;
            padding: 5rem 0;
            transition: background-image 0.5s ease-in-out;
        }
        .hero-section.has-bg {
            background-size: cover;
            background-position: center;
            color: white;
        }
        .hero-section.has-bg .display-4, .hero-section.has-bg .lead {
            text-shadow: 0 2px 4px rgba(0,0,0,0.6);
        }
        .hero-section.has-bg .lead { color: rgba(255,255,255,0.9); }
        .hero-section .display-4 { font-weight: 700; }
        .hero-section .lead { max-width: 600px; margin: 1.5rem auto; }
        .feature-icon-1 { display: inline-flex; align-items: center; justify-content: center; width: 4rem; height: 4rem; border-radius: .75rem; }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">
                <?php if ($logo_path && file_exists($logo_path)): ?>
                    <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="Logo" style="max-height: 40px;">
                <?php else: ?>
                    PSI APP
                <?php endif; ?>
            </a>
            <div class="d-flex">
                <a href="login.php" class="btn btn-outline-primary me-2">Login</a>
                <a href="registrasi.php" class="btn btn-primary">Daftar</a>
            </div>
        </div>
    </nav>

    <header class="hero-section text-center <?php if (!empty($hero_background_url)) echo 'has-bg'; ?>" 
            style="<?php if (!empty($hero_background_url)) echo "background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('" . htmlspecialchars($hero_background_url) . "');"; ?>">
        <div class="container py-5">
            <h1 class="display-4">Temukan Potensi Diri Anda</h1>
            <p class="lead">Dapatkan laporan hasil tes psikologi yang mendalam dan akurat secara instan untuk membantu pengembangan karir dan pendidikan Anda.</p>
            <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mt-4">
                <a href="registrasi.php" class="btn btn-primary btn-lg px-4">Daftar Sekarang</a>
                <a href="login.php" class="btn btn-outline-secondary btn-lg px-4">Login</a>
            </div>
        </div>
    </header>

    <section class="container my-5 py-5">
        <div class="row text-center mb-4">
            <div class="col-12">
                <h2 class="display-6">Tes Psikologi Unggulan Kami</h2>
                <p class="lead text-muted">Dirancang oleh para ahli untuk memberikan hasil yang akurat dan bermanfaat.</p>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-4 mb-4"><div class="card text-center h-100 shadow-sm"><div class="card-body p-4">
                <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-4 mt-n4"><i class="bi bi-brain fs-2"></i></div>
                <h5 class="card-title fw-bold">Tes Kecerdasan (IQ)</h5>
                <p class="card-text">Ukur kemampuan kognitif dan potensi intelektual Anda secara komprehensif.</p>
            </div></div></div>
            <div class="col-lg-4 mb-4"><div class="card text-center h-100 shadow-sm"><div class="card-body p-4">
                <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-4 mt-n4"><i class="bi bi-briefcase fs-2"></i></div>
                <h5 class="card-title fw-bold">Tes Minat Bakat (RMIB)</h5>
                <p class="card-text">Temukan area minat yang paling sesuai dengan kepribadian Anda untuk panduan karir.</p>
            </div></div></div>
            <div class="col-lg-4 mb-4"><div class="card text-center h-100 shadow-sm"><div class="card-body p-4">
                <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-4 mt-n4"><i class="bi bi-palette fs-2"></i></div>
                <h5 class="card-title fw-bold">Tes Gaya Belajar</h5>
                <p class="card-text">Pahami cara belajar Anda yang paling efektif: Visual, Auditori, atau Kinestetik.</p>
            </div></div></div>
        </div>
    </section>

    <section class="bg-light py-5">
        <div class="container">
            <div class="row text-center mb-5"><div class="col-12">
                <h2 class="display-6">Bagaimana Caranya?</h2>
                <p class="lead text-muted">Hanya dalam 4 langkah mudah untuk menemukan potensi diri Anda.</p>
            </div></div>
            <div class="row mt-4 g-4">
                <div class="col-md-3"><div class="text-center">
                    <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-3"><i class="bi bi-person-plus fs-2"></i></div>
                    <h5 class="fw-bold">1. Daftar Akun</h5>
                    <p class="text-muted px-3">Buat akun Anda dalam sekejap untuk memulai.</p>
                </div></div>
                <div class="col-md-3"><div class="text-center">
                    <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-3"><i class="bi bi-cart-check fs-2"></i></div>
                    <h5 class="fw-bold">2. Beli Token</h5>
                    <p class="text-muted px-3">Pilih tes yang Anda butuhkan dan lakukan pembayaran.</p>
                </div></div>
                <div class="col-md-3"><div class="text-center">
                    <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-3"><i class="bi bi-pencil-square fs-2"></i></div>
                    <h5 class="fw-bold">3. Kerjakan Tes</h5>
                    <p class="text-muted px-3">Ikuti tes secara online di mana saja dan kapan saja.</p>
                </div></div>
                <div class="col-md-3"><div class="text-center">
                    <div class="feature-icon-1 bg-primary bg-gradient text-white rounded-3 mb-3"><i class="bi bi-file-earmark-text fs-2"></i></div>
                    <h5 class="fw-bold">4. Dapatkan Hasil</h5>
                    <p class="text-muted px-3">Lihat laporan komprehensif langsung setelah selesai.</p>
                </div></div>
            </div>
        </div>
    </section>

    <footer class="container text-center mt-5 mb-4 text-muted">
        <hr>
        <p>&copy; <?php echo date('Y'); ?> PSI App. All Rights Reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
