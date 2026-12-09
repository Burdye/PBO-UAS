<section class="content-grid profile-layout">
    <article class="panel">
        <div class="panel-heading">
            <div>
                <h3>Data akun</h3>
                <p>Informasi dasar untuk keperluan komunikasi.</p>
            </div>
            <span class="metric-icon lilac"><?= svgIcon('user-round') ?></span>
        </div>
        <div class="profile-id">
            <div class="avatar avatar-profile"><?= e(initial($user->getNama())) ?>
            </div>
            <div><strong><?= e($user->getNama()) ?></strong><span><?= e($user->getEmail()) ?></span><small><?= e(ucfirst($role)) ?></small>
            </div>
        </div>
        <?php if($user instanceof Pasien): ?><?php $health=$user->getDataKesehatan(); ?>
        <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="profile.update"><label class="field">Nomor HP<input type="tel" name="no_hp" value="<?= e($user->getNoHp()) ?>" required></label><label class="field">Alamat kunjungan<textarea name="alamat" rows="3" required><?= e($user->getAlamat()) ?></textarea></label><label class="field">Riwayat kesehatan singkat<textarea name="riwayat_penyakit" rows="3"><?= e($health['riwayat_penyakit']) ?></textarea></label><label class="field">Alergi<textarea name="alergi" rows="2"><?= e($health['alergi']) ?></textarea></label>
            <div class="privacy-note"><?= svgIcon('shield-check') ?><span>Data ini hanya dibagikan kepada admin dan perawat yang ditugaskan pada pesanan Anda.</span>
            </div>
            <button class="button button-primary">Simpan perubahan <?= svgIcon('check') ?></button>
        </form>
        <?php else: ?>
        <div class="profile-detail"><span class="info-label">NOMOR HP</span><strong><?= e($user->getNoHp()) ?></strong>
        </div>
        <p class="muted">Untuk perubahan akun perawat atau admin, hubungi pengelola sistem.</p>
        <?php endif; ?>
    </article>
    <aside class="panel panel-soft">
        <div class="panel-heading">
            <div>
                <h3>Privasi & keamanan</h3>
                <p>Pengelolaan data yang bertanggung jawab.</p>
            </div>
        </div>
        <div class="privacy-item"><span>01</span>
            <div><strong>Data terbatas</strong>
                <p>Informasi kesehatan hanya terlihat oleh akun pasien, admin, dan perawat yang menangani kunjungan.</p>
            </div>
        </div>
        <div class="privacy-item"><span>02</span>
            <div><strong>Akses terlindungi</strong>
                <p>Kata sandi disimpan dalam bentuk hash dan akses menu mengikuti jenis akun.</p>
            </div>
        </div>
        <div class="privacy-item"><span>03</span>
            <div><strong>Riwayat tercatat</strong>
                <p>Setiap pesanan menyimpan status, catatan kunjungan, dan pembayaran dengan rapi.</p>
            </div>
        </div>
        <img class="profile-security-art" src="assets/img/illustrations/secure-care.svg" alt="Ilustrasi perlindungan data kesehatan" loading="lazy">
    </aside>
</section>
