-- BM2: satuan beli + faktor konversi per produk.
-- Untuk hosting tanpa terminal: jalankan di phpMyAdmin (tab SQL) pada database aplikasi,
-- SEBELUM file aplikasi diunggah. Aman dijalankan sekali saja.
ALTER TABLE `items`
  ADD COLUMN `satuan_beli` VARCHAR(50) NULL AFTER `id_satuan`,
  ADD COLUMN `faktor_konversi` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `satuan_beli`;
