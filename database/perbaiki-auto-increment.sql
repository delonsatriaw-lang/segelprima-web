-- =====================================================================
-- Perbaiki kolom ID (primary key) yang kehilangan AUTO_INCREMENT
-- Gejala: error 1364 "Field 'id_xxx' doesn't have a default value" saat menyimpan data,
--         dan notifikasi tidak muncul (insert-nya gagal diam-diam).
-- Penyebab umum: tabel dipindah ke Railway lewat DBeaver "Data Transfer" / impor yang tidak membawa AUTO_INCREMENT.
--
-- Cara pakai (DBeaver):
--   1. Sambungkan ke database Railway (pakai host/port/user/password dari tab Connect/Variables service MySQL).
--   2. Buka SQL Editor, tempel seluruh isi file ini, lalu tekan Alt+X (Execute Script).
--   3. Aman dijalankan berulang: tabel yang sudah benar dilewati.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- admin.id_admin
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `admin` MODIFY `id_admin` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_admin`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin' AND COLUMN_NAME = 'id_admin' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- klien.id_klien
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `klien` MODIFY `id_klien` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_klien`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'klien' AND COLUMN_NAME = 'id_klien' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- produk.id_produk
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `produk` MODIFY `id_produk` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_produk`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produk' AND COLUMN_NAME = 'id_produk' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- bahan.id_bahan
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `bahan` MODIFY `id_bahan` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_bahan`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bahan' AND COLUMN_NAME = 'id_bahan' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- ukuran.id_ukuran
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `ukuran` MODIFY `id_ukuran` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_ukuran`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ukuran' AND COLUMN_NAME = 'id_ukuran' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- warna.id_warna
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `warna` MODIFY `id_warna` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_warna`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'warna' AND COLUMN_NAME = 'id_warna' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- metode_penyegelan.id_metode
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `metode_penyegelan` MODIFY `id_metode` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_metode`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'metode_penyegelan' AND COLUMN_NAME = 'id_metode' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- opsi_cetak.id_opsi
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `opsi_cetak` MODIFY `id_opsi` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_opsi`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opsi_cetak' AND COLUMN_NAME = 'id_opsi' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- pesanan.id_pesanan
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `pesanan` MODIFY `id_pesanan` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_pesanan`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pesanan' AND COLUMN_NAME = 'id_pesanan' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- detail_pesanan.id_detail
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `detail_pesanan` MODIFY `id_detail` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_detail`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detail_pesanan' AND COLUMN_NAME = 'id_detail' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- pembayaran.id_pembayaran
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `pembayaran` MODIFY `id_pembayaran` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_pembayaran`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'id_pembayaran' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- pengiriman.id_pengiriman
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `pengiriman` MODIFY `id_pengiriman` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_pengiriman`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengiriman' AND COLUMN_NAME = 'id_pengiriman' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- komplain.id_komplain
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `komplain` MODIFY `id_komplain` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_komplain`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'komplain' AND COLUMN_NAME = 'id_komplain' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- faq.id_faq
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `faq` MODIFY `id_faq` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_faq`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faq' AND COLUMN_NAME = 'id_faq' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- laporan_penjualan.id_laporan
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `laporan_penjualan` MODIFY `id_laporan` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_laporan`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan_penjualan' AND COLUMN_NAME = 'id_laporan' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

-- notifikasi.id_notifikasi
SET @q = (SELECT IF(COUNT(*) = 0, 'DO 0',
    CONCAT('ALTER TABLE `notifikasi` MODIFY `id_notifikasi` ', MAX(COLUMN_TYPE), ' NOT NULL AUTO_INCREMENT',
           IF(MAX(COLUMN_KEY) = 'PRI', '', ', ADD PRIMARY KEY (`id_notifikasi`)')))
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifikasi' AND COLUMN_NAME = 'id_notifikasi' AND EXTRA NOT LIKE '%auto_increment%');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

SET FOREIGN_KEY_CHECKS = 1;

-- Pemeriksaan: hasilnya harus kosong (semua kolom ID sudah AUTO_INCREMENT)
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (TABLE_NAME, COLUMN_NAME) IN (
      ('admin','id_admin'),
      ('klien','id_klien'),
      ('produk','id_produk'),
      ('bahan','id_bahan'),
      ('ukuran','id_ukuran'),
      ('warna','id_warna'),
      ('metode_penyegelan','id_metode'),
      ('opsi_cetak','id_opsi'),
      ('pesanan','id_pesanan'),
      ('detail_pesanan','id_detail'),
      ('pembayaran','id_pembayaran'),
      ('pengiriman','id_pengiriman'),
      ('komplain','id_komplain'),
      ('faq','id_faq'),
      ('laporan_penjualan','id_laporan'),
      ('notifikasi','id_notifikasi')
  )
  AND EXTRA NOT LIKE '%auto_increment%';
