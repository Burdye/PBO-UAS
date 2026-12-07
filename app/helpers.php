<?php
declare(strict_types=1);

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function initial(string $name): string
{
    $first = function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1);
    return function_exists('mb_strtoupper') ? mb_strtoupper($first) : strtoupper($first);
}
function money(float|int|string $value): string { return 'Rp ' . number_format((float) $value, 0, ',', '.'); }
function csrfToken(): string { return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)); }
function verifyCsrf(): void
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman dan coba kembali.');
}
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function takeFlash(): ?array { $message = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $message; }
function go(string $page = 'dashboard'): never { header('Location: index.php?page=' . urlencode($page)); exit; }
function statusLabel(string $status): string
{
    return match ($status) { 'menunggu_konfirmasi' => 'Menunggu konfirmasi', 'dijadwalkan' => 'Dijadwalkan', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan', 'menunggu' => 'Menunggu verifikasi', 'lunas' => 'Lunas', 'ditolak' => 'Perlu diperbarui', default => ucfirst($status) };
}
function statusClass(string $status): string
{
    return match ($status) { 'selesai', 'lunas' => 'success', 'berlangsung', 'dijadwalkan' => 'info', 'menunggu_konfirmasi', 'menunggu' => 'warning', 'dibatalkan', 'ditolak' => 'muted', default => 'muted' };
}
function serviceIcon(string $type): string
{
    return match ($type) { 'perawatan_luka' => '✚', 'fisioterapi' => '◌', 'pendampingan_lansia' => '♡', 'pemeriksaan_rutin' => '⌁', default => '✿' };
}
function loremImage(string $seed, int $width = 800, int $height = 560, string $tag = 'homecare'): string
{
    // Picsum seeds can also act as subject words. Arbitrary brand seeds may
    // fall back to an unrelated photo, so prefer the supplied subject tag.
    $subject = $tag !== 'homecare' ? $tag : $seed;
    return 'https://picsum.org/seed/' . rawurlencode($subject) . '/' . $width . '/' . $height . '.webp';
}
function serviceImage(string $type, int $width = 800, int $height = 560): string
{
    $tags = [
        'perawatan_luka' => 'nurse',
        'fisioterapi' => 'therapy',
        'pendampingan_lansia' => 'senior',
        'pemeriksaan_rutin' => 'doctor',
        'ibu_bayi' => 'baby',
    ];
    $subject = $tags[$type] ?? 'healthcare';
    return loremImage($subject, $width, $height, $subject);
}
function formatDate(string $date): string
{
    $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $value = new DateTimeImmutable($date);
    return $value->format('d') . ' ' . $months[(int)$value->format('n')] . ' ' . $value->format('Y');
}
function dayLabel(DateTimeImmutable $date): string
{
    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    return $days[(int)$date->format('w')];
}
function requireRole(User $user, string ...$roles): void
{
    if (!in_array($user->getRole(), $roles, true)) throw new RuntimeException('Akses untuk bagian ini tidak tersedia.');
}
function uploadedEvidence(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 5 * 1024 * 1024) throw new InvalidArgumentException('Bukti pembayaran maksimal 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    if (!isset($extensions[$mime])) throw new InvalidArgumentException('Bukti harus berupa JPG, PNG, atau PDF.');
    $directory = __DIR__ . '/../storage/payments';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new RuntimeException('Folder bukti pembayaran tidak dapat disiapkan.');
    $filename = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) throw new RuntimeException('Bukti pembayaran gagal disimpan.');
    return $filename;
}
