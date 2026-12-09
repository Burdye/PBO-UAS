<section class="welcome-row compact-welcome">
    <div>
        <div class="eyebrow">PEMANTAUAN LAYANAN</div>
        <h2>Rekap operasional</h2>
        <p>Ringkasan pesanan dan pembayaran yang sudah terverifikasi.</p>
    </div>
    <span class="soft-pill"><?= svgIcon('activity') ?> Pembaruan langsung</span>
</section>
<section class="metric-grid metric-grid-four">
    <article class="metric-card">
        <div class="metric-top"><span>Total pesanan</span><span class="metric-icon lilac"><?= svgIcon('clipboard') ?></span>
        </div>
        <strong><?= $summary['total'] ?></strong><small>seluruh layanan</small>
    </article>
    <article class="metric-card">
        <div class="metric-top"><span>Pesanan aktif</span><span class="metric-icon peach"><?= svgIcon('clock') ?></span>
        </div>
        <strong><?= $summary['aktif'] ?></strong><small>perlu dipantau</small>
    </article>
    <article class="metric-card">
        <div class="metric-top"><span>Selesai</span><span class="metric-icon mint"><?= svgIcon('check-circle') ?></span>
        </div>
        <strong><?= $summary['selesai'] ?></strong><small>kunjungan selesai</small>
    </article>
    <article class="metric-card">
        <div class="metric-top"><span>Pendapatan lunas</span><span class="metric-icon sky"><?= svgIcon('wallet') ?></span>
        </div>
        <strong class="metric-money"><?= money($summary['pendapatan']) ?></strong><small>dari pembayaran terverifikasi</small>
    </article>
</section>
<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Aktivitas terbaru</h3>
            <p>Pesanan paling baru di sistem.</p>
        </div>
        <a href="index.php?page=orders" class="text-link">Buka semua pesanan <?= svgIcon('arrow-right') ?></a>
    </div>
    <div class="simple-list"><?php foreach(array_slice($allBookings,0,10) as $item): ?>
        <div class="list-row">
            <div class="list-service-icon"><?= serviceIcon($item['jenis_layanan']) ?>
            </div>
            <div class="list-main"><strong><?= e($item['nama_pasien']) ?> · <?= e($item['nama_layanan']) ?></strong><span><?= e($item['kode_booking']) ?> · <?= e(formatDate($item['tanggal_kunjungan'])) ?></span>
            </div>
            <div class="list-side"><span class="badge badge-<?= statusClass($item['status']) ?>"><?= e(statusLabel($item['status'])) ?></span><strong><?= money($item['total_biaya']) ?></strong>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
