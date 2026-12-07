<?php
$role = $user?->getRole();
$nav = match ($role) {
    'pasien' => [['dashboard','Beranda','⌂'],['services','Layanan','✚'],['booking','Buat pesanan','＋'],['orders','Pesanan saya','▤'],['profile','Profil kesehatan','♡']],
    'perawat' => [['dashboard','Beranda','⌂'],['orders','Tugas kunjungan','▤'],['profile','Profil','♡']],
    'admin' => [['dashboard','Ringkasan','⌂'],['orders','Pesanan & pembayaran','▤'],['services','Layanan','✚'],['staff','Tim perawat','♧'],['reports','Rekap','▥']],
    default => [],
};
$titles = ['dashboard'=>'Beranda','orders'=>$role === 'perawat' ? 'Tugas kunjungan' : ($role === 'admin' ? 'Pesanan & pembayaran' : 'Pesanan saya'),'services'=>'Layanan homecare','booking'=>'Buat pesanan','staff'=>'Tim perawat','reports'=>'Rekap layanan','profile'=>'Profil kesehatan'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf7f9"><title><?= e($titles[$page] ?? 'Carevia Homecare') ?> · Carevia</title>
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
            <?php foreach ($nav as [$href,$label,$icon]): ?>
                <a class="nav-link <?= $page === $href ? 'active' : '' ?>" href="index.php?page=<?= e($href) ?>"><span class="nav-icon"><?= $icon ?></span><?= e($label) ?><?php if ($href === 'orders' && $role === 'perawat'): ?><span class="nav-dot"></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-note"><div class="note-icon">♡</div><strong>Butuh bantuan?</strong><p>Tim kami siap membantu Anda setiap hari.</p><a href="tel:+6281234567890">Hubungi layanan <span>↗</span></a></div>
        <div class="sidebar-user"><div class="avatar"><?= e(initial($user->getNama())) ?></div><div class="user-meta"><strong><?= e($user->getNama()) ?></strong><span><?= e(ucfirst($role)) ?></span></div><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="icon-button" name="action" value="logout" aria-label="Keluar">↪</button></form></div>
    </aside>
    <main class="main-area">
        <header class="topbar"><div><div class="eyebrow"><?= $role === 'admin' ? 'PUSAT OPERASIONAL' : ($role === 'perawat' ? 'RUANG KERJA PERAWAT' : 'LAYANAN KESEHATAN RUMAH') ?></div><h1><?= e($titles[$page] ?? 'Beranda') ?></h1></div><div class="topbar-right"><span class="date-chip">◷ &nbsp;<?= e(dayLabel(new DateTimeImmutable())) ?>, <?= e(formatDate(date('Y-m-d'))) ?></span><div class="avatar avatar-small"><?= e(initial($user->getNama())) ?></div></div></header>
        <div class="content-wrap">
            <?php if ($flashMessage): ?><div class="alert alert-<?= e($flashMessage['type']) ?>"><span><?= $flashMessage['type'] === 'success' ? '✓' : '!' ?></span><?= e($flashMessage['message']) ?><button class="alert-close" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
            <?php
            $view = __DIR__ . '/' . (in_array($page, ['dashboard','orders','services','booking','staff','reports','profile'], true) ? $page : 'dashboard') . '.php';
            require $view;
            ?>
        </div>
        <footer class="app-footer">© <?= date('Y') ?> Carevia Homecare <span>·</span> Merawat dari rumah, dengan sepenuh hati</footer>
    </main>
</div>
<?php else: ?>
    <header class="guest-nav"><?php require __DIR__ . '/partials/brand.php'; ?><nav><a href="index.php?page=home#layanan">Layanan</a><a href="index.php?page=home#tentang">Tentang kami</a><a href="index.php?page=login" class="guest-login">Masuk</a><a href="index.php?page=register" class="button button-primary button-sm">Daftar sebagai pasien <span>→</span></a></nav></header>
    <?php if ($flashMessage): ?><div class="guest-flash"><div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div></div><?php endif; ?>
    <?php require __DIR__ . '/' . (in_array($page, ['home','login','register'], true) ? $page : 'home') . '.php'; ?>
    <footer class="guest-footer">© <?= date('Y') ?> Carevia Homecare <span>·</span> Merawat dari rumah, dengan sepenuh hati</footer>
<?php endif; ?>
<script src="assets/js/app.js"></script>
</body></html>
