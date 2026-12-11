<?php
$activeCount = count(array_filter($allBookings, fn($booking) => in_array($booking['status'], ['menunggu_konfirmasi', 'dijadwalkan', 'berlangsung'], true)));
$waitingCount = count(array_filter($allBookings, fn($booking) => in_array($booking['status'], ['menunggu_konfirmasi', 'dijadwalkan'], true)));
$completeCount = count(array_filter($allBookings, fn($booking) => $booking['status'] === 'selesai'));
$next = array_values(array_filter($allBookings, fn($booking) => in_array($booking['status'], ['menunggu_konfirmasi', 'dijadwalkan', 'berlangsung'], true)));
?>
<?php if ($dashboardView === 'dashboard-admin'): ?>
    <section class="dashboard-role-hero dashboard-role-hero-admin admin-dashboard-hero">
        <div class="dashboard-role-copy">
            <div class="eyebrow"><?= e(strtoupper(dayLabel(new DateTimeImmutable()))) ?> · RINGKASAN OPERASIONAL</div>
            <h2>Selamat bertugas, <?= e($user->getNama()) ?>
            </h2>
            <!-- <p>Pantau pesanan, kunjungan, dan pembayaran yang perlu ditangani hari ini.</p> -->
            <a href="index.php?page=orders" class="text-link">Buka daftar pesanan <?= svgIcon('arrow-right') ?></a>
        </div>
        <div class="dashboard-role-photo"><img src="assets/img/team/healthcare-02.jpg" alt="Foto ilustrasi dokter untuk dashboard admin" loading="lazy"><span>FOTO ILUSTRASI</span>
        </div>
    </section>
    <section class="metric-grid metric-grid-four admin-dashboard-metrics">
        <article class="metric-card">
            <div class="metric-top"><span>Total pesanan</span></div>
            <strong><?= number_format($summary['total']) ?></strong><small>semua pesanan</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Perlu ditangani</span></div>
            <strong><?= number_format($summary['aktif']) ?></strong><small>menunggu atau terjadwal</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Kunjungan selesai</span></div>
            <strong><?= number_format($summary['selesai']) ?></strong><small>kunjungan terlaksana</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Pendapatan lunas</span></div>
            <strong class="metric-money"><?= money($summary['pendapatan']) ?></strong><small>pembayaran terverifikasi</small>
        </article>
    </section>
    <section class="content-grid admin-dashboard-content">
        <article class="panel panel-large admin-dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Pesanan terbaru</h3>
                    <p>Pantau penugasan dan status kunjungan.</p>
                </div>
                <a class="text-link" href="index.php?page=orders">Semua pesanan <?= svgIcon('arrow-right') ?></a>
            </div>
            <?php $recent = array_slice($allBookings, 0, 5); ?><?php if (!$recent): ?>
            <div class="empty-state"><span><?= svgIcon('clipboard-heart') ?></span><strong>Belum ada pesanan</strong>
                <p>Pesanan pasien akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="simple-list"><?php foreach ($recent as $item): ?><a class="list-row" href="index.php?page=orders">
                        <div class="list-service-icon"><?= serviceIcon($item['jenis_layanan']) ?>
                        </div>
                        <div class="list-main"><strong><?= e($item['nama_pasien']) ?></strong><span><?= e($item['nama_layanan']) ?> · <?= e(formatDate($item['tanggal_kunjungan'])) ?>, <?= e(substr($item['jam_mulai'], 0, 5)) ?></span>
                        </div>
                        <div class="list-side"><span class="badge badge-<?= statusClass($item['status']) ?>"><?= e(statusLabel($item['status'])) ?></span><strong><?= money($item['total_biaya']) ?></strong>
                        </div>
                    </a><?php endforeach; ?>
            </div>
        <?php endif; ?>
        </article>
        <article class="panel panel-soft admin-dashboard-panel admin-dashboard-attention">
            <div class="panel-heading">
                <div>
                    <h3>Perlu perhatian</h3>
                    <p>Ringkas langkah selanjutnya.</p>
                </div>
            </div>
            <div class="attention-card">
                <div class="attention-number"><?= count(array_filter($allBookings, fn($b) => $b['status'] === 'menunggu_konfirmasi')) ?>
                </div>
                <div><strong>Menunggu penugasan</strong>
                    <p>Cocokkan layanan dan jadwal perawat.</p>
                </div>
            </div>
            <div class="attention-card">
                <div class="attention-number"><?= count(array_filter($allBookings, fn($b) => $b['status_pembayaran'] === 'menunggu')) ?>
                </div>
                <div><strong>Pembayaran masuk</strong>
                    <p>Tinjau bukti transfer dan e-wallet.</p>
                </div>
            </div>
            <a class="text-link admin-dashboard-action" href="index.php?page=orders">Buka pusat pesanan <?= svgIcon('arrow-right') ?></a>
        </article>
    </section>
