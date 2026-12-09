<?php
$servicePhotos = [
    'healthcare-01.jpg',
    'healthcare-02.jpg',
    'healthcare-03.jpg',
    'healthcare-04.jpg',
    'healthcare-05.jpg',
];
$activeNurses = array_values(array_filter(
    $nurses,
    static fn (array $nurse): bool => (bool) $nurse['status_aktif']
));
$nurseStrCount = count(array_filter(
    $activeNurses,
    static fn (array $nurse): bool => trim((string) $nurse['no_str']) !== ''
));
$nursePhotos = [
    'healthcare-01.jpg',
    'healthcare-03.jpg',
    'healthcare-04.jpg',
    'healthcare-05.jpg',
];
?>
<main class="landing">
    <section class="hero-section" id="beranda" aria-labelledby="hero-title">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span> LAYANAN HOMECARE TERPERCAYA</div>
            <h1 id="hero-title">Perawatan hangat,<br><em>hadir di rumah.</em></h1>
            <p class="hero-description">
                Temukan tenaga kesehatan untuk merawat Anda dan keluarga. Pilih layanan,
                atur jadwal, dan pantau kunjungan dengan lebih mudah bersama Carevia.
            </p>
            <div class="hero-actions">
                <button class="button button-primary button-lg" type="button" data-booking-open>
                    Pesan perawat sekarang <?= svgIcon('arrow-right') ?>
                </button>
                <button class="button button-ghost button-lg" type="button" data-consult-open>
                    Konsultasi gratis <?= svgIcon('heart') ?>
                </button>
            </div>
            <div class="hero-metrics" aria-label="Informasi layanan Carevia">
                <div><strong><?= $nurseStrCount ?> STR</strong><span>tercatat pada profil aktif</span></div>
                <div><strong><?= count($servicesList) ?> layanan</strong><span>untuk kebutuhan keluarga</span></div>
                <div><strong>07–19</strong><span>pilihan jam kunjungan</span></div>
            </div>
        </div>

        <div class="hero-art photo-slideshow" data-slideshow aria-label="Foto layanan homecare Carevia">
            <div class="photo-slides" aria-live="polite">
                <figure class="photo-slide is-active" data-slide aria-hidden="false">
                    <img src="assets/img/team/healthcare-05.jpg" alt="Dokter homecare siap mendampingi keluarga" fetchpriority="high">
                    <figcaption>Perhatian dan perawatan, langsung di rumah.</figcaption>
                </figure>
                <figure class="photo-slide" data-slide aria-hidden="true">
                    <img src="assets/img/team/healthcare-01.jpg" alt="Tenaga kesehatan perempuan Carevia" loading="lazy">
                    <figcaption>Tenaga kesehatan yang dekat dengan keluarga.</figcaption>
                </figure>
                <figure class="photo-slide" data-slide aria-hidden="true">
                    <img src="assets/img/team/healthcare-03.jpg" alt="Dokter homecare berpengalaman" loading="lazy">
                    <figcaption>Langkah perawatan yang lebih tenang.</figcaption>
                </figure>
            </div>
            <div class="photo-shade"></div>
            <div class="photo-kicker"><?= svgIcon('cross') ?> CAREVIA HOMECARE</div>
            <div class="care-badge">
                <span class="care-heart"><?= svgIcon('heart') ?></span>
                <span><strong>Merawat dengan hati</strong><small>nyaman · aman · tepercaya</small></span>
            </div>
            <div class="hero-stats"><strong>5<span>+</span></strong><small>pilihan layanan<br>untuk keluarga</small></div>
            <div class="slider-controls">
                <button type="button" class="slider-arrow" data-slide-prev aria-label="Foto sebelumnya"><?= svgIcon('chevron-left') ?></button>
                <div class="slider-dots">
                    <?php for ($i = 0; $i < 3; $i++): ?>
                        <button type="button" data-slide-to="<?= $i ?>" aria-label="Tampilkan foto <?= $i + 1 ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>" class="<?= $i === 0 ? 'active' : '' ?>"></button>
                    <?php endfor; ?>
                </div>
                <button type="button" class="slider-arrow" data-slide-next aria-label="Foto berikutnya"><?= svgIcon('chevron-right') ?></button>
            </div>
        </div>
    </section>

    <section class="service-preview landing-section" id="layanan" aria-labelledby="services-title">
        <div class="section-heading">
            <div>
                <div class="eyebrow">LAYANAN HOMECARE</div>
                <h2 id="services-title">Perhatian untuk setiap kebutuhan</h2>
                <p>Pilih layanan yang sesuai, dengan tarif yang ditampilkan sejak awal.</p>
            </div>
            <button type="button" class="text-link" data-booking-open>Lihat jadwal layanan <?= svgIcon('arrow-right') ?></button>
        </div>

        <div class="catalog-toolbar">
            <div class="filter-tabs" role="group" aria-label="Filter jenis layanan">
                <button type="button" class="filter-chip active" data-service-filter="all" aria-pressed="true">Semua</button>
                <button type="button" class="filter-chip" data-service-filter="pendampingan_lansia" aria-pressed="false">Perawatan lansia</button>
                <button type="button" class="filter-chip" data-service-filter="perawatan_luka" aria-pressed="false">Perawatan luka</button>
                <button type="button" class="filter-chip" data-service-filter="fisioterapi" aria-pressed="false">Fisioterapi</button>
                <button type="button" class="filter-chip" data-service-filter="ibu_bayi" aria-pressed="false">Ibu & bayi</button>
                <button type="button" class="filter-chip" data-service-filter="pemeriksaan_rutin" aria-pressed="false">Cek lab di rumah</button>
            </div>
            <label class="search-field">
                <span aria-hidden="true"><?= svgIcon('search') ?></span>
                <input type="search" data-service-search placeholder="Cari layanan" aria-label="Cari layanan homecare">
            </label>
        </div>

        <div class="service-grid guest-service-grid landing-service-grid" data-service-grid>
            <?php foreach ($servicesList as $index => $service): ?>
                <?php $photo = $servicePhotos[$index % count($servicePhotos)]; ?>
                <article
                    class="service-card landing-service-card"
                    data-service-card
                    data-category="<?= e($service->getJenis()) ?>"
                    data-search="<?= e(strtolower($service->getNama() . ' ' . $service->getDeskripsi())) ?>"
                >
                    <img class="service-photo" src="assets/img/team/<?= e($photo) ?>" alt="Ilustrasi <?= e(strtolower($service->getNama())) ?>" loading="lazy">
                    <div class="service-card-body">
                        <div class="service-card-topline">
                            <span class="service-icon service-icon-<?= e($service->getJenis()) ?>"><?= serviceIcon($service->getJenis()) ?></span>
                            <span class="service-tag">Homecare</span>
                        </div>
                        <h3><?= e($service->getNama()) ?></h3>
                        <p><?= e($service->getDeskripsi()) ?></p>
                        <div class="service-price"><span>Mulai</span><strong><?= money($service->getTarif()) ?></strong><small>/ <?= e($service->getSatuan()) ?></small></div>
                        <div class="service-card-actions">
                            <button
                                class="button button-soft button-sm"
                                type="button"
                                data-detail-open
                                data-detail-kind="service"
                                data-detail-title="<?= e($service->getNama()) ?>"
                                data-detail-description="<?= e($service->getDeskripsi()) ?>"
                                data-detail-price="<?= e(money($service->getTarif())) ?>"
                                data-detail-type="<?= e(ucwords(str_replace('_', ' ', $service->getJenis()))) ?>"
                                data-detail-image="assets/img/team/<?= e($photo) ?>"
                                data-detail-service="<?= $service->getId() ?>"
                                data-detail-unit="<?= e($service->getSatuan()) ?>"
                                data-detail-minimum="<?= $service->getMinimalUnit() ?>"
                                data-detail-duration="<?= $service->getDurasiMenit() ?>"
                                data-detail-extra="<?= e($service->getTambahan() > 0 ? money($service->getTambahan()) : 'Tidak ada') ?>"
                                data-detail-discount-minimum="<?= $service->getMinimumDiskon() ?>"
                                data-detail-discount-percent="<?= e((string) $service->getPersenDiskon()) ?>"
                            >Lihat detail</button>
                            <button class="button button-primary button-sm" type="button" data-booking-open data-service-id="<?= $service->getId() ?>">Pesan</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <div class="empty-search hidden" data-service-empty>
                <strong>Layanan belum ditemukan</strong>
                <span>Coba kata kunci atau kategori yang berbeda.</span>
            </div>
        </div>
        <p class="catalog-note">Tarif dan ketersediaan mengikuti data layanan yang dikelola Carevia.</p>
    </section>

    <section class="why-section landing-section" id="keunggulan" aria-labelledby="why-title">
        <div class="why-content">
            <header class="why-heading">
                <span class="why-kicker"><?= svgIcon('sparkles') ?> KENALI CAREVIA</span>
                <h2 id="why-title">Partner homecare <em>terpercaya</em> untuk keluarga</h2>
                <p>Perawatan profesional terasa lebih dekat saat dimulai dari rumah.</p>
            </header>

            <div class="why-layout">
                <div class="why-side why-side-left">
                    <article class="why-point">
                        <span class="why-rule"></span>
                        <div>
                            <h3>Layanan medis &amp; pendampingan</h3>
                            <p>Dari perawatan luka dan terapi hingga bantuan aktivitas harian.</p>
                        </div>
                    </article>
                    <article class="why-point">
                        <span class="why-rule"></span>
                        <div>
                            <h3>Pemantauan yang lebih teratur</h3>
                            <p>Jadwal kunjungan dan catatan perawatan tersimpan di satu tempat.</p>
                        </div>
                    </article>
                </div>

                <figure class="why-photo-wrap">
                    <img src="assets/img/team/healthcare-05.jpg" alt="Dokter Carevia siap mendampingi kebutuhan kesehatan keluarga" loading="lazy">
                    <span class="why-photo-tag"><?= svgIcon('cross') ?> CAREVIA HOMECARE</span>
                    <figcaption class="why-photo-caption">
                        <span class="why-caption-icon"><?= svgIcon('heart') ?></span>
                        <span><strong>Merawat dengan perhatian</strong><small>Disesuaikan untuk setiap keluarga</small></span>
                    </figcaption>
                </figure>

                <div class="why-side why-side-right">
                    <article class="why-point">
                        <span class="why-rule"></span>
                        <div>
                            <h3>Berpusat pada kenyamanan keluarga</h3>
                            <p>Pasien mendapat perhatian dalam lingkungan yang familiar.</p>
                        </div>
                    </article>
                    <article class="why-point">
                        <span class="why-rule"></span>
                        <div>
                            <h3>Tenaga kesehatan terdata</h3>
                            <p>Profil dan keahlian perawat ditampilkan sebelum Anda memesan.</p>
                        </div>
                    </article>
                </div>
            </div>

            <div class="why-steps" aria-label="Ringkasan proses Carevia">
                <article class="why-step-card">
                    <span class="why-step-icon"><?= svgIcon('briefcase-medical') ?></span>
                    <div class="why-step-copy">
                        <span class="why-step-label">LANGKAH 01</span>
                        <h3>Pilih layanan</h3>
                        <p>Tentukan perawatan sesuai kebutuhan keluarga.</p>
                    </div>
                </article>
                <article class="why-step-card">
                    <span class="why-step-icon"><?= svgIcon('calendar') ?></span>
                    <div class="why-step-copy">
                        <span class="why-step-label">LANGKAH 02</span>
                        <h3>Atur jadwal</h3>
                        <p>Pilih waktu kunjungan dan lengkapi alamat.</p>
                    </div>
                </article>
                <article class="why-step-card">
                    <span class="why-step-icon"><?= svgIcon('home') ?></span>
                    <div class="why-step-copy">
                        <span class="why-step-label">LANGKAH 03</span>
                        <h3>Care dimulai di rumah</h3>
                        <p>Perawat datang setelah pesanan dikonfirmasi.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="team-preview landing-section" id="tenaga-medis" aria-labelledby="team-title">
        <div class="section-heading">
            <div>
                <div class="eyebrow">TENAGA MEDIS</div>
                <h2 id="team-title">Temukan tenaga kesehatan pilihan</h2>
                <p>Profil berikut mengikuti data perawat aktif di Carevia.</p>
            </div>
            <label class="search-field team-search-field">
                <span aria-hidden="true"><?= svgIcon('search') ?></span>
                <input type="search" data-nurse-search placeholder="Cari nama atau keahlian" aria-label="Cari tenaga kesehatan">
            </label>
        </div>
        <?php if ($activeNurses): ?>
            <div class="team-grid landing-team-grid" data-nurse-grid>
                <?php foreach ($activeNurses as $index => $nurse): ?>
                    <?php $photo = $nursePhotos[$index % count($nursePhotos)]; ?>
                    <?php
                    $nurseServiceIds = array_map(
                        'intval',
                        array_filter(explode(',', (string) ($nurse['layanan_ids'] ?? '')))
                    );
                    $recommendedServiceId = 0;
                    $recommendedServiceName = 'Admin Carevia akan membantu memilih layanan yang sesuai';
                    foreach ($servicesList as $serviceOption) {
                        if (in_array($serviceOption->getId(), $nurseServiceIds, true)) {
                            $recommendedServiceId = $serviceOption->getId();
                            $recommendedServiceName = $serviceOption->getNama();
                            break;
                        }
                    }
                    ?>
                    <article
                        class="team-card landing-nurse-card"
                        data-nurse-card
                        data-search="<?= e(strtolower($nurse['nama'] . ' ' . ($nurse['keahlian'] ?? ''))) ?>"
                    >
                        <img src="assets/img/team/<?= e($photo) ?>" alt="Foto ilustrasi perawat <?= e($nurse['nama']) ?>" loading="lazy">
                        <span class="nurse-availability"><i></i> Aktif di Carevia</span>
                        <div class="team-card-info">
                            <span>TENAGA KESEHATAN</span>
                            <h3><?= e($nurse['nama']) ?></h3>
                            <p><?= e($nurse['keahlian'] ?: 'Homecare') ?> · <?= (int) $nurse['pengalaman_tahun'] ?> tahun pengalaman</p>
                        </div>
                        <div class="nurse-card-actions">
                            <button
                                type="button"
                                class="nurse-card-action"
                                data-detail-open
                                data-detail-kind="nurse"
                                data-detail-title="<?= e($nurse['nama']) ?>"
                                data-detail-description="<?= e($nurse['keahlian'] ?: 'Tenaga kesehatan Carevia') ?> · <?= (int) $nurse['pengalaman_tahun'] ?> tahun pengalaman. <?= trim((string) $nurse['no_str']) !== '' ? 'Nomor STR tercatat pada profil Carevia.' : 'Nomor STR belum dicantumkan pada profil.' ?>"
                                data-detail-type="Profil tenaga kesehatan"
                                data-detail-image="assets/img/team/<?= e($photo) ?>"
                                data-detail-service="<?= $recommendedServiceId ?>"
                                data-detail-service-title="<?= e($recommendedServiceName) ?>"
                                data-detail-nurse="<?= (int) $nurse['id_perawat'] ?>"
                                data-detail-skills="<?= e((string) ($nurse['keahlian'] ?: '')) ?>"
                                data-detail-experience="<?= (int) $nurse['pengalaman_tahun'] ?>"
                                data-detail-status="<?= $nurse['status_aktif'] ? 'Aktif di Carevia' : 'Tidak aktif' ?>"
                                data-detail-str="<?= trim((string) $nurse['no_str']) !== '' ? 'Nomor STR tercatat' : 'Nomor STR belum tersedia' ?>"
                            >Detail profil <?= svgIcon('arrow-up-right') ?></button>
                            <button
                                type="button"
                                class="nurse-card-select"
                                data-booking-open
                                data-service-id="<?= $recommendedServiceId ?>"
                                data-nurse-id="<?= (int) $nurse['id_perawat'] ?>"
                            >Pilih perawat <?= svgIcon('arrow-right') ?></button>
                        </div>
                    </article>
                <?php endforeach; ?>
                <div class="empty-search hidden" data-nurse-empty>
                    <strong>Tenaga kesehatan belum ditemukan</strong>
                    <span>Coba nama atau keahlian lain.</span>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-team-state">
                <?= svgIcon('heart-pulse') ?>
                <strong>Profil perawat sedang disiapkan</strong>
                <p>Silakan lihat layanan dan buat pesanan. Tim Carevia akan mengatur tenaga kesehatan yang sesuai.</p>
                <button type="button" class="button button-primary button-sm" data-booking-open>Lihat layanan <?= svgIcon('arrow-right') ?></button>
            </div>
        <?php endif; ?>
        <p class="catalog-note">Foto profil merupakan ilustrasi. Data nama dan keahlian mengikuti akun demo yang tersedia.</p>
    </section>

    <section class="steps-section landing-section" id="cara-kerja" aria-labelledby="steps-title">
        <div class="section-heading section-heading-centered">
            <div>
                <div class="eyebrow">CARA KERJA</div>
                <h2 id="steps-title">Empat langkah menuju perawatan</h2>
                <p>Alur yang sederhana, dari memilih layanan sampai melihat catatan kunjungan.</p>
            </div>
        </div>
        <div class="steps-grid">
            <article class="step-card"><span class="step-number">01</span><span class="step-icon"><?= svgIcon('briefcase-medical') ?></span><h3>Pilih layanan</h3><p>Tentukan jenis perawatan yang dibutuhkan pasien.</p></article>
            <article class="step-card"><span class="step-number">02</span><span class="step-icon"><?= svgIcon('calendar') ?></span><h3>Tentukan jadwal & lokasi</h3><p>Isi waktu, alamat kunjungan, dan catatan kebutuhan.</p></article>
            <article class="step-card"><span class="step-number">03</span><span class="step-icon"><?= svgIcon('home') ?></span><h3>Perawat datang</h3><p>Admin mengatur perawat sesuai layanan dan jadwal.</p></article>
            <article class="step-card"><span class="step-number">04</span><span class="step-icon"><?= svgIcon('clipboard-heart') ?></span><h3>Lihat perkembangan</h3><p>Baca catatan tindakan setelah kunjungan selesai.</p></article>
        </div>
        <div class="care-network-note">
            <img src="assets/img/illustrations/care-network.svg" alt="Ilustrasi pasien, keluarga, dan tenaga kesehatan terhubung" loading="lazy">
            <div><span class="eyebrow">SATU ALUR PERAWATAN</span><strong>Pasien, keluarga, dan tenaga kesehatan tetap terhubung.</strong><p>Informasi jadwal, layanan, dan kunjungan disusun dalam satu pengalaman Carevia.</p></div>
        </div>
    </section>

    <section class="testimonial-section landing-section" id="testimoni" aria-labelledby="testimonial-title">
        <div class="section-heading">
            <div>
                <div class="eyebrow">CERITA KELUARGA</div>
                <h2 id="testimonial-title">Perawatan yang terasa lebih dekat</h2>
                <p>Contoh tampilan ulasan. Ganti dengan ulasan pasien yang sudah mendapat izin.</p>
            </div>
            <div class="testimonial-controls">
                <button type="button" data-testimonial-prev aria-label="Ulasan sebelumnya"><?= svgIcon('arrow-left') ?></button>
                <button type="button" data-testimonial-next aria-label="Ulasan berikutnya"><?= svgIcon('arrow-right') ?></button>
            </div>
        </div>
        <div class="testimonial-viewport">
            <div class="testimonial-track" data-testimonial-track>
                <article class="testimonial-card is-active" data-testimonial>
                    <div class="testimonial-stars" aria-label="Contoh rating lima dari lima"><?= str_repeat(svgIcon('star'), 5) ?></div>
                    <blockquote>“Jadwalnya jelas dan keluarga bisa mengetahui catatan setelah kunjungan.”</blockquote>
                    <div class="testimonial-person"><span class="testimonial-avatar"><?= svgIcon('users-round') ?></span><span><strong>Keluarga pasien</strong><small>Contoh ulasan · Carevia</small></span></div>
                </article>
                <article class="testimonial-card" data-testimonial>
                    <div class="testimonial-stars" aria-label="Contoh rating lima dari lima"><?= str_repeat(svgIcon('star'), 5) ?></div>
                    <blockquote>“Lebih mudah merencanakan perawatan karena informasi tarif sudah terlihat.”</blockquote>
                    <div class="testimonial-person"><span class="testimonial-avatar"><?= svgIcon('user-round') ?></span><span><strong>Pengguna layanan</strong><small>Contoh ulasan · Carevia</small></span></div>
                </article>
                <article class="testimonial-card" data-testimonial>
                    <div class="testimonial-stars" aria-label="Contoh rating lima dari lima"><?= str_repeat(svgIcon('star'), 5) ?></div>
                    <blockquote>“Catatan kunjungan membantu kami mengingat tindakan yang sudah dilakukan.”</blockquote>
                    <div class="testimonial-person"><span class="testimonial-avatar"><?= svgIcon('hand-heart') ?></span><span><strong>Caregiver keluarga</strong><small>Contoh ulasan · Carevia</small></span></div>
                </article>
            </div>
        </div>
        <div class="testimonial-dots" role="group" aria-label="Pilih ulasan">
            <button class="active" type="button" data-testimonial-to="0" aria-label="Ulasan 1" aria-pressed="true"></button>
            <button type="button" data-testimonial-to="1" aria-label="Ulasan 2" aria-pressed="false"></button>
            <button type="button" data-testimonial-to="2" aria-label="Ulasan 3" aria-pressed="false"></button>
        </div>
    </section>

    <section class="faq-section landing-section" id="faq" aria-labelledby="faq-title">
        <div class="faq-intro">
            <div class="eyebrow">FAQ</div>
            <h2 id="faq-title">Ada yang ingin ditanyakan?</h2>
            <p>Berikut jawaban singkat untuk hal yang sering ditanyakan keluarga.</p>
            <button type="button" class="button button-soft" data-consult-open>Tanya Carevia <?= svgIcon('arrow-right') ?></button>
        </div>
        <div class="faq-list">
            <details><summary>Layanan apa saja yang tersedia?</summary><p>Carevia menyediakan perawatan luka, fisioterapi, pendampingan lansia, pemeriksaan kesehatan, cek laboratorium di rumah, serta perawatan ibu dan bayi. Ketersediaannya mengikuti daftar layanan di aplikasi.</p></details>
            <details><summary>Bagaimana cara membuat pesanan?</summary><p>Pilih layanan dan isi tanggal, jam, alamat, jumlah unit, serta kebutuhan pasien. Anda perlu masuk atau membuat akun pasien untuk mengirim pesanan.</p></details>
            <details><summary>Apakah saya bisa melihat biaya sebelum memesan?</summary><p>Tarif dasar ditampilkan pada kartu layanan. Estimasi akhir dihitung kembali sesuai jumlah unit dan opsi layanan.</p></details>
            <details><summary>Kapan perawat ditugaskan?</summary><p>Admin akan meninjau pesanan dan menugaskan perawat yang memiliki keahlian serta jadwal yang sesuai.</p></details>
            <details><summary>Di mana saya dapat melihat catatan kunjungan?</summary><p>Setelah kunjungan selesai, masuk ke akun pasien dan buka pesanan terkait untuk melihat catatan tindakan dan kondisi pasien.</p></details>
        </div>
    </section>

    <section class="care-strip landing-cta" id="tentang">
        <span class="strip-icon"><?= svgIcon('heart-pulse') ?></span>
        <img class="landing-cta-illustration" src="assets/img/illustrations/wellness-heart.svg" alt="" loading="lazy">
        <div><strong>Mulai dengan langkah yang terasa lebih ringan.</strong><p>Pilih perawatan yang sesuai untuk keluarga Anda.</p></div>
        <button type="button" class="button button-white" data-consult-open>Mulai konsultasi <?= svgIcon('arrow-right') ?></button>
        <button type="button" class="button button-ghost" data-booking-open>Pesan layanan <?= svgIcon('arrow-right') ?></button>
    </section>
