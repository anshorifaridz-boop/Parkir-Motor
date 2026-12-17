CREATE DATABASE IF NOT EXISTS parkir_motor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkir_motor;

DROP TABLE IF EXISTS kendaraan;
DROP TABLE IF EXISTS parkir;
DROP TABLE IF EXISTS pengaturan;

CREATE TABLE pengaturan (
  nama_pengaturan VARCHAR(50) NOT NULL PRIMARY KEY,
  nilai VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO pengaturan (nama_pengaturan, nilai) VALUES
('nama_lokasi', 'Parkir Motor Sejahtera'),
('alamat_lokasi', 'Jl. Merdeka No. 88, Jakarta'),
('kapasitas', '50'),
('tarif_awal', '2000'),
('tarif_per_jam', '1000');

CREATE TABLE parkir (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_tiket VARCHAR(24) NOT NULL UNIQUE,
  plat_nomor VARCHAR(15) NOT NULL,
  nama_pemilik VARCHAR(100) NOT NULL,
  jenis_motor VARCHAR(50) NOT NULL,
  jam_masuk DATETIME NOT NULL,
  jam_keluar DATETIME DEFAULT NULL,
  durasi_menit INT UNSIGNED DEFAULT NULL,
  biaya INT UNSIGNED DEFAULT NULL,
  metode_bayar ENUM('Tunai','QRIS','E-Wallet') DEFAULT NULL,
  uang_bayar INT UNSIGNED DEFAULT NULL,
  kembalian INT UNSIGNED DEFAULT NULL,
  status ENUM('masih_parkir','sudah_keluar') NOT NULL DEFAULT 'masih_parkir',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_status (status),
  KEY idx_plat (plat_nomor),
  KEY idx_masuk (jam_masuk),
  KEY idx_keluar (jam_keluar)
) ENGINE=InnoDB;

INSERT INTO parkir (kode_tiket, plat_nomor, nama_pemilik, jenis_motor, jam_masuk, status) VALUES
('PKR-A1B2C3', 'B 1234 ABC', 'Malik', 'Honda Beat', DATE_SUB(NOW(), INTERVAL 45 MINUTE), 'masih_parkir'),
('PKR-D4E5F6', 'B 5678 DEF', 'Rifqi', 'Yamaha NMAX', DATE_SUB(NOW(), INTERVAL 140 MINUTE), 'masih_parkir'),
('PKR-G7H8I9', 'B 3456 JKL', 'Sheva', 'Yamaha Aerox', DATE_SUB(NOW(), INTERVAL 25 MINUTE), 'masih_parkir'),
('PKR-J1K2L3', 'B 1122 PQR', 'Yusup', 'Honda PCX', DATE_SUB(NOW(), INTERVAL 200 MINUTE), 'masih_parkir'),
('PKR-M4N5O6', 'G 5566 VWX', 'Indra', 'Honda CB150R', DATE_SUB(NOW(), INTERVAL 310 MINUTE), 'masih_parkir'),
('PKR-P7Q8R9', 'B 7788 YZA', 'Jibran', 'Yamaha Vixion', DATE_SUB(NOW(), INTERVAL 70 MINUTE), 'masih_parkir');

INSERT INTO parkir (kode_tiket, plat_nomor, nama_pemilik, jenis_motor, jam_masuk, jam_keluar, durasi_menit, biaya, metode_bayar, uang_bayar, kembalian, status) VALUES
('PKR-S1T2U3', 'B 9012 GHI', 'Ihsas', 'Honda Vario', DATE_SUB(NOW(), INTERVAL 300 MINUTE), DATE_SUB(NOW(), INTERVAL 120 MINUTE), 180, 4000, 'Tunai', 5000, 1000, 'sudah_keluar'),
('PKR-V4W5X6', 'B 7890 MNO', 'Erlangga', 'Honda Scoopy', DATE_SUB(NOW(), INTERVAL 480 MINUTE), DATE_SUB(NOW(), INTERVAL 360 MINUTE), 120, 3000, 'QRIS', 3000, 0, 'sudah_keluar'),
('PKR-Y7Z8A9', 'B 3344 STU', 'Gilang', 'Yamaha Mio', DATE_SUB(NOW(), INTERVAL 200 MINUTE), DATE_SUB(NOW(), INTERVAL 130 MINUTE), 70, 3000, 'E-Wallet', 3000, 0, 'sudah_keluar'),
('PKR-B1C2D3', 'B 9900 BCD', 'Edi', 'Honda Beat', DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_SUB(NOW(), INTERVAL 45 MINUTE), 45, 2000, 'Tunai', 5000, 3000, 'sudah_keluar'),
('PKR-E4F5G6', 'D 2211 EFG', 'Rina', 'Yamaha Fazzio', DATE_SUB(NOW(), INTERVAL 1440 MINUTE), DATE_SUB(NOW(), INTERVAL 1300 MINUTE), 140, 4000, 'Tunai', 5000, 1000, 'sudah_keluar'),
('PKR-H7I8J9', 'B 4455 HIJ', 'Tono', 'Honda Revo', DATE_SUB(NOW(), INTERVAL 600 MINUTE), DATE_SUB(NOW(), INTERVAL 500 MINUTE), 100, 3000, 'QRIS', 3000, 0, 'sudah_keluar');
