<main class="auth-wrap">
    <section class="auth-aside">
        <div class="auth-quote"><span class="quote-mark">“</span>
            <h2>Perhatian yang hangat, hadir di tempat yang paling Anda butuhkan.</h2>
            <p>Carevia menghubungkan keluarga dengan tenaga kesehatan untuk perawatan yang lebih mudah dan teratur.</p>
            <div class="quote-by"><span class="avatar avatar-light">C</span><span><strong>Carevia Homecare</strong><small>Merawat dari rumah</small></span>
            </div>
        </div>
        <div class="auth-leaf"><?= svgIcon('sparkles') ?></div>
    </section>
    <section class="auth-form-side">
        <form class="form-card" method="post">
            <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
            <h1>Masuk ke akun</h1>
            <p class="muted">Kelola jadwal dan perawatan Anda di sini.</p>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="login"><label class="field">Email<div class="input-wrap"><?= svgIcon('mail') ?><input type="email" name="email" autocomplete="email" placeholder="nama@email.com" required>
            </div>
            </label><label class="field">Kata sandi<div class="input-wrap"><?= svgIcon('lock') ?><input type="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
            </div>
            </label>
            <div class="form-between"><span class="inline-note">Gunakan email akun terdaftar</span><span class="input-hint">Akses aman & privat</span>
            </div>
            <button class="button button-primary button-full button-lg" type="submit">Masuk <?= svgIcon('arrow-right') ?></button>
            <div class="auth-bottom">Belum punya akun? <a href="index.php?page=register">Daftar sebagai pasien</a>
            </div>
        </form>
    </section>
</main>