</main>

<button class="floating-chat" type="button" data-consult-open aria-label="Buka konsultasi Carevia"><?= svgIcon('mail') ?><small>Butuh bantuan?</small></button>

<dialog class="care-modal" id="booking-modal" aria-labelledby="booking-modal-title">
    <div class="modal-heading">
        <div><span class="eyebrow">PESAN HOMECARE</span><h2 id="booking-modal-title">Atur kunjungan Anda</h2></div>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= svgIcon('x') ?></button>
    </div>
    <p class="modal-lead">Isi detail awal. Setelah masuk, Anda dapat meninjau dan mengirim pesanan.</p>
    <form method="post" class="modal-form" id="quick-booking-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="booking.prepare">
        <label class="field">Pilih layanan
            <select name="id_layanan" id="quick-service" required>
                <option value="">Pilih layanan homecare</option>
                <?php foreach ($servicesList as $service): ?>
                    <option value="<?= $service->getId() ?>" data-price="<?= e((string) $service->getTarif()) ?>" data-unit="<?= e($service->getSatuan()) ?>" data-min="<?= $service->getMinimalUnit() ?>" data-type="<?= e($service->getJenis()) ?>"><?= e($service->getNama()) ?> · <?= money($service->getTarif()) ?>/<?= e($service->getSatuan()) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">Preferensi perawat <span class="optional-label">opsional</span>
            <select name="preferensi_perawat_id" id="quick-nurse">
                <option value="">Biarkan admin memilih perawat</option>
                <?php foreach ($activeNurses as $nurse): ?>
                    <option value="<?= (int) $nurse['id_perawat'] ?>" data-service-ids="<?= e((string) ($nurse['layanan_ids'] ?? '')) ?>"><?= e($nurse['nama']) ?> · <?= e($nurse['keahlian'] ?: 'Homecare') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="form-grid">
            <label class="field">Tanggal<input type="date" name="tanggal_kunjungan" min="<?= e((new DateTimeImmutable('today'))->format('Y-m-d')) ?>" required></label>
            <label class="field">Jam<input type="time" name="jam_mulai" min="07:00" max="19:00" value="09:00" required></label>
            <label class="field">Jumlah unit<input type="number" name="jumlah_unit" id="quick-units" min="1" max="12" value="1" required></label>
            <div class="quick-estimate"><small>Estimasi biaya dasar</small><strong data-quick-estimate>Pilih layanan</strong></div>
        </div>
        <label class="field">Alamat kunjungan<textarea name="alamat_kunjungan" rows="2" placeholder="Alamat lengkap pasien" required></textarea></label>
        <label class="field">Keluhan atau kebutuhan<textarea name="keluhan" rows="2" placeholder="Ceritakan kebutuhan kunjungan" required></textarea></label>
        <p class="modal-note">Opsi tambahan dan rincian estimasi dapat disesuaikan pada halaman pesanan.</p>
        <button class="button button-primary button-full button-lg" type="submit">Lanjutkan ke akun <?= svgIcon('arrow-right') ?></button>
    </form>
