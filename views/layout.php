<?php
$role = $user?->getRole();

$nav = match ($role) {
    'pasien' => [
        ['dashboard', 'Beranda', 'home'],
        ['services', 'Layanan', 'briefcase-medical'],
        ['booking', 'Buat pesanan', 'calendar'],
        ['orders', 'Pesanan saya', 'clipboard-check'],
        ['profile', 'Profil kesehatan', 'heart-pulse'],
    ],
    'perawat' => [
        ['dashboard', 'Beranda', 'home'],
        ['orders', 'Tugas kunjungan', 'clipboard-check'],
        ['profile', 'Profil', 'user-round'],
    ],
    'admin' => [
        ['dashboard', 'Ringkasan', 'dashboard'],
        ['orders', 'Pesanan & pembayaran', 'clipboard'],
        ['services', 'Layanan', 'briefcase-medical'],
        ['staff', 'Tim perawat', 'users-round'],
        ['reports', 'Rekap', 'chart'],
    ],
    default => [],
};

$titles = [
    'dashboard' => 'Beranda',
    'orders' => $role === 'perawat'
        ? 'Tugas kunjungan'
        : ($role === 'admin' ? 'Pesanan & pembayaran' : 'Pesanan saya'),
    'services' => 'Layanan homecare',
    'booking' => 'Buat pesanan',
    'staff' => 'Tim perawat',
    'reports' => 'Rekap layanan',
    'profile' => 'Profil kesehatan',
];
?>
<!doctype html>
<html lang="id" class="<?= $user ? 'app-document' : ($page === 'home' ? 'home-document' : 'guest-document') ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf7f9">
    <title><?= e($titles[$page] ?? 'Carevia Homecare') ?> · Carevia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="assets/img/carevia.svg">
    <link rel="stylesheet" href="assets/css/app.css">
</head>

