<?php if (!$allBookings): ?>
<section class="panel">
    <div class="empty-state"><img class="empty-state-art" src="assets/img/illustrations/care-plan.svg" alt="Ilustrasi rencana perawatan" loading="lazy"><strong>Belum ada pesanan di sini</strong>
        <p><?= $role==='perawat'?'Tugas kunjungan akan muncul setelah Anda ditugaskan oleh admin.':'Pesanan baru akan tampil di halaman ini.' ?>
        </p>
        <?php if ($role==='pasien'): ?><a class="button button-primary button-sm" href="index.php?page=booking">Buat pesanan</a><?php endif; ?>
    </div>
</section>
<?php endif; ?>
<div class="order-stack">
    <?php foreach ($allBookings as $item): ?>
    <article class="panel order-card">
        <div class="order-head">
            <div class="order-title">
                <div class="list-service-icon list-service-large"><?= serviceIcon($item['jenis_layanan']) ?>
                </div>
                <div>
                    <div class="order-code"><?= e($item['kode_booking']) ?> <span>·</span> <?= e(formatDate($item['tanggal_kunjungan'])) ?>
                    </div>
                    <h3><?= e($item['nama_layanan']) ?>
                    </h3>
                    <p><?= e(substr($item['jam_mulai'],0,5)) ?>–<?= e(substr($item['jam_selesai'],0,5)) ?> · <?= e((string)$item['jumlah_unit']) ?> <?= e($item['satuan']) ?>
                    </p>
                </div>
            </div>
            <span class="badge badge-<?= statusClass($item['status']) ?>"><?= e(statusLabel($item['status'])) ?></span>
        </div>
        <div class="order-info-grid">
            <div><span class="info-label"><?= $role==='pasien'?'PERAWAT':'PASIEN' ?></span><strong><?= e($role==='pasien'?($item['nama_perawat']??'Menunggu penugasan'):$item['nama_pasien']) ?></strong><?php if (!empty($item['nama_preferensi_perawat'])): ?><small>Preferensi pasien: <?= e($item['nama_preferensi_perawat']) ?></small><?php endif; ?><?php if ($role!=='pasien'): ?><small><?= e($item['telepon_pasien']) ?></small><?php endif; ?>
            </div>
            <div><span class="info-label">ALAMAT KUNJUNGAN</span><strong><?= e($item['alamat_kunjungan']) ?></strong>
            </div>
            <div><span class="info-label">ESTIMASI BIAYA</span><strong class="order-total"><?= money($item['total_biaya']) ?></strong>
            </div>
        </div>
        <div class="order-detail"><span class="info-label">KELUHAN / CATATAN KELUARGA</span>
            <p><?= nl2br(e($item['keluhan'])) ?>
            </p>
            <?php if ($role !== 'pasien' && ($item['riwayat_penyakit'] || $item['alergi'])): ?>
            <div class="health-note"><strong>Informasi kesehatan terbatas</strong><span>Riwayat: <?= e($item['riwayat_penyakit'] ?: '—') ?> · Alergi: <?= e($item['alergi'] ?: '—') ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php if ($role==='admin' && $item['status']==='menunggu_konfirmasi'): ?>
        <?php
        $nurseAvailability = $bookings->ketersediaanPerawat(
            (int) $item['id_layanan'],
            $item['tanggal_kunjungan'],
            $item['jam_mulai'],
            $item['jam_selesai']
        );
        $hasAvailableNurse = (bool) array_filter(
            $nurseAvailability,
            static fn (array $availability): bool => $availability['available']
        );
        ?>
        <form method="post" class="order-action assign-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="booking.assign">
            <input type="hidden" name="id_booking" value="<?= (int) $item['id_booking'] ?>">
            <label class="field compact-field">Pilih perawat
                <select name="id_perawat" required>
                    <option value="">Pilih tenaga kesehatan...</option>
                    <?php foreach ($nurses as $nurse): ?>
                        <?php if (!$nurse['status_aktif']) continue; ?>
                        <?php
                        $availability = $nurseAvailability[(int) $nurse['id_perawat']];
                        $hasSkill = $availability['has_skill'];
                        $available = $availability['available'];
                        $preferred = (int) $nurse['id_perawat'] === (int) ($item['preferensi_perawat_id'] ?? 0);
                        ?>
                        <option value="<?= (int) $nurse['id_perawat'] ?>" <?= !$available ? 'disabled' : '' ?> <?= $available && $preferred ? 'selected' : '' ?>><?= e($nurse['nama']) ?> · <?= e($nurse['keahlian'] ?? 'Belum ada keahlian') ?><?= !$hasSkill ? ' — keahlian tidak sesuai' : (!$available ? ' — jadwal bentrok' : '') ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Opsi “jadwal bentrok” dan keahlian yang tidak sesuai tidak dapat dipilih.</small>
            </label>
            <?php if (!$hasAvailableNurse): ?>
                <span class="inline-note">Belum ada perawat dengan keahlian dan jadwal yang sesuai untuk waktu ini.</span>
            <?php endif; ?>
            <button class="button button-primary button-sm" <?= !$hasAvailableNurse ? 'disabled' : '' ?>>Tugaskan perawat <?= svgIcon('arrow-right') ?></button>
        </form>
        <?php endif; ?>
        <?php if ($role==='pasien' && in_array($item['status'],['menunggu_konfirmasi','dijadwalkan'],true)): ?>
        <div class="order-action"><span class="inline-note">Perubahan jadwal? Hubungi tim kami sebelum kunjungan.</span>
            <form method="post" data-confirm="Batalkan pesanan ini?"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="booking.cancel"><input type="hidden" name="id" value="<?= (int)$item['id_booking'] ?>"><button class="button button-ghost-danger button-sm">Batalkan pesanan</button>
            </form>
        </div>
        <?php endif; ?>
        <?php if ($role==='perawat' && $item['status']==='dijadwalkan'): ?>
        <form method="post" class="order-action"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="booking.start"><input type="hidden" name="id_booking" value="<?= (int)$item['id_booking'] ?>"><span class="inline-note">Mulai saat Anda tiba di rumah pasien.</span><button class="button button-primary button-sm">Mulai kunjungan <?= svgIcon('arrow-right') ?></button>
        </form>
        <?php endif; ?>
        <?php if ($role==='perawat' && $item['status']==='berlangsung'): ?>
        <form method="post" class="visit-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="visit.save"><input type="hidden" name="id_booking" value="<?= (int)$item['id_booking'] ?>">
            <div class="eyebrow">CATATAN KUNJUNGAN</div>
            <div class="form-grid"><label class="field">Tindakan yang dilakukan<textarea name="tindakan" rows="2" required></textarea></label><label class="field">Kondisi pasien<textarea name="kondisi_pasien" rows="2" required></textarea></label><label class="field field-span">Saran lanjutan (opsional)<textarea name="saran" rows="2"></textarea></label>
            </div>
            <button class="button button-primary button-sm">Simpan & selesaikan kunjungan <?= svgIcon('check') ?></button>
        </form>
        <?php endif; ?>
        <?php if ($item['tindakan']): ?>
        <div class="saved-note"><span class="metric-icon mint"><?= svgIcon('check-circle') ?></span>
            <div><strong>Catatan kunjungan</strong>
                <p><?= nl2br(e($item['tindakan'])) ?>
                </p>
                <small>Kondisi: <?= e($item['kondisi_pasien']) ?><?= $item['saran'] ? ' · Saran: '.e($item['saran']) : '' ?></small>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($role==='admin' && $item['id_pembayaran']): ?>
        <div class="payment-row">
            <div><span class="info-label">PEMBAYARAN · <?= e(strtoupper($item['metode_pembayaran'])) ?></span><strong><?= money($item['total_biaya']) ?></strong><span class="badge badge-<?= statusClass($item['status_pembayaran']) ?>"><?= e(statusLabel($item['status_pembayaran'])) ?></span><?php if ($item['bukti_bayar']): ?><a class="text-link" href="index.php?action=evidence&id=<?= (int)$item['id_booking'] ?>" target="_blank">Buka bukti pembayaran <?= svgIcon('arrow-up-right') ?></a><?php endif; ?><?php if ($item['kode_transaksi']): ?><small>Kode transaksi: <?= e($item['kode_transaksi']) ?></small><?php endif; ?>
            </div>
            <?php if ($item['status_pembayaran']==='menunggu' && $item['metode_pembayaran']!=='tunai'): ?>
            <div class="button-row">
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="payment.verify"><input type="hidden" name="id_pembayaran" value="<?= (int)$item['id_pembayaran'] ?>"><input type="hidden" name="keputusan" value="tolak"><button class="button button-outline-danger button-sm">Minta diperbarui</button>
                </form>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="payment.verify"><input type="hidden" name="id_pembayaran" value="<?= (int)$item['id_pembayaran'] ?>"><input type="hidden" name="keputusan" value="terima"><button class="button button-primary button-sm">Konfirmasi lunas</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($role==='perawat' && $item['id_pembayaran'] && $item['metode_pembayaran']==='tunai' && $item['status_pembayaran']==='menunggu'): ?>
        <form method="post" class="order-action payment-row"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="payment.cash"><input type="hidden" name="id_booking" value="<?= (int)$item['id_booking'] ?>"><span>Konfirmasi pembayaran tunai dari pasien.</span><button class="button button-primary button-sm">Pembayaran diterima</button>
        </form>
        <?php endif; ?>
        <?php if ($role==='pasien' && $item['id_pembayaran']): ?>
        <div class="payment-row">
            <div><span class="info-label">STATUS PEMBAYARAN · <?= e(strtoupper($item['metode_pembayaran'])) ?></span><strong><?= money($item['total_biaya']) ?></strong><span class="badge badge-<?= statusClass($item['status_pembayaran']) ?>"><?= e(statusLabel($item['status_pembayaran'])) ?></span>
            </div>
            <?php if ($item['status_pembayaran']==='menunggu'): ?><span class="inline-note">Pembayaran sedang ditinjau oleh tim kami.</span><?php elseif ($item['status_pembayaran']==='ditolak'): ?><span class="inline-note">Mohon kirim ulang informasi pembayaran.</span><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($role==='pasien' && $item['status']==='selesai' && (!$item['id_pembayaran'] || $item['status_pembayaran']==='ditolak')): ?>
        <form method="post" enctype="multipart/form-data" class="payment-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="payment.submit"><input type="hidden" name="id_booking" value="<?= (int)$item['id_booking'] ?>">
            <div>
                <div class="eyebrow">PEMBAYARAN LAYANAN</div>
                <strong><?= money($item['total_biaya']) ?></strong>
                <p class="muted"><?= $item['status_pembayaran']==='ditolak'?'Informasi sebelumnya perlu diperbarui. Kirim bukti atau kode transaksi baru.':'Pilih cara pembayaran yang nyaman untuk Anda.' ?>
                </p>
            </div>
            <div class="form-grid payment-fields"><label class="field">Metode<select name="metode" data-payment-method required><option value="transfer">Transfer bank</option><option value="ewallet">E-wallet</option><option value="tunai">Tunai ke perawat</option></select></label><label class="field payment-proof">Bukti pembayaran (JPG, PNG, PDF)<input type="file" name="bukti_bayar" accept="image/jpeg,image/png,application/pdf"></label><label class="field payment-code hidden">Kode transaksi e-wallet<input type="text" name="kode_transaksi" placeholder="ID transaksi"></label>
            </div>
            <button class="button button-primary button-sm">Kirim informasi pembayaran <?= svgIcon('arrow-right') ?></button>
        </form>
        <?php endif; ?>
        <?php if ($role==='pasien' && $item['status']==='selesai' && $item['status_pembayaran']==='lunas' && !$item['id_ulasan']): ?>
        <form method="post" class="review-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="review.submit"><input type="hidden" name="id_booking" value="<?= (int)$item['id_booking'] ?>">
            <div class="eyebrow">CERITAKAN PENGALAMAN ANDA</div>
            <div class="form-grid"><label class="field">Kepuasan layanan<select name="rating_layanan"><option value="5">★★★★★ · Sangat baik</option><option value="4">★★★★ · Baik</option><option value="3">★★★ · Cukup</option><option value="2">★★ · Perlu ditingkatkan</option><option value="1">★ · Kurang</option></select></label><label class="field">Pengalaman dengan perawat<select name="rating_perawat"><option value="5">★★★★★ · Sangat baik</option><option value="4">★★★★ · Baik</option><option value="3">★★★ · Cukup</option><option value="2">★★ · Perlu ditingkatkan</option><option value="1">★ · Kurang</option></select></label><label class="field field-span">Ulasan<textarea name="komentar" rows="2" placeholder="Apa yang berjalan baik?"></textarea></label>
            </div>
            <button class="button button-outline button-sm">Kirim ulasan</button>
        </form>
        <?php elseif ($item['id_ulasan']): ?>
        <div class="review-saved"><span aria-label="Rating lima dari lima"><?= str_repeat(svgIcon('star'), 5) ?></span> Terima kasih sudah berbagi ulasan Anda.</div>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
</div>
