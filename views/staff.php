<section class="content-grid staff-layout">
    <article class="panel">
        <div class="panel-heading">
            <div>
                <h3>Akun perawat</h3>
                <p>Tenaga kesehatan dan layanan yang dikuasai.</p>
            </div>
            <span class="metric-icon mint"><?= svgIcon('users-round') ?></span>
        </div>
        <?php if (!$nurses): ?>
        <div class="empty-state"><img class="empty-state-art" src="assets/img/illustrations/care-team.svg" alt="Ilustrasi tim Carevia" loading="lazy"><strong>Belum ada akun perawat</strong>
            <p>Tambahkan tenaga kesehatan untuk mulai menerima pesanan.</p>
        </div>
        <?php else: ?>
        <div class="staff-list"><?php foreach($nurses as $nurse): ?>
            <div class="staff-card">
                <div class="avatar avatar-staff"><?= e(initial($nurse['nama'])) ?>
                </div>
                <div><strong><?= e($nurse['nama']) ?></strong><span class="badge badge-<?= $nurse['status_aktif']?'success':'muted' ?>"><?= $nurse['status_aktif']?'Aktif':'Nonaktif' ?></span><span><?= e($nurse['pengalaman_tahun']) ?> tahun pengalaman · STR <?= e($nurse['no_str']) ?></span><small><?= e($nurse['keahlian']?:'Belum ada keahlian') ?></small>
                </div>
                <form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="nurse.toggle"><input type="hidden" name="id_perawat" value="<?= (int)$nurse['id_perawat'] ?>"><button class="button button-sm <?= $nurse['status_aktif']?'button-ghost-danger':'button-outline' ?>"><?= $nurse['status_aktif']?'Nonaktifkan':'Aktifkan' ?></button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="panel-heading">
            <div>
                <h3>Tambah perawat</h3>
                <p>Akun akses dibuat oleh admin.</p>
            </div>
        </div>
        <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="nurse.create"><label class="field">Nama lengkap<input name="nama" required></label><label class="field">Email<input type="email" name="email" required></label><label class="field">Nomor HP<input name="no_hp" required></label><label class="field">Nomor STR<input name="no_str" required></label><label class="field">Pengalaman (tahun)<input type="number" name="pengalaman_tahun" min="0" max="60" value="0" required></label><label class="field">Kata sandi awal<input type="password" name="password" minlength="8" required></label>
            <fieldset class="field skill-field">
                <legend>Keahlian layanan</legend>
                <?php foreach($serviceRows as $service): ?><label class="checkline"><input type="checkbox" name="keahlian[]" value="<?= (int)$service['id_layanan'] ?>"><span><?= e($service['nama_layanan']) ?></span></label><?php endforeach; ?>
            </fieldset>
            <button class="button button-primary button-full">Buat akun perawat <?= svgIcon('arrow-right') ?></button>
        </form>
    </article>
</section>