</dialog>

<dialog class="care-modal detail-care-modal" id="detail-modal" aria-labelledby="detail-modal-title">
    <div class="modal-heading">
        <div><span class="eyebrow" data-detail-type-label>INFORMASI CAREVIA</span><h2 id="detail-modal-title" data-detail-title>Detail layanan</h2></div>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= svgIcon('x') ?></button>
    </div>
    <img class="detail-modal-image" data-detail-image src="assets/img/team/healthcare-05.jpg" alt="Foto tenaga kesehatan Carevia">
    <p class="modal-lead detail-modal-description" data-detail-description></p>

    <section class="detail-service-panel" data-detail-service-panel aria-label="Informasi layanan">
        <div class="detail-price-card">
            <div><span class="detail-overline">TARIF DASAR</span><strong class="detail-main-price" data-detail-price>—</strong><span class="detail-unit-label" data-detail-unit-label></span></div>
            <div class="detail-extra-price"><span>Biaya tambahan opsional</span><strong data-detail-extra>—</strong><small>Dikenakan bila opsi terkait tersedia dan dipilih.</small></div>
        </div>
        <p class="detail-pricing-note"><?= svgIcon('circle-help') ?><span>Tarif dasar menjadi acuan awal. Total akhir mengikuti jumlah unit, batas minimum, ketentuan diskon, dan opsi tambahan pada formulir pemesanan.</span></p>
        <div class="detail-facts-grid">
            <article class="detail-fact"><span><?= svgIcon('clock') ?></span><div><small>Durasi estimasi</small><strong data-detail-duration>—</strong></div></article>
            <article class="detail-fact"><span><?= svgIcon('calendar') ?></span><div><small>Pemesanan minimum</small><strong data-detail-minimum>—</strong></div></article>
            <article class="detail-fact"><span><?= svgIcon('briefcase-medical') ?></span><div><small>Satuan layanan</small><strong data-detail-unit>—</strong></div></article>
            <article class="detail-fact"><span><?= svgIcon('sparkles') ?></span><div><small>Ketentuan paket</small><strong data-detail-discount>—</strong></div></article>
        </div>
        <div class="detail-booking-rules">
            <h3>Ketentuan kunjungan</h3>
            <div class="detail-rule-grid">
                <article><span><?= svgIcon('clock') ?></span><div><strong>Jam layanan</strong><small>Jadwal dapat dipilih pukul 07.00–19.00.</small></div></article>
                <article><span><?= svgIcon('calendar') ?></span><div><strong>Waktu pemesanan</strong><small>Jadwal kunjungan minimal 2 jam dari waktu pemesanan.</small></div></article>
                <article><span><?= svgIcon('clipboard-check') ?></span><div><strong>Batas unit</strong><small>Jumlah unit per pesanan maksimal 12 dan harus memenuhi batas minimum layanan.</small></div></article>
            </div>
        </div>
        <div class="detail-preparation">
            <h3>Siapkan sebelum membuat pesanan</h3>
            <ul>
                <li>Alamat lengkap pasien dan patokan lokasi.</li>
                <li>Tanggal serta jam kunjungan yang sesuai.</li>
                <li>Keluhan atau kebutuhan yang perlu diketahui tenaga kesehatan.</li>
            </ul>
        </div>
        <div class="detail-process">
            <h3>Alur pemesanan</h3>
            <ol>
                <li><span>01</span><div><strong>Pilih waktu kunjungan</strong><small>Tentukan tanggal dan jam yang Anda inginkan.</small></div></li>
                <li><span>02</span><div><strong>Lengkapi kebutuhan pasien</strong><small>Masukkan alamat dan catatan perawatan agar tim kami memahami kebutuhan Anda.</small></div></li>
                <li><span>03</span><div><strong>Pesanan ditinjau Carevia</strong><small>Admin akan meninjau permintaan dan mengatur tenaga kesehatan sesuai ketersediaan.</small></div></li>
            </ol>
        </div>
    </section>

    <section class="detail-nurse-panel" data-detail-nurse-panel aria-label="Profil tenaga kesehatan" hidden>
        <div class="detail-profile-intro">
            <span class="detail-profile-symbol"><?= svgIcon('user-round') ?></span>
            <div><strong>Profil tenaga kesehatan Carevia</strong><p>Informasi di bawah mengikuti data profil yang tersedia dan dapat ditinjau kembali oleh admin saat penugasan.</p></div>
        </div>
        <div class="detail-facts-grid detail-nurse-facts">
            <article class="detail-fact"><span><?= svgIcon('briefcase-medical') ?></span><div><small>Pengalaman</small><strong data-detail-experience>—</strong></div></article>
            <article class="detail-fact"><span><?= svgIcon('check-circle') ?></span><div><small>Status profil</small><strong data-detail-status>—</strong></div></article>
            <article class="detail-fact"><span><?= svgIcon('shield-check') ?></span><div><small>Registrasi tenaga kesehatan</small><strong data-detail-str>—</strong></div></article>
        </div>
        <div class="detail-skills-section">
            <div class="detail-skills-heading"><h3>Keahlian dan layanan</h3><span data-detail-skill-count>0 bidang</span></div>
            <p>Daftar bidang layanan yang tercatat pada profil tenaga kesehatan ini.</p>
            <div class="detail-chip-list" data-detail-skills></div>
        </div>
        <div class="detail-related-service"><span><?= svgIcon('heart-pulse') ?></span><div><small>Salah satu layanan yang tercatat sesuai keahlian</small><strong data-detail-service-title>Admin Carevia akan membantu memilih layanan yang sesuai</strong></div></div>
        <p class="detail-registration-note"><?= svgIcon('shield-check') ?><span>Keterangan “nomor STR tercatat” menunjukkan data nomor tersedia di profil. Status registrasi tetap mengikuti pemeriksaan administrasi Carevia.</span></p>
        <div class="detail-process detail-nurse-note">
            <h3>Sebelum memilih perawat</h3>
            <p>Anda dapat menyertakan preferensi perawat saat memesan. Preferensi ini akan ditinjau admin berdasarkan kecocokan keahlian, jadwal kunjungan, dan ketersediaan. Penugasan baru dipastikan setelah pesanan dikonfirmasi.</p>
        </div>
    </section>

    <button type="button" class="button button-primary button-full detail-book-button" data-detail-book><span data-detail-book-label>Pesan layanan ini</span><?= svgIcon('arrow-right') ?></button>
