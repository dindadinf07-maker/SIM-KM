-- ============================================================================
-- SIM-KM (Sistem Informasi dan Manajemen Kompetisi Mahasiswa)
-- Program Studi Pendidikan Ilmu Komputer - Universitas Pendidikan Indonesia
-- Fase 1: Database Setup (Schema, User, Triggers, Views, & Seed Data)
-- ============================================================================
--
-- INFORMASI KONEKSI DATABASE APLIKASI:
--   Database : sim_kompetisi
--   Host     : localhost
--   Username : sim_kompetisi_user
--   Password : SimKompetisi2026!
--
-- ============================================================================
-- DAFTAR AKUN LOGIN DUMMY (Password semua akun: password123)
-- Hash Bcrypt: $2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS
-- ----------------------------------------------------------------------------
-- [ROLE: ADMIN PRODI] (Login via username atau email)
--   1. Username: admin_pilkom   | Email: admin.pilkom@upi.edu       | Password: password123
--   2. Username: operator_simkm | Email: operator.simkm@upi.edu     | Password: password123
--   3. Username: staff_kemhs    | Email: staff.kemhs@upi.edu        | Password: password123
--   4. Username: kaprodi_pilkom | Email: kaprodi.pilkom@upi.edu     | Password: password123
--   5. Username: bendahara_prodi| Email: bendahara.pilkom@upi.edu   | Password: password123
--
-- [ROLE: DOSEN] (Login via email)
--   1. NIDN: 0412058801 | Email: budi.santoso@upi.edu    (Aktif, Kuota 1/3) | Password: password123
--   2. NIDN: 0418099002 | Email: sari.wahyuni@upi.edu    (Aktif, Kuota 3/3 PENUH) | Password: password123
--   3. NIDN: 0423118503 | Email: hendra.wijaya@upi.edu   (Aktif, Kuota 1/3) | Password: password123
--   4. NIDN: 0405078904 | Email: dewi.lestari@upi.edu    (Aktif, Kuota 0/3) | Password: password123
--   5. NIDN: 0414039205 | Email: rian.pratama@upi.edu    (Aktif, Kuota 0/3) | Password: password123
--   6. NIDN: 0429088706 | Email: mega.kusuma@upi.edu     (Aktif, Kuota 0/3) | Password: password123
--   7. NIDN: 0409129107 | Email: fajar.nugroho@upi.edu   (Aktif, Kuota 0/3) | Password: password123
--   8. NIDN: 0417068408 | Email: ratna.permata@upi.edu   (Nonaktif/Cuti)    | Password: password123
--
-- [ROLE: MAHASISWA] (Login via email)
--   1. NIM: 2201001 | Email: ahmad.fauzi@upi.edu     (Prodi: PIK, 2022) | Password: password123
--   2. NIM: 2201002 | Email: nadia.putri@upi.edu     (Prodi: PIK, 2022) | Password: password123
--   3. NIM: 2301003 | Email: rizky.ramadhan@upi.edu  (Prodi: PIK, 2023) | Password: password123
--   4. NIM: 2301004 | Email: aulia.rahma@upi.edu     (Prodi: PIK, 2023) | Password: password123
--   5. NIM: 2401005 | Email: dimas.saputra@upi.edu   (Prodi: PIK, 2024) | Password: password123
--   6. NIM: 2202001 | Email: farhan.hakim@upi.edu    (Prodi: IK, 2022)  | Password: password123
--   (Lihat tabel mahasiswa di bagian seed data untuk 14 akun mahasiswa lainnya)
-- ============================================================================