<body class="<?= $user ? 'app-body' : 'guest-body' ?>">
    <?php if ($user): ?>
        <div class="app-shell">
            <aside class="sidebar">
                <?php require __DIR__ . '/partials/brand.php'; ?>

                <div class="nav-label">MENU UTAMA</div>
                <nav class="side-nav">
                    <?php foreach ($nav as [$href, $label, $icon]): ?>
                        <a
                            class="nav-link <?= $page === $href ? 'active' : '' ?>"
                            href="index.php?page=<?= e($href) ?>">
                            <span class="nav-icon"><?= svgIcon($icon) ?></span>
                            <?= e($label) ?>
                            <?php if ($href === 'orders' && $role === 'perawat'): ?>
                                <span class="nav-dot"></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="sidebar-note">
                    <div class="note-icon"><?= svgIcon('heart') ?></div>
                    <strong>Butuh bantuan?</strong>
                    <p>Tim kami siap membantu Anda setiap hari.</p>
                    <a href="tel:+6281234567890">
                        Hubungi layanan <?= svgIcon('arrow-up-right') ?>
                    </a>
                </div>

                <div class="sidebar-user">
                    <div class="avatar"><?= e(initial($user->getNama())) ?></div>
                    <div class="user-meta">
                        <strong><?= e($user->getNama()) ?></strong>
                        <span><?= e(ucfirst($role)) ?></span>
                    </div>
                    <form method="post">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>">
                        <button
                            class="icon-button"
                            name="action"
                            value="logout"
                            aria-label="Keluar"><?= svgIcon('log-out') ?></button>
                    </form>
                </div>
            </aside>

            <main class="main-area">
                <header class="topbar">
                    <div>
                        <!-- <div class="eyebrow">
                        <?= $role === 'admin'
                            ? 'PUSAT OPERASIONAL'
                            : ($role === 'perawat'
                                ? 'RUANG KERJA PERAWAT'
                                : 'LAYANAN KESEHATAN RUMAH') ?>
                    </div> -->
                        <h1><?= e($titles[$page] ?? 'Beranda') ?></h1>
                    </div>

                    <div class="topbar-right">
                        <span class="date-chip">
                            <?= svgIcon('clock') ?> <?= e(dayLabel(new DateTimeImmutable())) ?>,
                            <?= e(formatDate(date('Y-m-d'))) ?>
                        </span>
                        <div class="avatar avatar-small">
                            <?= e(initial($user->getNama())) ?>
                        </div>
                    </div>
                </header>

                <div class="content-wrap">
                    <?php if ($flashMessage): ?>
                        <div class="alert alert-<?= e($flashMessage['type']) ?>" data-flash-toast>
                            <span>
                                <?= svgIcon($flashMessage['type'] === 'success' ? 'check-circle' : 'circle-help') ?>
                            </span>
                            <?= e($flashMessage['message']) ?>
                            <button
                                class="alert-close"
                                onclick="this.parentElement.remove()"><?= svgIcon('x') ?></button>
                        </div>
                    <?php endif; ?>

                    <?php
                    $availableViews = [
                        'dashboard',
                        'orders',
                        'services',
                        'booking',
                        'staff',
                        'reports',
                        'profile',
                    ];
                    $viewName = in_array($page, $availableViews, true)
                        ? $page
                        : 'dashboard';
                    require __DIR__ . '/' . $viewName . '.php';
                    ?>
                </div>

                <footer class="app-footer">
                    © <?= date('Y') ?> Carevia Homecare
                    <span>·</span>
                    Merawat dari rumah, dengan sepenuh hati
                </footer>
            </main>
        </div>
    <?php else: ?>
        <header class="guest-nav">
            <?php require __DIR__ . '/partials/brand.php'; ?>
            <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="guest-menu" aria-label="Buka menu navigasi">
                <?= svgIcon('menu') ?>
            </button>
            <nav id="guest-menu" data-guest-menu>
                <a data-nav-link href="index.php?page=home#beranda">Beranda</a>
                <a data-nav-link href="index.php?page=home#layanan">Layanan</a>
                <a data-nav-link href="index.php?page=home#tenaga-medis">Tenaga medis</a>
                <a data-nav-link href="index.php?page=home#cara-kerja">Cara kerja</a>
                <a data-nav-link href="index.php?page=home#galeri-layanan">Galeri</a>
                <a data-nav-link href="index.php?page=home#faq">FAQ</a>
                <a href="index.php?page=login" class="guest-login button button-ghost button-sm" data-auth-open="login">Masuk</a>
                <a
                    href="index.php?page=register"
                    class="button button-primary button-sm"
                    data-booking-open>
                    Pesan layanan <?= svgIcon('arrow-right') ?>
                </a>
            </nav>
        </header>

        <?php if ($flashMessage): ?>
            <div class="guest-flash">
                <div class="alert alert-<?= e($flashMessage['type']) ?>" data-flash-toast>
                    <?= e($flashMessage['message']) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $guestViews = ['home', 'login', 'register'];
        $viewName = in_array($page, $guestViews, true) ? $page : 'home';
        require __DIR__ . '/' . $viewName . '.php';
        ?>

        <footer class="guest-footer">
            <div class="footer-main">
                <div class="footer-brand-column">
                    <?php require __DIR__ . '/partials/brand.php'; ?>
                    <p>Perawatan yang hangat dan lebih mudah dijangkau, langsung dari rumah.</p>
                </div>
                <div class="footer-links">
                    <strong>Jelajahi</strong>
                    <a href="index.php?page=home#layanan">Layanan</a>
                    <a href="index.php?page=home#tenaga-medis">Tenaga medis</a>
                    <a href="index.php?page=home#cara-kerja">Cara kerja</a>
                </div>
                <div class="footer-links">
                    <strong>Informasi</strong>
                    <a href="index.php?page=home#faq">FAQ</a>
                    <button type="button" data-info-open="privacy">Privasi pasien</button>
                    <button type="button" data-info-open="terms">Syarat layanan</button>
                </div>
                <div class="footer-contact">
                    <strong>Info kesehatan keluarga</strong>
                    <p>Catatan singkat seputar perawatan di rumah.</p>
                    <small class="footer-emergency"><strong>Keadaan darurat?</strong> Hubungi layanan darurat setempat atau rumah sakit terdekat.</small>
                    <form class="newsletter-form" data-newsletter-form>
                        <label class="sr-only" for="newsletter-email">Alamat email</label>
                        <input id="newsletter-email" type="email" placeholder="Email Anda" required>
                        <button type="submit" aria-label="Kirim email"><?= svgIcon('arrow-right') ?></button>
                    </form>
                    <small>Formulir langganan merupakan simulasi pada prototipe.</small>
                    <a class="footer-demo-contact" href="index.php?page=login">Kontak admin tersedia setelah masuk</a>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© <?= date('Y') ?> Carevia Homecare</span>
                <span>Merawat dari rumah, dengan sepenuh hati.</span>
            </div>
        </footer>
    <?php endif; ?>

    <div class="care-toast" role="status" aria-live="polite" data-care-toast></div>
    <?php if (!$user && $page === 'home'): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <?php endif; ?>
    <script src="assets/js/app.js"></script>
</body>

</html>