</dialog>

<dialog class="care-modal auth-modal" id="auth-modal" aria-labelledby="auth-modal-title">
    <div class="modal-heading">
        <div><span class="eyebrow">AKUN CAREVIA</span><h2 id="auth-modal-title">Selamat datang</h2></div>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= svgIcon('x') ?></button>
    </div>
    <div class="auth-tabs" role="tablist" aria-label="Masuk atau daftar">
        <button type="button" class="active" role="tab" aria-selected="true" data-auth-tab="login">Masuk</button>
        <button type="button" role="tab" aria-selected="false" data-auth-tab="register">Daftar pasien</button>
    </div>
    <form method="post" class="modal-form auth-modal-form" data-auth-panel="login">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="login">
        <label class="field">Email<input type="email" name="email" autocomplete="email" required></label>
        <label class="field">Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button button-primary button-full" type="submit">Masuk <?= svgIcon('arrow-right') ?></button>
    </form>
    <form method="post" class="modal-form auth-modal-form hidden" data-auth-panel="register">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="register">
        <label class="field">Nama lengkap<input type="text" name="nama" autocomplete="name" required></label>
        <label class="field">Email<input type="email" name="email" autocomplete="email" required></label>
        <label class="field">Nomor HP<input type="tel" name="no_hp" autocomplete="tel" required></label>
        <label class="field">Alamat utama<textarea name="alamat" rows="2" required></textarea></label>
        <label class="field">Kata sandi<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
        <button class="button button-primary button-full" type="submit">Buat akun pasien <?= svgIcon('arrow-right') ?></button>
    </form>
