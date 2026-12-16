<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

$config = require __DIR__ . '/../config/database.php';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
$pdo = new PDO($dsn, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    + (getenv('DB_SSL_CA') ? [(defined('Pdo\\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => getenv('DB_SSL_CA')] : []));

$typeIndex = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE()
        AND table_name = ?
        AND index_name = ?
        AND non_unique = 0'
);
$typeIndex->execute(['layanan', 'jenis']);
if ((int) $typeIndex->fetchColumn() > 0) {
    $pdo->exec('ALTER TABLE layanan DROP INDEX jenis');
}

$preferenceColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
        AND table_name = ?
        AND column_name = ?'
);
$preferenceColumn->execute(['booking', 'preferensi_perawat_id']);
if ((int) $preferenceColumn->fetchColumn() === 0) {
    $pdo->exec(
        'ALTER TABLE booking
        ADD COLUMN preferensi_perawat_id INT UNSIGNED NULL AFTER id_perawat,
        ADD CONSTRAINT fk_booking_preferensi_perawat
            FOREIGN KEY (preferensi_perawat_id)
            REFERENCES perawat(id_perawat) ON DELETE SET NULL'
    );
}

$services = [
    ['Perawatan Luka', 'perawatan_luka', 'Pembersihan dan penggantian perban untuk luka operasi, diabetes, dan luka lainnya.', 'kunjungan', 175000, 50000, 1, null, 0, 60],
    ['Fisioterapi', 'fisioterapi', 'Terapi gerak terarah untuk pemulihan pascastroke, cedera, otot, dan sendi.', 'sesi', 220000, 0, 1, 5, 10, 60],
    ['Pendampingan Lansia', 'pendampingan_lansia', 'Pendampingan aktivitas harian, makan, mandi, obat, dan mobilitas di rumah.', 'jam', 65000, 0, 4, null, 0, 60],
    ['Pemeriksaan Kesehatan Rutin', 'pemeriksaan_rutin', 'Pemeriksaan tekanan darah, gula darah, kolesterol, dan asam urat.', 'paket', 180000, 90000, 1, null, 0, 45],
    ['Cek Laboratorium di Rumah', 'pemeriksaan_rutin', 'Pengambilan sampel dan pemeriksaan laboratorium dasar di rumah, dengan jadwal yang disepakati.', 'paket', 250000, 0, 1, null, 0, 60],
    ['Perawatan Ibu dan Bayi', 'ibu_bayi', 'Pendampingan ibu pascamelahirkan, perawatan bayi baru lahir, dan edukasi menyusui.', 'kunjungan', 200000, 0, 1, null, 0, 90],
];
$insertService = $pdo->prepare('INSERT IGNORE INTO layanan (nama_layanan, jenis, deskripsi, satuan, tarif_dasar, biaya_tambahan, minimal_unit, min_unit_diskon, persen_diskon, durasi_menit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
foreach ($services as $service) $insertService->execute($service);

$accounts = [
    ['Admin Homecare', 'admin@homecare.test', '081234567890', 'admin', 'admin123'],
    ['Nadia Putri', 'perawat@homecare.test', '081234567891', 'perawat', 'perawat123'],
];
foreach ($accounts as [$name, $email, $phone, $role, $password]) {
    $check = $pdo->prepare('SELECT id_user FROM users WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetchColumn()) continue;
    $create = $pdo->prepare('INSERT INTO users (nama, email, password, no_hp, role) VALUES (?, ?, ?, ?, ?)');
    $create->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $role]);
    $userId = (int) $pdo->lastInsertId();
    if ($role === 'perawat') {
        $pdo->prepare('INSERT INTO perawat (id_user, no_str, pengalaman_tahun) VALUES (?, ?, ?)')->execute([$userId, 'STR-2024-00128', 6]);
        $nurseId = (int) $pdo->lastInsertId();
        $serviceIds = $pdo->query('SELECT id_layanan FROM layanan')->fetchAll(PDO::FETCH_COLUMN);
        $skill = $pdo->prepare('INSERT IGNORE INTO perawat_keahlian (id_perawat, id_layanan) VALUES (?, ?)');
        foreach ($serviceIds as $serviceId) $skill->execute([$nurseId, $serviceId]);
    }
}

$demoNurse = $pdo->prepare(
    'SELECT n.id_perawat
    FROM perawat n
    JOIN users u ON u.id_user = n.id_user
    WHERE u.email = ?'
);
$demoNurse->execute(['perawat@homecare.test']);
$demoNurseId = (int) $demoNurse->fetchColumn();
$labService = $pdo->prepare(
    'SELECT id_layanan FROM layanan WHERE nama_layanan = ?'
);
$labService->execute(['Cek Laboratorium di Rumah']);
$labServiceId = (int) $labService->fetchColumn();

if ($demoNurseId > 0 && $labServiceId > 0) {
    $pdo->prepare(
        'INSERT IGNORE INTO perawat_keahlian (id_perawat, id_layanan)
        VALUES (?, ?)'
    )->execute([$demoNurseId, $labServiceId]);
}

echo "Data awal siap. Admin: admin@homecare.test / admin123. Perawat: perawat@homecare.test / perawat123.\n";
