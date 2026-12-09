<?php
declare(strict_types=1);

abstract class User
{
    public function __construct(
        protected int $id,
        protected string $nama,
        protected string $email,
        private string $passwordHash,
        protected string $noHp,
        protected string $role,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getNoHp(): string
    {
        return $this->noHp;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function verifikasiPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
    }
    abstract public function tampilkanDashboard(): string;
}

final class Pasien extends User
{
    public function __construct(
        int $id,
        string $nama,
        string $email,
        string $passwordHash,
        string $noHp,
        private string $alamat,
        private ?string $riwayatPenyakit = null,
        private ?string $alergi = null,
    ) {
        parent::__construct($id, $nama, $email, $passwordHash, $noHp, 'pasien');
    }

    public function tampilkanDashboard(): string
    {
        return 'dashboard-pasien';
    }

    public function getAlamat(): string
    {
        return $this->alamat;
    }

    public function getDataKesehatan(): array
    {
        return [
            'riwayat_penyakit' => $this->riwayatPenyakit,
            'alergi' => $this->alergi,
        ];
    }

    public function buatBooking(array $data, BookingRepository $bookings): int
    {
        return $bookings->buat($this->id, $data);
    }

    public function lihatRiwayat(BookingRepository $bookings): array
    {
        return $bookings->untukPasien($this->id);
    }

    public function batalkanBooking(array $booking): bool
    {
        return Booking::fromRow($booking)->bisaDibatalkan();
    }

    public function beriUlasan(
        array $booking,
        int $layanan,
        int $perawat,
        string $komentar
    ): Ulasan
    {
        return new Ulasan($booking, $layanan, $perawat, $komentar);
    }
}

final class Perawat extends User
{
    public function __construct(
        int $id,
        string $nama,
        string $email,
        string $passwordHash,
        string $noHp,
        private int $idPerawat,
        private string $noStr,
        private int $pengalamanTahun,
        private array $keahlian = [],
    ) {
        parent::__construct($id, $nama, $email, $passwordHash, $noHp, 'perawat');
    }

    public function tampilkanDashboard(): string
    {
        return 'dashboard-perawat';
    }

    public function getIdPerawat(): int
    {
        return $this->idPerawat;
    }

    public function getKeahlian(): array
    {
        return $this->keahlian;
    }

    public function lihatTugas(BookingRepository $bookings): array
    {
        return $bookings->untukPerawat($this->idPerawat);
    }

    public function cekJadwalKosong(
        BookingRepository $bookings,
        int $layanan,
        string $tanggal,
        string $mulai,
        string $selesai
    ): bool
    {
        return $bookings->perawatTersedia($this->idPerawat, $layanan, $tanggal, $mulai, $selesai);
    }

    public function mulaiKunjungan(array $booking): bool
    {
        return Booking::fromRow($booking)->bolehBerubahKe('berlangsung');
    }

    public function selesaikanKunjungan(array $booking): bool
    {
        return Booking::fromRow($booking)->bolehBerubahKe('selesai');
    }

    public function isiCatatan(
        int $idBooking,
        CatatanKunjungan $catatan,
        BookingRepository $bookings
    ): void
    {
        $bookings->simpanCatatan($idBooking, $this->idPerawat, $catatan);
    }

    public function konfirmasiPembayaranTunai(
        PaymentRepository $payments,
        int $idBooking
    ): void
    {
        $payments->konfirmasiTunai($idBooking, $this->id);
    }
}

final class Admin extends User
{
    public function tampilkanDashboard(): string
    {
        return 'dashboard-admin';
    }

    public function kelolaLayanan(
        ServiceRepository $services,
        int $id,
        float $tarif,
        float $tambahan
    ): void
    {
        $services->ubahTarif($id, $tarif, $tambahan);
    }

    public function kelolaPerawat(UserRepository $users, int $idPerawat): void
    {
        $users->togglePerawat($idPerawat);
    }

    public function tugaskanPerawat(
        BookingRepository $bookings,
        int $idBooking,
        int $idPerawat
    ): void
    {
        $bookings->tugaskan($idBooking, $idPerawat);
    }

    public function verifikasiPembayaran(
        PaymentRepository $payments,
        int $id,
        bool $diterima
    ): void
    {
        $payments->verifikasi($id, $this->id, $diterima);
    }

    public function lihatRekap(BookingRepository $bookings): array
    {
        return $bookings->ringkasan();
    }
}

abstract class Layanan
{
    public function __construct(protected array $data) {}

    public function getId(): int
    {
        return (int) $this->data['id_layanan'];
    }

    public function getNama(): string
    {
        return $this->data['nama_layanan'];
    }

    public function getJenis(): string
    {
        return $this->data['jenis'];
    }

    public function getDeskripsi(): string
    {
        return $this->data['deskripsi'];
    }

    public function getTarif(): float
    {
        return (float) $this->data['tarif_dasar'];
    }

    public function getTambahan(): float
    {
        return (float) $this->data['biaya_tambahan'];
    }

    public function getSatuan(): string
    {
        return $this->data['satuan'];
    }

    public function getMinimalUnit(): int
    {
        return (int) $this->data['minimal_unit'];
    }

    public function getDurasiMenit(): int
    {
        return (int) $this->data['durasi_menit'];
    }

    public function getMinimumDiskon(): int
    {
        return (int) ($this->data['min_unit_diskon'] ?? 0);
    }

    public function getPersenDiskon(): float
    {
        return (float) ($this->data['persen_diskon'] ?? 0);
    }

    public function aktif(): bool
    {
        return (bool) $this->data['status_aktif'];
    }

    abstract public function hitungBiaya(int $unit, bool $opsiTambahan): float;

