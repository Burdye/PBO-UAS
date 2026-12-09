<?php if ($role==='pasien'): ?>
<section class="welcome-row compact-welcome">
    <div>
        <div class="eyebrow">PILIHAN PERAWATAN</div>
        <h2>Perawatan sesuai kebutuhan Anda</h2>
        <p>Setiap tarif ditampilkan sebelum pesanan dikonfirmasi.</p>
    </div>
    <span class="soft-pill"><?= svgIcon('sparkles') ?> 5 layanan profesional</span>
    <img class="services-illustration" src="assets/img/illustrations/medicine-kit.svg" alt="Ilustrasi perlengkapan layanan kesehatan" loading="lazy">
</section>
<?php else: ?>
<section class="welcome-row compact-welcome">
    <div>
        <div class="eyebrow">KATALOG LAYANAN</div>
        <h2>Atur layanan dan tarif</h2>
        <p>Perbarui tarif dasar, biaya tambahan, atau tampilkan layanan kepada pasien.</p>
    </div>
    <img class="services-illustration" src="assets/img/illustrations/medicine-kit.svg" alt="Ilustrasi perlengkapan layanan kesehatan" loading="lazy">
</section>
<?php endif; ?>
<div class="service-grid app-service-grid"><?php foreach ($servicesList as $service): ?>
    <article class="service-card service-card-full"><img class="service-photo service-photo-app" src="<?= e(serviceImage($service->getJenis())) ?>" alt="Ilustrasi <?= e(strtolower($service->getNama())) ?>" loading="lazy">
        <div class="service-card-top">
            <div class="service-icon service-icon-<?= e($service->getJenis()) ?>"><?= serviceIcon($service->getJenis()) ?>
            </div>
            <?php if ($role==='admin'): ?><span class="badge badge-<?= $service->aktif()?'success':'muted' ?>"><?= $service->aktif()?'Aktif':'Nonaktif' ?></span><?php endif; ?>
        </div>
        <h3><?= e($service->getNama()) ?>
        </h3>
        <p><?= e($service->getDeskripsi()) ?>
        </p>
        <?php if ($service->getJenis()==='perawatan_luka'): ?>
        <div class="service-rule">Tambahan <?= money($service->getTambahan()) ?> untuk kategori luka berat.</div>
        <?php elseif ($service->getJenis()==='fisioterapi'): ?>
        <div class="service-rule">Diskon <?= e((string)($service->getPersenDiskon())) ?>% mulai <?= e((string)($service->getMinimumDiskon())) ?> sesi.</div>
        <?php elseif ($service->getJenis()==='pendampingan_lansia'): ?>
        <div class="service-rule">Minimal pemesanan <?= $service->getMinimalUnit() ?> jam.</div>
        <?php elseif ($service->getJenis()==='pemeriksaan_rutin'): ?>
        <div class="service-rule">Paket lengkap tambahan <?= money($service->getTambahan()) ?>.</div>
        <?php endif; ?>
        <div class="service-card-footer">
            <div class="service-price">Mulai <strong><?= money($service->getTarif()) ?></strong><span>/ <?= e($service->getSatuan()) ?></span>
            </div>
            <?php if ($role==='pasien'): ?><a class="button button-primary button-sm" href="index.php?page=booking&service=<?= $service->getId() ?>">Pilih layanan <?= svgIcon('arrow-right') ?></a><?php elseif ($role==='admin'): ?>
            <form method="post" class="service-admin-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="service.update"><input type="hidden" name="id_layanan" value="<?= $service->getId() ?>"><label class="field">Tarif dasar<input type="number" name="tarif_dasar" min="0" step="1000" value="<?= e((string)$service->getTarif()) ?>" required></label><label class="field">Biaya tambahan<input type="number" name="biaya_tambahan" min="0" step="1000" value="<?= e((string)$service->getTambahan()) ?>" required></label><button class="button button-outline button-sm">Simpan tarif</button>
            </form>
            <form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="service.toggle"><input type="hidden" name="id_layanan" value="<?= $service->getId() ?>"><button class="button button-ghost button-sm"><?= $service->aktif()?'Nonaktifkan':'Aktifkan' ?></button>
            </form>
            <?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>
</div>
