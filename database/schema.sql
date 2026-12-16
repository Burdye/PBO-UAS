CREATE DATABASE IF NOT EXISTS db_homecare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_homecare;

CREATE TABLE IF NOT EXISTS users (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    role ENUM('pasien','perawat','admin') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pasien (
    id_pasien INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL UNIQUE,
    alamat TEXT NOT NULL,
    tanggal_lahir DATE NULL,
    jenis_kelamin ENUM('L','P') NULL,
    riwayat_penyakit TEXT NULL,
    alergi TEXT NULL,
    CONSTRAINT fk_pasien_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS perawat (
    id_perawat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL UNIQUE,
    no_str VARCHAR(30) NOT NULL,
    pengalaman_tahun TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT fk_perawat_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS layanan (
    id_layanan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_layanan VARCHAR(100) NOT NULL,
    jenis ENUM('perawatan_luka','fisioterapi','pendampingan_lansia','pemeriksaan_rutin','ibu_bayi') NOT NULL,
    deskripsi TEXT NOT NULL,
    satuan ENUM('kunjungan','sesi','jam','paket') NOT NULL,
    tarif_dasar DECIMAL(12,2) NOT NULL,
    biaya_tambahan DECIMAL(12,2) NOT NULL DEFAULT 0,
    minimal_unit INT UNSIGNED NOT NULL DEFAULT 1,
    min_unit_diskon INT UNSIGNED NULL,
    persen_diskon DECIMAL(5,2) NOT NULL DEFAULT 0,
    durasi_menit INT UNSIGNED NOT NULL DEFAULT 60,
    status_aktif BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS perawat_keahlian (
    id_perawat INT UNSIGNED NOT NULL,
    id_layanan INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_perawat, id_layanan),
    CONSTRAINT fk_keahlian_perawat FOREIGN KEY (id_perawat) REFERENCES perawat(id_perawat) ON DELETE CASCADE,
    CONSTRAINT fk_keahlian_layanan FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking (
    id_booking INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(20) NOT NULL UNIQUE,
    id_pasien INT UNSIGNED NOT NULL,
    id_layanan INT UNSIGNED NOT NULL,
    id_perawat INT UNSIGNED NULL,
    preferensi_perawat_id INT UNSIGNED NULL,
    tanggal_kunjungan DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    alamat_kunjungan TEXT NOT NULL,
    keluhan TEXT NOT NULL,
    jumlah_unit INT UNSIGNED NOT NULL DEFAULT 1,
    opsi_tambahan BOOLEAN NOT NULL DEFAULT FALSE,
    total_biaya DECIMAL(12,2) NOT NULL,
    status ENUM('menunggu_konfirmasi','dijadwalkan','berlangsung','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu_konfirmasi',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_booking_jadwal (id_perawat, tanggal_kunjungan, jam_mulai, jam_selesai),
    INDEX idx_booking_status (status),
    CONSTRAINT fk_booking_pasien FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien),
    CONSTRAINT fk_booking_layanan FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan),
    CONSTRAINT fk_booking_perawat FOREIGN KEY (id_perawat) REFERENCES perawat(id_perawat) ON DELETE SET NULL,
    CONSTRAINT fk_booking_preferensi_perawat FOREIGN KEY (preferensi_perawat_id) REFERENCES perawat(id_perawat) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS catatan_kunjungan (
    id_catatan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_booking INT UNSIGNED NOT NULL UNIQUE,
    tindakan TEXT NOT NULL,
    kondisi_pasien TEXT NOT NULL,
    saran TEXT NULL,
    waktu_mulai DATETIME NULL,
    waktu_selesai DATETIME NULL,
    CONSTRAINT fk_catatan_booking FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pembayaran (
    id_pembayaran INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_booking INT UNSIGNED NOT NULL UNIQUE,
    metode ENUM('transfer','ewallet','tunai') NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL,
    bukti_bayar VARCHAR(255) NULL,
    kode_transaksi VARCHAR(50) NULL,
    status ENUM('menunggu','lunas','ditolak') NOT NULL DEFAULT 'menunggu',
    diverifikasi_oleh INT UNSIGNED NULL,
    tanggal_bayar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_verifikasi DATETIME NULL,
    CONSTRAINT fk_pembayaran_booking FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE,
    CONSTRAINT fk_pembayaran_user FOREIGN KEY (diverifikasi_oleh) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ulasan (
    id_ulasan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_booking INT UNSIGNED NOT NULL UNIQUE,
    rating_layanan TINYINT UNSIGNED NOT NULL,
    rating_perawat TINYINT UNSIGNED NOT NULL,
    komentar TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ulasan_booking FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMTEXT NOT NULL,
    updated_at INT UNSIGNED NOT NULL,
    INDEX idx_sessions_updated (updated_at)
) ENGINE=InnoDB;