<?php elseif ($dashboardView === 'dashboard-perawat'): ?>
    <section class="dashboard-role-hero dashboard-role-hero-nurse">
        <div class="dashboard-role-copy">
            <div class="eyebrow">RUANG KERJA TENAGA KESEHATAN</div>
            <h2>Halo, <?= e($user->getNama()) ?>
            </h2>
            <p>Semua tugas kunjungan dan catatan perawatan Anda ada di satu tempat.</p>
            <a href="index.php?page=orders" class="button button-white">Buka daftar tugas <?= svgIcon('arrow-right') ?></a>
        </div>
        <div class="dashboard-role-photo"><img src="assets/img/team/healthcare-03.jpg" alt="Tenaga kesehatan homecare dengan seragam medis" loading="lazy">
        </div>
    </section>
    <section class="metric-grid metric-grid-three">
        <article class="metric-card">
            <div class="metric-top"><span>Total tugas</span><span class="metric-icon lilac"><?= svgIcon('clipboard') ?></span>
            </div>
            <strong><?= count($allBookings) ?></strong><small>kunjungan yang ditugaskan</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Perlu kunjungan</span><span class="metric-icon peach"><?= svgIcon('calendar') ?></span>
            </div>
            <strong><?= $waitingCount ?></strong><small>terjadwal dan menunggu dimulai</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Selesai ditangani</span><span class="metric-icon mint"><?= svgIcon('check-circle') ?></span>
            </div>
            <strong><?= $completeCount ?></strong><small>catatan kunjungan tersimpan</small>
        </article>
    </section>
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Jadwal berikutnya</h3>
                <p>Detail alamat dan kondisi tersedia pada setiap tugas.</p>
            </div>
            <a class="text-link" href="index.php?page=orders">Semua tugas <?= svgIcon('arrow-right') ?></a>
        </div>
        <?php if (!$next): ?>
            <div class="empty-state"><img class="empty-state-art" src="assets/img/illustrations/medical-calendar.svg" alt="Ilustrasi kalender kunjungan"><strong>Jadwal Anda sudah lengang</strong>
                <p>Tugas baru akan ditampilkan setelah admin menugaskan kunjungan.</p>
            </div>
        <?php else: ?>
            <div class="simple-list"><?php foreach (array_slice($next, 0, 4) as $item): ?><a class="list-row" href="index.php?page=orders">
                        <div class="list-service-icon"><?= serviceIcon($item['jenis_layanan']) ?>
                        </div>
                        <div class="list-main"><strong><?= e($item['nama_pasien']) ?></strong><span><?= e($item['nama_layanan']) ?> · <?= e(formatDate($item['tanggal_kunjungan'])) ?>, <?= e(substr($item['jam_mulai'], 0, 5)) ?></span>
                        </div>
                        <span class="badge badge-<?= statusClass($item['status']) ?>"><?= e(statusLabel($item['status'])) ?></span>
                    </a><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="patient-hero patient-hero-with-photo">
        <div class="patient-hero-copy">
            <div class="eyebrow">RUANG PERAWATAN KELUARGA</div>
            <h2>Halo, <?= e($user->getNama()) ?> <?= svgIcon('heart-pulse') ?>
            </h2>
            <p>Semoga hari ini terasa lebih ringan. Kami siap membantu perawatan Anda di rumah.</p>
            <a href="index.php?page=booking" class="button button-white">Jadwalkan kunjungan <?= svgIcon('arrow-right') ?></a>
        </div>
        <div class="patient-hero-image"><img src="assets/img/team/healthcare-05.jpg" alt="Foto ilustrasi tenaga kesehatan homecare" fetchpriority="high"><span class="patient-hero-photo-note">FOTO ILUSTRASI</span>
        </div>
    </section>
    <section class="metric-grid metric-grid-three patient-metrics">
        <article class="metric-card">
            <div class="metric-top"><span>Pesanan aktif</span><span class="metric-icon peach"><?= svgIcon('clock') ?></span>
            </div>
            <strong><?= $activeCount ?></strong><small>sedang menunggu atau berjalan</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Kunjungan selesai</span><span class="metric-icon mint"><?= svgIcon('check-circle') ?></span>
            </div>
            <strong><?= $completeCount ?></strong><small>tersimpan di riwayat Anda</small>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Perawatan di rumah</span><span class="metric-icon lilac"><?= svgIcon('home') ?></span>
            </div>
            <strong>5</strong><small>jenis layanan tersedia</small>
        </article>
    </section>
    <section class="content-grid">
        <article class="panel panel-large">
            <div class="panel-heading">
                <div>
                    <h3>Kunjungan Anda</h3>
                    <p>Pesanan terbaru dan status perawatannya.</p>
                </div>
                <a class="text-link" href="index.php?page=orders">Lihat riwayat <?= svgIcon('arrow-right') ?></a>
            </div>
            <?php if (!$allBookings): ?>
                <div class="empty-state"><img class="empty-state-art" src="assets/img/illustrations/home-visit.svg" alt="Ilustrasi kunjungan perawat ke rumah"><strong>Belum ada pesanan layanan</strong>
                    <p>Pilih layanan yang Anda butuhkan dan tentukan waktu kunjungannya.</p>
                    <a href="index.php?page=services" class="button button-primary button-sm">Lihat layanan <?= svgIcon('arrow-right') ?></a>
                </div>
            <?php else: ?>
                <div class="simple-list"><?php foreach (array_slice($allBookings, 0, 4) as $item): ?><a class="list-row" href="index.php?page=orders">
                            <div class="list-service-icon"><?= serviceIcon($item['jenis_layanan']) ?>
                            </div>
                            <div class="list-main"><strong><?= e($item['nama_layanan']) ?></strong><span><?= e(formatDate($item['tanggal_kunjungan'])) ?> · <?= e(substr($item['jam_mulai'], 0, 5)) ?></span>
                            </div>
                            <div class="list-side"><span class="badge badge-<?= statusClass($item['status']) ?>"><?= e(statusLabel($item['status'])) ?></span><strong><?= money($item['total_biaya']) ?></strong>
                            </div>
                        </a><?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
        <article class="panel panel-soft">
            <div class="panel-heading">
                <div>
                    <h3>Perawatan yang tersedia</h3>
                    <p>Untuk setiap tahap pemulihan.</p>
                </div>
            </div>
            <div class="mini-service-list"><?php foreach (array_slice($servicesList, 0, 4) as $service): ?><a href="index.php?page=booking&service=<?= $service->getId() ?>"><span class="mini-service-photo"><img src="<?= e(serviceImage($service->getJenis())) ?>" alt="" loading="lazy"></span><span><strong><?= e($service->getNama()) ?></strong><small>Mulai <?= money($service->getTarif()) ?></small></span><span class="mini-arrow"><?= svgIcon('arrow-up-right') ?></span></a><?php endforeach; ?>
            </div>
            <a class="text-link text-link-block" href="index.php?page=services">Semua layanan <?= svgIcon('arrow-right') ?></a>
        </article>
    </section>
<?php endif; ?>