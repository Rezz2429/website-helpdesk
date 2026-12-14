CREATE DATABASE IF NOT EXISTS db_helpdesk_sekolah
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE db_helpdesk_sekolah;

-- TABEL USERS
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM(
        'admin',
        'pelapor',
        'teknisi',
        'kepala_sapras'
    ) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABEL TIKET
CREATE TABLE tiket (
    id_tiket INT AUTO_INCREMENT PRIMARY KEY,
    id_pelapor INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    lokasi VARCHAR(150) NOT NULL,
    foto VARCHAR(255),
    status ENUM(
        'Menunggu',
        'Ditugaskan',
        'Diproses',
        'Resolved',
        'Closed'
    ) DEFAULT 'Menunggu',
    tanggal_laporan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_pelapor)
    REFERENCES users(id_user)
);

-- TABEL PENUGASAN
CREATE TABLE assignments (
    id_assignment INT AUTO_INCREMENT PRIMARY KEY,
    id_tiket INT NOT NULL UNIQUE,
    id_teknisi INT NOT NULL,
    id_kepala_sapras INT NOT NULL,
    tanggal_penunjukan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_tiket)
    REFERENCES tiket(id_tiket),

    FOREIGN KEY (id_teknisi)
    REFERENCES users(id_user),

    FOREIGN KEY (id_kepala_sapras)
    REFERENCES users(id_user)
);

-- TABEL UPDATE PENGERJAAN
CREATE TABLE updates_tiket (
    id_update INT AUTO_INCREMENT PRIMARY KEY,
    id_tiket INT NOT NULL,
    id_teknisi INT NOT NULL,
    status ENUM('Diproses','Resolved') NOT NULL,
    catatan TEXT NOT NULL,
    tanggal_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_tiket)
    REFERENCES tiket(id_tiket),

    FOREIGN KEY (id_teknisi)
    REFERENCES users(id_user)
);

-- TABEL VERIFIKASI
CREATE TABLE verifikasi (
    id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_tiket INT NOT NULL,
    id_user INT NOT NULL,
    status_verifikasi ENUM(
        'Disetujui',
        'Perlu Perbaikan'
    ) NOT NULL,
    catatan VARCHAR(500),
    tanggal_verifikasi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_tiket)
    REFERENCES tiket(id_tiket),

    FOREIGN KEY (id_user)
    REFERENCES users(id_user)
);