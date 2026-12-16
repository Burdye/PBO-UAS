<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function initial(string $name): string
{
    $first = function_exists('mb_substr')
        ? mb_substr($name, 0, 1)
        : substr($name, 0, 1);

    return function_exists('mb_strtoupper')
        ? mb_strtoupper($first)
        : strtoupper($first);
}

function money(float|int|string $value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function verifyCsrf(): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($sessionToken, $submittedToken)) {
        throw new RuntimeException(
            'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.'
        );
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function takeFlash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

function go(string $page = 'dashboard'): never
{
    header('Location: index.php?page=' . urlencode($page));
    exit;
}

function statusLabel(string $status): string
{
    return match ($status) {
        'menunggu_konfirmasi' => 'Menunggu konfirmasi',
        'dijadwalkan' => 'Dijadwalkan',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'menunggu' => 'Menunggu verifikasi',
        'lunas' => 'Lunas',
        'ditolak' => 'Perlu diperbarui',
        default => ucfirst($status),
    };
}

function statusClass(string $status): string
{
    return match ($status) {
        'selesai', 'lunas' => 'success',
        'berlangsung', 'dijadwalkan' => 'info',
        'menunggu_konfirmasi', 'menunggu' => 'warning',
        'dibatalkan', 'ditolak' => 'muted',
        default => 'muted',
    };
}

function svgIcon(string $name, string $class = ''): string
{
    $iconNames = [
        'activity', 'arrow-left', 'arrow-right', 'arrow-up-right', 'baby',
        'bandage', 'bell', 'briefcase-medical', 'calendar', 'check',
        'check-circle', 'chevron-down', 'chevron-left', 'chevron-right',
        'circle-help', 'clipboard', 'clipboard-check', 'clipboard-heart',
        'clock', 'cross', 'dashboard', 'file-text', 'filter', 'hand-heart',
        'heart', 'heart-pulse', 'home', 'hospital', 'leaf', 'lock', 'log-out',
        'mail', 'map-pin', 'menu', 'nurse', 'pill', 'plus', 'search',
        'shield-check', 'shield-heart', 'sparkles', 'star', 'stethoscope',
        'syringe', 'user-round', 'users-round', 'wallet', 'wheelchair',
        'chart', 'thermometer', 'phone', 'eye', 'x',
    ];

    if (!in_array($name, $iconNames, true)) {
        $name = 'heart-pulse';
    }

    $className = trim('icon-svg ' . $class);

    return '<svg viewBox="0 0 24 24" class="' . e($className) . '" aria-hidden="true" focusable="false">'
        . '<use href="assets/img/lucide-icons.svg#' . $name . '"></use>'
        . '</svg>';
}

function serviceIcon(string $type): string
{
    $icon = match ($type) {
        'perawatan_luka' => 'bandage',
        'fisioterapi' => 'activity',
        'pendampingan_lansia' => 'heart',
        'pemeriksaan_rutin' => 'thermometer',
        'ibu_bayi' => 'baby',
        default => 'heart-pulse',
    };

    return svgIcon($icon, 'service-icon-svg');
}

function serviceImage(string $type): string
{
    $photos = [
        'perawatan_luka' => 'homecare-04-perawatan-pasien-tirah-baring.png',
        'fisioterapi' => 'homecare-05-pendampingan-lansia.png',
        'pendampingan_lansia' => 'homecare-02-perawatan-lansia.png',
        'pemeriksaan_rutin' => 'homecare-01-pemeriksaan-pasien.png',
        'ibu_bayi' => 'homecare-03-pemeriksaan-anak.png',
    ];

    return 'assets/img/homecare/' . ($photos[$type] ?? 'homecare-05-pendampingan-lansia.png');
}

function formatDate(string $date): string
{
    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
    $value = new DateTimeImmutable($date);

    return $value->format('d') . ' '
        . $months[(int) $value->format('n')] . ' '
        . $value->format('Y');
}

function dayLabel(DateTimeImmutable $date): string
{
    $days = [
        'Minggu',
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
    ];

    return $days[(int) $date->format('w')];
}

function requireRole(User $user, string ...$roles): void
{
    if (!in_array($user->getRole(), $roles, true)) {
        throw new RuntimeException('Akses untuk bagian ini tidak tersedia.');
    }
}

function uploadedEvidence(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($error !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Bukti pembayaran maksimal 5 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('Bukti harus berupa JPG, PNG, atau PDF.');
    }

    $directory = paymentStorageDir();
    if (!is_dir($directory)
        && !mkdir($directory, 0750, true)
        && !is_dir($directory)
    ) {
        throw new RuntimeException('Folder bukti pembayaran tidak dapat disiapkan.');
    }

    $filename = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Bukti pembayaran gagal disimpan.');
    }

    return $filename;
}

function paymentStorageDir(): string
{
    // shortcut: on Vercel /tmp is per-instance and wiped, so proofs can vanish; move to Blob/S3 if payments matter.
    return getenv('VERCEL')
        ? sys_get_temp_dir() . '/payments'
        : __DIR__ . '/../storage/payments';
}

final class DbSessionHandler implements SessionHandlerInterface
{
    public function __construct(private PDO $db) {}

    public function open(string $path, string $name): bool { return true; }

    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $stmt = $this->db->prepare('SELECT data FROM sessions WHERE id = ?');
        $stmt->execute([$id]);
        return (string) ($stmt->fetchColumn() ?: '');
    }

    public function write(string $id, string $data): bool
    {
        return $this->db->prepare(
            'REPLACE INTO sessions (id, data, updated_at) VALUES (?, ?, ?)'
        )->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        return $this->db->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->db->prepare('DELETE FROM sessions WHERE updated_at < ?');
        $stmt->execute([time() - $max_lifetime]);
        return $stmt->rowCount();
    }
}
