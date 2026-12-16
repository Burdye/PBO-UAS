<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/../config/database.php';
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['charset']
            );
            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ] + (getenv('DB_SSL_CA')
                    ? [(defined('Pdo\\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => getenv('DB_SSL_CA')]
                    : [])
            );
            // TiDB tidak mengenali functional dependency seperti MySQL, jadi longgarkan ONLY_FULL_GROUP_BY.
            self::$connection->exec("SET SESSION sql_mode = REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', '')");
        }
        return self::$connection;
    }
}

final class UserRepository
{
    public function __construct(private PDO $db) {}

    public function perawatBisaMelayani(int $nurseId, int $serviceId): bool
    {
        $query = $this->db->prepare(
            'SELECT 1
            FROM perawat n
            JOIN perawat_keahlian pk ON pk.id_perawat = n.id_perawat
            WHERE n.id_perawat = ?
                AND n.status_aktif = 1
                AND pk.id_layanan = ?'
        );
        $query->execute([$nurseId, $serviceId]);

        return (bool) $query->fetchColumn();
    }
    public function byEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT u.*, n.status_aktif AS perawat_aktif
            FROM users u
            LEFT JOIN perawat n ON n.id_user = u.id_user
            WHERE u.email = ?
            LIMIT 1'
        );
        $statement->execute([$email]);

        return $statement->fetch() ?: null;
    }
    public function find(int $id): ?User
    {
        $query = $this->db->prepare(
            'SELECT
                u.*,
                p.id_pasien,
                p.alamat,
                p.riwayat_penyakit,
                p.alergi,
                n.id_perawat,
                n.no_str,
                n.pengalaman_tahun,
                n.status_aktif
            FROM users u
            LEFT JOIN pasien p ON p.id_user = u.id_user
            LEFT JOIN perawat n ON n.id_user = u.id_user
            WHERE u.id_user = ?'
        );
        $query->execute([$id]);
        $row = $query->fetch();

        if (!$row || ($row['role'] === 'perawat' && !(bool) $row['status_aktif'])) {
            return null;
        }

        return match ($row['role']) {
            'pasien' => new Pasien(
                (int) $row['id_user'],
                $row['nama'],
                $row['email'],
                $row['password'],
                $row['no_hp'],
                $row['alamat'] ?? '',
                $row['riwayat_penyakit'],
                $row['alergi']
            ),
            'perawat' => new Perawat(
                (int) $row['id_user'],
                $row['nama'],
                $row['email'],
                $row['password'],
                $row['no_hp'],
                (int) $row['id_perawat'],
                $row['no_str'] ?? '',
                (int) $row['pengalaman_tahun']
            ),
            default => new Admin(
                (int) $row['id_user'],
                $row['nama'],
                $row['email'],
                $row['password'],
                $row['no_hp'],
                'admin'
            ),
        };
    }
    public function daftarPasien(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $user = $this->db->prepare('INSERT INTO users (nama,email,password,no_hp,role) VALUES (?,?,?,?,"pasien")');
            $user->execute([$data['nama'], strtolower($data['email']), password_hash($data['password'], PASSWORD_DEFAULT), $data['no_hp']]);
            $id = (int) $this->db->lastInsertId();
            $patient = $this->db->prepare('INSERT INTO pasien (id_user,alamat,riwayat_penyakit,alergi) VALUES (?,?,?,?)');
            $patient->execute([$id, $data['alamat'], $data['riwayat_penyakit'] ?: null, $data['alergi'] ?: null]);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
    public function daftarPerawat(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $user = $this->db->prepare('INSERT INTO users (nama,email,password,no_hp,role) VALUES (?,?,?,?,"perawat")');
            $user->execute([$data['nama'], strtolower($data['email']), password_hash($data['password'], PASSWORD_DEFAULT), $data['no_hp']]);
            $userId = (int) $this->db->lastInsertId();
            $nurse = $this->db->prepare('INSERT INTO perawat (id_user,no_str,pengalaman_tahun) VALUES (?,?,?)');
            $nurse->execute([$userId, $data['no_str'], $data['pengalaman_tahun']]);
            $nurseId = (int) $this->db->lastInsertId();
            $skill = $this->db->prepare('INSERT INTO perawat_keahlian (id_perawat,id_layanan) VALUES (?,?)');
            foreach ($data['keahlian'] as $serviceId) {
                $skill->execute([$nurseId, (int) $serviceId]);
            }
            $this->db->commit();
            return $nurseId;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
    public function ubahProfilPasien(int $userId, array $data): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE users SET no_hp = ? WHERE id_user = ? AND role = "pasien"'
            )->execute([$data['no_hp'], $userId]);
            $this->db->prepare(
                'UPDATE pasien
                SET alamat = ?, riwayat_penyakit = ?, alergi = ?
                WHERE id_user = ?'
            )->execute([
                $data['alamat'],
                $data['riwayat_penyakit'] ?: null,
                $data['alergi'] ?: null,
                $userId,
            ]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
    public function semuaPerawat(): array
    {
        return $this->db->query(
            'SELECT
                n.id_perawat,
                u.nama,
                u.no_hp,
                n.no_str,
                n.pengalaman_tahun,
                n.status_aktif,
                GROUP_CONCAT(
                    DISTINCT l.nama_layanan
                    ORDER BY l.nama_layanan
                    SEPARATOR ", "
                ) AS keahlian,
                GROUP_CONCAT(
                    DISTINCT l.id_layanan
                    ORDER BY l.id_layanan
                    SEPARATOR ","
                ) AS layanan_ids
            FROM perawat n
            JOIN users u ON u.id_user = n.id_user
            LEFT JOIN perawat_keahlian pk ON pk.id_perawat = n.id_perawat
            LEFT JOIN layanan l ON l.id_layanan = pk.id_layanan
            GROUP BY n.id_perawat
            ORDER BY u.nama'
        )->fetchAll();
    }
    public function togglePerawat(int $nurseId): void
    {
        $lookup = $this->db->prepare('SELECT status_aktif FROM perawat WHERE id_perawat=?');
        $lookup->execute([$nurseId]);
        $active = $lookup->fetchColumn();
        if ($active === false) {
            throw new RuntimeException('Akun perawat tidak ditemukan.');
        }
        if ((bool) $active) {
            $assigned = $this->db->prepare("SELECT COUNT(*) FROM booking WHERE id_perawat=? AND status IN ('dijadwalkan','berlangsung')");
            $assigned->execute([$nurseId]);
            if ((int) $assigned->fetchColumn() > 0) {
                throw new DomainException(
                    'Perawat masih memiliki kunjungan aktif, jadi akunnya belum dapat dinonaktifkan.'
                );
            }
        }
        $this->db->prepare('UPDATE perawat SET status_aktif=NOT status_aktif WHERE id_perawat=?')->execute([$nurseId]);
    }
}

final class ServiceRepository
{
    public function __construct(private PDO $db) {}
    public function all(bool $activeOnly = false): array
    {
        $activeFilter = $activeOnly ? ' WHERE status_aktif = 1' : '';
        $sql = 'SELECT * FROM layanan' . $activeFilter . ' ORDER BY id_layanan';

        return array_map(
            [Layanan::class, 'dariBaris'],
            $this->db->query($sql)->fetchAll()
        );
    }
    public function find(int $id, bool $activeOnly = true): ?Layanan
    {
        $activeFilter = $activeOnly ? ' AND status_aktif = 1' : '';
        $sql = 'SELECT * FROM layanan WHERE id_layanan = ?' . $activeFilter;
        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);
        $row = $statement->fetch();

        return $row ? Layanan::dariBaris($row) : null;
    }
    public function rows(): array
    {
        return $this->db->query('SELECT * FROM layanan ORDER BY id_layanan')->fetchAll();
    }
    public function ubahTarif(int $id, float $tarif, float $tambahan): void
    {
        if ($tarif < 0 || $tambahan < 0) {
            throw new InvalidArgumentException(
                'Tarif dan biaya tambahan tidak boleh bernilai negatif.'
            );
        }

        $query = $this->db->prepare(
            'UPDATE layanan
            SET tarif_dasar = ?, biaya_tambahan = ?
            WHERE id_layanan = ?'
        );
        $query->execute([$tarif, $tambahan, $id]);
    }
    public function toggle(int $id): void
    {
        $this->db->prepare('UPDATE layanan SET status_aktif=NOT status_aktif WHERE id_layanan=?')->execute([$id]);
    }
}

