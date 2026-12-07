<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Makassar');
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
session_start();
require __DIR__ . '/app/Domain.php';
require __DIR__ . '/app/Repositories.php';
require __DIR__ . '/app/helpers.php';

 $appReady = false;
try {
    $db = Database::getConnection();
    $appReady = true;
    $users = new UserRepository($db);
    $services = new ServiceRepository($db);
    $bookings = new BookingRepository($db);
    $payments = new PaymentRepository($db);
    $user = isset($_SESSION['user_id']) ? $users->find((int) $_SESSION['user_id']) : null;
    if (isset($_SESSION['user_id']) && !$user) unset($_SESSION['user_id']);

    if (isset($_GET['action']) && $_GET['action'] === 'evidence' && $user) {
        requireRole($user, 'admin');
        $booking = $bookings->cari((int) ($_GET['id'] ?? 0));
        $filename = $booking['bukti_bayar'] ?? '';
        $path = __DIR__ . '/storage/payments/' . basename($filename);
        if (!$filename || !is_file($path)) { http_response_code(404); exit('Bukti pembayaran tidak ditemukan.'); }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime); header('Content-Disposition: inline; filename="bukti-' . (int) $booking['id_booking'] . '"');
        readfile($path); exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'login') {
            $account = $users->byEmail(strtolower(trim((string) ($_POST['email'] ?? ''))));
            $loginUser = $account ? $users->find((int) $account['id_user']) : null;
            if (!$loginUser || !$loginUser->verifikasiPassword((string) ($_POST['password'] ?? ''))) throw new RuntimeException('Email atau kata sandi belum cocok.');
            session_regenerate_id(true); $_SESSION['user_id'] = (int) $account['id_user']; flash('success', 'Selamat datang kembali, ' . $account['nama'] . '.'); go();
        }
        if ($action === 'register') {
            $name = trim((string) ($_POST['nama'] ?? '')); $email = strtolower(trim((string) ($_POST['email'] ?? ''))); $phone = trim((string) ($_POST['no_hp'] ?? ''));
            $password = (string) ($_POST['password'] ?? ''); $address = trim((string) ($_POST['alamat'] ?? ''));
            if ($name === '' || $address === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) throw new InvalidArgumentException('Lengkapi nama, alamat, email yang valid, dan kata sandi minimal 8 karakter.');
            $id = $users->daftarPasien(['nama' => $name, 'email' => $email, 'no_hp' => $phone, 'password' => $password, 'alamat' => $address, 'riwayat_penyakit' => trim((string) ($_POST['riwayat_penyakit'] ?? '')), 'alergi' => trim((string) ($_POST['alergi'] ?? ''))]);
            session_regenerate_id(true); $_SESSION['user_id'] = $id; flash('success', 'Akun pasien berhasil dibuat.'); go();
        }
        if ($action === 'logout') { if ($user) $user->logout(); session_destroy(); header('Location: index.php'); exit; }
        if (!$user) throw new RuntimeException('Silakan masuk untuk melanjutkan.');

        switch ($action) {
            case 'booking.create':
                requireRole($user, 'pasien');
                $id = $user->buatBooking($_POST, $bookings);
                flash('success', 'Pesanan berhasil dibuat. Admin akan mengatur perawat yang sesuai.'); go('orders');
            case 'booking.cancel':
                requireRole($user, 'pasien');
                $booking = $bookings->cari((int) $_POST['id']);
                $patientRows = $bookings->untukPasien($user->getId());
                $owned = false; foreach ($patientRows as $row) if ((int) $row['id_booking'] === (int) $_POST['id']) $owned = true;
                if (!$booking || !$owned || !$user->batalkanBooking($booking)) throw new DomainException('Pesanan ini tidak dapat dibatalkan.');
                $bookings->ubahStatus((int) $_POST['id'], 'dibatalkan'); flash('success', 'Pesanan dibatalkan.'); go('orders');
            case 'booking.assign':
                requireRole($user, 'admin'); $user->tugaskanPerawat($bookings, (int) $_POST['id_booking'], (int) $_POST['id_perawat']);
                flash('success', 'Perawat berhasil ditugaskan.'); go('orders');
            case 'booking.start':
                requireRole($user, 'perawat'); $booking = $bookings->cari((int) $_POST['id_booking']);
                if (!$booking || (int) $booking['id_perawat'] !== $user->getIdPerawat() || !$user->mulaiKunjungan($booking)) throw new DomainException('Kunjungan ini tidak dapat dimulai.');
                $bookings->ubahStatus((int) $_POST['id_booking'], 'berlangsung'); flash('success', 'Kunjungan dimulai.'); go('orders');
            case 'visit.save':
                requireRole($user, 'perawat');
                $note = new CatatanKunjungan((string) $_POST['tindakan'], (string) $_POST['kondisi_pasien'], (string) ($_POST['saran'] ?? ''));
                $user->isiCatatan((int) $_POST['id_booking'], $note, $bookings); flash('success', 'Catatan tersimpan dan kunjungan selesai.'); go('orders');
            case 'payment.submit':
                requireRole($user, 'pasien'); $booking = $bookings->cari((int) $_POST['id_booking']);
                $patientRows = $bookings->untukPasien($user->getId()); $owned = false; foreach ($patientRows as $row) if ((int) $row['id_booking'] === (int) $_POST['id_booking']) $owned = true;
                if (!$booking || !$owned) throw new RuntimeException('Pesanan tidak ditemukan.');
                $method = (string) $_POST['metode']; $proof = uploadedEvidence($_FILES['bukti_bayar'] ?? []); $transaction = trim((string) ($_POST['kode_transaksi'] ?? ''));
                if ($method === 'transfer' && !$proof) throw new InvalidArgumentException('Tambahkan bukti transfer.');
                if ($method === 'ewallet' && !$proof && $transaction === '') throw new InvalidArgumentException('Tambahkan bukti atau kode transaksi e-wallet.');
                $payments->buat($booking, $method, ['bukti_bayar' => $proof, 'kode_transaksi' => $transaction]); flash('success', 'Informasi pembayaran dikirim untuk diproses.'); go('orders');
            case 'payment.verify':
                requireRole($user, 'admin'); $user->verifikasiPembayaran($payments, (int) $_POST['id_pembayaran'], ($_POST['keputusan'] ?? '') === 'terima'); flash('success', 'Status pembayaran diperbarui.'); go('orders');
            case 'payment.cash':
                requireRole($user, 'perawat'); $user->konfirmasiPembayaranTunai($payments, (int) $_POST['id_booking']); flash('success', 'Pembayaran tunai dikonfirmasi.'); go('orders');
            case 'review.submit':
                requireRole($user, 'pasien'); $booking = $bookings->cari((int) $_POST['id_booking']);
                $patientRows = $bookings->untukPasien($user->getId()); $owned = false; foreach ($patientRows as $row) if ((int) $row['id_booking'] === (int) $_POST['id_booking']) $owned = true;
                if (!$booking || !$owned) throw new RuntimeException('Pesanan tidak ditemukan.');
                $review = $user->beriUlasan($booking, (int) $_POST['rating_layanan'], (int) $_POST['rating_perawat'], (string) ($_POST['komentar'] ?? ''));
                $payments->ulas((int) $_POST['id_booking'], $review); flash('success', 'Terima kasih atas ulasan Anda.'); go('orders');
            case 'service.update':
                requireRole($user, 'admin'); $user->kelolaLayanan($services, (int) $_POST['id_layanan'], (float) $_POST['tarif_dasar'], (float) $_POST['biaya_tambahan']); flash('success', 'Tarif layanan diperbarui.'); go('services');
            case 'service.toggle':
                requireRole($user, 'admin'); $services->toggle((int) $_POST['id_layanan']); flash('success', 'Status layanan diperbarui.'); go('services');
            case 'nurse.create':
                requireRole($user, 'admin'); $skills = array_map('intval', $_POST['keahlian'] ?? []);
                if (count($skills) === 0 || strlen((string) $_POST['password']) < 8) throw new InvalidArgumentException('Pilih minimal satu keahlian dan gunakan kata sandi minimal 8 karakter.');
                $users->daftarPerawat(['nama' => trim((string) $_POST['nama']), 'email' => trim((string) $_POST['email']), 'no_hp' => trim((string) $_POST['no_hp']), 'password' => (string) $_POST['password'], 'no_str' => trim((string) $_POST['no_str']), 'pengalaman_tahun' => max(0, (int) $_POST['pengalaman_tahun']), 'keahlian' => $skills]);
                flash('success', 'Akun perawat berhasil dibuat.'); go('staff');
            case 'nurse.toggle':
                requireRole($user, 'admin'); $user->kelolaPerawat($users, (int) $_POST['id_perawat']); flash('success', 'Status akun perawat diperbarui.'); go('staff');
            case 'profile.update':
                requireRole($user, 'pasien');
                if (trim((string) $_POST['alamat']) === '' || trim((string) $_POST['no_hp']) === '') throw new InvalidArgumentException('Nomor HP dan alamat utama wajib diisi.');
                $users->ubahProfilPasien($user->getId(), ['no_hp'=>trim((string)$_POST['no_hp']),'alamat'=>trim((string)$_POST['alamat']),'riwayat_penyakit'=>trim((string)($_POST['riwayat_penyakit']??'')),'alergi'=>trim((string)($_POST['alergi']??''))]);
                flash('success', 'Profil kesehatan diperbarui.'); go('profile');
            default: throw new RuntimeException('Aksi tidak dikenali.');
        }
    }

    $page = (string) ($_GET['page'] ?? ($user ? 'dashboard' : 'home'));
    if (!$user && !in_array($page, ['home', 'login', 'register'], true)) $page = 'login';
    if ($user && in_array($page, ['home', 'login', 'register'], true)) $page = 'dashboard';
    $servicesList = $services->all($user?->getRole() !== 'admin');
    $serviceRows = $services->rows();
    $allBookings = [];
    if ($user) $allBookings = match ($user->getRole()) { 'pasien' => $user->lihatRiwayat($bookings), 'perawat' => $user->lihatTugas($bookings), default => $bookings->semua() };
    $summary = $user instanceof Admin ? $user->lihatRekap($bookings) : [];
    $dashboardView = $user?->tampilkanDashboard();
    $nurses = $user?->getRole() === 'admin' ? $users->semuaPerawat() : [];
    $flashMessage = takeFlash();
    require __DIR__ . '/views/layout.php';
} catch (Throwable $error) {
    $duplicate = $error instanceof PDOException && ($error->getCode() === '23000' || (int) ($error->errorInfo[1] ?? 0) === 1062);
    http_response_code(!$appReady ? 503 : 400);
    $message = !$appReady ? 'Database belum siap. Impor database/schema.sql, lalu jalankan php database/seed.php.' : ($duplicate ? 'Alamat email sudah digunakan. Gunakan email lain.' : ($error instanceof PDOException ? 'Data belum dapat disimpan. Periksa kembali isian dan konfigurasi database.' : $error->getMessage()));
    require __DIR__ . '/views/error.php';
}