-- 1. Pembuatan Database & User MySQL Khusus Aplikasi
CREATE DATABASE IF NOT EXISTS `sim_kompetisi`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sim_kompetisi`;

CREATE USER IF NOT EXISTS 'sim_kompetisi_user'@'localhost' IDENTIFIED BY 'SimKompetisi2026!';
GRANT ALL PRIVILEGES ON `sim_kompetisi`.* TO 'sim_kompetisi_user'@'localhost';
FLUSH PRIVILEGES;

SET FOREIGN_KEY_CHECKS = 0;

-- Bersihkan objek lama agar skrip idempoten saat dijalankan ulang
DROP VIEW IF EXISTS `v_rekomendasi_dosen`;
DROP VIEW IF EXISTS `v_track_record_lomba`;
DROP TRIGGER IF EXISTS `trg_kurangi_kuota_approve`;
DROP TRIGGER IF EXISTS `trg_kembalikan_kuota_selesai`;

DROP TABLE IF EXISTS `relevansi_lomba_kbk`;
DROP TABLE IF EXISTS `kategori_info_lomba`;
DROP TABLE IF EXISTS `keahlian_dosen`;
DROP TABLE IF EXISTS `anggota_tim_lomba`;
DROP TABLE IF EXISTS `pencairan_apresiasi`;
DROP TABLE IF EXISTS `klaim_reimbursement`;
DROP TABLE IF EXISTS `rincian_biaya_awal`;
DROP TABLE IF EXISTS `dokumentasi_karya`;
DROP TABLE IF EXISTS `sertifikat_lomba`;
DROP TABLE IF EXISTS `laporan_hasil_lomba`;
DROP TABLE IF EXISTS `surat_tugas`;
DROP TABLE IF EXISTS `surat_dispensasi`;
DROP TABLE IF EXISTS `log_bimbingan`;
DROP TABLE IF EXISTS `judul_final_lomba`;
DROP TABLE IF EXISTS `draf_ide_proposal`;
DROP TABLE IF EXISTS `log_penolakan_pembimbing`;
DROP TABLE IF EXISTS `pengajuan_pembimbing`;
DROP TABLE IF EXISTS `tim_lomba`;
DROP TABLE IF EXISTS `info_lomba`;
DROP TABLE IF EXISTS `kuota_bimbingan_dosen`;
DROP TABLE IF EXISTS `riwayat_bimbingan_lampau`;
DROP TABLE IF EXISTS `riwayat_pengabdian`;
DROP TABLE IF EXISTS `riwayat_penelitian`;
DROP TABLE IF EXISTS `kategori_peringkat`;
DROP TABLE IF EXISTS `tingkat_lomba`;
DROP TABLE IF EXISTS `kategori_lomba`;
DROP TABLE IF EXISTS `bidang_keahlian_kbk`;
DROP TABLE IF EXISTS `tahun_akademik`;
DROP TABLE IF EXISTS `admin_prodi`;
DROP TABLE IF EXISTS `dosen`;
DROP TABLE IF EXISTS `mahasiswa`;
DROP TABLE IF EXISTS `prodi`;

-- ============================================================================
-- 2. DEFINISI 32 TABEL (Sesuai sim_kompetisi_clean.sql + kolom password)
-- ============================================================================

CREATE TABLE `prodi` (
  `kode_prodi` VARCHAR(10) NOT NULL,
  `nama_prodi` VARCHAR(100) NOT NULL,
  `fakultas` VARCHAR(100) NOT NULL,
  `jenjang` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`kode_prodi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mahasiswa` (
  `nim` VARCHAR(15) NOT NULL,
  `kode_prodi` VARCHAR(10) NOT NULL,
  `nama_depan` VARCHAR(50) NOT NULL,
  `nama_belakang` VARCHAR(50) NOT NULL,
  `angkatan` INT(4) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`nim`),
  UNIQUE KEY `uk_mahasiswa_email` (`email`),
  CONSTRAINT `fk_mahasiswa_prodi` FOREIGN KEY (`kode_prodi`) REFERENCES `prodi` (`kode_prodi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dosen` (
  `nidn` VARCHAR(20) NOT NULL,
  `nip` VARCHAR(25) NULL,
  `gelar_depan` VARCHAR(30) NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `gelar_belakang` VARCHAR(50) NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`nidn`),
  UNIQUE KEY `uk_dosen_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_prodi` (
  `id_admin` INT NOT NULL AUTO_INCREMENT,
  `nama_admin` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `jabatan` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uk_admin_username` (`username`),
  UNIQUE KEY `uk_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tahun_akademik` (
  `id_ta` INT NOT NULL AUTO_INCREMENT,
  `tahun_ajaran` VARCHAR(20) NOT NULL,
  `semester` ENUM('Ganjil', 'Genap') NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_ta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bidang_keahlian_kbk` (
  `id_kbk` INT NOT NULL AUTO_INCREMENT,
  `nama_kbk` VARCHAR(100) NOT NULL,
  `deskripsi_kbk` TEXT NULL,
  PRIMARY KEY (`id_kbk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kategori_lomba` (
  `id_kategori` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `keterangan` TEXT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tingkat_lomba` (
  `id_tingkat` INT NOT NULL AUTO_INCREMENT,
  `nama_tingkat` VARCHAR(50) NOT NULL,
  `bobot_poin_dasar` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_tingkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kategori_peringkat` (
  `id_peringkat` INT NOT NULL AUTO_INCREMENT,
  `nama_peringkat` VARCHAR(50) NOT NULL,
  `keterangan_peringkat` VARCHAR(255) NULL,
  PRIMARY KEY (`id_peringkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `riwayat_penelitian` (
  `id_penelitian` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `judul_penelitian` VARCHAR(255) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `bidang_fokus` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_penelitian`),
  CONSTRAINT `fk_penelitian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `riwayat_pengabdian` (
  `id_pengabdian` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `judul_pengabdian` VARCHAR(255) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `mitra_lokasi` VARCHAR(150) NOT NULL,
  PRIMARY KEY (`id_pengabdian`),
  CONSTRAINT `fk_pengabdian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `riwayat_bimbingan_lampau` (
  `id_riwayat` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `nama_lomba` VARCHAR(150) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `capaian_prestasi` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_riwayat`),
  CONSTRAINT `fk_riwayat_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kuota_bimbingan_dosen` (
  `id_kuota` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `id_ta` INT NOT NULL,
  `kuota_maksimal` INT NOT NULL DEFAULT 3,
  `kuota_terpakai` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_kuota`),
  UNIQUE KEY `uk_kuota_dosen_ta` (`nidn`, `id_ta`),
  CONSTRAINT `fk_kuota_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  CONSTRAINT `fk_kuota_ta` FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik` (`id_ta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `info_lomba` (
  `id_lomba` INT NOT NULL AUTO_INCREMENT,
  `id_admin` INT NULL,
  `id_tingkat` INT NOT NULL,
  `nama_lomba` VARCHAR(150) NOT NULL,
  `penyelenggara` VARCHAR(150) NOT NULL,
  `sumber_info` ENUM('Rekomendasi Admin', 'Mandiri Mahasiswa') NOT NULL,
  `estimasi_poin_siak` INT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `tautan_info` VARCHAR(255) NULL,
  PRIMARY KEY (`id_lomba`),
  CONSTRAINT `fk_lomba_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`),
  CONSTRAINT `fk_lomba_tingkat` FOREIGN KEY (`id_tingkat`) REFERENCES `tingkat_lomba` (`id_tingkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tim_lomba` (
  `id_tim` INT NOT NULL AUTO_INCREMENT,
  `id_lomba` INT NOT NULL,
  `id_ta` INT NOT NULL,
  `nama_tim` VARCHAR(100) NOT NULL,
  `ide_judul_awal` VARCHAR(255) NOT NULL,
  `status_tim` ENUM('Pendaftaran', 'Bimbingan', 'Pelaksanaan', 'Selesai') NOT NULL DEFAULT 'Pendaftaran',
  `tanggal_daftar` DATE NOT NULL,
  PRIMARY KEY (`id_tim`),
  CONSTRAINT `fk_tim_lomba` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  CONSTRAINT `fk_tim_ta` FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik` (`id_ta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengajuan_pembimbing` (
  `id_pengajuan` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `id_pengajuan_sebelumnya` INT NULL,
  `waktu_pengajuan` DATETIME NOT NULL,
  `batas_waktu_respon` DATETIME NOT NULL,
  `status_pengajuan` ENUM('Menunggu', 'Disetujui', 'Ditolak', 'Kadaluarsa') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_pengajuan`),
  CONSTRAINT `fk_pengajuan_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`),
  CONSTRAINT `fk_pengajuan_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  CONSTRAINT `fk_pengajuan_unary` FOREIGN KEY (`id_pengajuan_sebelumnya`) REFERENCES `pengajuan_pembimbing` (`id_pengajuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `log_penolakan_pembimbing` (
  `id_log_tolak` INT NOT NULL AUTO_INCREMENT,
  `id_pengajuan` INT NOT NULL,
  `alasan_penolakan` TEXT NULL,
  `jenis_batal` ENUM('Ditolak Dosen', 'Kadaluarsa 3x24 Jam') NOT NULL,
  `waktu_kejadian` DATETIME NOT NULL,
  PRIMARY KEY (`id_log_tolak`),
  UNIQUE KEY `uk_log_tolak_pengajuan` (`id_pengajuan`),
  CONSTRAINT `fk_log_tolak_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_pembimbing` (`id_pengajuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `draf_ide_proposal` (
  `id_draf` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `judul_draf` VARCHAR(255) NOT NULL,
  `file_proposal` VARCHAR(255) NOT NULL,
  `versi_draf` INT NOT NULL DEFAULT 1,
  `tanggal_unggah` DATETIME NOT NULL,
  PRIMARY KEY (`id_draf`),
  CONSTRAINT `fk_draf_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `judul_final_lomba` (
  `id_judul_final` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `judul_fix` VARCHAR(255) NOT NULL,
  `abstrak_singkat` TEXT NULL,
  `tanggal_penetapan` DATE NOT NULL,
  `status_acc_dosbing` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_judul_final`),
  UNIQUE KEY `uk_judul_final_tim` (`id_tim`),
  CONSTRAINT `fk_judul_final_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `log_bimbingan` (
  `id_bimbingan` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `tanggal_bimbingan` DATE NOT NULL,
  `topik_bahasan` VARCHAR(255) NOT NULL,
  `catatan_revisi` TEXT NULL,
  `status_validasi` ENUM('Menunggu', 'Tervalidasi') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_bimbingan`),
  CONSTRAINT `fk_bimbingan_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`),
  CONSTRAINT `fk_bimbingan_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `surat_dispensasi` (
  `id_dispen` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `nomor_surat` VARCHAR(100) NULL,
  `tanggal_izin_mulai` DATE NOT NULL,
  `tanggal_izin_selesai` DATE NOT NULL,
  `keperluan` VARCHAR(255) NOT NULL,
  `status_surat` ENUM('Diajukan', 'Diproses', 'Terbit', 'Ditolak') NOT NULL DEFAULT 'Diajukan',
  PRIMARY KEY (`id_dispen`),
  CONSTRAINT `fk_dispen_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `surat_tugas` (
  `id_surat_tugas` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `id_admin` INT NULL,
  `nomor_surat` VARCHAR(100) NULL,
  `tanggal_terbit` DATE NULL,
  `file_surat_tugas` VARCHAR(255) NULL,
  `status_verifikasi` ENUM('Diajukan', 'Terbit', 'Ditolak') NOT NULL DEFAULT 'Diajukan',
  PRIMARY KEY (`id_surat_tugas`),
  UNIQUE KEY `uk_surat_tugas_tim` (`id_tim`),
  CONSTRAINT `fk_surat_tugas_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`),
  CONSTRAINT `fk_surat_tugas_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `laporan_hasil_lomba` (
  `id_laporan` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `id_peringkat` INT NOT NULL,
  `peringkat_kustom` VARCHAR(100) NULL,
  `status_menang` TINYINT(1) NOT NULL DEFAULT 0,
  `tautan_karya` TEXT NOT NULL,
  `tanggal_lapor` DATETIME NOT NULL,
  `status_verifikasi_admin` ENUM('Menunggu', 'Terverifikasi', 'Revisi') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_laporan`),
  UNIQUE KEY `uk_laporan_tim` (`id_tim`),
  CONSTRAINT `fk_laporan_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`),
  CONSTRAINT `fk_laporan_peringkat` FOREIGN KEY (`id_peringkat`) REFERENCES `kategori_peringkat` (`id_peringkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sertifikat_lomba` (
  `id_sertifikat` INT NOT NULL AUTO_INCREMENT,
  `id_laporan` INT NOT NULL,
  `nim` VARCHAR(15) NOT NULL,
  `jenis_sertifikat` ENUM('Peserta', 'Pemenang') NOT NULL,
  `nomor_sertifikat` VARCHAR(100) NULL,
  `file_sertifikat` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_sertifikat`),
  CONSTRAINT `fk_sertifikat_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`),
  CONSTRAINT `fk_sertifikat_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dokumentasi_karya` (
  `id_dokumentasi` INT NOT NULL AUTO_INCREMENT,
  `id_laporan` INT NOT NULL,
  `jenis_dokumentasi` ENUM('Foto Kegiatan', 'Foto Penyerahan Hadiah', 'Tangkapan Layar Karya') NOT NULL,
  `file_foto` VARCHAR(255) NOT NULL,
  `keterangan_foto` VARCHAR(255) NULL,
  PRIMARY KEY (`id_dokumentasi`),
  CONSTRAINT `fk_dokumentasi_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rincian_biaya_awal` (
  `id_biaya` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `nama_pengeluaran` VARCHAR(150) NOT NULL,
  `sumber_dana_talangan` ENUM('Pribadi/Tim', 'Kerjasama Dosen Pembimbing') NOT NULL,
  `nominal` DECIMAL(12, 2) NOT NULL,
  `bukti_struk` VARCHAR(255) NOT NULL,
  `tanggal_transaksi` DATE NOT NULL,
  PRIMARY KEY (`id_biaya`),
  CONSTRAINT `fk_biaya_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `klaim_reimbursement` (
  `id_reimburse` INT NOT NULL AUTO_INCREMENT,
  `id_laporan` INT NOT NULL,
  `id_admin` INT NULL,
  `total_diajukan` DECIMAL(12, 2) NOT NULL,
  `total_disetujui` DECIMAL(12, 2) NULL,
  `status_pencairan` ENUM('Diajukan', 'Disetujui', 'Cair', 'Ditolak') NOT NULL DEFAULT 'Diajukan',
  `tanggal_cair` DATE NULL,
  PRIMARY KEY (`id_reimburse`),
  UNIQUE KEY `uk_reimburse_laporan` (`id_laporan`),
  CONSTRAINT `fk_reimburse_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`),
  CONSTRAINT `fk_reimburse_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pencairan_apresiasi` (
  `id_apresiasi` INT NOT NULL AUTO_INCREMENT,
  `id_laporan` INT NOT NULL,
  `id_admin` INT NULL,
  `nominal_apresiasi` DECIMAL(12, 2) NOT NULL,
  `no_rekening_tujuan` VARCHAR(50) NOT NULL,
  `status_transfer` ENUM('Diproses', 'Terkirim') NOT NULL DEFAULT 'Diproses',
  `tanggal_transfer` DATE NULL,
  PRIMARY KEY (`id_apresiasi`),
  UNIQUE KEY `uk_apresiasi_laporan` (`id_laporan`),
  CONSTRAINT `fk_apresiasi_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`),
  CONSTRAINT `fk_apresiasi_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `anggota_tim_lomba` (
  `nim` VARCHAR(15) NOT NULL,
  `id_tim` INT NOT NULL,
  `peran_anggota` ENUM('Ketua', 'Anggota') NOT NULL,
  `status_konfirmasi` ENUM('Menunggu', 'Bergabung') NOT NULL DEFAULT 'Bergabung',
  PRIMARY KEY (`nim`, `id_tim`),
  CONSTRAINT `fk_anggota_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`),
  CONSTRAINT `fk_anggota_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `keahlian_dosen` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_kbk` INT NOT NULL,
  `tingkat_fokus` ENUM('Utama', 'Pendukung') NOT NULL DEFAULT 'Utama',
  PRIMARY KEY (`nidn`, `id_kbk`),
  CONSTRAINT `fk_keahlian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  CONSTRAINT `fk_keahlian_kbk` FOREIGN KEY (`id_kbk`) REFERENCES `bidang_keahlian_kbk` (`id_kbk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kategori_info_lomba` (
  `id_lomba` INT NOT NULL,
  `id_kategori` INT NOT NULL,
  `keterangan_subkategori` VARCHAR(100) NULL,
  PRIMARY KEY (`id_lomba`, `id_kategori`),
  CONSTRAINT `fk_kat_lomba_info` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  CONSTRAINT `fk_kat_lomba_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_lomba` (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `relevansi_lomba_kbk` (
  `id_lomba` INT NOT NULL,
  `id_kbk` INT NOT NULL,
  `bobot_kesesuaian` INT NOT NULL DEFAULT 100,
  PRIMARY KEY (`id_lomba`, `id_kbk`),
  CONSTRAINT `fk_rel_lomba_info` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  CONSTRAINT `fk_rel_lomba_kbk` FOREIGN KEY (`id_kbk`) REFERENCES `bidang_keahlian_kbk` (`id_kbk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 3. TRIGGERS (Pengelolaan Kuota Otomatis Dosen Pembimbing)
-- ============================================================================
DELIMITER $$

-- Trigger 1: Saat pengajuan disetujui -> kuota_terpakai bertambah +1
CREATE TRIGGER `trg_kurangi_kuota_approve`
AFTER UPDATE ON `pengajuan_pembimbing`
FOR EACH ROW
BEGIN
    DECLARE v_id_ta INT DEFAULT NULL;
    DECLARE v_ada INT DEFAULT 0;

    IF OLD.status_pengajuan <> 'Disetujui' AND NEW.status_pengajuan = 'Disetujui' THEN
        SELECT id_ta INTO v_id_ta
        FROM tim_lomba
        WHERE id_tim = NEW.id_tim
        LIMIT 1;

        IF v_id_ta IS NOT NULL THEN
            SELECT COUNT(*) INTO v_ada
            FROM kuota_bimbingan_dosen
            WHERE nidn = NEW.nidn AND id_ta = v_id_ta;

            IF v_ada > 0 THEN
                UPDATE kuota_bimbingan_dosen
                SET kuota_terpakai = kuota_terpakai + 1
                WHERE nidn = NEW.nidn AND id_ta = v_id_ta;
            ELSE
                INSERT INTO kuota_bimbingan_dosen (nidn, id_ta, kuota_maksimal, kuota_terpakai)
                VALUES (NEW.nidn, v_id_ta, 3, 1);
            END IF;
        END IF;
    END IF;
END$$

-- Trigger 2: Saat laporan hasil lomba disubmit -> kuota_terpakai berkurang -1 & status tim Selesai
CREATE TRIGGER `trg_kembalikan_kuota_selesai`
AFTER INSERT ON `laporan_hasil_lomba`
FOR EACH ROW
BEGIN
    DECLARE v_id_ta INT DEFAULT NULL;
    DECLARE v_nidn VARCHAR(20) DEFAULT NULL;

    SELECT id_ta INTO v_id_ta
    FROM tim_lomba
    WHERE id_tim = NEW.id_tim
    LIMIT 1;

    SELECT nidn INTO v_nidn
    FROM pengajuan_pembimbing
    WHERE id_tim = NEW.id_tim
      AND status_pengajuan = 'Disetujui'
    ORDER BY id_pengajuan DESC
    LIMIT 1;

    IF v_id_ta IS NOT NULL AND v_nidn IS NOT NULL THEN
        UPDATE kuota_bimbingan_dosen
        SET kuota_terpakai = GREATEST(kuota_terpakai - 1, 0)
        WHERE nidn = v_nidn AND id_ta = v_id_ta;
    END IF;

    UPDATE tim_lomba
    SET status_tim = 'Selesai'
    WHERE id_tim = NEW.id_tim AND status_tim <> 'Selesai';
END$$

DELIMITER ;

-- ============================================================================
-- 4. VIEWS (v_rekomendasi_dosen & v_track_record_lomba)
-- ============================================================================

-- View 1: Kandidat Dosen Pembimbing Aktif dengan Sisa Kuota > 0 & Rekam Jejak
CREATE VIEW `v_rekomendasi_dosen` AS
SELECT
    d.nidn,
    d.nip,
    d.gelar_depan,
    d.nama_lengkap,
    d.gelar_belakang,
    CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen_lengkap,
    d.email,
    d.status_aktif,
    ta.id_ta,
    ta.tahun_ajaran,
    ta.semester,
    COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
    COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
    (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota,
    (SELECT COUNT(*) FROM riwayat_penelitian rp WHERE rp.nidn = d.nidn) AS jumlah_penelitian,
    (SELECT COUNT(*) FROM riwayat_pengabdian rpg WHERE rpg.nidn = d.nidn) AS jumlah_pengabdian,
    (SELECT COUNT(*) FROM riwayat_bimbingan_lampau rbl WHERE rbl.nidn = d.nidn) AS jumlah_bimbingan_lampau,
    (
        (SELECT COUNT(*) FROM riwayat_penelitian rp WHERE rp.nidn = d.nidn) * 10 +
        (SELECT COUNT(*) FROM riwayat_pengabdian rpg WHERE rpg.nidn = d.nidn) * 8 +
        (SELECT COUNT(*) FROM riwayat_bimbingan_lampau rbl WHERE rbl.nidn = d.nidn) * 15
    ) AS skor_rekam_jejak,
    (
        SELECT GROUP_CONCAT(DISTINCT CONCAT(bk.nama_kbk, ' (', kd.tingkat_fokus, ')') SEPARATOR '; ')
        FROM keahlian_dosen kd
        INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = kd.id_kbk
        WHERE kd.nidn = d.nidn
    ) AS daftar_keahlian_kbk
FROM dosen d
INNER JOIN tahun_akademik ta ON ta.status_aktif = 1
LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = ta.id_ta
WHERE d.status_aktif = 1
  AND (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) > 0;

-- View 2: Track Record Lomba Terpopuler & Paling Sering Dimenangkan
CREATE VIEW `v_track_record_lomba` AS
SELECT
    il.id_lomba,
    il.nama_lomba,
    il.penyelenggara,
    tl.id_tingkat,
    tl.nama_tingkat,
    tl.bobot_poin_dasar,
    il.sumber_info,
    il.estimasi_poin_siak,
    il.tanggal_mulai,
    il.tanggal_selesai,
    COUNT(DISTINCT t.id_tim) AS jumlah_tim_mendaftar,
    COUNT(DISTINCT lhl.id_laporan) AS jumlah_laporan_selesai,
    COALESCE(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END), 0) AS jumlah_kemenangan,
    ROUND(
        COALESCE(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(DISTINCT t.id_tim), 0), 0),
        2
    ) AS persentase_kemenangan
FROM info_lomba il
INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
LEFT JOIN tim_lomba t ON t.id_lomba = il.id_lomba
LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
GROUP BY
    il.id_lomba,
    il.nama_lomba,
    il.penyelenggara,
    tl.id_tingkat,
    tl.nama_tingkat,
    tl.bobot_poin_dasar,
    il.sumber_info,
    il.estimasi_poin_siak,
    il.tanggal_mulai,
    il.tanggal_selesai;

-- ============================================================================
-- 5. SEED DATA MASTER (>= 5 baris per tabel master)
-- Password ter-hash untuk semua akun ('password123'):
-- $2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS
-- ============================================================================

-- 5.1 Prodi (6 baris, PIK sebagai prodi utama)
INSERT INTO `prodi` (`kode_prodi`, `nama_prodi`, `fakultas`, `jenjang`) VALUES
('PIK',  'Pendidikan Ilmu Komputer', 'FPMIPA', 'S1'),
('IK',   'Ilmu Komputer',            'FPMIPA', 'S1'),
('PMAT', 'Pendidikan Matematika',    'FPMIPA', 'S1'),
('PFIS', 'Pendidikan Fisika',        'FPMIPA', 'S1'),
('RPL',  'Rekayasa Perangkat Lunak', 'FPTK',   'S1'),
('TEKOM','Teknik Komputer',          'FPTK',   'S1');

-- 5.2 Admin Prodi (5 baris)
INSERT INTO `admin_prodi` (`id_admin`, `nama_admin`, `username`, `email`, `password`, `jabatan`) VALUES
(1, 'Rizky Pratama, S.Kom.',     'admin_pilkom',    'admin.pilkom@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Admin Prodi Pendidikan Ilmu Komputer'),
(2, 'Siti Nurhaliza, M.Kom.',    'operator_simkm',  'operator.simkm@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Operator Kemahasiswaan FPMIPA'),
(3, 'Bagus Setiawan, S.Pd.',     'staff_kemhs',     'staff.kemhs@upi.edu',      '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Staf Administrasi & Persuratan Prodi'),
(4, 'Dr. Wahyudin, M.T.',        'kaprodi_pilkom',  'kaprodi.pilkom@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Ketua Prodi Pendidikan Ilmu Komputer'),
(5, 'Lina Marlina, S.E.',        'bendahara_prodi', 'bendahara.pilkom@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Verifikator Keuangan & Apresiasi');

-- 5.3 Tahun Akademik (5 baris; id_ta = 5 aktif)
INSERT INTO `tahun_akademik` (`id_ta`, `tahun_ajaran`, `semester`, `status_aktif`) VALUES
(1, '2024/2025', 'Ganjil', 0),
(2, '2024/2025', 'Genap',  0),
(3, '2025/2026', 'Ganjil', 0),
(4, '2025/2026', 'Genap',  0),
(5, '2026/2027', 'Ganjil', 1);

-- 5.4 Bidang Keahlian KBK (6 baris)
INSERT INTO `bidang_keahlian_kbk` (`id_kbk`, `nama_kbk`, `deskripsi_kbk`) VALUES
(1, 'Rekayasa Perangkat Lunak & Web',           'Pengembangan aplikasi web, mobile, arsitektur perangkat lunak, dan DevOps.'),
(2, 'Kecerdasan Buatan & Sains Data',           'Machine learning, deep learning, computer vision, NLP, dan analitik data.'),
(3, 'Jaringan Komputer & Keamanan Siber',       'Keamanan jaringan, CTF, kriptografi, cloud security, dan infrastruktur IT.'),
(4, 'Media Pembelajaran & Teknologi Pendidikan','Pengembangan LMS, gamifikasi pendidikan, AR/VR edukasi, dan teknologi instruksional.'),
(5, 'Sistem Informasi & Basis Data',            'Perancangan sistem informasi enterprise, data warehouse, dan tata kelola TI.'),
(6, 'Desain Interaksi & Gim Edukasi',           'UI/UX research, desain produk digital, prototyping, dan pengembangan game edukatif.');

-- 5.5 Kategori Lomba (6 baris)
INSERT INTO `kategori_lomba` (`id_kategori`, `nama_kategori`, `keterangan`) VALUES
(1, 'Pengembangan Perangkat Lunak', 'Kompetisi pembuatan aplikasi web, mobile, dan solusi perangkat lunak inovatif.'),
(2, 'Data Mining & Kecerdasan Buatan', 'Kompetisi pemodelan AI, analitik data, dan machine learning.'),
(3, 'UI/UX & Desain Produk Digital', 'Kompetisi perancangan pengalaman pengguna dan prototipe antarmuka.'),
(4, 'Keamanan Siber (CTF)', 'Capture The Flag, audit keamanan sistem, dan pertahanan siber.'),
(5, 'Inovasi Media Pembelajaran & KTI', 'Lomba media pembelajaran digital berbasis TIK dan karya tulis ilmiah.'),
(6, 'Pengembangan Gim Edukasi', 'Kompetisi pembuatan game interaktif dan serius untuk pembelajaran.');

-- 5.6 Tingkat Lomba (5 baris) — urut dari wilayah paling sempit ke paling luas
INSERT INTO `tingkat_lomba` (`id_tingkat`, `nama_tingkat`, `bobot_poin_dasar`) VALUES
(1, 'Internal (Program Studi)',             10),
(2, 'Lokal (Fakultas / Universitas)',       20),
(3, 'Regional (Kota / Provinsi / Wilayah)', 35),
(4, 'Nasional',                             60),
(5, 'Internasional',                        100);

-- 5.7 Kategori Peringkat (6 baris)
INSERT INTO `kategori_peringkat` (`id_peringkat`, `nama_peringkat`, `keterangan_peringkat`) VALUES
(1, 'Juara 1',              'Peringkat pertama terbaik pada kategori lomba.'),
(2, 'Juara 2',              'Peringkat kedua pada kategori lomba.'),
(3, 'Juara 3',              'Peringkat ketiga pada kategori lomba.'),
(4, 'Juara Harapan / Best', 'Penghargaan khusus seperti Best Paper, Best UI, atau Harapan.'),
(5, 'Finalis',              'Lolos babak final nasional/internasional.'),
(6, 'Peserta',              'Delegasi peserta resmi yang menyelesaikan kompetisi.');

-- 5.8 Dosen (8 baris: 7 aktif, 1 nonaktif)
INSERT INTO `dosen` (`nidn`, `nip`, `gelar_depan`, `nama_lengkap`, `gelar_belakang`, `email`, `password`, `no_hp`, `status_aktif`) VALUES
('0412058801', '198805122015041001', 'Dr.',  'Budi Santoso',   'M.Kom.',  'budi.santoso@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560001', 1),
('0418099002', '199009182018032002', NULL,   'Sari Wahyuni',   'M.T.',    'sari.wahyuni@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560002', 1),
('0423118503', '198511232014041003', 'Dr.',  'Hendra Wijaya',  'M.Cs.',   'hendra.wijaya@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560003', 1),
('0405078904', '198907052019032004', NULL,   'Dewi Lestari',   'M.Pd.',   'dewi.lestari@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560004', 1),
('0414039205', '199203142020121005', NULL,   'Rian Pratama',   'M.Kom.',  'rian.pratama@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560005', 1),
('0429088706', '198708292016042006', 'Dr.',  'Mega Kusuma',    'M.Kom.',  'mega.kusuma@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560006', 1),
('0409129107', '199112092021011007', NULL,   'Fajar Nugroho',  'M.T.',    'fajar.nugroho@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560007', 1),
('0417068408', '198406172012122008', 'Dr.',  'Ratna Permata',  'M.Kom.',  'ratna.permata@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560008', 0);

-- 5.9 Mahasiswa (20 baris: mayoritas PIK + prodi mitra lintas prodi & angkatan)
INSERT INTO `mahasiswa` (`nim`, `kode_prodi`, `nama_depan`, `nama_belakang`, `angkatan`, `email`, `password`, `no_hp`) VALUES
('2201001', 'PIK',   'Ahmad',   'Fauzi',     2022, 'ahmad.fauzi@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110001'),
('2201002', 'PIK',   'Nadia',   'Putri',     2022, 'nadia.putri@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110002'),
('2301003', 'PIK',   'Rizky',   'Ramadhan',  2023, 'rizky.ramadhan@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110003'),
('2301004', 'PIK',   'Aulia',   'Rahma',     2023, 'aulia.rahma@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110004'),
('2401005', 'PIK',   'Dimas',   'Saputra',   2024, 'dimas.saputra@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110005'),
('2401006', 'PIK',   'Salsabila','Azzahra',  2024, 'salsabila.a@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110006'),
('2301007', 'PIK',   'Gilang',  'Maulana',   2023, 'gilang.maulana@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110007'),
('2201008', 'PIK',   'Putri',   'Handayani', 2022, 'putri.handayani@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110008'),
('2501009', 'PIK',   'Fikri',   'Hidayat',   2025, 'fikri.hidayat@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110009'),
('2501010', 'PIK',   'Intan',   'Permatasari',2025,'intan.p@upi.edu',         '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110010'),
('2301011', 'PIK',   'Yoga',    'Prasetyo',  2023, 'yoga.prasetyo@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110011'),
('2401012', 'PIK',   'Nabila',  'Khairunnisa',2024,'nabila.k@upi.edu',        '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110012'),
('2202001', 'IK',    'Farhan',  'Hakim',     2022, 'farhan.hakim@upi.edu',    '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110013'),
('2302002', 'IK',    'Tania',   'Wijaya',    2023, 'tania.wijaya@upi.edu',    '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110014'),
('2405001', 'RPL',   'Bagas',   'Kurniawan', 2024, 'bagas.kurniawan@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110015'),
('2305002', 'RPL',   'Melati',  'Puspita',   2023, 'melati.puspita@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110016'),
('2203001', 'PMAT',  'Rendra',  'Kusuma',    2022, 'rendra.kusuma@upi.edu',   '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110017'),
('2406001', 'TEKOM', 'Ilham',   'Akbar',     2024, 'ilham.akbar@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110018'),
('2304001', 'PFIS',  'Clara',   'Sinta',     2023, 'clara.sinta@upi.edu',     '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110019'),
('2401013', 'PIK',   'Daffa',   'Alfarizi',  2024, 'daffa.alfarizi@upi.edu',  '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110020');

-- 5.10 Keahlian Dosen (14 baris)
INSERT INTO `keahlian_dosen` (`nidn`, `id_kbk`, `tingkat_fokus`) VALUES
('0412058801', 1, 'Utama'),
('0412058801', 5, 'Pendukung'),
('0418099002', 2, 'Utama'),
('0418099002', 1, 'Pendukung'),
('0423118503', 3, 'Utama'),
('0423118503', 5, 'Pendukung'),
('0405078904', 4, 'Utama'),
('0405078904', 6, 'Utama'),
('0414039205', 1, 'Utama'),
('0414039205', 6, 'Pendukung'),
('0429088706', 2, 'Utama'),
('0429088706', 4, 'Pendukung'),
('0409129107', 3, 'Pendukung'),
('0409129107', 5, 'Utama');

-- 5.11 Riwayat Penelitian Dosen (10 baris)
INSERT INTO `riwayat_penelitian` (`id_penelitian`, `nidn`, `judul_penelitian`, `tahun`, `bidang_fokus`) VALUES
(1,  '0412058801', 'Arsitektur Microservices untuk Sistem Pembelajaran Adaptif', 2024, 'Rekayasa Perangkat Lunak & Web'),
(2,  '0412058801', 'Pengujian Otomatisasi Web Berbasis Model Pada Aplikasi Akademik', 2025, 'Rekayasa Perangkat Lunak & Web'),
(3,  '0418099002', 'Deteksi Dini Kesulitan Belajar Mahasiswa Menggunakan Random Forest', 2024, 'Kecerdasan Buatan & Sains Data'),
(4,  '0418099002', 'Model NLP Bahasa Indonesia untuk Penilaian Esai Otomatis', 2025, 'Kecerdasan Buatan & Sains Data'),
(5,  '0423118503', 'Deteksi Intrusi Jaringan Kampus Menggunakan Deep Packet Inspection', 2024, 'Jaringan Komputer & Keamanan Siber'),
(6,  '0405078904', 'Gamifikasi Berbasis Augmented Reality pada Pembelajaran Algoritma', 2025, 'Media Pembelajaran & Teknologi Pendidikan'),
(7,  '0405078904', 'Evaluasi Usability Gim Edukasi Struktur Data untuk Siswa SMK', 2024, 'Desain Interaksi & Gim Edukasi'),
(8,  '0414039205', 'Framework Progressive Web App untuk Manajemen Praktikum Terpadu', 2025, 'Rekayasa Perangkat Lunak & Web'),
(9,  '0429088706', 'Computer Vision untuk Pengenalan Bahasa Isyarat Pembelajaran Inklusif', 2025, 'Kecerdasan Buatan & Sains Data'),
(10, '0409129107', 'Integrasi Data Warehouse Kinerja Prestasi Mahasiswa Perguruan Tinggi', 2024, 'Sistem Informasi & Basis Data');

-- 5.12 Riwayat Pengabdian Dosen (8 baris)
INSERT INTO `riwayat_pengabdian` (`id_pengabdian`, `nidn`, `judul_pengabdian`, `tahun`, `mitra_lokasi`) VALUES
(1, '0412058801', 'Pelatihan Pengembangan Aplikasi Web Modern bagi Guru SMK Bandung', 2024, 'MGMP RPL Kota Bandung'),
(2, '0418099002', 'Workshop Literasi Data & AI untuk Guru Informatika Jawa Barat', 2025, 'SMA Negeri 3 Bandung'),
(3, '0423118503', 'Pendampingan Keamanan Siber dan Tata Kelola Jaringan Sekolah', 2024, 'SMK Negeri 4 Bandung'),
(4, '0405078904', 'Pelatihan Pembuatan Media Pembelajaran Interaktif Berbasis Gamifikasi', 2025, 'SMP Negeri 5 Cimahi'),
(5, '0414039205', 'Digitalisasi Sistem Informasi Perpustakaan Sekolah Dasar', 2024, 'SDN Isola Bandung'),
(6, '0429088706', 'Implementasi Alat Bantu Belajar Berbasis AI untuk Sekolah Inklusi', 2025, 'SLB Negeri Cicendo'),
(7, '0409129107', 'Pelatihan Basis Data dan Dashboard Sekolah Menengah Kejuruan', 2024, 'SMK Telkom Bandung'),
(8, '0405078904', 'Lokakarya Desain UI/UX Aplikasi Edukasi bagi Siswa SMA', 2025, 'SMA Labschool UPI');

-- 5.13 Riwayat Bimbingan Lampau (10 baris)
INSERT INTO `riwayat_bimbingan_lampau` (`id_riwayat`, `nidn`, `nama_lomba`, `tahun`, `capaian_prestasi`) VALUES
(1,  '0412058801', 'GEMASTIK XVI - Pengembangan Perangkat Lunak', 2023, 'Juara 2 Nasional'),
(2,  '0412058801', 'LIDM - Inovasi Teknologi Digital Pendidikan', 2024, 'Juara 1 Nasional'),
(3,  '0418099002', 'GEMASTIK XVII - Penambangan Data', 2024, 'Juara 1 Nasional'),
(4,  '0418099002', 'Data Science Competition ITB', 2025, 'Juara 3 Nasional'),
(5,  '0423118503', 'GEMASTIK XVII - Keamanan Siber', 2024, 'Finalis Nasional'),
(6,  '0405078904', 'LIDM - Microteaching & Media Digital', 2024, 'Juara 2 Nasional'),
(7,  '0405078904', 'Lomba Inovasi Media Pembelajaran Kemendikbud', 2025, 'Juara 1 Nasional'),
(8,  '0414039205', 'Hackathon Merdeka Nasional', 2024, 'Best Prototype'),
(9,  '0429088706', 'ASEAN AI Innovation Challenge', 2025, 'Juara 2 Internasional'),
(10, '0409129107', 'Compfest UI - Business IT Case', 2024, 'Finalis Nasional');

-- 5.14 Kuota Bimbingan Dosen (diinisialisasi 0; trigger akan mengisi otomatis saat transaksi seed)
INSERT INTO `kuota_bimbingan_dosen` (`nidn`, `id_ta`, `kuota_maksimal`, `kuota_terpakai`) VALUES
('0412058801', 4, 3, 0),
('0418099002', 4, 3, 0),
('0423118503', 4, 3, 0),
('0405078904', 4, 3, 0),
('0414039205', 4, 3, 0),
('0429088706', 4, 3, 0),
('0409129107', 4, 3, 0),
('0412058801', 5, 3, 0),
('0418099002', 5, 3, 0),
('0423118503', 5, 3, 0),
('0405078904', 5, 3, 0),
('0414039205', 5, 3, 0),
('0429088706', 5, 3, 0),
('0409129107', 5, 3, 0);

-- 5.15 Info Lomba (8 baris: Rekomendasi Admin & Mandiri Mahasiswa)
INSERT INTO `info_lomba` (`id_lomba`, `id_admin`, `id_tingkat`, `nama_lomba`, `penyelenggara`, `sumber_info`, `estimasi_poin_siak`, `tanggal_mulai`, `tanggal_selesai`, `tautan_info`) VALUES
(1, 1,    4, 'GEMASTIK XVIII - Pengembangan Perangkat Lunak',  'Belmawa Kemdiktisaintek', 'Rekomendasi Admin', 60,   '2026-06-01', '2026-10-15', 'https://gemastik.kemdikbud.go.id'),
(2, 1,    4, 'GEMASTIK XVIII - Penambangan Data & AI',         'Belmawa Kemdiktisaintek', 'Rekomendasi Admin', 60,   '2026-06-01', '2026-10-15', 'https://gemastik.kemdikbud.go.id'),
(3, 1,    4, 'LIDM 2026 - Inovasi Teknologi Digital Pendidikan','Puspresnas',             'Rekomendasi Admin', 60,   '2026-05-10', '2026-09-20', 'https://pusatprestasinasional.kemdikbud.go.id'),
(4, 2,    4, 'COMPFEST XVIII - Software Engineering & UI/UX',   'Fasilkom UI',            'Rekomendasi Admin', 55,   '2026-07-01', '2026-11-05', 'https://compfest.id'),
(5, 1,    5, 'ICPC Asia Regional Programming Contest',          'ICPC Foundation',        'Rekomendasi Admin', 100,  '2026-08-15', '2026-12-01', 'https://icpc.global'),
(6, 3,    3, 'West Java Cyber Security CTF 2026',               'Diskominfo Jabar',       'Rekomendasi Admin', 35,   '2026-04-10', '2026-06-20', 'https://ctf.jabarprov.go.id'),
(7, NULL, 4, 'Hackathon EdTech Nasional 2026',                  'Komunitas EdTech ID',    'Mandiri Mahasiswa', NULL, '2026-09-01', '2026-11-25', 'https://edtechhack.id'),
(8, NULL, 2, 'UPI Innovation & Smart Campus Fair 2026',         'Direktorat Kemahasiswaan UPI', 'Mandiri Mahasiswa', NULL, '2026-10-05', '2026-11-30', 'https://kemahasiswaan.upi.edu');

-- 5.16 Kategori Info Lomba (10 baris)
INSERT INTO `kategori_info_lomba` (`id_lomba`, `id_kategori`, `keterangan_subkategori`) VALUES
(1, 1, 'Divisi Pengembangan Perangkat Lunak'),
(2, 2, 'Divisi Penambangan Data'),
(3, 5, 'Divisi Inovasi Teknologi Digital Pendidikan'),
(3, 6, 'Subtema Gamifikasi Pembelajaran'),
(4, 1, 'Software Engineering Academy'),
(4, 3, 'UI/UX Design Challenge'),
(5, 1, 'Competitive Programming & Algorithms'),
(6, 4, 'Jeopardy & Attack-Defense CTF'),
(7, 5, 'EdTech Application Prototype'),
(8, 1, 'Smart Campus Software Innovation');

-- 5.17 Relevansi Lomba terhadap KBK (12 baris)
INSERT INTO `relevansi_lomba_kbk` (`id_lomba`, `id_kbk`, `bobot_kesesuaian`) VALUES
(1, 1, 100),
(1, 5, 75),
(2, 2, 100),
(2, 5, 65),
(3, 4, 100),
(3, 6, 80),
(4, 1, 85),
(4, 6, 95),
(5, 2, 70),
(6, 3, 100),
(7, 4, 90),
(8, 1, 85);

-- ============================================================================
-- 6. SEED DATA TRANSAKSI UTAMA (>= 20 baris per tabel transaksi utama)
--    Mencakup skenario:
--      - Tim 1..20  : Selesai (memiliki laporan_hasil_lomba -> menang & kalah)
--      - Tim 21..25 : Aktif Bimbingan / Pelaksanaan (menguji kuota terpakai & gating surat tugas)
--      - Tim 26..29 : Pendaftaran (Menunggu, Ditolak, Kadaluarsa 3x24 jam, & pengajuan ulang)
-- ============================================================================

-- 6.1 Tim Lomba (29 baris)
INSERT INTO `tim_lomba` (`id_tim`, `id_lomba`, `id_ta`, `nama_tim`, `ide_judul_awal`, `status_tim`, `tanggal_daftar`) VALUES
(1,  1, 4, 'Pilkom Dev Alpha',       'Platform Microlearning Pemrograman Dasar Berbasis Web',          'Bimbingan',   '2025-12-10'),
(2,  2, 4, 'DataMinds UPI',          'Prediksi Risiko Putus Studi Siswa SMK Menggunakan XGBoost',       'Bimbingan',   '2025-12-12'),
(3,  3, 4, 'EduSpark UPI',           'Media Pembelajaran Struktur Data Berbasis WebAR Interaktif',    'Bimbingan',   '2025-12-15'),
(4,  4, 4, 'PixelCraft Pilkom',      'Redesign Aplikasi Aksesibilitas Belajar untuk Siswa Disleksia',  'Bimbingan',   '2026-01-05'),
(5,  6, 4, 'CyberGuard UPI',         'Sistem Honeypot Ringan untuk Deteksi Serangan SSH Kampus',      'Bimbingan',   '2026-01-08'),
(6,  1, 4, 'CodeCrafters UPI',       'Sistem Manajemen Laboratorium Komputer Sekolah Terpadu',        'Bimbingan',   '2026-01-12'),
(7,  2, 4, 'NeuralBumi UPI',         'Klasifikasi Sampah Kampus Cerdas dengan Computer Vision',        'Bimbingan',   '2026-01-15'),
(8,  3, 4, 'GamiLearn Studio',       'Gim Edukasi Logika Algoritma untuk Siswa SMP',                  'Bimbingan',   '2026-01-20'),
(9,  4, 4, 'SyncUI Team',            'Purwarupa Aplikasi Kolaborasi Guru dan Orang Tua Inklusif',      'Bimbingan',   '2026-01-25'),
(10, 5, 4, 'AlgoKnights UPI',        'Optimasi Rute Distribusi Logistik Bencana Berbasis Graf',        'Bimbingan',   '2026-02-01'),
(11, 6, 4, 'SecOps Isola',           'Automasi Audit Kerentanan Aplikasi Web Kampus',                 'Bimbingan',   '2026-02-05'),
(12, 1, 4, 'Isola CloudWorks',       'Aplikasi Pelaporan Prestasi Mahasiswa Terintegrasi SIAK',       'Bimbingan',   '2026-02-10'),
(13, 2, 5, 'VisionEdu Lab',          'Deteksi Fokus Siswa pada Pembelajaran Daring Real-Time',         'Bimbingan',   '2026-07-02'),
(14, 3, 5, 'ArTech Pilkom',          'Simulasi Jaringan Komputer 3D Berbasis Browser untuk SMK',       'Bimbingan',   '2026-07-05'),
(15, 1, 5, 'NexaCode UPI',           'Asisten Koding Interaktif Bahasa Indonesia bagi Pemula',         'Bimbingan',   '2026-07-08'),
(16, 4, 5, 'KaryaUX Pilkom',         'Desain Sistem Layanan Konseling Akademik Mahasiswa Berkelanjutan', 'Bimbingan',  '2026-07-10'),
(17, 6, 5, 'PacketShield UPI',       'Analisis Lalu Lintas Anomali DNS Menggunakan Machine Learning',  'Bimbingan',   '2026-07-14'),
(18, 2, 5, 'StatPulse UPI',          'Pemodelan Prediktif Daya Serap Lulusan Bidang TIK',            'Bimbingan',   '2026-07-18'),
(19, 3, 5, 'MediaKita UPI',          'Modul Interaktif Pemrograman Python Berbasis Gamifikasi',        'Bimbingan',   '2026-07-20'),
(20, 5, 5, 'GraphBuilders UPI',      'Penjadwalan Ujian Bebas Bentrok Berbasis Pewarnaan Graf',      'Bimbingan',   '2026-07-22'),
-- Tim 21..25: Aktif Bimbingan / Pelaksanaan di TA 2026/2027 Ganjil (id_ta = 5)
(21, 1, 5, 'SmartLab Pilkom',        'Sistem Monitoring Kehadiran & Praktikum Berbasis QR Dinamis',    'Bimbingan',   '2026-09-01'),
(22, 2, 5, 'AI-Tutor UPI',           'Chatbot Evaluasi Pemahaman Algoritma Mahasiswa Tingkat Awal',    'Pelaksanaan', '2026-09-03'),
(23, 2, 5, 'DataVision Pilkom',      'Analisis Sentimen Kurikulum Merdeka Bidang Informatika',         'Bimbingan',   '2026-09-06'),
(24, 7, 5, 'EdTech Pioneers',        'Platform Asesmen Diagnostik Literasi Digital Siswa SMA',         'Bimbingan',   '2026-09-10'),
(25, 6, 5, 'ZeroTrust UPI',          'Simulasi Pertahanan Serangan Phishing untuk Civitas Kampus',     'Pelaksanaan', '2026-09-12'),
-- Tim 26..29: Tahap Pendaftaran (Menunggu, Ditolak, Kadaluarsa 3x24 Jam, & Pengajuan Ulang)
(26, 7, 5, 'InovasiKampus Tim',      'Aplikasi Bank Soal Adaptif Berbasis Taksonomi Bloom',            'Pendaftaran', '2026-12-08'),
(27, 8, 5, 'SmartCampus Pilkom',     'Peta Interaktif Aksesibilitas Gedung Kampus UPI Bumi Siliwangi', 'Pendaftaran', '2026-12-02'),
(28, 3, 5, 'Lumina EduTeam',         'Media Pembelajaran Basis Data Relasional Berbasis Visualisasi',  'Pendaftaran', '2026-12-04'),
(29, 4, 5, 'UXplorers UPI',          'Prototipe Portal Beasiswa dan Kompetisi Mahasiswa Terpadu',     'Pendaftaran', '2026-12-07');

-- 6.2 Anggota Tim Lomba (59 baris: setiap Ketua berasal dari PIK, anggota lintas prodi/angkatan)
INSERT INTO `anggota_tim_lomba` (`nim`, `id_tim`, `peran_anggota`, `status_konfirmasi`) VALUES
('2201001', 1,  'Ketua',   'Bergabung'), ('2202001', 1,  'Anggota', 'Bergabung'), ('2301003', 1,  'Anggota', 'Bergabung'),
('2201002', 2,  'Ketua',   'Bergabung'), ('2302002', 2,  'Anggota', 'Bergabung'),
('2301003', 3,  'Ketua',   'Bergabung'), ('2401005', 3,  'Anggota', 'Bergabung'),
('2301004', 4,  'Ketua',   'Bergabung'), ('2405001', 4,  'Anggota', 'Bergabung'),
('2201008', 5,  'Ketua',   'Bergabung'), ('2406001', 5,  'Anggota', 'Bergabung'),
('2301007', 6,  'Ketua',   'Bergabung'), ('2305002', 6,  'Anggota', 'Bergabung'),
('2201001', 7,  'Ketua',   'Bergabung'), ('2203001', 7,  'Anggota', 'Bergabung'),
('2401005', 8,  'Ketua',   'Bergabung'), ('2401006', 8,  'Anggota', 'Bergabung'),
('2401006', 9,  'Ketua',   'Bergabung'), ('2301004', 9,  'Anggota', 'Bergabung'),
('2301011', 10, 'Ketua',   'Bergabung'), ('2202001', 10, 'Anggota', 'Bergabung'),
('2201008', 11, 'Ketua',   'Bergabung'), ('2406001', 11, 'Anggota', 'Bergabung'),
('2201002', 12, 'Ketua',   'Bergabung'), ('2405001', 12, 'Anggota', 'Bergabung'),
('2301003', 13, 'Ketua',   'Bergabung'), ('2302002', 13, 'Anggota', 'Bergabung'),
('2301007', 14, 'Ketua',   'Bergabung'), ('2304001', 14, 'Anggota', 'Bergabung'),
('2401005', 15, 'Ketua',   'Bergabung'), ('2501009', 15, 'Anggota', 'Bergabung'),
('2401012', 16, 'Ketua',   'Bergabung'), ('2305002', 16, 'Anggota', 'Bergabung'),
('2301011', 17, 'Ketua',   'Bergabung'), ('2406001', 17, 'Anggota', 'Bergabung'),
('2201001', 18, 'Ketua',   'Bergabung'), ('2203001', 18, 'Anggota', 'Bergabung'),
('2401006', 19, 'Ketua',   'Bergabung'), ('2501010', 19, 'Anggota', 'Bergabung'),
('2401013', 20, 'Ketua',   'Bergabung'), ('2302002', 20, 'Anggota', 'Bergabung'),
-- Tim 21..25 (Aktif)
('2301003', 21, 'Ketua',   'Bergabung'), ('2405001', 21, 'Anggota', 'Bergabung'),
('2301004', 22, 'Ketua',   'Bergabung'), ('2302002', 22, 'Anggota', 'Bergabung'),
('2401005', 23, 'Ketua',   'Bergabung'), ('2401012', 23, 'Anggota', 'Bergabung'),
('2401006', 24, 'Ketua',   'Bergabung'), ('2304001', 24, 'Anggota', 'Bergabung'),
('2301011', 25, 'Ketua',   'Bergabung'), ('2406001', 25, 'Anggota', 'Bergabung'),
-- Tim 26..29 (Pendaftaran)
('2501009', 26, 'Ketua',   'Bergabung'), ('2501010', 26, 'Anggota', 'Bergabung'),
('2401013', 27, 'Ketua',   'Bergabung'), ('2405001', 27, 'Anggota', 'Menunggu'),
('2401012', 28, 'Ketua',   'Bergabung'), ('2301007', 28, 'Anggota', 'Bergabung'),
('2201002', 29, 'Ketua',   'Bergabung'), ('2305002', 29, 'Anggota', 'Bergabung');

-- 6.3 Pengajuan Pembimbing Tim 1..20 (TA 4 & TA 5 yang sudah selesai)
--     Disisipkan sebagai 'Menunggu' lalu di-UPDATE ke 'Disetujui' agar trigger trg_kurangi_kuota_approve aktif
INSERT INTO `pengajuan_pembimbing` (`id_pengajuan`, `id_tim`, `nidn`, `id_pengajuan_sebelumnya`, `waktu_pengajuan`, `batas_waktu_respon`, `status_pengajuan`) VALUES
(1,  1,  '0412058801', NULL, '2025-12-11 09:00:00', '2025-12-14 09:00:00', 'Menunggu'),
(2,  2,  '0418099002', NULL, '2025-12-13 10:00:00', '2025-12-16 10:00:00', 'Menunggu'),
(3,  3,  '0405078904', NULL, '2025-12-16 08:30:00', '2025-12-19 08:30:00', 'Menunggu'),
(4,  4,  '0414039205', NULL, '2026-01-06 11:00:00', '2026-01-09 11:00:00', 'Menunggu'),
(5,  5,  '0423118503', NULL, '2026-01-09 13:00:00', '2026-01-12 13:00:00', 'Menunggu'),
(6,  6,  '0412058801', NULL, '2026-01-13 09:15:00', '2026-01-16 09:15:00', 'Menunggu'),
(7,  7,  '0429088706', NULL, '2026-01-16 14:00:00', '2026-01-19 14:00:00', 'Menunggu'),
(8,  8,  '0405078904', NULL, '2026-01-21 10:00:00', '2026-01-24 10:00:00', 'Menunggu'),
(9,  9,  '0414039205', NULL, '2026-01-26 15:00:00', '2026-01-29 15:00:00', 'Menunggu'),
(10, 10, '0409129107', NULL, '2026-02-02 09:30:00', '2026-02-05 09:30:00', 'Menunggu'),
(11, 11, '0423118503', NULL, '2026-02-06 11:00:00', '2026-02-09 11:00:00', 'Menunggu'),
(12, 12, '0412058801', NULL, '2026-02-11 08:45:00', '2026-02-14 08:45:00', 'Menunggu'),
(13, 13, '0429088706', NULL, '2026-07-03 09:00:00', '2026-07-06 09:00:00', 'Menunggu'),
(14, 14, '0405078904', NULL, '2026-07-06 10:00:00', '2026-07-09 10:00:00', 'Menunggu'),
(15, 15, '0412058801', NULL, '2026-07-09 11:00:00', '2026-07-12 11:00:00', 'Menunggu'),
(16, 16, '0414039205', NULL, '2026-07-11 13:00:00', '2026-07-14 13:00:00', 'Menunggu'),
(17, 17, '0423118503', NULL, '2026-07-15 10:30:00', '2026-07-18 10:30:00', 'Menunggu'),
(18, 18, '0418099002', NULL, '2026-07-19 09:00:00', '2026-07-22 09:00:00', 'Menunggu'),
(19, 19, '0405078904', NULL, '2026-07-21 14:00:00', '2026-07-24 14:00:00', 'Menunggu'),
(20, 20, '0409129107', NULL, '2026-07-23 16:00:00', '2026-07-26 16:00:00', 'Menunggu');

UPDATE `pengajuan_pembimbing`
SET `status_pengajuan` = 'Disetujui'
WHERE `id_pengajuan` BETWEEN 1 AND 20;

-- 6.4 Laporan Hasil Lomba (20 baris untuk Tim 1..20 -> trg_kembalikan_kuota_selesai otomatis mengembalikan kuota & mengubah status_tim = 'Selesai')
INSERT INTO `laporan_hasil_lomba` (`id_laporan`, `id_tim`, `id_peringkat`, `peringkat_kustom`, `status_menang`, `tautan_karya`, `tanggal_lapor`, `status_verifikasi_admin`) VALUES
(1,  1,  1, NULL,                  1, 'https://github.com/pilkom-upi/microlearning-web',   '2026-03-10 10:00:00', 'Terverifikasi'),
(2,  2,  2, NULL,                  1, 'https://github.com/pilkom-upi/smk-dropout-xgboost', '2026-03-12 11:00:00', 'Terverifikasi'),
(3,  3,  1, NULL,                  1, 'https://github.com/pilkom-upi/webar-struktur-data', '2026-03-18 14:30:00', 'Terverifikasi'),
(4,  4,  4, 'Best Accessibility UI',1,'https://figma.com/@pilkom-upi/pixelcraft',          '2026-03-22 09:15:00', 'Terverifikasi'),
(5,  5,  5, NULL,                  0, 'https://github.com/pilkom-upi/ssh-honeypot-lite',   '2026-03-28 16:00:00', 'Terverifikasi'),
(6,  6,  3, NULL,                  1, 'https://github.com/pilkom-upi/manajemen-lab-smk',   '2026-04-05 13:00:00', 'Terverifikasi'),
(7,  7,  6, NULL,                  0, 'https://github.com/pilkom-upi/vision-smartbin',     '2026-04-10 10:45:00', 'Terverifikasi'),
(8,  8,  2, NULL,                  1, 'https://itch.io/gamilearn-upi/algo-quest',          '2026-04-14 15:20:00', 'Terverifikasi'),
(9,  9,  5, NULL,                  0, 'https://figma.com/@pilkom-upi/syncui-edu',          '2026-04-20 11:10:00', 'Terverifikasi'),
(10, 10, 6, NULL,                  0, 'https://github.com/pilkom-upi/algoknights-graph',   '2026-04-25 17:00:00', 'Terverifikasi'),
(11, 11, 3, NULL,                  1, 'https://github.com/pilkom-upi/secops-audit-web',    '2026-05-02 09:00:00', 'Terverifikasi'),
(12, 12, 1, NULL,                  1, 'https://github.com/pilkom-upi/siak-prestasi-app',   '2026-05-10 14:00:00', 'Terverifikasi'),
(13, 13, 2, NULL,                  1, 'https://github.com/pilkom-upi/visionedu-focus',     '2026-09-25 10:30:00', 'Terverifikasi'),
(14, 14, 1, NULL,                  1, 'https://github.com/pilkom-upi/artech-3d-net',       '2026-09-28 11:45:00', 'Terverifikasi'),
(15, 15, 5, NULL,                  0, 'https://github.com/pilkom-upi/nexacode-id',         '2026-10-02 09:20:00', 'Terverifikasi'),
(16, 16, 3, NULL,                  1, 'https://figma.com/@pilkom-upi/karyaux-konseling',   '2026-10-05 16:10:00', 'Menunggu'),
(17, 17, 6, NULL,                  0, 'https://github.com/pilkom-upi/packetshield-dns',    '2026-10-08 13:00:00', 'Terverifikasi'),
(18, 18, 4, 'Best Analytical Model',1,'https://github.com/pilkom-upi/statpulse-tik',       '2026-10-12 15:00:00', 'Menunggu'),
(19, 19, 2, NULL,                  1, 'https://github.com/pilkom-upi/mediakita-python',    '2026-10-16 10:00:00', 'Revisi'),
(20, 20, 5, NULL,                  0, 'https://github.com/pilkom-upi/graphbuilders-exam',  '2026-10-20 14:30:00', 'Terverifikasi');

-- 6.5 Pengajuan Pembimbing Tim 21..29 (Aktif & Pendaftaran/Ditolak/Kadaluarsa/Ulang)
--     Total baris pengajuan_pembimbing = 33 baris (>= 20)
INSERT INTO `pengajuan_pembimbing` (`id_pengajuan`, `id_tim`, `nidn`, `id_pengajuan_sebelumnya`, `waktu_pengajuan`, `batas_waktu_respon`, `status_pengajuan`) VALUES
-- Skenario ditolak & pengajuan ulang untuk Tim 21
(21, 21, '0414039205', NULL, '2026-09-01 09:00:00', '2026-09-04 09:00:00', 'Ditolak'),
(22, 21, '0412058801', 21,   '2026-09-02 10:00:00', '2026-09-05 10:00:00', 'Menunggu'),
-- Tim 22, 23, 24: Dibimbing oleh 0418099002 (kuota menjadi 3/3 PENUH di TA 5)
(23, 22, '0418099002', NULL, '2026-09-03 08:00:00', '2026-09-06 08:00:00', 'Menunggu'),
(24, 23, '0418099002', NULL, '2026-09-06 10:00:00', '2026-09-09 10:00:00', 'Menunggu'),
(25, 24, '0418099002', NULL, '2026-09-10 11:00:00', '2026-09-13 11:00:00', 'Menunggu'),
-- Tim 25: Dibimbing oleh 0423118503 (kuota menjadi 1/3 di TA 5)
(26, 25, '0423118503', NULL, '2026-09-12 09:30:00', '2026-09-15 09:30:00', 'Menunggu'),
-- Tim 26: Pengajuan aktif Menunggu (belum lewat 72 jam dari 2026-12-09 13:00)
(27, 26, '0405078904', NULL, '2026-12-08 10:00:00', '2026-12-11 10:00:00', 'Menunggu'),
-- Tim 27: Kadaluarsa 3x24 jam -> pengajuan ulang tertaut id_pengajuan_sebelumnya = 28
(28, 27, '0414039205', NULL, '2026-12-02 08:00:00', '2026-12-05 08:00:00', 'Kadaluarsa'),
(29, 27, '0412058801', 28,   '2026-12-07 14:00:00', '2026-12-10 14:00:00', 'Menunggu'),
-- Tim 28: Ditolak dosen -> pengajuan ulang tertaut id_pengajuan_sebelumnya = 30
(30, 28, '0409129107', NULL, '2026-12-04 09:00:00', '2026-12-07 09:00:00', 'Ditolak'),
(31, 28, '0405078904', 30,   '2026-12-08 09:00:00', '2026-12-11 09:00:00', 'Menunggu'),
-- Tim 29: Kadaluarsa 3x24 jam (siap ajukan ulang oleh mahasiswa di UI) & contoh waiting hampir expired
(32, 29, '0429088706', NULL, '2026-12-03 10:00:00', '2026-12-06 10:00:00', 'Kadaluarsa'),
-- Contoh pengajuan yang baru saja melewati batas waktu 72 jam (masih Menunggu di DB untuk uji auto-expire PHP)
(33, 29, '0414039205', 32,   '2026-12-06 11:00:00', '2026-12-09 11:00:00', 'Menunggu');

-- Setujui pengajuan untuk Tim 21..25 (trigger menambah kuota_terpakai menjadi: 0412058801=1, 0418099002=3, 0423118503=1)
UPDATE `pengajuan_pembimbing`
SET `status_pengajuan` = 'Disetujui'
WHERE `id_pengajuan` IN (22, 23, 24, 25, 26);

-- 6.6 Log Penolakan Pembimbing (4 baris)
INSERT INTO `log_penolakan_pembimbing` (`id_log_tolak`, `id_pengajuan`, `alasan_penolakan`, `jenis_batal`, `waktu_kejadian`) VALUES
(1, 21, 'Jadwal bentrok dengan kegiatan penelitian hibah di luar kota pada bulan ini.', 'Ditolak Dosen', '2026-09-01 18:30:00'),
(2, 28, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.',                  'Kadaluarsa 3x24 Jam', '2026-12-05 08:05:00'),
(3, 30, 'Topik media pembelajaran lebih sesuai dengan KBK Teknologi Pendidikan.',         'Ditolak Dosen', '2026-12-05 11:15:00'),
(4, 32, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.',                  'Kadaluarsa 3x24 Jam', '2026-12-06 10:05:00');

-- 6.7 Draf Ide Proposal Berversi (26 baris)
INSERT INTO `draf_ide_proposal` (`id_draf`, `id_tim`, `judul_draf`, `file_proposal`, `versi_draf`, `tanggal_unggah`) VALUES
(1,  1,  'Proposal Awal Microlearning Web',                  'uploads/proposal/tim1_v1.pdf',  1, '2025-12-18 10:00:00'),
(2,  1,  'Revisi 1 Proposal Microlearning Web',              'uploads/proposal/tim1_v2.pdf',  2, '2025-12-26 14:00:00'),
(3,  2,  'Proposal Prediksi Putus Studi XGBoost',            'uploads/proposal/tim2_v1.pdf',  1, '2025-12-20 09:00:00'),
(4,  3,  'Proposal WebAR Struktur Data v1',                  'uploads/proposal/tim3_v1.pdf',  1, '2025-12-22 11:00:00'),
(5,  3,  'Proposal Final WebAR Struktur Data',               'uploads/proposal/tim3_v2.pdf',  2, '2026-01-04 16:00:00'),
(6,  4,  'Draf UI Aksesibilitas Disleksia',                  'uploads/proposal/tim4_v1.pdf',  1, '2026-01-12 10:00:00'),
(7,  5,  'Draf Arsitektur Honeypot SSH',                     'uploads/proposal/tim5_v1.pdf',  1, '2026-01-15 13:00:00'),
(8,  6,  'Draf Sistem Lab Komputer SMK',                     'uploads/proposal/tim6_v1.pdf',  1, '2026-01-18 09:00:00'),
(9,  7,  'Draf SmartBin Computer Vision',                    'uploads/proposal/tim7_v1.pdf',  1, '2026-01-22 11:00:00'),
(10, 8,  'Draf Game Design Document AlgoQuest',              'uploads/proposal/tim8_v1.pdf',  1, '2026-01-28 15:00:00'),
(11, 9,  'Draf Prototipe SyncUI',                            'uploads/proposal/tim9_v1.pdf',  1, '2026-02-02 10:00:00'),
(12, 10, 'Draf Algoritma Optimasi Graf Logistik',            'uploads/proposal/tim10_v1.pdf', 1, '2026-02-08 09:00:00'),
(13, 11, 'Draf Scanner Kerentanan Web',                      'uploads/proposal/tim11_v1.pdf', 1, '2026-02-12 14:00:00'),
(14, 12, 'Draf Integrasi SIAK Prestasi',                     'uploads/proposal/tim12_v1.pdf', 1, '2026-02-16 10:00:00'),
(15, 13, 'Draf Deteksi Fokus Daring',                        'uploads/proposal/tim13_v1.pdf', 1, '2026-07-10 09:00:00'),
(16, 14, 'Draf Simulasi Jaringan 3D',                        'uploads/proposal/tim14_v1.pdf', 1, '2026-07-14 11:00:00'),
(17, 15, 'Draf Asisten Koding NexaCode',                     'uploads/proposal/tim15_v1.pdf', 1, '2026-07-17 13:00:00'),
(18, 16, 'Draf Desain Sistem Konseling',                     'uploads/proposal/tim16_v1.pdf', 1, '2026-07-20 10:00:00'),
(19, 17, 'Draf Anomali DNS ML',                              'uploads/proposal/tim17_v1.pdf', 1, '2026-07-24 14:00:00'),
(20, 18, 'Draf Prediksi Daya Serap Lulusan',                 'uploads/proposal/tim18_v1.pdf', 1, '2026-07-27 11:00:00'),
(21, 19, 'Draf Modul Gamifikasi Python',                     'uploads/proposal/tim19_v1.pdf', 1, '2026-07-30 15:00:00'),
(22, 20, 'Draf Pewarnaan Graf Jadwal Ujian',                 'uploads/proposal/tim20_v1.pdf', 1, '2026-08-03 09:00:00'),
(23, 21, 'Proposal SmartLab QR Dinamis v1',                  'uploads/proposal/tim21_v1.pdf', 1, '2026-09-10 10:00:00'),
(24, 21, 'Proposal SmartLab QR Dinamis v2 (Revisi Dosbing)', 'uploads/proposal/tim21_v2.pdf', 2, '2026-09-25 16:00:00'),
(25, 22, 'Proposal AI-Tutor Evaluasi Algoritma',             'uploads/proposal/tim22_v1.pdf', 1, '2026-09-12 09:00:00'),
(26, 23, 'Proposal DataVision Sentimen Kurikulum v1',        'uploads/proposal/tim23_v1.pdf', 1, '2026-09-18 11:00:00');

-- 6.8 Judul Final Lomba (24 baris: Tim 1..22 & 25 ACC=1; Tim 23 & 24 ACC=0 untuk uji gating Surat Tugas)
INSERT INTO `judul_final_lomba` (`id_judul_final`, `id_tim`, `judul_fix`, `abstrak_singkat`, `tanggal_penetapan`, `status_acc_dosbing`) VALUES
(1,  1,  'CodeMicro: Platform Microlearning Pemrograman Dasar Adaptif',      'Aplikasi web pembelajaran pemrograman modular.', '2026-01-05', 1),
(2,  2,  'EduGuard AI: Prediksi Risiko Putus Studi Siswa SMK via XGBoost',   'Model klasifikasi risiko putus sekolah.',      '2026-01-08', 1),
(3,  3,  'StructAR: Media Pembelajaran Struktur Data Berbasis WebAR',        'Visualisasi linked list & tree via AR.',       '2026-01-10', 1),
(4,  4,  'LexiEase: Antarmuka Pembelajaran Inklusif bagi Siswa Disleksia',   'Desain UI ramah disleksia berbasis WCAG.',     '2026-01-20', 1),
(5,  5,  'HoneyShield: Honeypot Ringan Deteksi Intrusi SSH Kampus',          'Simulasi layanan SSH untuk log serangan.',     '2026-01-25', 1),
(6,  6,  'LabSync SMK: Sistem Tata Kelola Laboratorium Komputer Terpadu',    'Inventarisasi dan penjadwalan lab berbasis web.','2026-01-28', 1),
(7,  7,  'EcoSight: Klasifikasi Otomatis Sampah Kampus dengan YOLOv8',       'Deteksi objek sampah organik dan anorganik.',  '2026-02-02', 1),
(8,  8,  'AlgoQuest: Gim Edukasi Logika Percabangan dan Perulangan SMP',     'Gim petualangan 2D berbasis tantangan kode.',  '2026-02-06', 1),
(9,  9,  'SyncParent: Portal Kolaborasi Guru dan Orang Tua Inklusif',        'Desain UX komunikasi perkembangan belajar.',   '2026-02-12', 1),
(10, 10, 'ResQRoute: Optimasi Distribusi Logistik Bencana Berbasis Graf',    'Algoritma jalur terpendek multi-kendala.',     '2026-02-18', 1),
(11, 11, 'VulnScan UPI: Automasi Audit Keamanan OWASP Aplikasi Web',         'Pemindai kerentanan web otomatis.',            '2026-02-22', 1),
(12, 12, 'SIM-Prestasi: Integrasi Pelaporan Lomba Mahasiswa ke SIAK',        'Dashboard terpusat manajemen prestasi.',       '2026-02-28', 1),
(13, 13, 'FocusTrack: Deteksi Atensi Siswa Real-Time di Kelas Daring',       'Analisis pose wajah dan fokus berbasis CV.',   '2026-07-20', 1),
(14, 14, 'NetSim3D: Laboratorium Virtual Jaringan Komputer Berbasis Browser','Simulasi topologi TCP/IP interaktif.',         '2026-07-25', 1),
(15, 15, 'NexaCode ID: Asisten Penulisan Kode Berbahasa Indonesia',          'Umpan balik sintaks dan semantik pemula.',     '2026-07-28', 1),
(16, 16, 'CarePath: Desain Sistem Konseling Akademik Berkelanjutan',         'Pengalaman pengguna layanan bimbingan PA.',    '2026-08-01', 1),
(17, 17, 'DNSWatch: Deteksi Lalu Lintas DNS Anomali Berbasis ML',            'Identifikasi DNS tunneling secara real-time.', '2026-08-05', 1),
(18, 18, 'CareerPulse: Prediksi Daya Serap Lulusan TIK pada Industri',       'Analisis tren kebutuhan keahlian industri.',   '2026-08-09', 1),
(19, 19, 'PyPlay: Modul Interaktif Python dengan Mekanik Gamifikasi',        'Latihan pemrograman berpoin dan lencana.',     '2026-08-12', 1),
(20, 20, 'SchedGraph: Penjadwalan Ujian Bebas Bentrok dengan Graph Coloring','Implementasi algoritma Welsh-Powell.',         '2026-08-15', 1),
(21, 21, 'SmartLab QR: Sistem Presensi Praktikum Dinamis Anti-Titip Absen',  'QR Code terenkripsi berbasis TOTP per 30 detik.','2026-10-01', 1),
(22, 22, 'AlgoMentor: Chatbot Evaluasi Pemahaman Algoritma Mahasiswa',       'LLM terpandu rubrik pemrograman dasar.',       '2026-09-25', 1),
(23, 23, 'EduPulse: Analisis Sentimen Implementasi Informatika Kurikulum Merdeka', 'Menunggu review akhir abstrak oleh dosen pembimbing.', '2026-10-15', 0),
(24, 25, 'PhishGuard: Simulasi Pelatihan Kesadaran Phishing Civitas Kampus', 'Modul simulasi serangan rekayasa sosial.',     '2026-10-05', 1);

-- 6.9 Log Bimbingan (25 baris >= 20)
INSERT INTO `log_bimbingan` (`id_bimbingan`, `id_tim`, `nidn`, `tanggal_bimbingan`, `topik_bahasan`, `catatan_revisi`, `status_validasi`) VALUES
(1,  1,  '0412058801', '2025-12-20', 'Perumusan masalah & arsitektur sistem microlearning', 'Perjelas alur adaptasi materi per level.', 'Tervalidasi'),
(2,  1,  '0412058801', '2026-01-04', 'Finalisasi judul dan demo MVP modul 1',               'Siap diajukan ke babak penyisihan.',       'Tervalidasi'),
(3,  2,  '0418099002', '2025-12-22', 'Eksplorasi dataset siswa SMK & preprocessing',        'Tangani imbalance class dengan SMOTE.',     'Tervalidasi'),
(4,  3,  '0405078904', '2025-12-28', 'Desain marker WebAR untuk materi tree & graph',       'Tambahkan panduan suara untuk aksesibilitas.','Tervalidasi'),
(5,  4,  '0414039205', '2026-01-15', 'Audit kontras warna & pemilihan font disleksia',      'Gunakan OpenDyslexic atau spasi huruf lebar.','Tervalidasi'),
(6,  5,  '0423118503', '2026-01-19', 'Konfigurasi sandbox container untuk honeypot SSH',    'Isolasi jaringan agar tidak tembus host.',  'Tervalidasi'),
(7,  6,  '0412058801', '2026-01-24', 'Skema basis data inventaris lab komputer',            'Normalisasi tabel peminjaman alat.',        'Tervalidasi'),
(8,  7,  '0429088706', '2026-01-29', 'Pelatihan model YOLOv8 pada dataset sampah lokal',    'Perbanyak sampel kondisi pencahayaan redup.','Tervalidasi'),
(9,  8,  '0405078904', '2026-02-02', 'Balancing level gim algoritma untuk siswa SMP',       'Level 3 terlalu sulit, turunkan kurva.',    'Tervalidasi'),
(10, 9,  '0414039205', '2026-02-08', 'Pengujian usability prototipe Figma',                 'Sederhanakan navigasi menu orang tua.',     'Tervalidasi'),
(11, 10, '0409129107', '2026-02-14', 'Analisis kompleksitas algoritma rute logistik',       'Bandingkan Dijkstra vs A* pada graf besar.','Tervalidasi'),
(12, 11, '0423118503', '2026-02-18', 'Daftar rule pengujian OWASP Top 10',                  'Tambahkan deteksi SSRF dan IDOR.',          'Tervalidasi'),
(13, 12, '0412058801', '2026-02-24', 'Integrasi REST API prestasi mahasiswa',               'Dokumentasikan endpoint dengan OpenAPI.',   'Tervalidasi'),
(14, 13, '0429088706', '2026-07-16', 'Kalibrasi deteksi orientasi kepala siswa',            'Pastikan privasi video tidak disimpan.',    'Tervalidasi'),
(15, 14, '0405078904', '2026-07-22', 'Uji performa WebGL simulasi jaringan di browser',     'Optimasi jumlah poligon objek router.',     'Tervalidasi'),
(16, 15, '0412058801', '2026-07-25', 'Evaluasi pesan kesalahan kompilasi bahasa Indonesia', 'Gunakan contoh perbaikan kode singkat.',    'Tervalidasi'),
(17, 16, '0414039205', '2026-07-29', 'Alur wawancara pengguna dengan dosen PA',            'Tambahkan persona mahasiswa tingkat akhir.','Tervalidasi'),
(18, 17, '0423118503', '2026-08-01', 'Ekstraksi fitur entropy domain DNS',                  'Uji dengan dataset trafik kampus normal.',  'Tervalidasi'),
(19, 18, '0418099002', '2026-08-05', 'Validasi fitur model prediksi daya serap',            'Sertakan analisis feature importance.',     'Tervalidasi'),
(20, 19, '0405078904', '2026-08-09', 'Penyusunan rubrik poin dan lencana modul Python',     'Sesuaikan dengan capaian CP mata kuliah.',  'Tervalidasi'),
(21, 20, '0409129107', '2026-08-13', 'Uji skala besar 500 mata kuliah pewarnaan graf',      'Waktu eksekusi sudah di bawah 2 detik.',    'Tervalidasi'),
(22, 21, '0412058801', '2026-09-15', 'Review desain protokol TOTP QR Code praktikum',       'Tambahkan validasi geofencing ringan.',     'Tervalidasi'),
(23, 21, '0412058801', '2026-10-02', 'Persiapan demo & pengujian beban 100 mahasiswa',      NULL,                                        'Menunggu'),
(24, 22, '0418099002', '2026-09-20', 'Evaluasi akurasi jawaban chatbot AlgoMentor',         'Batasi halusinasi dengan RAG materi dosen.','Tervalidasi'),
(25, 25, '0423118503', '2026-10-08', 'Review skenario simulasi email phishing edukatif',     NULL,                                        'Menunggu');

-- 6.10 Surat Dispensasi (10 baris)
INSERT INTO `surat_dispensasi` (`id_dispen`, `id_tim`, `nomor_surat`, `tanggal_izin_mulai`, `tanggal_izin_selesai`, `keperluan`, `status_surat`) VALUES
(1,  1,  '012/UN40.A3.1/KM/2026', '2026-03-04', '2026-03-07', 'Mengikuti Babak Final GEMASTIK',              'Terbit'),
(2,  2,  '013/UN40.A3.1/KM/2026', '2026-03-05', '2026-03-08', 'Presentasi Final Penambangan Data',           'Terbit'),
(3,  3,  '018/UN40.A3.1/KM/2026', '2026-03-14', '2026-03-16', 'Final Nasional LIDM Teknologi Digital',       'Terbit'),
(4,  13, '064/UN40.A3.1/KM/2026', '2026-09-20', '2026-09-23', 'Babak Final GEMASTIK Penambangan Data',       'Terbit'),
(5,  14, '067/UN40.A3.1/KM/2026', '2026-09-24', '2026-09-26', 'Pameran & Final LIDM Nasional',               'Terbit'),
(6,  22, '088/UN40.A3.1/KM/2026', '2026-11-10', '2026-11-12', 'Presentasi Semifinal Lomba AI Nasional',      'Terbit'),
(7,  25, '092/UN40.A3.1/KM/2026', '2026-11-18', '2026-11-19', 'Babak Final West Java Cyber Security CTF',    'Diproses'),
(8,  21, NULL,                    '2026-12-14', '2026-12-15', 'Bootcamp & Presentasi Tahap 2 GEMASTIK',      'Diajukan'),
(9,  24, NULL,                    '2026-12-16', '2026-12-17', 'Pemaparan Karya Hackathon EdTech Nasional',   'Diajukan'),
(10, 23, NULL,                    '2026-11-01', '2026-11-01', 'Izin survei lapangan di luar jadwal resmi',   'Ditolak');

-- 6.11 Surat Tugas (15 baris: hanya untuk tim dengan judul_final ACC = 1)
INSERT INTO `surat_tugas` (`id_surat_tugas`, `id_tim`, `id_admin`, `nomor_surat`, `tanggal_terbit`, `file_surat_tugas`, `status_verifikasi`) VALUES
(1,  1,  1, 'ST-001/UN40.A3.1/2026', '2026-02-20', 'uploads/surat_tugas/st_tim1.pdf',  'Terbit'),
(2,  2,  1, 'ST-002/UN40.A3.1/2026', '2026-02-22', 'uploads/surat_tugas/st_tim2.pdf',  'Terbit'),
(3,  3,  1, 'ST-003/UN40.A3.1/2026', '2026-02-25', 'uploads/surat_tugas/st_tim3.pdf',  'Terbit'),
(4,  4,  2, 'ST-004/UN40.A3.1/2026', '2026-03-01', 'uploads/surat_tugas/st_tim4.pdf',  'Terbit'),
(5,  6,  1, 'ST-006/UN40.A3.1/2026', '2026-03-05', 'uploads/surat_tugas/st_tim6.pdf',  'Terbit'),
(6,  8,  1, 'ST-008/UN40.A3.1/2026', '2026-03-10', 'uploads/surat_tugas/st_tim8.pdf',  'Terbit'),
(7,  11, 2, 'ST-011/UN40.A3.1/2026', '2026-03-15', 'uploads/surat_tugas/st_tim11.pdf', 'Terbit'),
(8,  12, 1, 'ST-012/UN40.A3.1/2026', '2026-03-20', 'uploads/surat_tugas/st_tim12.pdf', 'Terbit'),
(9,  13, 1, 'ST-013/UN40.A3.1/2026', '2026-09-01', 'uploads/surat_tugas/st_tim13.pdf', 'Terbit'),
(10, 14, 1, 'ST-014/UN40.A3.1/2026', '2026-09-05', 'uploads/surat_tugas/st_tim14.pdf', 'Terbit'),
(11, 16, 2, 'ST-016/UN40.A3.1/2026', '2026-09-10', 'uploads/surat_tugas/st_tim16.pdf', 'Terbit'),
(12, 18, 1, 'ST-018/UN40.A3.1/2026', '2026-09-12', 'uploads/surat_tugas/st_tim18.pdf', 'Terbit'),
(13, 22, 1, 'ST-022/UN40.A3.1/2026', '2026-10-15', 'uploads/surat_tugas/st_tim22.pdf', 'Terbit'),
(14, 25, 1, 'ST-025/UN40.A3.1/2026', '2026-10-20', 'uploads/surat_tugas/st_tim25.pdf', 'Terbit'),
(15, 21, NULL, NULL,                 NULL,         NULL,                               'Diajukan');

-- 6.12 Sertifikat Lomba (24 baris: minimal 1 untuk setiap laporan Tim 1..20)
INSERT INTO `sertifikat_lomba` (`id_sertifikat`, `id_laporan`, `nim`, `jenis_sertifikat`, `nomor_sertifikat`, `file_sertifikat`) VALUES
(1,  1,  '2201001', 'Pemenang', 'CERT/GEM/2026/001', 'uploads/sertifikat/lap1_2201001.pdf'),
(2,  1,  '2202001', 'Pemenang', 'CERT/GEM/2026/002', 'uploads/sertifikat/lap1_2202001.pdf'),
(3,  2,  '2201002', 'Pemenang', 'CERT/GEM/2026/015', 'uploads/sertifikat/lap2_2201002.pdf'),
(4,  3,  '2301003', 'Pemenang', 'CERT/LIDM/2026/003','uploads/sertifikat/lap3_2301003.pdf'),
(5,  3,  '2401005', 'Pemenang', 'CERT/LIDM/2026/004','uploads/sertifikat/lap3_2401005.pdf'),
(6,  4,  '2301004', 'Pemenang', 'CERT/CF/2026/021',  'uploads/sertifikat/lap4_2301004.pdf'),
(7,  5,  '2201008', 'Peserta',  'CERT/CTF/2026/045', 'uploads/sertifikat/lap5_2201008.pdf'),
(8,  6,  '2301007', 'Pemenang', 'CERT/GEM/2026/033', 'uploads/sertifikat/lap6_2301007.pdf'),
(9,  7,  '2201001', 'Peserta',  'CERT/GEM/2026/088', 'uploads/sertifikat/lap7_2201001.pdf'),
(10, 8,  '2401005', 'Pemenang', 'CERT/LIDM/2026/019','uploads/sertifikat/lap8_2401005.pdf'),
(11, 9,  '2401006', 'Peserta',  'CERT/CF/2026/077',  'uploads/sertifikat/lap9_2401006.pdf'),
(12, 10, '2301011', 'Peserta',  'CERT/ICPC/2026/102','uploads/sertifikat/lap10_2301011.pdf'),
(13, 11, '2201008', 'Pemenang', 'CERT/CTF/2026/012', 'uploads/sertifikat/lap11_2201008.pdf'),
(14, 12, '2201002', 'Pemenang', 'CERT/GEM/2026/005', 'uploads/sertifikat/lap12_2201002.pdf'),
(15, 13, '2301003', 'Pemenang', 'CERT/GEM18/2026/09','uploads/sertifikat/lap13_2301003.pdf'),
(16, 13, '2302002', 'Pemenang', 'CERT/GEM18/2026/10','uploads/sertifikat/lap13_2302002.pdf'),
(17, 14, '2301007', 'Pemenang', 'CERT/LIDM26/001',   'uploads/sertifikat/lap14_2301007.pdf'),
(18, 15, '2401005', 'Peserta',  'CERT/GEM18/2026/71','uploads/sertifikat/lap15_2401005.pdf'),
(19, 16, '2401012', 'Pemenang', 'CERT/CF18/2026/14', 'uploads/sertifikat/lap16_2401012.pdf'),
(20, 17, '2301011', 'Peserta',  'CERT/CTF26/099',    'uploads/sertifikat/lap17_2301011.pdf'),
(21, 18, '2201001', 'Pemenang', 'CERT/GEM18/2026/22','uploads/sertifikat/lap18_2201001.pdf'),
(22, 19, '2401006', 'Pemenang', 'CERT/LIDM26/008',   'uploads/sertifikat/lap19_2401006.pdf'),
(23, 20, '2401013', 'Peserta',  'CERT/ICPC26/118',   'uploads/sertifikat/lap20_2401013.pdf'),
(24, 14, '2304001', 'Pemenang', 'CERT/LIDM26/002',   'uploads/sertifikat/lap14_2304001.pdf');

-- 6.13 Dokumentasi Karya (22 baris: minimal 1 per laporan Tim 1..20)
INSERT INTO `dokumentasi_karya` (`id_dokumentasi`, `id_laporan`, `jenis_dokumentasi`, `file_foto`, `keterangan_foto`) VALUES
(1,  1,  'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok1_hadiah.jpg',  'Penyerahan piala Juara 1'),
(2,  1,  'Tangkapan Layar Karya',  'uploads/dokumentasi/dok1_ui.png',      'Tampilan dashboard CodeMicro'),
(3,  2,  'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok2_hadiah.jpg',  'Podium Juara 2 Data Mining'),
(4,  3,  'Foto Kegiatan',          'uploads/dokumentasi/dok3_demo.jpg',    'Presentasi demo WebAR'),
(5,  4,  'Tangkapan Layar Karya',  'uploads/dokumentasi/dok4_ui.png',      'Prototipe Figma LexiEase'),
(6,  5,  'Foto Kegiatan',          'uploads/dokumentasi/dok5_ctf.jpg',     'Tim saat babak final CTF'),
(7,  6,  'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok6_hadiah.jpg',  'Penghargaan Juara 3'),
(8,  7,  'Tangkapan Layar Karya',  'uploads/dokumentasi/dok7_cv.png',      'Hasil deteksi objek YOLOv8'),
(9,  8,  'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok8_hadiah.jpg',  'Tim GamiLearn menerima medali'),
(10, 9,  'Tangkapan Layar Karya',  'uploads/dokumentasi/dok9_ui.png',      'Mockup SyncParent'),
(11, 10, 'Foto Kegiatan',          'uploads/dokumentasi/dok10_contest.jpg','Ruang kompetisi ICPC'),
(12, 11, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok11_hadiah.jpg', 'Juara 3 CTF Jawa Barat'),
(13, 12, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok12_hadiah.jpg', 'Juara 1 PPL Nasional'),
(14, 13, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok13_hadiah.jpg', 'Juara 2 Penambangan Data'),
(15, 14, 'Foto Kegiatan',          'uploads/dokumentasi/dok14_booth.jpg',  'Pameran karya NetSim3D'),
(16, 14, 'Tangkapan Layar Karya',  'uploads/dokumentasi/dok14_3d.png',     'Simulasi jaringan 3D'),
(17, 15, 'Foto Kegiatan',          'uploads/dokumentasi/dok15_pitch.jpg',  'Pitching babak final'),
(18, 16, 'Tangkapan Layar Karya',  'uploads/dokumentasi/dok16_ui.png',     'Layar utama CarePath'),
(19, 17, 'Foto Kegiatan',          'uploads/dokumentasi/dok17_lab.jpg',    'Pengujian trafik DNS'),
(20, 18, 'Tangkapan Layar Karya',  'uploads/dokumentasi/dok18_chart.png',  'Grafik prediksi daya serap'),
(21, 19, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok19_hadiah.jpg', 'Juara 2 LIDM'),
(22, 20, 'Foto Kegiatan',          'uploads/dokumentasi/dok20_team.jpg',   'Foto bersama setelah sesi coding');

-- 6.14 Rincian Biaya Awal (25 baris >= 20, campuran Pribadi/Tim & Kerjasama Dosen Pembimbing)
INSERT INTO `rincian_biaya_awal` (`id_biaya`, `id_tim`, `nama_pengeluaran`, `sumber_dana_talangan`, `nominal`, `bukti_struk`, `tanggal_transaksi`) VALUES
(1,  1,  'Biaya Pendaftaran Lomba & Server Cloud',    'Pribadi/Tim',               350000.00,  'uploads/struk/struk1.jpg',  '2026-01-10'),
(2,  1,  'Transportasi Kereta Api PP Bandung-Jakarta','Kerjasama Dosen Pembimbing',600000.00,  'uploads/struk/struk2.jpg',  '2026-03-03'),
(3,  2,  'Sewa GPU Cloud Training Model',             'Kerjasama Dosen Pembimbing',450000.00,  'uploads/struk/struk3.jpg',  '2026-01-15'),
(4,  2,  'Cetak Poster & Banner Presentasi',          'Pribadi/Tim',               150000.00,  'uploads/struk/struk4.jpg',  '2026-03-04'),
(5,  3,  'Registrasi Tim Finalis LIDM',               'Pribadi/Tim',               250000.00,  'uploads/struk/struk5.jpg',  '2026-01-20'),
(6,  3,  'Akomodasi Penginapan Tim (2 Malam)',        'Kerjasama Dosen Pembimbing',900000.00,  'uploads/struk/struk6.jpg',  '2026-03-14'),
(7,  4,  'Biaya Pendaftaran COMPFEST UI',             'Pribadi/Tim',               200000.00,  'uploads/struk/struk7.jpg',  '2026-01-25'),
(8,  5,  'VPS Pengujian Keamanan 2 Bulan',            'Pribadi/Tim',               300000.00,  'uploads/struk/struk8.jpg',  '2026-01-28'),
(9,  6,  'Domain & Hosting Demo LabSync',             'Pribadi/Tim',               280000.00,  'uploads/struk/struk9.jpg',  '2026-02-01'),
(10, 6,  'Transportasi Babak Final',                  'Kerjasama Dosen Pembimbing',520000.00,  'uploads/struk/struk10.jpg', '2026-03-28'),
(11, 8,  'Lisensi Aset Audio & Ilustrasi Gim',        'Pribadi/Tim',               320000.00,  'uploads/struk/struk11.jpg', '2026-02-10'),
(12, 11, 'Registrasi CTF Regional Jawa Barat',        'Pribadi/Tim',               150000.00,  'uploads/struk/struk12.jpg', '2026-02-15'),
(13, 12, 'Biaya Cloud API & Deployment Final',        'Kerjasama Dosen Pembimbing',400000.00,  'uploads/struk/struk13.jpg', '2026-02-20'),
(14, 12, 'Cetak Dokumen Teknis & Proposal',           'Pribadi/Tim',               120000.00,  'uploads/struk/struk14.jpg', '2026-04-28'),
(15, 13, 'Sewa GPU Pelatihan Video CV',               'Kerjasama Dosen Pembimbing',750000.00,  'uploads/struk/struk15.jpg', '2026-08-01'),
(16, 13, 'Tiket Transportasi Tim Final',              'Pribadi/Tim',               500000.00,  'uploads/struk/struk16.jpg', '2026-09-19'),
(17, 14, 'Registrasi LIDM & Materi Pameran',          'Pribadi/Tim',               450000.00,  'uploads/struk/struk17.jpg', '2026-08-05'),
(18, 14, 'Akomodasi Tim Pameran Nasional',            'Kerjasama Dosen Pembimbing',850000.00,  'uploads/struk/struk18.jpg', '2026-09-23'),
(19, 16, 'Biaya Registrasi UI/UX Challenge',          'Pribadi/Tim',               225000.00,  'uploads/struk/struk19.jpg', '2026-08-12'),
(20, 18, 'Akses Dataset Riset & Server Uji',          'Pribadi/Tim',               375000.00,  'uploads/struk/struk20.jpg', '2026-08-18'),
(21, 19, 'Pencetakan Panduan & Aset Gim Edukasi',     'Pribadi/Tim',               290000.00,  'uploads/struk/struk21.jpg', '2026-08-22'),
(22, 21, 'Pembelian Modul QR Scanner Uji Lab',        'Pribadi/Tim',               180000.00,  'uploads/struk/struk22.jpg', '2026-09-20'),
(23, 22, 'Token API Model Evaluasi Pembelajaran',     'Kerjasama Dosen Pembimbing',350000.00,  'uploads/struk/struk23.jpg', '2026-09-28'),
(24, 24, 'Registrasi Awal Hackathon EdTech',          'Pribadi/Tim',               150000.00,  'uploads/struk/struk24.jpg', '2026-09-15'),
(25, 25, 'Server Simulasi Lingkungan CTF',            'Pribadi/Tim',               275000.00,  'uploads/struk/struk25.jpg', '2026-10-01');

-- 6.15 Klaim Reimbursement (10 baris: khusus tim yang menang status_menang = 1)
INSERT INTO `klaim_reimbursement` (`id_reimburse`, `id_laporan`, `id_admin`, `total_diajukan`, `total_disetujui`, `status_pencairan`, `tanggal_cair`) VALUES
(1,  1,  5, 950000.00,  950000.00,  'Cair',      '2026-03-25'),
(2,  2,  5, 600000.00,  600000.00,  'Cair',      '2026-03-28'),
(3,  3,  5, 1150000.00, 1100000.00, 'Cair',      '2026-04-02'),
(4,  4,  5, 200000.00,  200000.00,  'Cair',      '2026-04-08'),
(5,  6,  5, 800000.00,  750000.00,  'Cair',      '2026-04-18'),
(6,  8,  5, 320000.00,  320000.00,  'Disetujui', NULL),
(7,  11, 5, 150000.00,  150000.00,  'Cair',      '2026-05-20'),
(8,  12, 5, 520000.00,  520000.00,  'Cair',      '2026-05-25'),
(9,  13, 5, 1250000.00, 1200000.00, 'Disetujui', NULL),
(10, 14, NULL, 1300000.00, NULL,    'Diajukan',  NULL);

-- 6.16 Pencairan Apresiasi (10 baris: khusus tim yang menang status_menang = 1)
INSERT INTO `pencairan_apresiasi` (`id_apresiasi`, `id_laporan`, `id_admin`, `nominal_apresiasi`, `no_rekening_tujuan`, `status_transfer`, `tanggal_transfer`) VALUES
(1,  1,  5, 2500000.00, 'BRI 0021-01-045678-50-1', 'Terkirim', '2026-03-27'),
(2,  2,  5, 1750000.00, 'BNI 0887654321',          'Terkirim', '2026-03-30'),
(3,  3,  5, 2500000.00, 'Mandiri 1300012345678',   'Terkirim', '2026-04-04'),
(4,  4,  5, 1000000.00, 'BCA 7770123456',          'Terkirim', '2026-04-10'),
(5,  6,  5, 1250000.00, 'BNI 0998877665',          'Terkirim', '2026-04-20'),
(6,  8,  5, 1750000.00, 'BRI 0021-01-098765-50-2', 'Terkirim', '2026-04-28'),
(7,  11, 5, 1000000.00, 'BSI 7123456789',          'Terkirim', '2026-05-22'),
(8,  12, 5, 2500000.00, 'BNI 0887654321',          'Terkirim', '2026-05-27'),
(9,  13, 5, 1750000.00, 'Mandiri 1300098765432',   'Diproses', NULL),
(10, 14, NULL, 2500000.00, 'BCA 7770998877',       'Diproses', NULL);

-- ============================================================================
-- VERIFIKASI RINGKAS SETELAH IMPORT:
--   - Kuota aktif TA 5 (2026/2027 Ganjil) yang diharapkan:
--       0412058801 (Budi Santoso) : 1 / 3 (sisa 2)
--       0418099002 (Sari Wahyuni) : 3 / 3 (sisa 0 -> terfilter di v_rekomendasi_dosen)
--       0423118503 (Hendra Wijaya): 1 / 3 (sisa 2)
--       Dosen aktif lainnya       : 0 / 3 (sisa 3)
-- ============================================================================
