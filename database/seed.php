<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

$config = require __DIR__ . '/../config/database.php';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
$pdo = new PDO($dsn, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$services = [
    ['Perawatan Luka', 'perawatan_luka', 'Pembersihan dan penggantian perban untuk luka operasi, diabetes, dan luka lainnya.', 'kunjungan', 175000, 50000, 1, null, 0, 60],
    ['Fisioterapi', 'fisioterapi', 'Terapi gerak terarah untuk pemulihan pascastroke, cedera, otot, dan sendi.', 'sesi', 220000, 0, 1, 5, 10, 60],
    ['Pendampingan Lansia', 'pendampingan_lansia', 'Pendampingan aktivitas harian, makan, mandi, obat, dan mobilitas di rumah.', 'jam', 65000, 0, 4, null, 0, 60],
    ['Pemeriksaan Kesehatan Rutin', 'pemeriksaan_rutin', 'Pemeriksaan tekanan darah, gula darah, kolesterol, dan asam urat.', 'paket', 180000, 90000, 1, null, 0, 45],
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

echo "Data awal siap. Admin: admin@homecare.test / admin123. Perawat: perawat@homecare.test / perawat123.\n";
