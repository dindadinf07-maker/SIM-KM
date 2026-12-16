SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `prodi` (
  `kode_prodi` VARCHAR(10) NOT NULL,
  `nama_prodi` VARCHAR(100) NOT NULL,
  `fakultas` VARCHAR(100) NOT NULL,
  `jenjang` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`kode_prodi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `mahasiswa` (
  `nim` VARCHAR(15) NOT NULL,
  `kode_prodi` VARCHAR(10) NOT NULL,
  `nama_depan` VARCHAR(50) NOT NULL,
  `nama_belakang` VARCHAR(50) NOT NULL,
  `angkatan` INT(4) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`nim`),
  UNIQUE KEY `uk_mahasiswa_email` (`email`),
  CONSTRAINT `fk_mahasiswa_prodi` FOREIGN KEY (`kode_prodi`) REFERENCES `prodi` (`kode_prodi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `dosen` (
  `nidn` VARCHAR(20) NOT NULL,
  `nip` VARCHAR(25) NULL,
  `gelar_depan` VARCHAR(30) NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `gelar_belakang` VARCHAR(50) NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`nidn`),
  UNIQUE KEY `uk_dosen_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `admin_prodi` (
  `id_admin` INT NOT NULL AUTO_INCREMENT,
  `nama_admin` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `jabatan` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uk_admin_username` (`username`),
  UNIQUE KEY `uk_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tahun_akademik` (
  `id_ta` INT NOT NULL AUTO_INCREMENT,
  `tahun_ajaran` VARCHAR(20) NOT NULL,
  `semester` ENUM('Ganjil', 'Genap') NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_ta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `bidang_keahlian_kbk` (
  `id_kbk` INT NOT NULL AUTO_INCREMENT,
  `nama_kbk` VARCHAR(100) NOT NULL,
  `deskripsi_kbk` TEXT NULL,
  PRIMARY KEY (`id_kbk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `kategori_lomba` (
  `id_kategori` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `keterangan` TEXT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tingkat_lomba` (
  `id_tingkat` INT NOT NULL AUTO_INCREMENT,
  `nama_tingkat` VARCHAR(50) NOT NULL,
  `bobot_poin_dasar` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_tingkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `kategori_peringkat` (
  `id_peringkat` INT NOT NULL AUTO_INCREMENT,
  `nama_peringkat` VARCHAR(50) NOT NULL,
  `keterangan_peringkat` VARCHAR(255) NULL,
  PRIMARY KEY (`id_peringkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `riwayat_penelitian` (
  `id_penelitian` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `judul_penelitian` VARCHAR(255) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `bidang_fokus` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_penelitian`),
  CONSTRAINT `fk_penelitian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `riwayat_pengabdian` (
  `id_pengabdian` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `judul_pengabdian` VARCHAR(255) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `mitra_lokasi` VARCHAR(150) NOT NULL,
  PRIMARY KEY (`id_pengabdian`),
  CONSTRAINT `fk_pengabdian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `riwayat_bimbingan_lampau` (
  `id_riwayat` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `nama_lomba` VARCHAR(150) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `capaian_prestasi` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_riwayat`),
  CONSTRAINT `fk_riwayat_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `kuota_bimbingan_dosen` (
  `id_kuota` INT NOT NULL AUTO_INCREMENT,
  `nidn` VARCHAR(20) NOT NULL,
  `id_ta` INT NOT NULL,
  `kuota_maksimal` INT NOT NULL DEFAULT 3,
  `kuota_terpakai` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_kuota`),
  CONSTRAINT `fk_kuota_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  CONSTRAINT `fk_kuota_ta` FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik` (`id_ta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `log_penolakan_pembimbing` (
  `id_log_tolak` INT NOT NULL AUTO_INCREMENT,
  `id_pengajuan` INT NOT NULL,
  `alasan_penolakan` TEXT NULL,
  `jenis_batal` ENUM('Ditolak Dosen', 'Kadaluarsa 3x24 Jam') NOT NULL,
  `waktu_kejadian` DATETIME NOT NULL,
  PRIMARY KEY (`id_log_tolak`),
  UNIQUE KEY `uk_log_tolak_pengajuan` (`id_pengajuan`),
  CONSTRAINT `fk_log_tolak_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_pembimbing` (`id_pengajuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `draf_ide_proposal` (
  `id_draf` INT NOT NULL AUTO_INCREMENT,
  `id_tim` INT NOT NULL,
  `judul_draf` VARCHAR(255) NOT NULL,
  `file_proposal` VARCHAR(255) NOT NULL,
  `versi_draf` INT NOT NULL DEFAULT 1,
  `tanggal_unggah` DATETIME NOT NULL,
  PRIMARY KEY (`id_draf`),
  CONSTRAINT `fk_draf_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `dokumentasi_karya` (
  `id_dokumentasi` INT NOT NULL AUTO_INCREMENT,
  `id_laporan` INT NOT NULL,
  `jenis_dokumentasi` ENUM('Foto Kegiatan', 'Foto Penyerahan Hadiah', 'Tangkapan Layar Karya') NOT NULL,
  `file_foto` VARCHAR(255) NOT NULL,
  `keterangan_foto` VARCHAR(255) NULL,
  PRIMARY KEY (`id_dokumentasi`),
  CONSTRAINT `fk_dokumentasi_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `anggota_tim_lomba` (
  `nim` VARCHAR(15) NOT NULL,
  `id_tim` INT NOT NULL,
  `peran_anggota` ENUM('Ketua', 'Anggota') NOT NULL,
  `status_konfirmasi` ENUM('Menunggu', 'Bergabung') NOT NULL DEFAULT 'Bergabung',
  PRIMARY KEY (`nim`, `id_tim`),
  CONSTRAINT `fk_anggota_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`),
  CONSTRAINT `fk_anggota_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `keahlian_dosen` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_kbk` INT NOT NULL,
  `tingkat_fokus` ENUM('Utama', 'Pendukung') NOT NULL DEFAULT 'Utama',
  PRIMARY KEY (`nidn`, `id_kbk`),
  CONSTRAINT `fk_keahlian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  CONSTRAINT `fk_keahlian_kbk` FOREIGN KEY (`id_kbk`) REFERENCES `bidang_keahlian_kbk` (`id_kbk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `kategori_info_lomba` (
  `id_lomba` INT NOT NULL,
  `id_kategori` INT NOT NULL,
  `keterangan_subkategori` VARCHAR(100) NULL,
  PRIMARY KEY (`id_lomba`, `id_kategori`),
  CONSTRAINT `fk_kat_lomba_info` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  CONSTRAINT `fk_kat_lomba_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_lomba` (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `relevansi_lomba_kbk` (
  `id_lomba` INT NOT NULL,
  `id_kbk` INT NOT NULL,
  `bobot_kesesuaian` INT NOT NULL DEFAULT 100,
  PRIMARY KEY (`id_lomba`, `id_kbk`),
  CONSTRAINT `fk_rel_lomba_info` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  CONSTRAINT `fk_rel_lomba_kbk` FOREIGN KEY (`id_kbk`) REFERENCES `bidang_keahlian_kbk` (`id_kbk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
