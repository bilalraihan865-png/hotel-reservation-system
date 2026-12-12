-- Database Sistem Reservasi Hotel. Impor lewat phpMyAdmin (tab Import).
CREATE DATABASE IF NOT EXISTS hotel_reservation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_reservation;

DROP TABLE IF EXISTS reservasi;
DROP TABLE IF EXISTS kamar;

CREATE TABLE kamar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nomor_kamar VARCHAR(10) NOT NULL UNIQUE,
  tipe VARCHAR(30) NOT NULL,
  harga_per_malam DECIMAL(12,0) NOT NULL CHECK (harga_per_malam > 0),
  kapasitas TINYINT UNSIGNED NOT NULL DEFAULT 2,
  lantai TINYINT UNSIGNED NOT NULL DEFAULT 1,
  fasilitas VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE reservasi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kamar_id INT UNSIGNED NOT NULL,
  nama_tamu VARCHAR(100) NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  jumlah_malam INT UNSIGNED NOT NULL,
  total_biaya DECIMAL(14,0) NOT NULL,
  status ENUM('Aktif','Dibatalkan') NOT NULL DEFAULT 'Aktif',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dibatalkan_pada DATETIME NULL,
  CONSTRAINT fk_reservasi_kamar FOREIGN KEY (kamar_id) REFERENCES kamar(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_tanggal CHECK (check_out > check_in),
  INDEX idx_cek_bentrok (kamar_id, status, check_in, check_out)
) ENGINE=InnoDB;

INSERT INTO kamar (nomor_kamar, tipe, harga_per_malam, kapasitas, lantai, fasilitas) VALUES
('101','Standard',350000,2,1,'AC, TV, Wi-Fi, kamar mandi dalam'),
('102','Standard',350000,2,1,'AC, TV, Wi-Fi, kamar mandi dalam'),
('103','Standard Twin',380000,2,1,'AC, TV, Wi-Fi, 2 tempat tidur single'),
('201','Deluxe',550000,2,2,'AC, Smart TV, Wi-Fi, minibar, balkon'),
('202','Deluxe',550000,2,2,'AC, Smart TV, Wi-Fi, minibar, balkon'),
('203','Deluxe King',620000,2,2,'AC, Smart TV, Wi-Fi, minibar, bathtub'),
('301','Suite',900000,3,3,'AC, Smart TV, Wi-Fi, ruang tamu, bathtub'),
('302','Suite',950000,3,3,'AC, Smart TV, Wi-Fi, ruang tamu, pemandangan kota'),
('401','Family',750000,4,4,'AC, 2 tempat tidur double, Wi-Fi, sofa'),
('501','Presidential',1800000,4,5,'AC, ruang tamu, dapur kecil, pemandangan penuh, layanan butler');

-- Data demo memakai tanggal relatif terhadap hari impor agar selalu valid
INSERT INTO reservasi (kamar_id, nama_tamu, check_in, check_out, jumlah_malam, total_biaya, status) VALUES
(1,'Budi Santoso',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 2 DAY),2,700000,'Aktif'),
(4,'Siti Rahmawati',DATE_ADD(CURDATE(),INTERVAL -1 DAY),DATE_ADD(CURDATE(),INTERVAL 2 DAY),3,1650000,'Aktif'),
(7,'Andi Wijaya',DATE_ADD(CURDATE(),INTERVAL 10 DAY),DATE_ADD(CURDATE(),INTERVAL 12 DAY),2,1800000,'Aktif'),
(9,'Dewi Lestari',DATE_ADD(CURDATE(),INTERVAL 5 DAY),DATE_ADD(CURDATE(),INTERVAL 8 DAY),3,2250000,'Dibatalkan');