    public static function dariBaris(array $data): Layanan
    {
        return match ($data['jenis']) {
            'perawatan_luka' => new PerawatanLuka($data),
            'fisioterapi' => new Fisioterapi($data),
            'pendampingan_lansia' => new PendampinganLansia($data),
            'pemeriksaan_rutin' => new PemeriksaanRutin($data),
            default => new PerawatanIbuBayi($data),
        };
    }
}

final class PerawatanLuka extends Layanan
{
    public function hitungBiaya(int $unit, bool $opsiTambahan): float
    {
        return $this->getTarif() * $unit + ($opsiTambahan ? $this->getTambahan() : 0);
    }
}
final class Fisioterapi extends Layanan
{
    public function hitungBiaya(int $unit, bool $opsiTambahan): float
    {
        $subtotal = $this->getTarif() * $unit;
        $minimum = (int) ($this->data['min_unit_diskon'] ?? 0);
        if ($unit >= $minimum && $minimum > 0) {
            $discount = (float) $this->data['persen_diskon'] / 100;
            return $subtotal * (1 - $discount);
        }

        return $subtotal;
    }
}
final class PendampinganLansia extends Layanan
{
    public function hitungBiaya(int $unit, bool $opsiTambahan): float
    {
        return $this->getTarif() * max($unit, $this->getMinimalUnit());
    }
}
final class PemeriksaanRutin extends Layanan
{
    public function hitungBiaya(int $unit, bool $opsiTambahan): float
    {
        return $this->getTarif() + ($opsiTambahan ? $this->getTambahan() : 0);
    }
}
final class PerawatanIbuBayi extends Layanan
{
    public function hitungBiaya(int $unit, bool $opsiTambahan): float
    {
        return $this->getTarif() * $unit;
    }
}

final class Booking
{
    private const ALUR = [
        'menunggu_konfirmasi' => ['dijadwalkan', 'dibatalkan'],
        'dijadwalkan' => ['berlangsung', 'dibatalkan'],
        'berlangsung' => ['selesai'],
        'selesai' => [],
        'dibatalkan' => [],
    ];
    private function __construct(private array $data) {}

    public static function fromRow(array $data): self
    {
        return new self($data);
    }

    public function bisaDibatalkan(): bool
    {
        return in_array($this->data['status'], ['menunggu_konfirmasi', 'dijadwalkan'], true);
    }

    public function bolehBerubahKe(string $status): bool
    {
        return in_array($status, self::ALUR[$this->data['status']] ?? [], true);
    }

    public function ubahStatus(string $status): void
    {
        if (!$this->bolehBerubahKe($status)) {
            throw new DomainException('Perubahan status pesanan tidak sesuai alur.');
        }
        $this->data['status'] = $status;
    }
}

interface MetodePembayaran
{
    public function prosesPembayaran(array $input): array;
    public function cekStatus(): string;
}
final class Transfer implements MetodePembayaran
{
    public function prosesPembayaran(array $input): array
    {
        return ['metode' => 'transfer', 'bukti_bayar' => $input['bukti_bayar'] ?? null, 'kode_transaksi' => null, 'status' => 'menunggu'];
    }
    public function cekStatus(): string
    {
        return 'Menunggu verifikasi';
    }
}
final class EWallet implements MetodePembayaran
{
    public function prosesPembayaran(array $input): array
    {
        return ['metode' => 'ewallet', 'bukti_bayar' => $input['bukti_bayar'] ?? null, 'kode_transaksi' => $input['kode_transaksi'] ?? null, 'status' => 'menunggu'];
    }
    public function cekStatus(): string
    {
        return 'Menunggu verifikasi';
    }
}
final class Tunai implements MetodePembayaran
{
    public function prosesPembayaran(array $input): array
    {
        return ['metode' => 'tunai', 'bukti_bayar' => null, 'kode_transaksi' => null, 'status' => 'menunggu'];
    }
    public function cekStatus(): string
    {
        return 'Menunggu konfirmasi perawat';
    }
}

final class Pembayaran
{
    public static function metode(string $jenis): MetodePembayaran
    {
        return match ($jenis) {
            'transfer' => new Transfer(),
            'ewallet' => new EWallet(),
            'tunai' => new Tunai(),
            default => throw new InvalidArgumentException(
                'Metode pembayaran tidak tersedia.'
            ),
        };
    }
}

final class CatatanKunjungan
{
    public function __construct(private string $tindakan, private string $kondisi, private string $saran)
    {
        if (trim($tindakan) === '' || trim($kondisi) === '') {
            throw new InvalidArgumentException(
                'Tindakan dan kondisi pasien wajib diisi.'
            );
        }
    }
    public function toArray(): array
    {
        return [
            'tindakan' => trim($this->tindakan),
            'kondisi_pasien' => trim($this->kondisi),
            'saran' => trim($this->saran) ?: null,
        ];
    }
}

final class Ulasan
{
    public function __construct(private array $booking, private int $ratingLayanan, private int $ratingPerawat, private string $komentar)
    {
        if ($ratingLayanan < 1
            || $ratingLayanan > 5
            || $ratingPerawat < 1
            || $ratingPerawat > 5
        ) {
            throw new InvalidArgumentException('Rating harus bernilai 1 sampai 5.');
        }

        if ($booking['status'] !== 'selesai'
            || ($booking['status_pembayaran'] ?? '') !== 'lunas'
        ) {
            throw new DomainException(
                'Ulasan tersedia setelah layanan selesai dan pembayaran lunas.'
            );
        }
    }
    public function toArray(): array
    {
        return [
            'rating_layanan' => $this->ratingLayanan,
            'rating_perawat' => $this->ratingPerawat,
            'komentar' => trim($this->komentar),
        ];
    }
}
