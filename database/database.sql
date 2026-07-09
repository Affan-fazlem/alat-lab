CREATE DATABASE IF NOT EXISTS db_peminjaman_lab
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE db_peminjaman_lab;

DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS ruangan;

CREATE TABLE ruangan (
    id_ruangan INT NOT NULL AUTO_INCREMENT,
    nama_ruangan VARCHAR(50) NOT NULL,
    lokasi VARCHAR(100),
    PRIMARY KEY (id_ruangan)
) ENGINE=InnoDB;

CREATE TABLE barang (
    id_barang INT NOT NULL AUTO_INCREMENT,
    nama_barang VARCHAR(100) NOT NULL,
    kode_barang VARCHAR(20) NOT NULL,
    id_ruangan INT NOT NULL,
    jumlah_total INT NOT NULL DEFAULT 0,
    jumlah_tersedia INT NOT NULL DEFAULT 0,
    kondisi VARCHAR(30) NOT NULL,
    status VARCHAR(30) NOT NULL,
    PRIMARY KEY (id_barang),
    UNIQUE KEY uq_barang_kode (kode_barang),
    KEY idx_barang_ruangan (id_ruangan),
    CONSTRAINT fk_barang_ruangan
        FOREIGN KEY (id_ruangan)
        REFERENCES ruangan(id_ruangan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_barang_total CHECK (jumlah_total >= 0),
    CONSTRAINT chk_barang_tersedia CHECK (
        jumlah_tersedia >= 0 AND jumlah_tersedia <= jumlah_total
    )
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
    id_peminjaman INT NOT NULL AUTO_INCREMENT,
    id_barang INT NOT NULL,
    nama_peminjam VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE NULL,
    jumlah_pinjam INT NOT NULL,
    status_peminjaman VARCHAR(30) NOT NULL,
    keterangan TEXT,
    PRIMARY KEY (id_peminjaman),
    KEY idx_peminjaman_barang (id_barang),
    KEY idx_peminjaman_nim (nim),
    KEY idx_peminjaman_status (status_peminjaman),
    CONSTRAINT fk_peminjaman_barang
        FOREIGN KEY (id_barang)
        REFERENCES barang(id_barang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_peminjaman_jumlah CHECK (jumlah_pinjam > 0),
    CONSTRAINT chk_peminjaman_tanggal CHECK (
        tanggal_kembali IS NULL OR tanggal_kembali >= tanggal_pinjam
    )
) ENGINE=InnoDB;

INSERT INTO ruangan (nama_ruangan, lokasi) VALUES
('Laboratorium Kimia Dasar', 'Gedung A Lantai 1'),
('Gudang Alat', 'Gedung A Lantai 2'),
('Laboratorium Kimia Analitik', 'Gedung B Lantai 1');

INSERT INTO barang
(nama_barang, kode_barang, id_ruangan, jumlah_total, jumlah_tersedia, kondisi, status)
VALUES
('Gelas Beaker 250 ml', 'ALK-001', 1, 20, 17, 'Baik', 'Tersedia'),
('Labu Erlenmeyer 250 ml', 'ALK-002', 1, 15, 15, 'Baik', 'Tersedia'),
('Neraca Digital', 'ALK-003', 2, 5, 4, 'Baik', 'Tersedia'),
('Buret 50 ml', 'ALK-004', 3, 10, 10, 'Baik', 'Tersedia');

INSERT INTO peminjaman
(id_barang, nama_peminjam, nim, tanggal_pinjam, tanggal_kembali, jumlah_pinjam, status_peminjaman, keterangan)
VALUES
(1, 'Andi Saputra', '23010001', '2026-06-24', NULL, 3, 'Dipinjam', 'Praktikum kimia dasar'),
(3, 'Siti Rahma', '23010002', '2026-06-23', NULL, 1, 'Dipinjam', 'Penelitian');
