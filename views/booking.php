<?php if ($role!=='pasien'): ?>
<section class="panel">
    <div class="empty-state"><span><?= svgIcon('briefcase-medical') ?></span><strong>Pemesanan hanya tersedia untuk pasien</strong>
        <p>Gunakan akun pasien untuk membuat jadwal layanan.</p>
    </div>
</section>
<?php else: ?>
<?php
$pendingBooking = $_SESSION['pending_booking'] ?? [];
$earliestBookingStart = (new DateTimeImmutable('now'))->modify('+2 hours +5 minutes');
$openingTime = '07:00';
$closingTime = '19:00';
$earliestHour = $earliestBookingStart->format('H:i');
if ($earliestHour < $openingTime) {
    $earliestBookingStart = $earliestBookingStart->setTime(7, 0);
} elseif ($earliestHour > $closingTime) {
    $earliestBookingStart = $earliestBookingStart->modify('+1 day')->setTime(7, 0);
}
$earliestBookingDate = $earliestBookingStart->format('Y-m-d');
$earliestBookingTime = $earliestBookingStart->format('H:i');
$bookingDate = trim((string) ($pendingBooking['tanggal_kunjungan'] ?? ''));
if ($bookingDate < $earliestBookingDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
    $bookingDate = $earliestBookingDate;
}
$minimumTimeForDate = $bookingDate === $earliestBookingDate ? $earliestBookingTime : $openingTime;
$bookingTime = trim((string) ($pendingBooking['jam_mulai'] ?? ''));
if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $bookingTime)
    || $bookingTime < $minimumTimeForDate
    || $bookingTime > $closingTime
) {
    $bookingTime = $minimumTimeForDate;
}
$preselected = (int) (
    $_GET['service']
    ?? $pendingBooking['id_layanan']
    ?? 0
);
$preferredNurseId = (int) ($pendingBooking['preferensi_perawat_id'] ?? 0);
$initial = null;

foreach ($serviceRows as $row) {
    if ((int) $row['id_layanan'] === $preselected && $row['status_aktif']) {
        $initial = $row;
        break;
    }
}

