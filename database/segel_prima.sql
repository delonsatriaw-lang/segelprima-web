-- =====================================================================
-- Skema database Aplikasi Pemesanan B2B PT Segel Prima
-- Sesuai Class Diagram (+ 5 tabel pilihan spesifikasi: bahan, ukuran, warna, metode_penyegelan, opsi_cetak). Database: MySQL / MariaDB
--
-- CATATAN: cara utama membuat tabel adalah lewat Laravel:
--     php artisan migrate --seed
-- File ini alternatif (import via phpMyAdmin) / lampiran laporan skripsi.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS segel_prima CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE segel_prima;

CREATE TABLE admin (
    id_admin INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_admin VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    nomor_telepon VARCHAR(16) NULL,
    PRIMARY KEY (id_admin),
    UNIQUE KEY admin_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE klien (
    id_klien INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_perusahaan VARCHAR(100) NOT NULL,
    npwp_nib VARCHAR(32) NOT NULL,
    alamat_lengkap TEXT NOT NULL,
    contact_person VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    nomor_telepon VARCHAR(16) NOT NULL,
    PRIMARY KEY (id_klien),
    UNIQUE KEY klien_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produk (
    id_produk INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_admin INT UNSIGNED NOT NULL,
    nama_produk VARCHAR(100) NOT NULL,
    bahan VARCHAR(100) NOT NULL,
    ukuran_mm DECIMAL(8,2) NOT NULL,
    warna VARCHAR(56) NOT NULL,
    harga DECIMAL(15,2) NOT NULL,
    moq INT UNSIGNED NOT NULL,
    stok INT UNSIGNED NOT NULL DEFAULT 0,
    deskripsi TEXT NULL,
    foto_produk VARCHAR(255) NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_produk),
    CONSTRAINT produk_id_admin_foreign FOREIGN KEY (id_admin) REFERENCES admin (id_admin) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bahan (
    id_bahan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_bahan VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_bahan),
    UNIQUE KEY bahan_nama_bahan_unique (nama_bahan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ukuran (
    id_ukuran INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nilai_mm DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (id_ukuran),
    UNIQUE KEY ukuran_nilai_mm_unique (nilai_mm)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE warna (
    id_warna INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_warna VARCHAR(56) NOT NULL,
    PRIMARY KEY (id_warna),
    UNIQUE KEY warna_nama_warna_unique (nama_warna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metode_penyegelan (
    id_metode INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_metode VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_metode),
    UNIQUE KEY metode_penyegelan_nama_metode_unique (nama_metode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE opsi_cetak (
    id_opsi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_opsi VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_opsi),
    UNIQUE KEY opsi_cetak_nama_opsi_unique (nama_opsi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pilihan awal untuk dropdown spesifikasi produk (dikelola admin lewat menu Bahan, Ukuran, Warna, Metode Penyegelan, Opsi Cetak)
INSERT INTO bahan (nama_bahan) VALUES ('Aluminium foil'), ('Kertas pulp board');
INSERT INTO ukuran (nilai_mm) VALUES (20), (24), (28), (32), (38), (45);
INSERT INTO warna (nama_warna) VALUES ('Abu-abu metalik'), ('Abu-abu');
INSERT INTO metode_penyegelan (nama_metode) VALUES ('Induction sealing'), ('Pressure sensitive');
INSERT INTO opsi_cetak (nama_opsi) VALUES ('Polos'), ('Cetak logo 1 warna');

CREATE TABLE pesanan (
    id_pesanan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_klien INT UNSIGNED NOT NULL,
    tanggal_pesan DATE NOT NULL,
    alamat_pengiriman TEXT NOT NULL,
    catatan TEXT NULL,
    status_pesanan VARCHAR(32) NOT NULL DEFAULT 'Menunggu Pembayaran',
    file_surat VARCHAR(255) NULL,
    tanggal_penawaran DATETIME NULL,
    nomor_faktur VARCHAR(40) NULL,
    file_faktur VARCHAR(255) NULL,
    tanggal_faktur DATETIME NULL,
    bukti_transfer VARCHAR(255) NULL,
    tanggal_bukti_transfer DATETIME NULL,
    catatan_verifikasi TEXT NULL,
    alasan_pembatalan TEXT NULL,
    tanggal_pembatalan DATETIME NULL,
    status_refund VARCHAR(32) NULL,
    batas_refund DATETIME NULL,
    tanggal_refund DATETIME NULL,
    keterangan_refund VARCHAR(255) NULL,
    bukti_refund VARCHAR(255) NULL,
    PRIMARY KEY (id_pesanan),
    CONSTRAINT pesanan_id_klien_foreign FOREIGN KEY (id_klien) REFERENCES klien (id_klien) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detail_pesanan (
    id_detail INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan INT UNSIGNED NOT NULL,
    id_produk INT UNSIGNED NOT NULL,
    nama_produk VARCHAR(100) NULL,
    bahan VARCHAR(100) NULL,
    ukuran_mm DECIMAL(8,2) NULL,
    warna VARCHAR(56) NULL,
    foto_produk VARCHAR(255) NULL,
    metode_penyegelan VARCHAR(100) NULL,
    opsi_cetak VARCHAR(100) NULL,
    jumlah_order INT UNSIGNED NOT NULL,
    harga_satuan DECIMAL(15,2) NULL,
    file_logo VARCHAR(255) NULL,
    PRIMARY KEY (id_detail),
    CONSTRAINT detail_pesanan_id_pesanan_foreign FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT detail_pesanan_id_produk_foreign FOREIGN KEY (id_produk) REFERENCES produk (id_produk) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pembayaran (
    id_pembayaran INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan INT UNSIGNED NOT NULL,
    tanggal_bayar DATETIME NOT NULL,
    metode_pembayaran VARCHAR(56) NOT NULL,
    jumlah_bayar DECIMAL(15,2) NOT NULL,
    bukti_bayar VARCHAR(255) NULL,
    status_pembayaran VARCHAR(32) NOT NULL DEFAULT 'Menunggu',
    alasan_penolakan TEXT NULL,
    keterangan_pengembalian TEXT NULL,
    PRIMARY KEY (id_pembayaran),
    CONSTRAINT pembayaran_id_pesanan_foreign FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengiriman (
    id_pengiriman INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan INT UNSIGNED NOT NULL,
    ekspedisi VARCHAR(56) NOT NULL,
    tanggal_kirim DATETIME NOT NULL,
    tanggal_terima DATETIME NULL,
    PRIMARY KEY (id_pengiriman),
    UNIQUE KEY pengiriman_id_pesanan_unique (id_pesanan),
    CONSTRAINT pengiriman_id_pesanan_foreign FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE komplain (
    id_komplain INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan INT UNSIGNED NOT NULL,
    id_admin INT UNSIGNED NULL,
    alasan_komplain VARCHAR(100) NOT NULL,
    tanggal_komplain DATETIME NOT NULL,
    deskripsi TEXT NOT NULL,
    bukti_pendukung VARCHAR(255) NULL,
    status_komplain VARCHAR(32) NOT NULL DEFAULT 'Diajukan',
    tanggapan_admin TEXT NULL,
    PRIMARY KEY (id_komplain),
    CONSTRAINT komplain_id_pesanan_foreign FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT komplain_id_admin_foreign FOREIGN KEY (id_admin) REFERENCES admin (id_admin) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faq (
    id_faq INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_admin INT UNSIGNED NOT NULL,
    kategori_faq VARCHAR(64) NOT NULL,
    pertanyaan TEXT NOT NULL,
    jawaban TEXT NOT NULL,
    kata_kunci VARCHAR(255) NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_faq),
    CONSTRAINT faq_id_admin_foreign FOREIGN KEY (id_admin) REFERENCES admin (id_admin) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laporan_penjualan (
    id_laporan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_admin INT UNSIGNED NOT NULL,
    periode_awal DATE NOT NULL,
    periode_akhir DATE NOT NULL,
    total_penjualan DECIMAL(15,2) NOT NULL DEFAULT 0,
    jumlah_pesanan INT UNSIGNED NOT NULL DEFAULT 0,
    tanggal_dibuat DATETIME NOT NULL,
    format_file VARCHAR(16) NOT NULL,
    file_laporan VARCHAR(255) NULL,
    PRIMARY KEY (id_laporan),
    CONSTRAINT laporan_penjualan_id_admin_foreign FOREIGN KEY (id_admin) REFERENCES admin (id_admin) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