final class BookingRepository
{
    public function __construct(private PDO $db) {}

    public function buat(int $idPasienUser, array $data): int
    {
        $patientQuery = $this->db->prepare(
            'SELECT id_pasien FROM pasien WHERE id_user = ?'
        );
        $patientQuery->execute([$idPasienUser]);
        $patientId = (int) $patientQuery->fetchColumn();

        $serviceQuery = $this->db->prepare(
            'SELECT * FROM layanan WHERE id_layanan = ? AND status_aktif = 1'
        );
        $serviceQuery->execute([(int) $data['id_layanan']]);
        $serviceRow = $serviceQuery->fetch();

        if (!$patientId || !$serviceRow) {
            throw new RuntimeException('Layanan tidak tersedia untuk akun ini.');
        }

        $service = Layanan::dariBaris($serviceRow);
        $unit = (int) $data['jumlah_unit'];
        $preferredNurseId = (int) ($data['preferensi_perawat_id'] ?? 0);

        if ($preferredNurseId > 0) {
            $nurseQuery = $this->db->prepare(
                'SELECT 1
                FROM perawat n
                JOIN perawat_keahlian pk ON pk.id_perawat = n.id_perawat
                WHERE n.id_perawat = ?
                    AND n.status_aktif = 1
                    AND pk.id_layanan = ?'
            );
            $nurseQuery->execute([$preferredNurseId, $service->getId()]);

            if (!$nurseQuery->fetchColumn()) {
                throw new InvalidArgumentException(
                    'Perawat pilihan tidak tersedia untuk layanan ini.'
                );
            }
        }

        if ($unit > 12) {
            throw new InvalidArgumentException('Jumlah unit maksimal 12 per pesanan.');
        }

        if ($unit < $service->getMinimalUnit()) {
            throw new InvalidArgumentException(
                'Jumlah unit belum memenuhi batas minimum layanan.'
            );
        }

        $address = trim((string) ($data['alamat_kunjungan'] ?? ''));
        $complaint = trim((string) ($data['keluhan'] ?? ''));
        if ($address === '' || $complaint === '') {
            throw new InvalidArgumentException(
                'Alamat kunjungan dan keluhan perlu diisi.'
            );
        }

        $total = $service->hitungBiaya($unit, !empty($data['opsi_tambahan']));
        $date = (string) ($data['tanggal_kunjungan'] ?? '');
        $time = (string) ($data['jam_mulai'] ?? '');
        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
        $dateErrors = DateTimeImmutable::getLastErrors();
        $hasDateErrors = $dateErrors
            && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

        if (!$start
            || $hasDateErrors
            || $start->format('Y-m-d H:i') !== $date . ' ' . $time
        ) {
            throw new InvalidArgumentException('Tanggal dan waktu kunjungan tidak valid.');
        }

        if ($start < new DateTimeImmutable('+2 hours')) {
            throw new InvalidArgumentException(
                'Jadwal kunjungan perlu dipilih minimal 2 jam dari sekarang.'
            );
        }

        $startTime = $start->format('H:i');
        if ($startTime < '07:00' || $startTime > '19:00') {
            throw new InvalidArgumentException(
                'Pilih jam kunjungan antara pukul 07.00 sampai 19.00.'
            );
        }

        $unitMultiplier = $service->getJenis() === 'pemeriksaan_rutin'
            ? 1
            : max(1, $unit);
        $duration = $service->getDurasiMenit() * $unitMultiplier;
        $end = $start->modify('+' . $duration . ' minutes');

        if ($end->format('Y-m-d') !== $start->format('Y-m-d')) {
            throw new InvalidArgumentException(
                'Durasi layanan harus selesai pada hari yang sama. '
                . 'Pilih waktu mulai lebih awal atau kurangi jumlah unit.'
            );
        }

        $code = 'HC-' . $start->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $insert = $this->db->prepare(
            'INSERT INTO booking (
                kode_booking,
                id_pasien,
                id_layanan,
                preferensi_perawat_id,
                tanggal_kunjungan,
                jam_mulai,
                jam_selesai,
                alamat_kunjungan,
                keluhan,
                jumlah_unit,
                opsi_tambahan,
                total_biaya
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $code,
            $patientId,
            $service->getId(),
            $preferredNurseId > 0 ? $preferredNurseId : null,
            $start->format('Y-m-d'),
            $start->format('H:i:s'),
            $end->format('H:i:s'),
            $data['alamat_kunjungan'],
            $data['keluhan'],
            $unit,
            !empty($data['opsi_tambahan']) ? 1 : 0,
            $total,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function untukPasien(int $userId): array
    {
        return $this->list('b.id_pasien=(SELECT id_pasien FROM pasien WHERE id_user=?)', [$userId]);
    }

    public function untukPerawat(int $nurseId): array
    {
        return $this->list('b.id_perawat=?', [$nurseId]);
    }

    public function semua(): array
    {
        return $this->list('1=1', []);
    }

    private function list(string $where, array $params): array
    {
        $sql = "SELECT
                b.*,
                u.nama AS nama_pasien,
                u.no_hp AS telepon_pasien,
                p.riwayat_penyakit,
                p.alergi,
                l.nama_layanan,
                l.jenis AS jenis_layanan,
                l.satuan,
                n.id_perawat,
                nu.nama AS nama_perawat,
                pnu.nama AS nama_preferensi_perawat,
                c.tindakan,
                c.kondisi_pasien,
                c.saran,
                pay.id_pembayaran,
                pay.metode AS metode_pembayaran,
                pay.status AS status_pembayaran,
                pay.bukti_bayar,
                pay.kode_transaksi,
                r.id_ulasan,
                r.rating_layanan,
                r.rating_perawat,
                r.komentar AS komentar_ulasan
            FROM booking b
            JOIN pasien p ON p.id_pasien = b.id_pasien
            JOIN users u ON u.id_user = p.id_user
            JOIN layanan l ON l.id_layanan = b.id_layanan
            LEFT JOIN perawat n ON n.id_perawat = b.id_perawat
            LEFT JOIN users nu ON nu.id_user = n.id_user
            LEFT JOIN perawat pn ON pn.id_perawat = b.preferensi_perawat_id
            LEFT JOIN users pnu ON pnu.id_user = pn.id_user
            LEFT JOIN catatan_kunjungan c ON c.id_booking = b.id_booking
            LEFT JOIN pembayaran pay ON pay.id_booking = b.id_booking
            LEFT JOIN ulasan r ON r.id_booking = b.id_booking
            WHERE {$where}
            ORDER BY b.tanggal_kunjungan DESC, b.jam_mulai DESC";
        $query = $this->db->prepare($sql);
        $query->execute($params);

        return $query->fetchAll();
    }

    public function cari(int $id): ?array
    {
        $rows = $this->list('b.id_booking=?', [$id]);

        return $rows[0] ?? null;
    }
    public function tugaskan(int $bookingId, int $nurseId): void
    {
        $this->db->beginTransaction();

        try {
            $lock = $this->db->prepare(
                'SELECT id_perawat
                FROM perawat
                WHERE id_perawat = ? AND status_aktif = 1
                FOR UPDATE'
            );
            $lock->execute([$nurseId]);

            if (!$lock->fetchColumn()) {
                throw new DomainException('Perawat yang dipilih sudah tidak aktif.');
            }

            $booking = $this->cari($bookingId);
            if (!$booking || $booking['status'] !== 'menunggu_konfirmasi') {
                throw new DomainException(
                    'Pesanan ini tidak lagi menunggu penugasan.'
                );
            }

            $available = $this->perawatTersedia(
                $nurseId,
                (int) $booking['id_layanan'],
                $booking['tanggal_kunjungan'],
                $booking['jam_mulai'],
                $booking['jam_selesai']
            );
            if (!$available) {
                throw new DomainException(
                    'Perawat tidak sesuai keahlian atau jadwalnya bertabrakan.'
                );
            }

            $update = $this->db->prepare(
                "UPDATE booking
                SET id_perawat = ?, status = 'dijadwalkan'
                WHERE id_booking = ? AND status = 'menunggu_konfirmasi'"
            );
            $update->execute([$nurseId, $bookingId]);

            if ($update->rowCount() !== 1) {
                throw new DomainException(
                    'Pesanan sudah berubah. Muat ulang daftar dan coba lagi.'
                );
            }

            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function perawatTersedia(int $nurseId, int $serviceId, string $date, string $start, string $end): bool
    {
        $skill = $this->db->prepare(
            'SELECT COUNT(*)
            FROM perawat_keahlian
            WHERE id_perawat = ? AND id_layanan = ?'
        );
        $skill->execute([$nurseId, $serviceId]);

        if ((int) $skill->fetchColumn() < 1) {
            return false;
        }

        $overlap = $this->db->prepare(
            "SELECT COUNT(*)
            FROM booking
            WHERE id_perawat = ?
                AND tanggal_kunjungan = ?
                AND status IN ('dijadwalkan', 'berlangsung')
                AND jam_mulai < ?
                AND jam_selesai > ?"
        );
        $overlap->execute([$nurseId, $date, $end, $start]);

        return (int) $overlap->fetchColumn() === 0;
    }

    public function ketersediaanPerawat(
        int $serviceId,
        string $date,
        string $start,
        string $end
    ): array {
        $query = $this->db->prepare(
            "SELECT
                n.id_perawat,
                EXISTS (
                    SELECT 1
                    FROM perawat_keahlian pk
                    WHERE pk.id_perawat = n.id_perawat
                        AND pk.id_layanan = ?
                ) AS sesuai_keahlian,
                EXISTS (
                    SELECT 1
                    FROM booking b
                    WHERE b.id_perawat = n.id_perawat
                        AND b.tanggal_kunjungan = ?
                        AND b.status IN ('dijadwalkan', 'berlangsung')
                        AND b.jam_mulai < ?
                        AND b.jam_selesai > ?
                ) AS jadwal_bentrok
            FROM perawat n
            WHERE n.status_aktif = 1"
        );
        $query->execute([$serviceId, $date, $end, $start]);

        $availability = [];
        foreach ($query->fetchAll() as $row) {
            $hasSkill = (bool) $row['sesuai_keahlian'];
            $hasConflict = (bool) $row['jadwal_bentrok'];
            $availability[(int) $row['id_perawat']] = [
                'has_skill' => $hasSkill,
                'available' => $hasSkill && !$hasConflict,
            ];
        }

        return $availability;
    }

    public function ubahStatus(int $id, string $status): void
    {
        $this->db->beginTransaction();

        try {
            $query = $this->db->prepare(
                'SELECT status FROM booking WHERE id_booking = ? FOR UPDATE'
            );
            $query->execute([$id]);
            $current = $query->fetch();

            if (!$current) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            Booking::fromRow($current)->ubahStatus($status);
            $this->db->prepare(
                'UPDATE booking SET status = ? WHERE id_booking = ?'
            )->execute([$status, $id]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function simpanCatatan(int $id, int $nurseId, CatatanKunjungan $note): void
    {
        $this->db->beginTransaction();

        try {
            $query = $this->db->prepare(
                'SELECT id_perawat, status, tanggal_kunjungan, jam_mulai
                FROM booking
                WHERE id_booking = ?
                FOR UPDATE'
            );
            $query->execute([$id]);
            $booking = $query->fetch();

            if (!$booking
                || (int) $booking['id_perawat'] !== $nurseId
                || $booking['status'] !== 'berlangsung'
            ) {
                throw new DomainException(
                    'Catatan hanya dapat diisi untuk kunjungan yang sedang ditangani.'
                );
            }

            Booking::fromRow($booking)->ubahStatus('selesai');
            $values = $note->toArray();
            $sql = 'INSERT INTO catatan_kunjungan (
                id_booking,
                tindakan,
                kondisi_pasien,
                saran,
                waktu_mulai,
                waktu_selesai
            ) VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                tindakan = VALUES(tindakan),
                kondisi_pasien = VALUES(kondisi_pasien),
                saran = VALUES(saran),
                waktu_selesai = NOW()';
            $this->db->prepare($sql)->execute([
                $id,
                $values['tindakan'],
                $values['kondisi_pasien'],
                $values['saran'],
                $booking['tanggal_kunjungan'] . ' ' . $booking['jam_mulai'],
            ]);
            $this->db->prepare(
                "UPDATE booking
                SET status = 'selesai'
                WHERE id_booking = ? AND status = 'berlangsung'"
            )->execute([$id]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
    public function ringkasan(): array
    {
        return [
            'total' => (int) $this->db->query('SELECT COUNT(*) FROM booking')->fetchColumn(),
            'aktif' => (int) $this->db->query("SELECT COUNT(*) FROM booking WHERE status IN ('menunggu_konfirmasi','dijadwalkan','berlangsung')")->fetchColumn(),
            'selesai' => (int) $this->db->query("SELECT COUNT(*) FROM booking WHERE status='selesai'")->fetchColumn(),
            'pendapatan' => (float) $this->db->query("SELECT COALESCE(SUM(p.jumlah),0) FROM pembayaran p WHERE p.status='lunas'")->fetchColumn(),
        ];
    }
}

final class PaymentRepository
{
    public function __construct(private PDO $db) {}

    public function buat(array $booking, string $method, array $input): void
    {
        $paymentNeedsUpdate = $booking['id_pembayaran']
            && $booking['status_pembayaran'] !== 'ditolak';

        if ($booking['status'] !== 'selesai' || $paymentNeedsUpdate) {
            throw new DomainException(
                'Pembayaran tersedia setelah layanan selesai.'
            );
        }

        $details = Pembayaran::metode($method)->prosesPembayaran($input);

        if ($booking['id_pembayaran']) {
            $query = $this->db->prepare(
                "UPDATE pembayaran
                SET metode = ?,
                    jumlah = ?,
                    bukti_bayar = ?,
                    kode_transaksi = ?,
                    status = 'menunggu',
                    diverifikasi_oleh = NULL,
                    tanggal_bayar = NOW(),
                    tanggal_verifikasi = NULL
                WHERE id_booking = ? AND status = 'ditolak'"
            );
            $query->execute([
                $details['metode'],
                $booking['total_biaya'],
                $details['bukti_bayar'],
                $details['kode_transaksi'],
                $booking['id_booking'],
            ]);
        } else {
            $query = $this->db->prepare(
                'INSERT INTO pembayaran (
                    id_booking,
                    metode,
                    jumlah,
                    bukti_bayar,
                    kode_transaksi,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $query->execute([
                $booking['id_booking'],
                $details['metode'],
                $booking['total_biaya'],
                $details['bukti_bayar'],
                $details['kode_transaksi'],
                $details['status'],
            ]);
        }
    }

    public function verifikasi(int $id, int $userId, bool $approved): void
    {
        $status = $approved ? 'lunas' : 'ditolak';
        $query = $this->db->prepare(
            "UPDATE pembayaran
            SET status = ?, diverifikasi_oleh = ?, tanggal_verifikasi = NOW()
            WHERE id_pembayaran = ?
                AND metode IN ('transfer', 'ewallet')
                AND status = 'menunggu'"
        );
        $query->execute([$status, $userId, $id]);

        if ($query->rowCount() !== 1) {
            throw new DomainException(
                'Pembayaran ini tidak menunggu verifikasi admin.'
            );
        }
    }

    public function konfirmasiTunai(int $bookingId, int $nurseUserId): void
    {
        $query = $this->db->prepare(
            "UPDATE pembayaran pay
            JOIN booking b ON b.id_booking = pay.id_booking
            JOIN perawat n ON n.id_perawat = b.id_perawat
            SET pay.status = 'lunas',
                pay.diverifikasi_oleh = ?,
                pay.tanggal_verifikasi = NOW()
            WHERE pay.id_booking = ?
                AND pay.metode = 'tunai'
                AND pay.status = 'menunggu'
                AND n.id_user = ?"
        );
        $query->execute([$nurseUserId, $bookingId, $nurseUserId]);

        if ($query->rowCount() !== 1) {
            throw new DomainException(
                'Pembayaran tunai belum tersedia untuk dikonfirmasi.'
            );
        }
    }
    public function ulas(int $bookingId, Ulasan $review): void
    {
        $values = $review->toArray();
        $this->db->prepare(
            'INSERT INTO ulasan (
                id_booking,
                rating_layanan,
                rating_perawat,
                komentar
            ) VALUES (?, ?, ?, ?)'
        )->execute([
            $bookingId,
            $values['rating_layanan'],
            $values['rating_perawat'],
            $values['komentar'],
        ]);
    }
}