if (!$initial) {
    foreach ($serviceRows as $row) {
        if ($row['status_aktif']) {
            $initial = $row;
            break;
        }
    }
}
?>
<section class="booking-layout">
    <form method="post" class="panel booking-form" id="booking-form" data-booking-time-zone="Asia/Makassar" data-booking-opening="<?= e($openingTime) ?>" data-booking-closing="<?= e($closingTime) ?>">
        <div class="booking-step"><span>01</span>
            <div><strong>Pilih perawatan</strong><small>Biaya dihitung sesuai aturan layanan.</small>
            </div>
        </div>
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="booking.create"><label class="field">Layanan homecare<select name="id_layanan" id="booking-service" required><?php foreach ($serviceRows as $row): if(!$row['status_aktif'])continue; ?><option value="<?= (int)$row['id_layanan'] ?>" data-type="<?= e($row['jenis']) ?>" data-tariff="<?= e((string)$row['tarif_dasar']) ?>" data-extra="<?= e((string)$row['biaya_tambahan']) ?>" data-min="<?= (int)$row['minimal_unit'] ?>" data-discount-min="<?= (int)($row['min_unit_diskon']??0) ?>" data-discount="<?= e((string)$row['persen_diskon']) ?>" data-description="<?= e($row['deskripsi']) ?>" <?= (int)$row['id_layanan']===(int)($initial['id_layanan']??0)?'selected':'' ?>><?= e($row['nama_layanan']) ?> · <?= money($row['tarif_dasar']) ?>/<?= e($row['satuan']) ?></option><?php endforeach; ?></select></label>
        <div id="service-description" class="service-description">
        </div>
        <label class="field">Preferensi perawat <span class="optional-label">opsional</span>
            <select name="preferensi_perawat_id" id="booking-nurse">
                <option value="">Biarkan admin memilih perawat</option>
                <?php foreach ($nurses as $nurse): if (!$nurse['status_aktif']) continue; ?>
                    <option value="<?= (int) $nurse['id_perawat'] ?>" data-service-ids="<?= e((string) ($nurse['layanan_ids'] ?? '')) ?>" <?= (int) $nurse['id_perawat'] === $preferredNurseId ? 'selected' : '' ?>><?= e($nurse['nama']) ?> · <?= e($nurse['keahlian'] ?: 'Homecare') ?></option>
                <?php endforeach; ?>
            </select>
            <small>Admin akan mengonfirmasi penugasan sesuai jadwal dan keahlian.</small>
        </label>
        <div class="form-grid"><label class="field">Tanggal kunjungan<input type="date" name="tanggal_kunjungan" min="<?= e($earliestBookingDate) ?>" value="<?= e($bookingDate) ?>" required></label><label class="field">Jam mulai<input type="time" name="jam_mulai" min="<?= e($minimumTimeForDate) ?>" max="<?= e($closingTime) ?>" value="<?= e($bookingTime) ?>" required><small data-booking-time-hint>Jadwal minimal 2 jam dari sekarang, pukul 07.00–19.00 WITA.</small></label><label class="field">Jumlah <span class="unit-label">unit</span><input type="number" name="jumlah_unit" id="booking-units" min="1" value="<?= (int) ($pendingBooking['jumlah_unit'] ?? 1) ?>" max="12" required></label><label class="field check-field"><span>Opsi layanan tambahan</span><span class="checkline"><input type="checkbox" name="opsi_tambahan" id="booking-extra" value="1" <?= !empty($pendingBooking['opsi_tambahan']) ? 'checked' : '' ?>><span id="option-label">Pilih jika diperlukan</span></span></label><label class="field field-span">Alamat kunjungan<textarea name="alamat_kunjungan" rows="2" required><?= e($pendingBooking['alamat_kunjungan'] ?? ($user instanceof Pasien ? $user->getAlamat() : '')) ?></textarea></label><label class="field field-span">Keluhan atau kebutuhan perawatan<textarea name="keluhan" rows="3" placeholder="Ceritakan secara singkat kebutuhan kunjungan Anda" required><?= e($pendingBooking['keluhan'] ?? '') ?></textarea></label>
        </div>
        <div class="privacy-note"><?= svgIcon('shield-heart') ?><span><strong>Informasi Anda dijaga.</strong> Data kesehatan hanya dapat dilihat oleh Anda, admin, dan perawat yang ditugaskan.</span>
        </div>
        <button class="button button-primary button-full button-lg" type="submit">Buat pesanan <?= svgIcon('arrow-right') ?></button>
    </form>
    <aside class="booking-summary panel panel-soft">
        <div class="eyebrow">RINGKASAN PESANAN</div>
        <h3 id="summary-service"><?= e($initial['nama_layanan']??'Pilih layanan') ?>
        </h3>
        <p id="summary-description"><?= e($initial['deskripsi']??'Pilih layanan yang Anda butuhkan.') ?>
        </p>
        <div class="separator">
        </div>
        <div class="summary-line"><span>Biaya dasar</span><strong id="summary-base">—</strong>
        </div>
        <div class="summary-line"><span>Jumlah <span class="unit-label">unit</span></span><strong id="summary-units">1</strong>
        </div>
        <div class="summary-line" id="summary-adjustment-row"><span>Penyesuaian</span><strong id="summary-adjustment">—</strong>
        </div>
        <div class="summary-total"><span>Estimasi biaya</span><strong id="summary-total">—</strong>
        </div>
        <div class="summary-footnote">Total akhir mengikuti detail layanan. Admin akan meninjau pesanan dan menugaskan perawat yang sesuai.</div>
        <div class="summary-illustration"><img src="assets/img/illustrations/home-visit.svg" alt="" loading="lazy">
            <div><strong>Perawatan terasa lebih dekat.</strong><small>Langkah demi langkah, bersama tenaga kesehatan.</small>
            </div>
        </div>
    </aside>
</section>
<?php endif; ?>