</dialog>

<dialog class="care-modal consult-modal" id="consult-modal" aria-labelledby="consult-modal-title">
    <div class="modal-heading">
        <div><span class="eyebrow">BANTUAN CAREVIA</span><h2 id="consult-modal-title">Ada yang bisa kami bantu?</h2></div>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= svgIcon('x') ?></button>
    </div>
    <p class="modal-lead">Pilih topik untuk melihat panduan singkat. Asisten ini merupakan simulasi pada prototipe.</p>
    <div class="consult-quick-replies">
        <button type="button" data-consult-reply="layanan">Pilih layanan</button>
        <button type="button" data-consult-reply="biaya">Informasi biaya</button>
        <button type="button" data-consult-reply="jadwal">Atur jadwal</button>
    </div>
    <div class="consult-thread" data-consult-thread aria-live="polite">
        <p class="consult-message assistant-message">Halo, saya Carevia. Pilih topik atau tulis pertanyaan Anda.</p>
    </div>
    <form class="consult-input-row" data-consult-form>
        <label class="sr-only" for="consult-message">Tulis pertanyaan</label>
        <input id="consult-message" type="text" placeholder="Tulis pertanyaan Anda..." autocomplete="off" required>
        <button class="button button-primary" type="submit">Kirim</button>
    </form>
</dialog>

<dialog class="care-modal info-modal" id="info-modal" aria-labelledby="info-modal-title">
    <div class="modal-heading">
        <div><span class="eyebrow">INFORMASI CAREVIA</span><h2 id="info-modal-title">Informasi</h2></div>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= svgIcon('x') ?></button>
    </div>
    <div class="modal-lead" data-info-content></div>
</dialog>

