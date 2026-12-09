<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carevia · Persiapan aplikasi</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/carevia.svg">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="error-page">
    <div class="error-card">
        <?php require __DIR__ . '/partials/brand.php'; ?>

        <div class="eyebrow error-eyebrow">PERAWATAN DEKAT DI RUMAH</div>
        <h1>Aplikasi belum bisa dibuka</h1>
        <p><?= e($message) ?></p>

        <div class="error-steps">
            <strong>Langkah berikutnya</strong>
            <ol>
                <li>Pastikan MySQL atau MariaDB dari Homebrew sedang berjalan.</li>
                <li>Impor <code>database/schema.sql</code> dengan perintah mysql dari Terminal.</li>
                <li>Atur <code>DB_PASS</code>, lalu jalankan <code>php database/seed.php</code>.</li>
            </ol>
        </div>

        <a href="index.php" class="button button-primary">Coba lagi</a>
    </div>
</body>
</html>
