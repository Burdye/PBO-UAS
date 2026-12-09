<main class="auth-wrap">
    <section class="auth-aside auth-aside-register">
        <div class="auth-quote"><span class="quote-mark"><?= svgIcon('cross') ?></span>
            <h2>Awali perawatan keluarga dengan langkah sederhana.</h2>
            <p>Buat akun pasien untuk melihat tarif, mengatur kunjungan, dan menyimpan riwayat perawatan.</p>
            <div class="register-points"><span><?= svgIcon('check-circle') ?> Jadwal fleksibel</span><span><?= svgIcon('check-circle') ?> Biaya transparan</span><span><?= svgIcon('check-circle') ?> Catatan kunjungan rapi</span>
            </div>
        </div>
        <div class="auth-leaf"><?= svgIcon('heart-pulse') ?></div>
    </section>
    <section class="auth-form-side">
        <form class="form-card form-card-wide" method="post">
            <div class="eyebrow">DAFTAR PASIEN</div>
            <h1>Kenalan dulu, ya</h1>
            <p class="muted">Isi data berikut untuk membuat akun keluarga.</p>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="register">
            <div class="form-grid"><label class="field">Nama lengkap<input type="text" name="nama" placeholder="Nama Anda" required></label><label class="field">Nomor HP<input type="tel" name="no_hp" placeholder="08xxxxxxxxxx" required></label><label class="field field-span">Email<input type="email" name="email" placeholder="nama@email.com" required></label><label class="field field-span">Alamat utama<textarea name="alamat" rows="2" placeholder="Alamat untuk kunjungan homecare" required></textarea></label><label class="field">Kata sandi<input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter" required></label><label class="field">Alergi (opsional)<input type="text" name="alergi" placeholder="Misalnya alergi obat tertentu"></label><label class="field field-span">Riwayat kesehatan singkat (opsional)<textarea name="riwayat_penyakit" rows="2" placeholder="Informasi yang perlu diketahui tenaga kesehatan"></textarea></label>
            </div>
            <button class="button button-primary button-full button-lg" type="submit">Buat akun pasien <?= svgIcon('arrow-right') ?></button>
            <div class="auth-bottom">Sudah memiliki akun? <a href="index.php?page=login">Masuk</a>
            </div>
        </form>
    </section>
</main>
