-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 16, 2026 at 02:20 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sim_kompetisi`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_prodi`
--

CREATE TABLE `admin_prodi` (
  `id_admin` int NOT NULL,
  `nama_admin` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_prodi`
--

INSERT INTO `admin_prodi` (`id_admin`, `nama_admin`, `username`, `email`, `password`, `jabatan`) VALUES
(1, 'Rizky Pratama, S.Kom.', 'admin_pilkom', 'admin.pilkom@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Admin Prodi Pendidikan Ilmu Komputer'),
(2, 'Siti Nurhaliza, M.Kom.', 'operator_simkm', 'operator.simkm@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Operator Kemahasiswaan FPMIPA'),
(3, 'Bagus Setiawan, S.Pd.', 'staff_kemhs', 'staff.kemhs@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Staf Administrasi & Persuratan Prodi'),
(4, 'Dr. Wahyudin, M.T.', 'kaprodi_pilkom', 'kaprodi.pilkom@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Ketua Prodi Pendidikan Ilmu Komputer'),
(5, 'Lina Marlina, S.E.', 'bendahara_prodi', 'bendahara.pilkom@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', 'Verifikator Keuangan & Apresiasi');

-- --------------------------------------------------------

--
-- Table structure for table `anggota_tim_lomba`
--

CREATE TABLE `anggota_tim_lomba` (
  `nim` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_tim` int NOT NULL,
  `peran_anggota` enum('Ketua','Anggota') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_konfirmasi` enum('Menunggu','Bergabung') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Bergabung'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `anggota_tim_lomba`
--

INSERT INTO `anggota_tim_lomba` (`nim`, `id_tim`, `peran_anggota`, `status_konfirmasi`) VALUES
('2201001', 1, 'Ketua', 'Bergabung'),
('2201001', 7, 'Ketua', 'Bergabung'),
('2201001', 18, 'Ketua', 'Bergabung'),
('2201001', 30, 'Ketua', 'Bergabung'),
('2201002', 2, 'Ketua', 'Bergabung'),
('2201002', 12, 'Ketua', 'Bergabung'),
('2201002', 29, 'Ketua', 'Bergabung'),
('2201008', 5, 'Ketua', 'Bergabung'),
('2201008', 11, 'Ketua', 'Bergabung'),
('2202001', 1, 'Anggota', 'Bergabung'),
('2202001', 10, 'Anggota', 'Bergabung'),
('2203001', 7, 'Anggota', 'Bergabung'),
('2203001', 18, 'Anggota', 'Bergabung'),
('2300000', 30, 'Anggota', 'Bergabung'),
('2301003', 1, 'Anggota', 'Bergabung'),
('2301003', 3, 'Ketua', 'Bergabung'),
('2301003', 13, 'Ketua', 'Bergabung'),
('2301003', 21, 'Ketua', 'Bergabung'),
('2301004', 4, 'Ketua', 'Bergabung'),
('2301004', 9, 'Anggota', 'Bergabung'),
('2301004', 22, 'Ketua', 'Bergabung'),
('2301007', 6, 'Ketua', 'Bergabung'),
('2301007', 14, 'Ketua', 'Bergabung'),
('2301007', 28, 'Anggota', 'Bergabung'),
('2301011', 10, 'Ketua', 'Bergabung'),
('2301011', 17, 'Ketua', 'Bergabung'),
('2301011', 25, 'Ketua', 'Bergabung'),
('2302002', 2, 'Anggota', 'Bergabung'),
('2302002', 13, 'Anggota', 'Bergabung'),
('2302002', 20, 'Anggota', 'Bergabung'),
('2302002', 22, 'Anggota', 'Bergabung'),
('2304001', 14, 'Anggota', 'Bergabung'),
('2304001', 24, 'Anggota', 'Bergabung'),
('2305002', 6, 'Anggota', 'Bergabung'),
('2305002', 16, 'Anggota', 'Bergabung'),
('2305002', 29, 'Anggota', 'Bergabung'),
('2400000', 30, 'Anggota', 'Bergabung'),
('2401005', 3, 'Anggota', 'Bergabung'),
('2401005', 8, 'Ketua', 'Bergabung'),
('2401005', 15, 'Ketua', 'Bergabung'),
('2401005', 23, 'Ketua', 'Bergabung'),
('2401006', 8, 'Anggota', 'Bergabung'),
('2401006', 9, 'Ketua', 'Bergabung'),
('2401006', 19, 'Ketua', 'Bergabung'),
('2401006', 24, 'Ketua', 'Bergabung'),
('2401012', 16, 'Ketua', 'Bergabung'),
('2401012', 23, 'Anggota', 'Bergabung'),
('2401012', 28, 'Ketua', 'Bergabung'),
('2401013', 20, 'Ketua', 'Bergabung'),
('2401013', 27, 'Ketua', 'Bergabung'),
('2405001', 4, 'Anggota', 'Bergabung'),
('2405001', 12, 'Anggota', 'Bergabung'),
('2405001', 21, 'Anggota', 'Bergabung'),
('2405001', 27, 'Anggota', 'Menunggu'),
('2406001', 5, 'Anggota', 'Bergabung'),
('2406001', 11, 'Anggota', 'Bergabung'),
('2406001', 17, 'Anggota', 'Bergabung'),
('2406001', 25, 'Anggota', 'Bergabung'),
('2501009', 15, 'Anggota', 'Bergabung'),
('2501009', 26, 'Ketua', 'Bergabung'),
('2501010', 19, 'Anggota', 'Bergabung'),
('2501010', 26, 'Anggota', 'Bergabung');

-- --------------------------------------------------------

--
-- Table structure for table `bidang_keahlian_kbk`
--

CREATE TABLE `bidang_keahlian_kbk` (
  `id_kbk` int NOT NULL,
  `nama_kbk` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi_kbk` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bidang_keahlian_kbk`
--

INSERT INTO `bidang_keahlian_kbk` (`id_kbk`, `nama_kbk`, `deskripsi_kbk`) VALUES
(1, 'Rekayasa Perangkat Lunak & Web', 'Pengembangan aplikasi web, mobile, arsitektur perangkat lunak, dan DevOps.'),
(2, 'Kecerdasan Buatan & Sains Data', 'Machine learning, deep learning, computer vision, NLP, dan analitik data.'),
(3, 'Jaringan Komputer & Keamanan Siber', 'Keamanan jaringan, CTF, kriptografi, cloud security, dan infrastruktur IT.'),
(4, 'Media Pembelajaran & Teknologi Pendidikan', 'Pengembangan LMS, gamifikasi pendidikan, AR/VR edukasi, dan teknologi instruksional.'),
(5, 'Sistem Informasi & Basis Data', 'Perancangan sistem informasi enterprise, data warehouse, dan tata kelola TI.'),
(6, 'Desain Interaksi & Gim Edukasi', 'UI/UX research, desain produk digital, prototyping, dan pengembangan game edukatif.');

-- --------------------------------------------------------

--
-- Table structure for table `dokumentasi_karya`
--

CREATE TABLE `dokumentasi_karya` (
  `id_dokumentasi` int NOT NULL,
  `id_laporan` int NOT NULL,
  `jenis_dokumentasi` enum('Foto Kegiatan','Foto Penyerahan Hadiah','Tangkapan Layar Karya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_foto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan_foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dokumentasi_karya`
--

INSERT INTO `dokumentasi_karya` (`id_dokumentasi`, `id_laporan`, `jenis_dokumentasi`, `file_foto`, `keterangan_foto`) VALUES
(1, 1, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok1_hadiah.jpg', 'Penyerahan piala Juara 1'),
(2, 1, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok1_ui.png', 'Tampilan dashboard CodeMicro'),
(3, 2, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok2_hadiah.jpg', 'Podium Juara 2 Data Mining'),
(4, 3, 'Foto Kegiatan', 'uploads/dokumentasi/dok3_demo.jpg', 'Presentasi demo WebAR'),
(5, 4, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok4_ui.png', 'Prototipe Figma LexiEase'),
(6, 5, 'Foto Kegiatan', 'uploads/dokumentasi/dok5_ctf.jpg', 'Tim saat babak final CTF'),
(7, 6, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok6_hadiah.jpg', 'Penghargaan Juara 3'),
(8, 7, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok7_cv.png', 'Hasil deteksi objek YOLOv8'),
(9, 8, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok8_hadiah.jpg', 'Tim GamiLearn menerima medali'),
(10, 9, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok9_ui.png', 'Mockup SyncParent'),
(11, 10, 'Foto Kegiatan', 'uploads/dokumentasi/dok10_contest.jpg', 'Ruang kompetisi ICPC'),
(12, 11, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok11_hadiah.jpg', 'Juara 3 CTF Jawa Barat'),
(13, 12, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok12_hadiah.jpg', 'Juara 1 PPL Nasional'),
(14, 13, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok13_hadiah.jpg', 'Juara 2 Penambangan Data'),
(15, 14, 'Foto Kegiatan', 'uploads/dokumentasi/dok14_booth.jpg', 'Pameran karya NetSim3D'),
(16, 14, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok14_3d.png', 'Simulasi jaringan 3D'),
(17, 15, 'Foto Kegiatan', 'uploads/dokumentasi/dok15_pitch.jpg', 'Pitching babak final'),
(18, 16, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok16_ui.png', 'Layar utama CarePath'),
(19, 17, 'Foto Kegiatan', 'uploads/dokumentasi/dok17_lab.jpg', 'Pengujian trafik DNS'),
(20, 18, 'Tangkapan Layar Karya', 'uploads/dokumentasi/dok18_chart.png', 'Grafik prediksi daya serap'),
(21, 19, 'Foto Penyerahan Hadiah', 'uploads/dokumentasi/dok19_hadiah.jpg', 'Juara 2 LIDM'),
(22, 20, 'Foto Kegiatan', 'uploads/dokumentasi/dok20_team.jpg', 'Foto bersama setelah sesi coding');

-- --------------------------------------------------------

--
-- Table structure for table `dosen`
--

CREATE TABLE `dosen` (
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nip` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gelar_depan` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gelar_belakang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dosen`
--

INSERT INTO `dosen` (`nidn`, `nip`, `gelar_depan`, `nama_lengkap`, `gelar_belakang`, `email`, `password`, `no_hp`, `status_aktif`) VALUES
('0405078904', '198907052019032004', NULL, 'Dewi Lestari', 'M.Pd.', 'dewi.lestari@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560004', 1),
('0409129107', '199112092021011007', NULL, 'Fajar Nugroho', 'M.T.', 'fajar.nugroho@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560007', 1),
('0412058801', '198805122015041001', 'Dr.', 'Budi Santoso', 'M.Kom.', 'budi.santoso@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560001', 1),
('0414039205', '199203142020121005', NULL, 'Rian Pratama', 'M.Kom.', 'rian.pratama@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560005', 1),
('0417068408', '198406172012122008', 'Dr.', 'Ratna Permata', 'M.Kom.', 'ratna.permata@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560008', 0),
('0418099002', '199009182018032002', NULL, 'Sari Wahyuni', 'M.T.', 'sari.wahyuni@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560002', 1),
('0423118503', '198511232014041003', 'Dr.', 'Hendra Wijaya', 'M.Cs.', 'hendra.wijaya@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560003', 1),
('0429088706', '198708292016042006', 'Dr.', 'Mega Kusuma', 'M.Kom.', 'mega.kusuma@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '081234560006', 1);

-- --------------------------------------------------------

--
-- Table structure for table `draf_ide_proposal`
--

CREATE TABLE `draf_ide_proposal` (
  `id_draf` int NOT NULL,
  `id_tim` int NOT NULL,
  `judul_draf` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_proposal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `versi_draf` int NOT NULL DEFAULT '1',
  `tanggal_unggah` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `draf_ide_proposal`
--

INSERT INTO `draf_ide_proposal` (`id_draf`, `id_tim`, `judul_draf`, `file_proposal`, `versi_draf`, `tanggal_unggah`) VALUES
(1, 1, 'Proposal Awal Microlearning Web', 'uploads/proposal/tim1_v1.pdf', 1, '2025-12-18 10:00:00'),
(2, 1, 'Revisi 1 Proposal Microlearning Web', 'uploads/proposal/tim1_v2.pdf', 2, '2025-12-26 14:00:00'),
(3, 2, 'Proposal Prediksi Putus Studi XGBoost', 'uploads/proposal/tim2_v1.pdf', 1, '2025-12-20 09:00:00'),
(4, 3, 'Proposal WebAR Struktur Data v1', 'uploads/proposal/tim3_v1.pdf', 1, '2025-12-22 11:00:00'),
(5, 3, 'Proposal Final WebAR Struktur Data', 'uploads/proposal/tim3_v2.pdf', 2, '2026-01-04 16:00:00'),
(6, 4, 'Draf UI Aksesibilitas Disleksia', 'uploads/proposal/tim4_v1.pdf', 1, '2026-01-12 10:00:00'),
(7, 5, 'Draf Arsitektur Honeypot SSH', 'uploads/proposal/tim5_v1.pdf', 1, '2026-01-15 13:00:00'),
(8, 6, 'Draf Sistem Lab Komputer SMK', 'uploads/proposal/tim6_v1.pdf', 1, '2026-01-18 09:00:00'),
(9, 7, 'Draf SmartBin Computer Vision', 'uploads/proposal/tim7_v1.pdf', 1, '2026-01-22 11:00:00'),
(10, 8, 'Draf Game Design Document AlgoQuest', 'uploads/proposal/tim8_v1.pdf', 1, '2026-01-28 15:00:00'),
(11, 9, 'Draf Prototipe SyncUI', 'uploads/proposal/tim9_v1.pdf', 1, '2026-02-02 10:00:00'),
(12, 10, 'Draf Algoritma Optimasi Graf Logistik', 'uploads/proposal/tim10_v1.pdf', 1, '2026-02-08 09:00:00'),
(13, 11, 'Draf Scanner Kerentanan Web', 'uploads/proposal/tim11_v1.pdf', 1, '2026-02-12 14:00:00'),
(14, 12, 'Draf Integrasi SIAK Prestasi', 'uploads/proposal/tim12_v1.pdf', 1, '2026-02-16 10:00:00'),
(15, 13, 'Draf Deteksi Fokus Daring', 'uploads/proposal/tim13_v1.pdf', 1, '2026-07-10 09:00:00'),
(16, 14, 'Draf Simulasi Jaringan 3D', 'uploads/proposal/tim14_v1.pdf', 1, '2026-07-14 11:00:00'),
(17, 15, 'Draf Asisten Koding NexaCode', 'uploads/proposal/tim15_v1.pdf', 1, '2026-07-17 13:00:00'),
(18, 16, 'Draf Desain Sistem Konseling', 'uploads/proposal/tim16_v1.pdf', 1, '2026-07-20 10:00:00'),
(19, 17, 'Draf Anomali DNS ML', 'uploads/proposal/tim17_v1.pdf', 1, '2026-07-24 14:00:00'),
(20, 18, 'Draf Prediksi Daya Serap Lulusan', 'uploads/proposal/tim18_v1.pdf', 1, '2026-07-27 11:00:00'),
(21, 19, 'Draf Modul Gamifikasi Python', 'uploads/proposal/tim19_v1.pdf', 1, '2026-07-30 15:00:00'),
(22, 20, 'Draf Pewarnaan Graf Jadwal Ujian', 'uploads/proposal/tim20_v1.pdf', 1, '2026-08-03 09:00:00'),
(23, 21, 'Proposal SmartLab QR Dinamis v1', 'uploads/proposal/tim21_v1.pdf', 1, '2026-09-10 10:00:00'),
(24, 21, 'Proposal SmartLab QR Dinamis v2 (Revisi Dosbing)', 'uploads/proposal/tim21_v2.pdf', 2, '2026-09-25 16:00:00'),
(25, 22, 'Proposal AI-Tutor Evaluasi Algoritma', 'uploads/proposal/tim22_v1.pdf', 1, '2026-09-12 09:00:00'),
(26, 23, 'Proposal DataVision Sentimen Kurikulum v1', 'uploads/proposal/tim23_v1.pdf', 1, '2026-09-18 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `info_lomba`
--

CREATE TABLE `info_lomba` (
  `id_lomba` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `id_tingkat` int NOT NULL,
  `nama_lomba` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `penyelenggara` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sumber_info` enum('Rekomendasi Admin','Mandiri Mahasiswa') COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimasi_poin_siak` int DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `tautan_info` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `info_lomba`
--

INSERT INTO `info_lomba` (`id_lomba`, `id_admin`, `id_tingkat`, `nama_lomba`, `penyelenggara`, `sumber_info`, `estimasi_poin_siak`, `tanggal_mulai`, `tanggal_selesai`, `tautan_info`) VALUES
(1, 1, 4, 'GEMASTIK XVIII - Pengembangan Perangkat Lunak', 'Belmawa Kemdiktisaintek', 'Rekomendasi Admin', 60, '2026-06-01', '2026-10-15', 'https://gemastik.kemdikbud.go.id'),
(2, 1, 4, 'GEMASTIK XVIII - Penambangan Data & AI', 'Belmawa Kemdiktisaintek', 'Rekomendasi Admin', 60, '2026-06-01', '2026-10-15', 'https://gemastik.kemdiktisaintek.go.id/login'),
(3, 1, 4, 'LIDM 2026 - Inovasi Teknologi Digital Pendidikan', 'Puspresnas', 'Rekomendasi Admin', 60, '2026-05-10', '2026-09-20', 'https://simbelmawa.kemdiktisaintek.go.id/portal/'),
(4, 1, 4, 'COMPFEST XVIII - Software Engineering & UI/UX', 'Fasilkom UI', 'Rekomendasi Admin', 55, '2026-07-01', '2026-11-05', 'https://compfest.id'),
(5, 1, 5, 'ICPC Asia Regional Programming Contest', 'ICPC Foundation', 'Rekomendasi Admin', 100, '2026-08-15', '2026-12-01', 'https://icpc.global'),
(6, 1, 3, 'West Java Cyber Security CTF 2026', 'Diskominfo Jabar', 'Rekomendasi Admin', 35, '2026-04-10', '2026-06-20', 'https://c2c-ctf2026.ui.ac.id/'),
(7, NULL, 4, 'Hackathon EdTech Nasional 2026', 'Komunitas EdTech ID', 'Mandiri Mahasiswa', NULL, '2026-09-01', '2026-11-25', 'https://edtechhack.id'),
(8, 1, 2, 'UPI Innovation & Smart Campus Fair 2026', 'Direktorat Kemahasiswaan UPI', 'Rekomendasi Admin', 20, '2026-10-05', '2026-11-30', 'https://kemahasiswaan.upi.edu');

-- --------------------------------------------------------

--
-- Table structure for table `judul_final_lomba`
--

CREATE TABLE `judul_final_lomba` (
  `id_judul_final` int NOT NULL,
  `id_tim` int NOT NULL,
  `judul_fix` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abstrak_singkat` text COLLATE utf8mb4_unicode_ci,
  `tanggal_penetapan` date NOT NULL,
  `status_acc_dosbing` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `judul_final_lomba`
--

INSERT INTO `judul_final_lomba` (`id_judul_final`, `id_tim`, `judul_fix`, `abstrak_singkat`, `tanggal_penetapan`, `status_acc_dosbing`) VALUES
(1, 1, 'CodeMicro: Platform Microlearning Pemrograman Dasar Adaptif', 'Aplikasi web pembelajaran pemrograman modular.', '2026-01-05', 1),
(2, 2, 'EduGuard AI: Prediksi Risiko Putus Studi Siswa SMK via XGBoost', 'Model klasifikasi risiko putus sekolah.', '2026-01-08', 1),
(3, 3, 'StructAR: Media Pembelajaran Struktur Data Berbasis WebAR', 'Visualisasi linked list & tree via AR.', '2026-01-10', 1),
(4, 4, 'LexiEase: Antarmuka Pembelajaran Inklusif bagi Siswa Disleksia', 'Desain UI ramah disleksia berbasis WCAG.', '2026-01-20', 1),
(5, 5, 'HoneyShield: Honeypot Ringan Deteksi Intrusi SSH Kampus', 'Simulasi layanan SSH untuk log serangan.', '2026-01-25', 1),
(6, 6, 'LabSync SMK: Sistem Tata Kelola Laboratorium Komputer Terpadu', 'Inventarisasi dan penjadwalan lab berbasis web.', '2026-01-28', 1),
(7, 7, 'EcoSight: Klasifikasi Otomatis Sampah Kampus dengan YOLOv8', 'Deteksi objek sampah organik dan anorganik.', '2026-02-02', 1),
(8, 8, 'AlgoQuest: Gim Edukasi Logika Percabangan dan Perulangan SMP', 'Gim petualangan 2D berbasis tantangan kode.', '2026-02-06', 1),
(9, 9, 'SyncParent: Portal Kolaborasi Guru dan Orang Tua Inklusif', 'Desain UX komunikasi perkembangan belajar.', '2026-02-12', 1),
(10, 10, 'ResQRoute: Optimasi Distribusi Logistik Bencana Berbasis Graf', 'Algoritma jalur terpendek multi-kendala.', '2026-02-18', 1),
(11, 11, 'VulnScan UPI: Automasi Audit Keamanan OWASP Aplikasi Web', 'Pemindai kerentanan web otomatis.', '2026-02-22', 1),
(12, 12, 'SIM-Prestasi: Integrasi Pelaporan Lomba Mahasiswa ke SIAK', 'Dashboard terpusat manajemen prestasi.', '2026-02-28', 1),
(13, 13, 'FocusTrack: Deteksi Atensi Siswa Real-Time di Kelas Daring', 'Analisis pose wajah dan fokus berbasis CV.', '2026-07-20', 1),
(14, 14, 'NetSim3D: Laboratorium Virtual Jaringan Komputer Berbasis Browser', 'Simulasi topologi TCP/IP interaktif.', '2026-07-25', 1),
(15, 15, 'NexaCode ID: Asisten Penulisan Kode Berbahasa Indonesia', 'Umpan balik sintaks dan semantik pemula.', '2026-07-28', 1),
(16, 16, 'CarePath: Desain Sistem Konseling Akademik Berkelanjutan', 'Pengalaman pengguna layanan bimbingan PA.', '2026-08-01', 1),
(17, 17, 'DNSWatch: Deteksi Lalu Lintas DNS Anomali Berbasis ML', 'Identifikasi DNS tunneling secara real-time.', '2026-08-05', 1),
(18, 18, 'CareerPulse: Prediksi Daya Serap Lulusan TIK pada Industri', 'Analisis tren kebutuhan keahlian industri.', '2026-08-09', 1),
(19, 19, 'PyPlay: Modul Interaktif Python dengan Mekanik Gamifikasi', 'Latihan pemrograman berpoin dan lencana.', '2026-08-12', 1),
(20, 20, 'SchedGraph: Penjadwalan Ujian Bebas Bentrok dengan Graph Coloring', 'Implementasi algoritma Welsh-Powell.', '2026-08-15', 1),
(21, 21, 'SmartLab QR: Sistem Presensi Praktikum Dinamis Anti-Titip Absen', 'QR Code terenkripsi berbasis TOTP per 30 detik.', '2026-10-01', 1),
(22, 22, 'AlgoMentor: Chatbot Evaluasi Pemahaman Algoritma Mahasiswa', 'LLM terpandu rubrik pemrograman dasar.', '2026-09-25', 1),
(23, 23, 'EduPulse: Analisis Sentimen Implementasi Informatika Kurikulum Merdeka', 'Menunggu review akhir abstrak oleh dosen pembimbing.', '2026-10-15', 0),
(24, 25, 'PhishGuard: Simulasi Pelatihan Kesadaran Phishing Civitas Kampus', 'Modul simulasi serangan rekayasa sosial.', '2026-10-05', 1);

-- --------------------------------------------------------

--
-- Table structure for table `kategori_info_lomba`
--

CREATE TABLE `kategori_info_lomba` (
  `id_lomba` int NOT NULL,
  `id_kategori` int NOT NULL,
  `keterangan_subkategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_info_lomba`
--

INSERT INTO `kategori_info_lomba` (`id_lomba`, `id_kategori`, `keterangan_subkategori`) VALUES
(1, 1, 'Divisi Pengembangan Perangkat Lunak'),
(2, 2, NULL),
(3, 5, NULL),
(3, 6, NULL),
(4, 1, NULL),
(4, 3, NULL),
(5, 1, NULL),
(6, 4, NULL),
(7, 5, 'EdTech Application Prototype'),
(8, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kategori_lomba`
--

CREATE TABLE `kategori_lomba` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_lomba`
--

INSERT INTO `kategori_lomba` (`id_kategori`, `nama_kategori`, `keterangan`) VALUES
(1, 'Pengembangan Perangkat Lunak', 'Kompetisi pembuatan aplikasi web, mobile, dan solusi perangkat lunak inovatif.'),
(2, 'Data Mining & Kecerdasan Buatan', 'Kompetisi pemodelan AI, analitik data, dan machine learning.'),
(3, 'UI/UX & Desain Produk Digital', 'Kompetisi perancangan pengalaman pengguna dan prototipe antarmuka.'),
(4, 'Keamanan Siber (CTF)', 'Capture The Flag, audit keamanan sistem, dan pertahanan siber.'),
(5, 'Inovasi Media Pembelajaran & KTI', 'Lomba media pembelajaran digital berbasis TIK dan karya tulis ilmiah.'),
(6, 'Pengembangan Gim Edukasi', 'Kompetisi pembuatan game interaktif dan serius untuk pembelajaran.');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_peringkat`
--

CREATE TABLE `kategori_peringkat` (
  `id_peringkat` int NOT NULL,
  `nama_peringkat` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan_peringkat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_peringkat`
--

INSERT INTO `kategori_peringkat` (`id_peringkat`, `nama_peringkat`, `keterangan_peringkat`) VALUES
(1, 'Juara 1', 'Peringkat pertama terbaik pada kategori lomba.'),
(2, 'Juara 2', 'Peringkat kedua pada kategori lomba.'),
(3, 'Juara 3', 'Peringkat ketiga pada kategori lomba.'),
(4, 'Juara Harapan / Best', 'Penghargaan khusus seperti Best Paper, Best UI, atau Harapan.'),
(5, 'Finalis', 'Lolos babak final nasional/internasional.'),
(6, 'Peserta', 'Delegasi peserta resmi yang menyelesaikan kompetisi.');

-- --------------------------------------------------------

--
-- Table structure for table `keahlian_dosen`
--

CREATE TABLE `keahlian_dosen` (
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kbk` int NOT NULL,
  `tingkat_fokus` enum('Utama','Pendukung') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Utama'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `keahlian_dosen`
--

INSERT INTO `keahlian_dosen` (`nidn`, `id_kbk`, `tingkat_fokus`) VALUES
('0405078904', 4, 'Utama'),
('0405078904', 6, 'Utama'),
('0409129107', 3, 'Pendukung'),
('0409129107', 5, 'Utama'),
('0412058801', 1, 'Utama'),
('0412058801', 2, 'Pendukung'),
('0412058801', 5, 'Pendukung'),
('0412058801', 6, 'Pendukung'),
('0414039205', 1, 'Utama'),
('0414039205', 6, 'Pendukung'),
('0418099002', 1, 'Pendukung'),
('0418099002', 2, 'Utama'),
('0423118503', 3, 'Utama'),
('0423118503', 5, 'Pendukung'),
('0429088706', 2, 'Utama'),
('0429088706', 4, 'Pendukung');

-- --------------------------------------------------------

--
-- Table structure for table `klaim_reimbursement`
--

CREATE TABLE `klaim_reimbursement` (
  `id_reimburse` int NOT NULL,
  `id_laporan` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `total_diajukan` decimal(12,2) NOT NULL,
  `total_disetujui` decimal(12,2) DEFAULT NULL,
  `status_pencairan` enum('Diajukan','Disetujui','Cair','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diajukan',
  `tanggal_cair` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `klaim_reimbursement`
--

INSERT INTO `klaim_reimbursement` (`id_reimburse`, `id_laporan`, `id_admin`, `total_diajukan`, `total_disetujui`, `status_pencairan`, `tanggal_cair`) VALUES
(1, 1, 5, '950000.00', '950000.00', 'Cair', '2026-03-25'),
(2, 2, 5, '600000.00', '600000.00', 'Cair', '2026-03-28'),
(3, 3, 5, '1150000.00', '1100000.00', 'Cair', '2026-04-02'),
(4, 4, 5, '200000.00', '200000.00', 'Cair', '2026-04-08'),
(5, 6, 5, '800000.00', '750000.00', 'Cair', '2026-04-18'),
(6, 8, 5, '320000.00', '320000.00', 'Disetujui', NULL),
(7, 11, 5, '150000.00', '150000.00', 'Cair', '2026-05-20'),
(8, 12, 5, '520000.00', '520000.00', 'Cair', '2026-05-25'),
(9, 13, 5, '1250000.00', '1200000.00', 'Disetujui', NULL),
(10, 14, NULL, '1300000.00', NULL, 'Diajukan', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kuota_bimbingan_dosen`
--

CREATE TABLE `kuota_bimbingan_dosen` (
  `id_kuota` int NOT NULL,
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_ta` int NOT NULL,
  `kuota_maksimal` int NOT NULL DEFAULT '3',
  `kuota_terpakai` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kuota_bimbingan_dosen`
--

INSERT INTO `kuota_bimbingan_dosen` (`id_kuota`, `nidn`, `id_ta`, `kuota_maksimal`, `kuota_terpakai`) VALUES
(1, '0412058801', 4, 3, 0),
(2, '0418099002', 4, 3, 0),
(3, '0423118503', 4, 3, 0),
(4, '0405078904', 4, 3, 0),
(5, '0414039205', 4, 3, 0),
(6, '0429088706', 4, 3, 0),
(7, '0409129107', 4, 3, 0),
(8, '0412058801', 5, 3, 2),
(9, '0418099002', 5, 3, 3),
(10, '0423118503', 5, 3, 1),
(11, '0405078904', 5, 3, 0),
(12, '0414039205', 5, 3, 0),
(13, '0429088706', 5, 3, 0),
(14, '0409129107', 5, 3, 0);

-- --------------------------------------------------------

--
-- Table structure for table `laporan_hasil_lomba`
--

CREATE TABLE `laporan_hasil_lomba` (
  `id_laporan` int NOT NULL,
  `id_tim` int NOT NULL,
  `id_peringkat` int NOT NULL,
  `peringkat_kustom` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_menang` tinyint(1) NOT NULL DEFAULT '0',
  `tautan_karya` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lapor` datetime NOT NULL,
  `status_verifikasi_admin` enum('Menunggu','Terverifikasi','Revisi') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `laporan_hasil_lomba`
--

INSERT INTO `laporan_hasil_lomba` (`id_laporan`, `id_tim`, `id_peringkat`, `peringkat_kustom`, `status_menang`, `tautan_karya`, `tanggal_lapor`, `status_verifikasi_admin`) VALUES
(1, 1, 1, NULL, 1, 'https://github.com/pilkom-upi/microlearning-web', '2026-03-10 10:00:00', 'Terverifikasi'),
(2, 2, 2, NULL, 1, 'https://github.com/pilkom-upi/smk-dropout-xgboost', '2026-03-12 11:00:00', 'Terverifikasi'),
(3, 3, 1, NULL, 1, 'https://github.com/pilkom-upi/webar-struktur-data', '2026-03-18 14:30:00', 'Terverifikasi'),
(4, 4, 4, 'Best Accessibility UI', 1, 'https://figma.com/@pilkom-upi/pixelcraft', '2026-03-22 09:15:00', 'Terverifikasi'),
(5, 5, 5, NULL, 0, 'https://github.com/pilkom-upi/ssh-honeypot-lite', '2026-03-28 16:00:00', 'Terverifikasi'),
(6, 6, 3, NULL, 1, 'https://github.com/pilkom-upi/manajemen-lab-smk', '2026-04-05 13:00:00', 'Terverifikasi'),
(7, 7, 6, NULL, 0, 'https://github.com/pilkom-upi/vision-smartbin', '2026-04-10 10:45:00', 'Terverifikasi'),
(8, 8, 2, NULL, 1, 'https://itch.io/gamilearn-upi/algo-quest', '2026-04-14 15:20:00', 'Terverifikasi'),
(9, 9, 5, NULL, 0, 'https://figma.com/@pilkom-upi/syncui-edu', '2026-04-20 11:10:00', 'Terverifikasi'),
(10, 10, 6, NULL, 0, 'https://github.com/pilkom-upi/algoknights-graph', '2026-04-25 17:00:00', 'Terverifikasi'),
(11, 11, 3, NULL, 1, 'https://github.com/pilkom-upi/secops-audit-web', '2026-05-02 09:00:00', 'Terverifikasi'),
(12, 12, 1, NULL, 1, 'https://github.com/pilkom-upi/siak-prestasi-app', '2026-05-10 14:00:00', 'Terverifikasi'),
(13, 13, 2, NULL, 1, 'https://github.com/pilkom-upi/visionedu-focus', '2026-09-25 10:30:00', 'Terverifikasi'),
(14, 14, 1, NULL, 1, 'https://github.com/pilkom-upi/artech-3d-net', '2026-09-28 11:45:00', 'Terverifikasi'),
(15, 15, 5, NULL, 0, 'https://github.com/pilkom-upi/nexacode-id', '2026-10-02 09:20:00', 'Terverifikasi'),
(16, 16, 3, NULL, 1, 'https://figma.com/@pilkom-upi/karyaux-konseling', '2026-10-05 16:10:00', 'Menunggu'),
(17, 17, 6, NULL, 0, 'https://github.com/pilkom-upi/packetshield-dns', '2026-10-08 13:00:00', 'Terverifikasi'),
(18, 18, 4, 'Best Analytical Model', 1, 'https://github.com/pilkom-upi/statpulse-tik', '2026-10-12 15:00:00', 'Menunggu'),
(19, 19, 2, NULL, 1, 'https://github.com/pilkom-upi/mediakita-python', '2026-10-16 10:00:00', 'Menunggu'),
(20, 20, 5, NULL, 0, 'https://github.com/pilkom-upi/graphbuilders-exam', '2026-10-20 14:30:00', 'Terverifikasi');

--
-- Triggers `laporan_hasil_lomba`
--
DELIMITER $$
CREATE TRIGGER `trg_kembalikan_kuota_selesai` AFTER INSERT ON `laporan_hasil_lomba` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `log_bimbingan`
--

CREATE TABLE `log_bimbingan` (
  `id_bimbingan` int NOT NULL,
  `id_tim` int NOT NULL,
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_bimbingan` date NOT NULL,
  `topik_bahasan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_revisi` text COLLATE utf8mb4_unicode_ci,
  `status_validasi` enum('Menunggu','Tervalidasi') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_bimbingan`
--

INSERT INTO `log_bimbingan` (`id_bimbingan`, `id_tim`, `nidn`, `tanggal_bimbingan`, `topik_bahasan`, `catatan_revisi`, `status_validasi`) VALUES
(1, 1, '0412058801', '2025-12-20', 'Perumusan masalah & arsitektur sistem microlearning', 'Perjelas alur adaptasi materi per level.', 'Tervalidasi'),
(2, 1, '0412058801', '2026-01-04', 'Finalisasi judul dan demo MVP modul 1', 'Siap diajukan ke babak penyisihan.', 'Tervalidasi'),
(3, 2, '0418099002', '2025-12-22', 'Eksplorasi dataset siswa SMK & preprocessing', 'Tangani imbalance class dengan SMOTE.', 'Tervalidasi'),
(4, 3, '0405078904', '2025-12-28', 'Desain marker WebAR untuk materi tree & graph', 'Tambahkan panduan suara untuk aksesibilitas.', 'Tervalidasi'),
(5, 4, '0414039205', '2026-01-15', 'Audit kontras warna & pemilihan font disleksia', 'Gunakan OpenDyslexic atau spasi huruf lebar.', 'Tervalidasi'),
(6, 5, '0423118503', '2026-01-19', 'Konfigurasi sandbox container untuk honeypot SSH', 'Isolasi jaringan agar tidak tembus host.', 'Tervalidasi'),
(7, 6, '0412058801', '2026-01-24', 'Skema basis data inventaris lab komputer', 'Normalisasi tabel peminjaman alat.', 'Tervalidasi'),
(8, 7, '0429088706', '2026-01-29', 'Pelatihan model YOLOv8 pada dataset sampah lokal', 'Perbanyak sampel kondisi pencahayaan redup.', 'Tervalidasi'),
(9, 8, '0405078904', '2026-02-02', 'Balancing level gim algoritma untuk siswa SMP', 'Level 3 terlalu sulit, turunkan kurva.', 'Tervalidasi'),
(10, 9, '0414039205', '2026-02-08', 'Pengujian usability prototipe Figma', 'Sederhanakan navigasi menu orang tua.', 'Tervalidasi'),
(11, 10, '0409129107', '2026-02-14', 'Analisis kompleksitas algoritma rute logistik', 'Bandingkan Dijkstra vs A* pada graf besar.', 'Tervalidasi'),
(12, 11, '0423118503', '2026-02-18', 'Daftar rule pengujian OWASP Top 10', 'Tambahkan deteksi SSRF dan IDOR.', 'Tervalidasi'),
(13, 12, '0412058801', '2026-02-24', 'Integrasi REST API prestasi mahasiswa', 'Dokumentasikan endpoint dengan OpenAPI.', 'Tervalidasi'),
(14, 13, '0429088706', '2026-07-16', 'Kalibrasi deteksi orientasi kepala siswa', 'Pastikan privasi video tidak disimpan.', 'Tervalidasi'),
(15, 14, '0405078904', '2026-07-22', 'Uji performa WebGL simulasi jaringan di browser', 'Optimasi jumlah poligon objek router.', 'Tervalidasi'),
(16, 15, '0412058801', '2026-07-25', 'Evaluasi pesan kesalahan kompilasi bahasa Indonesia', 'Gunakan contoh perbaikan kode singkat.', 'Tervalidasi'),
(17, 16, '0414039205', '2026-07-29', 'Alur wawancara pengguna dengan dosen PA', 'Tambahkan persona mahasiswa tingkat akhir.', 'Tervalidasi'),
(18, 17, '0423118503', '2026-08-01', 'Ekstraksi fitur entropy domain DNS', 'Uji dengan dataset trafik kampus normal.', 'Tervalidasi'),
(19, 18, '0418099002', '2026-08-05', 'Validasi fitur model prediksi daya serap', 'Sertakan analisis feature importance.', 'Tervalidasi'),
(20, 19, '0405078904', '2026-08-09', 'Penyusunan rubrik poin dan lencana modul Python', 'Sesuaikan dengan capaian CP mata kuliah.', 'Tervalidasi'),
(21, 20, '0409129107', '2026-08-13', 'Uji skala besar 500 mata kuliah pewarnaan graf', 'Waktu eksekusi sudah di bawah 2 detik.', 'Tervalidasi'),
(22, 21, '0412058801', '2026-09-15', 'Review desain protokol TOTP QR Code praktikum', 'Tambahkan validasi geofencing ringan.', 'Tervalidasi'),
(23, 21, '0412058801', '2026-10-02', 'Persiapan demo & pengujian beban 100 mahasiswa', NULL, 'Menunggu'),
(24, 22, '0418099002', '2026-09-20', 'Evaluasi akurasi jawaban chatbot AlgoMentor', 'Batasi halusinasi dengan RAG materi dosen.', 'Tervalidasi'),
(25, 25, '0423118503', '2026-10-08', 'Review skenario simulasi email phishing edukatif', NULL, 'Menunggu');

-- --------------------------------------------------------

--
-- Table structure for table `log_penolakan_pembimbing`
--

CREATE TABLE `log_penolakan_pembimbing` (
  `id_log_tolak` int NOT NULL,
  `id_pengajuan` int NOT NULL,
  `alasan_penolakan` text COLLATE utf8mb4_unicode_ci,
  `jenis_batal` enum('Ditolak Dosen','Kadaluarsa 3x24 Jam') COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_kejadian` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_penolakan_pembimbing`
--

INSERT INTO `log_penolakan_pembimbing` (`id_log_tolak`, `id_pengajuan`, `alasan_penolakan`, `jenis_batal`, `waktu_kejadian`) VALUES
(1, 21, 'Jadwal bentrok dengan kegiatan penelitian hibah di luar kota pada bulan ini.', 'Ditolak Dosen', '2026-09-01 18:30:00'),
(2, 28, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', '2026-12-05 08:05:00'),
(3, 30, 'Topik media pembelajaran lebih sesuai dengan KBK Teknologi Pendidikan.', 'Ditolak Dosen', '2026-12-05 11:15:00'),
(4, 32, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', '2026-12-06 10:05:00'),
(5, 33, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', '2026-12-09 13:22:46'),
(6, 29, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', '2026-12-11 08:05:02'),
(7, 31, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', '2026-12-11 09:03:00'),
(8, 27, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', '2026-12-11 10:43:08');

-- --------------------------------------------------------

--
-- Table structure for table `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `nim` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_prodi` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_depan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_belakang` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `angkatan` int NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mahasiswa`
--

INSERT INTO `mahasiswa` (`nim`, `kode_prodi`, `nama_depan`, `nama_belakang`, `angkatan`, `email`, `password`, `no_hp`) VALUES
('2201001', 'PIK', 'Ahmad', 'Fauzi', 2022, 'ahmad.fauzi@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110001'),
('2201002', 'PIK', 'Nadia', 'Putri', 2022, 'nadia.putri@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110002'),
('2201008', 'PIK', 'Putri', 'Handayani', 2022, 'putri.handayani@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110008'),
('2202001', 'IK', 'Farhan', 'Hakim', 2022, 'farhan.hakim@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110013'),
('2203001', 'PMAT', 'Rendra', 'Kusuma', 2022, 'rendra.kusuma@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110017'),
('2300000', 'PIK', 'Asep', '', 2023, 'asep@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '-'),
('2301003', 'PIK', 'Rizky', 'Ramadhan', 2023, 'rizky.ramadhan@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110003'),
('2301004', 'PIK', 'Aulia', 'Rahma', 2023, 'aulia.rahma@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110004'),
('2301007', 'PIK', 'Gilang', 'Maulana', 2023, 'gilang.maulana@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110007'),
('2301011', 'PIK', 'Yoga', 'Prasetyo', 2023, 'yoga.prasetyo@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110011'),
('2302002', 'IK', 'Tania', 'Wijaya', 2023, 'tania.wijaya@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110014'),
('2304001', 'PFIS', 'Clara', 'Sinta', 2023, 'clara.sinta@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110019'),
('2305002', 'RPL', 'Melati', 'Puspita', 2023, 'melati.puspita@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110016'),
('2400000', 'IK', 'Udin', 'Sodikin', 2024, '2400000@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '-'),
('2401005', 'PIK', 'Dimas', 'Saputra', 2024, 'dimas.saputra@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110005'),
('2401006', 'PIK', 'Salsabila', 'Azzahra', 2024, 'salsabila.a@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110006'),
('2401012', 'PIK', 'Nabila', 'Khairunnisa', 2024, 'nabila.k@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110012'),
('2401013', 'PIK', 'Daffa', 'Alfarizi', 2024, 'daffa.alfarizi@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110020'),
('2405001', 'RPL', 'Bagas', 'Kurniawan', 2024, 'bagas.kurniawan@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110015'),
('2406001', 'TEKOM', 'Ilham', 'Akbar', 2024, 'ilham.akbar@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110018'),
('2501009', 'PIK', 'Fikri', 'Hidayat', 2025, 'fikri.hidayat@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110009'),
('2501010', 'PIK', 'Intan', 'Permatasari', 2025, 'intan.p@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '085611110010'),
('2507340', 'PIK', 'Dinda', 'Nurul Fadila', 2025, '2507340@upi.edu', '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS', '');

-- --------------------------------------------------------

--
-- Table structure for table `pencairan_apresiasi`
--

CREATE TABLE `pencairan_apresiasi` (
  `id_apresiasi` int NOT NULL,
  `id_laporan` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `nominal_apresiasi` decimal(12,2) NOT NULL,
  `no_rekening_tujuan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_transfer` enum('Diproses','Terkirim') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diproses',
  `tanggal_transfer` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pencairan_apresiasi`
--

INSERT INTO `pencairan_apresiasi` (`id_apresiasi`, `id_laporan`, `id_admin`, `nominal_apresiasi`, `no_rekening_tujuan`, `status_transfer`, `tanggal_transfer`) VALUES
(1, 1, 5, '2500000.00', 'BRI 0021-01-045678-50-1', 'Terkirim', '2026-03-27'),
(2, 2, 5, '1750000.00', 'BNI 0887654321', 'Terkirim', '2026-03-30'),
(3, 3, 5, '2500000.00', 'Mandiri 1300012345678', 'Terkirim', '2026-04-04'),
(4, 4, 5, '1000000.00', 'BCA 7770123456', 'Terkirim', '2026-04-10'),
(5, 6, 5, '1250000.00', 'BNI 0998877665', 'Terkirim', '2026-04-20'),
(6, 8, 5, '1750000.00', 'BRI 0021-01-098765-50-2', 'Terkirim', '2026-04-28'),
(7, 11, 5, '1000000.00', 'BSI 7123456789', 'Terkirim', '2026-05-22'),
(8, 12, 5, '2500000.00', 'BNI 0887654321', 'Terkirim', '2026-05-27'),
(9, 13, 5, '1750000.00', 'Mandiri 1300098765432', 'Diproses', NULL),
(10, 14, NULL, '2500000.00', 'BCA 7770998877', 'Diproses', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_pembimbing`
--

CREATE TABLE `pengajuan_pembimbing` (
  `id_pengajuan` int NOT NULL,
  `id_tim` int NOT NULL,
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengajuan_sebelumnya` int DEFAULT NULL,
  `waktu_pengajuan` datetime NOT NULL,
  `batas_waktu_respon` datetime NOT NULL,
  `status_pengajuan` enum('Menunggu','Disetujui','Ditolak','Kadaluarsa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengajuan_pembimbing`
--

INSERT INTO `pengajuan_pembimbing` (`id_pengajuan`, `id_tim`, `nidn`, `id_pengajuan_sebelumnya`, `waktu_pengajuan`, `batas_waktu_respon`, `status_pengajuan`) VALUES
(1, 1, '0412058801', NULL, '2025-12-11 09:00:00', '2025-12-14 09:00:00', 'Disetujui'),
(2, 2, '0418099002', NULL, '2025-12-13 10:00:00', '2025-12-16 10:00:00', 'Disetujui'),
(3, 3, '0405078904', NULL, '2025-12-16 08:30:00', '2025-12-19 08:30:00', 'Disetujui'),
(4, 4, '0414039205', NULL, '2026-01-06 11:00:00', '2026-01-09 11:00:00', 'Disetujui'),
(5, 5, '0423118503', NULL, '2026-01-09 13:00:00', '2026-01-12 13:00:00', 'Disetujui'),
(6, 6, '0412058801', NULL, '2026-01-13 09:15:00', '2026-01-16 09:15:00', 'Disetujui'),
(7, 7, '0429088706', NULL, '2026-01-16 14:00:00', '2026-01-19 14:00:00', 'Disetujui'),
(8, 8, '0405078904', NULL, '2026-01-21 10:00:00', '2026-01-24 10:00:00', 'Disetujui'),
(9, 9, '0414039205', NULL, '2026-01-26 15:00:00', '2026-01-29 15:00:00', 'Disetujui'),
(10, 10, '0409129107', NULL, '2026-02-02 09:30:00', '2026-02-05 09:30:00', 'Disetujui'),
(11, 11, '0423118503', NULL, '2026-02-06 11:00:00', '2026-02-09 11:00:00', 'Disetujui'),
(12, 12, '0412058801', NULL, '2026-02-11 08:45:00', '2026-02-14 08:45:00', 'Disetujui'),
(13, 13, '0429088706', NULL, '2026-07-03 09:00:00', '2026-07-06 09:00:00', 'Disetujui'),
(14, 14, '0405078904', NULL, '2026-07-06 10:00:00', '2026-07-09 10:00:00', 'Disetujui'),
(15, 15, '0412058801', NULL, '2026-07-09 11:00:00', '2026-07-12 11:00:00', 'Disetujui'),
(16, 16, '0414039205', NULL, '2026-07-11 13:00:00', '2026-07-14 13:00:00', 'Disetujui'),
(17, 17, '0423118503', NULL, '2026-07-15 10:30:00', '2026-07-18 10:30:00', 'Disetujui'),
(18, 18, '0418099002', NULL, '2026-07-19 09:00:00', '2026-07-22 09:00:00', 'Disetujui'),
(19, 19, '0405078904', NULL, '2026-07-21 14:00:00', '2026-07-24 14:00:00', 'Disetujui'),
(20, 20, '0409129107', NULL, '2026-07-23 16:00:00', '2026-07-26 16:00:00', 'Disetujui'),
(21, 21, '0414039205', NULL, '2026-09-01 09:00:00', '2026-09-04 09:00:00', 'Ditolak'),
(22, 21, '0412058801', 21, '2026-09-02 10:00:00', '2026-09-05 10:00:00', 'Disetujui'),
(23, 22, '0418099002', NULL, '2026-09-03 08:00:00', '2026-09-06 08:00:00', 'Disetujui'),
(24, 23, '0418099002', NULL, '2026-09-06 10:00:00', '2026-09-09 10:00:00', 'Disetujui'),
(25, 24, '0418099002', NULL, '2026-09-10 11:00:00', '2026-09-13 11:00:00', 'Disetujui'),
(26, 25, '0423118503', NULL, '2026-09-12 09:30:00', '2026-09-15 09:30:00', 'Disetujui'),
(27, 26, '0405078904', NULL, '2026-12-08 10:00:00', '2026-12-11 10:00:00', 'Kadaluarsa'),
(28, 27, '0414039205', NULL, '2026-12-02 08:00:00', '2026-12-05 08:00:00', 'Kadaluarsa'),
(29, 27, '0412058801', 28, '2026-12-07 14:00:00', '2026-12-10 14:00:00', 'Kadaluarsa'),
(30, 28, '0409129107', NULL, '2026-12-04 09:00:00', '2026-12-07 09:00:00', 'Ditolak'),
(31, 28, '0405078904', 30, '2026-12-08 09:00:00', '2026-12-11 09:00:00', 'Kadaluarsa'),
(32, 29, '0429088706', NULL, '2026-12-03 10:00:00', '2026-12-06 10:00:00', 'Kadaluarsa'),
(33, 29, '0414039205', 32, '2026-12-06 11:00:00', '2026-12-09 11:00:00', 'Kadaluarsa'),
(34, 30, '0412058801', NULL, '2026-12-13 21:03:34', '2026-12-16 21:03:34', 'Disetujui');

--
-- Triggers `pengajuan_pembimbing`
--
DELIMITER $$
CREATE TRIGGER `trg_kurangi_kuota_approve` AFTER UPDATE ON `pengajuan_pembimbing` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `prodi`
--

CREATE TABLE `prodi` (
  `kode_prodi` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_prodi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fakultas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenjang` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prodi`
--

INSERT INTO `prodi` (`kode_prodi`, `nama_prodi`, `fakultas`, `jenjang`) VALUES
('IK', 'Ilmu Komputer', 'FPMIPA', 'S1'),
('PFIS', 'Pendidikan Fisika', 'FPMIPA', 'S1'),
('PIK', 'Pendidikan Ilmu Komputer', 'FPMIPA', 'S1'),
('PMAT', 'Pendidikan Matematika', 'FPMIPA', 'S1'),
('RPL', 'Rekayasa Perangkat Lunak', 'FPTK', 'S1'),
('TEKOM', 'Teknik Komputer', 'FPTK', 'S1');

-- --------------------------------------------------------

--
-- Table structure for table `relevansi_lomba_kbk`
--

CREATE TABLE `relevansi_lomba_kbk` (
  `id_lomba` int NOT NULL,
  `id_kbk` int NOT NULL,
  `bobot_kesesuaian` int NOT NULL DEFAULT '100'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `relevansi_lomba_kbk`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `rincian_biaya_awal`
--

CREATE TABLE `rincian_biaya_awal` (
  `id_biaya` int NOT NULL,
  `id_tim` int NOT NULL,
  `nama_pengeluaran` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sumber_dana_talangan` enum('Pribadi/Tim','Kerjasama Dosen Pembimbing') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `bukti_struk` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_transaksi` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rincian_biaya_awal`
--

INSERT INTO `rincian_biaya_awal` (`id_biaya`, `id_tim`, `nama_pengeluaran`, `sumber_dana_talangan`, `nominal`, `bukti_struk`, `tanggal_transaksi`) VALUES
(1, 1, 'Biaya Pendaftaran Lomba & Server Cloud', 'Pribadi/Tim', '350000.00', 'uploads/struk/struk1.jpg', '2026-01-10'),
(2, 1, 'Transportasi Kereta Api PP Bandung-Jakarta', 'Kerjasama Dosen Pembimbing', '600000.00', 'uploads/struk/struk2.jpg', '2026-03-03'),
(3, 2, 'Sewa GPU Cloud Training Model', 'Kerjasama Dosen Pembimbing', '450000.00', 'uploads/struk/struk3.jpg', '2026-01-15'),
(4, 2, 'Cetak Poster & Banner Presentasi', 'Pribadi/Tim', '150000.00', 'uploads/struk/struk4.jpg', '2026-03-04'),
(5, 3, 'Registrasi Tim Finalis LIDM', 'Pribadi/Tim', '250000.00', 'uploads/struk/struk5.jpg', '2026-01-20'),
(6, 3, 'Akomodasi Penginapan Tim (2 Malam)', 'Kerjasama Dosen Pembimbing', '900000.00', 'uploads/struk/struk6.jpg', '2026-03-14'),
(7, 4, 'Biaya Pendaftaran COMPFEST UI', 'Pribadi/Tim', '200000.00', 'uploads/struk/struk7.jpg', '2026-01-25'),
(8, 5, 'VPS Pengujian Keamanan 2 Bulan', 'Pribadi/Tim', '300000.00', 'uploads/struk/struk8.jpg', '2026-01-28'),
(9, 6, 'Domain & Hosting Demo LabSync', 'Pribadi/Tim', '280000.00', 'uploads/struk/struk9.jpg', '2026-02-01'),
(10, 6, 'Transportasi Babak Final', 'Kerjasama Dosen Pembimbing', '520000.00', 'uploads/struk/struk10.jpg', '2026-03-28'),
(11, 8, 'Lisensi Aset Audio & Ilustrasi Gim', 'Pribadi/Tim', '320000.00', 'uploads/struk/struk11.jpg', '2026-02-10'),
(12, 11, 'Registrasi CTF Regional Jawa Barat', 'Pribadi/Tim', '150000.00', 'uploads/struk/struk12.jpg', '2026-02-15'),
(13, 12, 'Biaya Cloud API & Deployment Final', 'Kerjasama Dosen Pembimbing', '400000.00', 'uploads/struk/struk13.jpg', '2026-02-20'),
(14, 12, 'Cetak Dokumen Teknis & Proposal', 'Pribadi/Tim', '120000.00', 'uploads/struk/struk14.jpg', '2026-04-28'),
(15, 13, 'Sewa GPU Pelatihan Video CV', 'Kerjasama Dosen Pembimbing', '750000.00', 'uploads/struk/struk15.jpg', '2026-08-01'),
(16, 13, 'Tiket Transportasi Tim Final', 'Pribadi/Tim', '500000.00', 'uploads/struk/struk16.jpg', '2026-09-19'),
(17, 14, 'Registrasi LIDM & Materi Pameran', 'Pribadi/Tim', '450000.00', 'uploads/struk/struk17.jpg', '2026-08-05'),
(18, 14, 'Akomodasi Tim Pameran Nasional', 'Kerjasama Dosen Pembimbing', '850000.00', 'uploads/struk/struk18.jpg', '2026-09-23'),
(19, 16, 'Biaya Registrasi UI/UX Challenge', 'Pribadi/Tim', '225000.00', 'uploads/struk/struk19.jpg', '2026-08-12'),
(20, 18, 'Akses Dataset Riset & Server Uji', 'Pribadi/Tim', '375000.00', 'uploads/struk/struk20.jpg', '2026-08-18'),
(21, 19, 'Pencetakan Panduan & Aset Gim Edukasi', 'Pribadi/Tim', '290000.00', 'uploads/struk/struk21.jpg', '2026-08-22'),
(22, 21, 'Pembelian Modul QR Scanner Uji Lab', 'Pribadi/Tim', '180000.00', 'uploads/struk/struk22.jpg', '2026-09-20'),
(23, 22, 'Token API Model Evaluasi Pembelajaran', 'Kerjasama Dosen Pembimbing', '350000.00', 'uploads/struk/struk23.jpg', '2026-09-28'),
(24, 24, 'Registrasi Awal Hackathon EdTech', 'Pribadi/Tim', '150000.00', 'uploads/struk/struk24.jpg', '2026-09-15'),
(25, 25, 'Server Simulasi Lingkungan CTF', 'Pribadi/Tim', '275000.00', 'uploads/struk/struk25.jpg', '2026-10-01');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_bimbingan_lampau`
--

CREATE TABLE `riwayat_bimbingan_lampau` (
  `id_riwayat` int NOT NULL,
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lomba` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `capaian_prestasi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_bimbingan_lampau`
--

INSERT INTO `riwayat_bimbingan_lampau` (`id_riwayat`, `nidn`, `nama_lomba`, `tahun`, `capaian_prestasi`) VALUES
(1, '0412058801', 'GEMASTIK XVI - Pengembangan Perangkat Lunak', 2023, 'Juara 2 Nasional'),
(2, '0412058801', 'LIDM - Inovasi Teknologi Digital Pendidikan', 2024, 'Juara 1 Nasional'),
(3, '0418099002', 'GEMASTIK XVII - Penambangan Data', 2024, 'Juara 1 Nasional'),
(4, '0418099002', 'Data Science Competition ITB', 2025, 'Juara 3 Nasional'),
(5, '0423118503', 'GEMASTIK XVII - Keamanan Siber', 2024, 'Finalis Nasional'),
(6, '0405078904', 'LIDM - Microteaching & Media Digital', 2024, 'Juara 2 Nasional'),
(7, '0405078904', 'Lomba Inovasi Media Pembelajaran Kemendikbud', 2025, 'Juara 1 Nasional'),
(8, '0414039205', 'Hackathon Merdeka Nasional', 2024, 'Best Prototype'),
(9, '0429088706', 'ASEAN AI Innovation Challenge', 2025, 'Juara 2 Internasional'),
(10, '0409129107', 'Compfest UI - Business IT Case', 2024, 'Finalis Nasional');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_penelitian`
--

CREATE TABLE `riwayat_penelitian` (
  `id_penelitian` int NOT NULL,
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul_penelitian` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `bidang_fokus` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_penelitian`
--

INSERT INTO `riwayat_penelitian` (`id_penelitian`, `nidn`, `judul_penelitian`, `tahun`, `bidang_fokus`) VALUES
(1, '0412058801', 'Arsitektur Microservices untuk Sistem Pembelajaran Adaptif', 2024, 'Rekayasa Perangkat Lunak & Web'),
(2, '0412058801', 'Pengujian Otomatisasi Web Berbasis Model Pada Aplikasi Akademik', 2025, 'Rekayasa Perangkat Lunak & Web'),
(3, '0418099002', 'Deteksi Dini Kesulitan Belajar Mahasiswa Menggunakan Random Forest', 2024, 'Kecerdasan Buatan & Sains Data'),
(4, '0418099002', 'Model NLP Bahasa Indonesia untuk Penilaian Esai Otomatis', 2025, 'Kecerdasan Buatan & Sains Data'),
(5, '0423118503', 'Deteksi Intrusi Jaringan Kampus Menggunakan Deep Packet Inspection', 2024, 'Jaringan Komputer & Keamanan Siber'),
(6, '0405078904', 'Gamifikasi Berbasis Augmented Reality pada Pembelajaran Algoritma', 2025, 'Media Pembelajaran & Teknologi Pendidikan'),
(7, '0405078904', 'Evaluasi Usability Gim Edukasi Struktur Data untuk Siswa SMK', 2024, 'Desain Interaksi & Gim Edukasi'),
(8, '0414039205', 'Framework Progressive Web App untuk Manajemen Praktikum Terpadu', 2025, 'Rekayasa Perangkat Lunak & Web'),
(9, '0429088706', 'Computer Vision untuk Pengenalan Bahasa Isyarat Pembelajaran Inklusif', 2025, 'Kecerdasan Buatan & Sains Data'),
(10, '0409129107', 'Integrasi Data Warehouse Kinerja Prestasi Mahasiswa Perguruan Tinggi', 2024, 'Sistem Informasi & Basis Data');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_pengabdian`
--

CREATE TABLE `riwayat_pengabdian` (
  `id_pengabdian` int NOT NULL,
  `nidn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul_pengabdian` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `mitra_lokasi` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_pengabdian`
--

INSERT INTO `riwayat_pengabdian` (`id_pengabdian`, `nidn`, `judul_pengabdian`, `tahun`, `mitra_lokasi`) VALUES
(1, '0412058801', 'Pelatihan Pengembangan Aplikasi Web Modern bagi Guru SMK Bandung', 2024, 'MGMP RPL Kota Bandung'),
(2, '0418099002', 'Workshop Literasi Data & AI untuk Guru Informatika Jawa Barat', 2025, 'SMA Negeri 3 Bandung'),
(3, '0423118503', 'Pendampingan Keamanan Siber dan Tata Kelola Jaringan Sekolah', 2024, 'SMK Negeri 4 Bandung'),
(4, '0405078904', 'Pelatihan Pembuatan Media Pembelajaran Interaktif Berbasis Gamifikasi', 2025, 'SMP Negeri 5 Cimahi'),
(5, '0414039205', 'Digitalisasi Sistem Informasi Perpustakaan Sekolah Dasar', 2024, 'SDN Isola Bandung'),
(6, '0429088706', 'Implementasi Alat Bantu Belajar Berbasis AI untuk Sekolah Inklusi', 2025, 'SLB Negeri Cicendo'),
(7, '0409129107', 'Pelatihan Basis Data dan Dashboard Sekolah Menengah Kejuruan', 2024, 'SMK Telkom Bandung'),
(8, '0405078904', 'Lokakarya Desain UI/UX Aplikasi Edukasi bagi Siswa SMA', 2025, 'SMA Labschool UPI');

-- --------------------------------------------------------

--
-- Table structure for table `sertifikat_lomba`
--

CREATE TABLE `sertifikat_lomba` (
  `id_sertifikat` int NOT NULL,
  `id_laporan` int NOT NULL,
  `nim` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_sertifikat` enum('Peserta','Pemenang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_sertifikat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sertifikat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sertifikat_lomba`
--

INSERT INTO `sertifikat_lomba` (`id_sertifikat`, `id_laporan`, `nim`, `jenis_sertifikat`, `nomor_sertifikat`, `file_sertifikat`) VALUES
(1, 1, '2201001', 'Pemenang', 'CERT/GEM/2026/001', 'uploads/sertifikat/lap1_2201001.pdf'),
(2, 1, '2202001', 'Pemenang', 'CERT/GEM/2026/002', 'uploads/sertifikat/lap1_2202001.pdf'),
(3, 2, '2201002', 'Pemenang', 'CERT/GEM/2026/015', 'uploads/sertifikat/lap2_2201002.pdf'),
(4, 3, '2301003', 'Pemenang', 'CERT/LIDM/2026/003', 'uploads/sertifikat/lap3_2301003.pdf'),
(5, 3, '2401005', 'Pemenang', 'CERT/LIDM/2026/004', 'uploads/sertifikat/lap3_2401005.pdf'),
(6, 4, '2301004', 'Pemenang', 'CERT/CF/2026/021', 'uploads/sertifikat/lap4_2301004.pdf'),
(7, 5, '2201008', 'Peserta', 'CERT/CTF/2026/045', 'uploads/sertifikat/lap5_2201008.pdf'),
(8, 6, '2301007', 'Pemenang', 'CERT/GEM/2026/033', 'uploads/sertifikat/lap6_2301007.pdf'),
(9, 7, '2201001', 'Peserta', 'CERT/GEM/2026/088', 'uploads/sertifikat/lap7_2201001.pdf'),
(10, 8, '2401005', 'Pemenang', 'CERT/LIDM/2026/019', 'uploads/sertifikat/lap8_2401005.pdf'),
(11, 9, '2401006', 'Peserta', 'CERT/CF/2026/077', 'uploads/sertifikat/lap9_2401006.pdf'),
(12, 10, '2301011', 'Peserta', 'CERT/ICPC/2026/102', 'uploads/sertifikat/lap10_2301011.pdf'),
(13, 11, '2201008', 'Pemenang', 'CERT/CTF/2026/012', 'uploads/sertifikat/lap11_2201008.pdf'),
(14, 12, '2201002', 'Pemenang', 'CERT/GEM/2026/005', 'uploads/sertifikat/lap12_2201002.pdf'),
(15, 13, '2301003', 'Pemenang', 'CERT/GEM18/2026/09', 'uploads/sertifikat/lap13_2301003.pdf'),
(16, 13, '2302002', 'Pemenang', 'CERT/GEM18/2026/10', 'uploads/sertifikat/lap13_2302002.pdf'),
(17, 14, '2301007', 'Pemenang', 'CERT/LIDM26/001', 'uploads/sertifikat/lap14_2301007.pdf'),
(18, 15, '2401005', 'Peserta', 'CERT/GEM18/2026/71', 'uploads/sertifikat/lap15_2401005.pdf'),
(19, 16, '2401012', 'Pemenang', 'CERT/CF18/2026/14', 'uploads/sertifikat/lap16_2401012.pdf'),
(20, 17, '2301011', 'Peserta', 'CERT/CTF26/099', 'uploads/sertifikat/lap17_2301011.pdf'),
(21, 18, '2201001', 'Pemenang', 'CERT/GEM18/2026/22', 'uploads/sertifikat/lap18_2201001.pdf'),
(22, 19, '2401006', 'Pemenang', 'CERT/LIDM26/008', 'uploads/sertifikat/lap19_2401006.pdf'),
(23, 20, '2401013', 'Peserta', 'CERT/ICPC26/118', 'uploads/sertifikat/lap20_2401013.pdf'),
(24, 14, '2304001', 'Pemenang', 'CERT/LIDM26/002', 'uploads/sertifikat/lap14_2304001.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `surat_dispensasi`
--

CREATE TABLE `surat_dispensasi` (
  `id_dispen` int NOT NULL,
  `id_tim` int NOT NULL,
  `nomor_surat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_izin_mulai` date NOT NULL,
  `tanggal_izin_selesai` date NOT NULL,
  `keperluan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_surat` enum('Diajukan','Diproses','Terbit','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diajukan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `surat_dispensasi`
--

INSERT INTO `surat_dispensasi` (`id_dispen`, `id_tim`, `nomor_surat`, `tanggal_izin_mulai`, `tanggal_izin_selesai`, `keperluan`, `status_surat`) VALUES
(1, 1, '012/UN40.A3.1/KM/2026', '2026-03-04', '2026-03-07', 'Mengikuti Babak Final GEMASTIK', 'Terbit'),
(2, 2, '013/UN40.A3.1/KM/2026', '2026-03-05', '2026-03-08', 'Presentasi Final Penambangan Data', 'Terbit'),
(3, 3, '018/UN40.A3.1/KM/2026', '2026-03-14', '2026-03-16', 'Final Nasional LIDM Teknologi Digital', 'Terbit'),
(4, 13, '064/UN40.A3.1/KM/2026', '2026-09-20', '2026-09-23', 'Babak Final GEMASTIK Penambangan Data', 'Terbit'),
(5, 14, '067/UN40.A3.1/KM/2026', '2026-09-24', '2026-09-26', 'Pameran & Final LIDM Nasional', 'Terbit'),
(6, 22, '088/UN40.A3.1/KM/2026', '2026-11-10', '2026-11-12', 'Presentasi Semifinal Lomba AI Nasional', 'Terbit'),
(7, 25, '092/UN40.A3.1/KM/2026', '2026-11-18', '2026-11-19', 'Babak Final West Java Cyber Security CTF', 'Diproses'),
(8, 21, NULL, '2026-12-14', '2026-12-15', 'Bootcamp & Presentasi Tahap 2 GEMASTIK', 'Diajukan'),
(9, 24, NULL, '2026-12-16', '2026-12-17', 'Pemaparan Karya Hackathon EdTech Nasional', 'Diajukan'),
(10, 23, NULL, '2026-11-01', '2026-11-01', 'Izin survei lapangan di luar jadwal resmi', 'Ditolak');

-- --------------------------------------------------------

--
-- Table structure for table `surat_tugas`
--

CREATE TABLE `surat_tugas` (
  `id_surat_tugas` int NOT NULL,
  `id_tim` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `nomor_surat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_terbit` date DEFAULT NULL,
  `file_surat_tugas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_verifikasi` enum('Diajukan','Terbit','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diajukan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `surat_tugas`
--

INSERT INTO `surat_tugas` (`id_surat_tugas`, `id_tim`, `id_admin`, `nomor_surat`, `tanggal_terbit`, `file_surat_tugas`, `status_verifikasi`) VALUES
(1, 1, 1, 'ST-001/UN40.A3.1/2026', '2026-02-20', 'uploads/surat_tugas/st_tim1.pdf', 'Terbit'),
(2, 2, 1, 'ST-002/UN40.A3.1/2026', '2026-02-22', 'uploads/surat_tugas/st_tim2.pdf', 'Terbit'),
(3, 3, 1, 'ST-003/UN40.A3.1/2026', '2026-02-25', 'uploads/surat_tugas/st_tim3.pdf', 'Terbit'),
(4, 4, 2, 'ST-004/UN40.A3.1/2026', '2026-03-01', 'uploads/surat_tugas/st_tim4.pdf', 'Terbit'),
(5, 6, 1, 'ST-006/UN40.A3.1/2026', '2026-03-05', 'uploads/surat_tugas/st_tim6.pdf', 'Terbit'),
(6, 8, 1, 'ST-008/UN40.A3.1/2026', '2026-03-10', 'uploads/surat_tugas/st_tim8.pdf', 'Terbit'),
(7, 11, 2, 'ST-011/UN40.A3.1/2026', '2026-03-15', 'uploads/surat_tugas/st_tim11.pdf', 'Terbit'),
(8, 12, 1, 'ST-012/UN40.A3.1/2026', '2026-03-20', 'uploads/surat_tugas/st_tim12.pdf', 'Terbit'),
(9, 13, 1, 'ST-013/UN40.A3.1/2026', '2026-09-01', 'uploads/surat_tugas/st_tim13.pdf', 'Terbit'),
(10, 14, 1, 'ST-014/UN40.A3.1/2026', '2026-09-05', 'uploads/surat_tugas/st_tim14.pdf', 'Terbit'),
(11, 16, 2, 'ST-016/UN40.A3.1/2026', '2026-09-10', 'uploads/surat_tugas/st_tim16.pdf', 'Terbit'),
(12, 18, 1, 'ST-018/UN40.A3.1/2026', '2026-09-12', 'uploads/surat_tugas/st_tim18.pdf', 'Terbit'),
(13, 22, 1, 'ST-022/UN40.A3.1/2026', '2026-10-15', 'uploads/surat_tugas/st_tim22.pdf', 'Terbit'),
(14, 25, 1, 'ST-025/UN40.A3.1/2026', '2026-10-20', 'uploads/surat_tugas/st_tim25.pdf', 'Terbit'),
(15, 21, NULL, NULL, NULL, NULL, 'Diajukan');

-- --------------------------------------------------------

--
-- Table structure for table `tahun_akademik`
--

CREATE TABLE `tahun_akademik` (
  `id_ta` int NOT NULL,
  `tahun_ajaran` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` enum('Ganjil','Genap') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tahun_akademik`
--

INSERT INTO `tahun_akademik` (`id_ta`, `tahun_ajaran`, `semester`, `status_aktif`) VALUES
(1, '2024/2025', 'Ganjil', 0),
(2, '2024/2025', 'Genap', 0),
(3, '2025/2026', 'Ganjil', 0),
(4, '2025/2026', 'Genap', 0),
(5, '2026/2027', 'Ganjil', 1);

-- --------------------------------------------------------

--
-- Table structure for table `tim_lomba`
--

CREATE TABLE `tim_lomba` (
  `id_tim` int NOT NULL,
  `id_lomba` int NOT NULL,
  `id_ta` int NOT NULL,
  `nama_tim` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ide_judul_awal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_tim` enum('Pendaftaran','Bimbingan','Pelaksanaan','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendaftaran',
  `tanggal_daftar` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tim_lomba`
--

INSERT INTO `tim_lomba` (`id_tim`, `id_lomba`, `id_ta`, `nama_tim`, `ide_judul_awal`, `status_tim`, `tanggal_daftar`) VALUES
(1, 1, 4, 'Pilkom Dev Alpha', 'Platform Microlearning Pemrograman Dasar Berbasis Web', 'Selesai', '2025-12-10'),
(2, 2, 4, 'DataMinds UPI', 'Prediksi Risiko Putus Studi Siswa SMK Menggunakan XGBoost', 'Selesai', '2025-12-12'),
(3, 3, 4, 'EduSpark UPI', 'Media Pembelajaran Struktur Data Berbasis WebAR Interaktif', 'Selesai', '2025-12-15'),
(4, 4, 4, 'PixelCraft Pilkom', 'Redesign Aplikasi Aksesibilitas Belajar untuk Siswa Disleksia', 'Selesai', '2026-01-05'),
(5, 6, 4, 'CyberGuard UPI', 'Sistem Honeypot Ringan untuk Deteksi Serangan SSH Kampus', 'Selesai', '2026-01-08'),
(6, 1, 4, 'CodeCrafters UPI', 'Sistem Manajemen Laboratorium Komputer Sekolah Terpadu', 'Selesai', '2026-01-12'),
(7, 2, 4, 'NeuralBumi UPI', 'Klasifikasi Sampah Kampus Cerdas dengan Computer Vision', 'Selesai', '2026-01-15'),
(8, 3, 4, 'GamiLearn Studio', 'Gim Edukasi Logika Algoritma untuk Siswa SMP', 'Selesai', '2026-01-20'),
(9, 4, 4, 'SyncUI Team', 'Purwarupa Aplikasi Kolaborasi Guru dan Orang Tua Inklusif', 'Selesai', '2026-01-25'),
(10, 5, 4, 'AlgoKnights UPI', 'Optimasi Rute Distribusi Logistik Bencana Berbasis Graf', 'Selesai', '2026-02-01'),
(11, 6, 4, 'SecOps Isola', 'Automasi Audit Kerentanan Aplikasi Web Kampus', 'Selesai', '2026-02-05'),
(12, 1, 4, 'Isola CloudWorks', 'Aplikasi Pelaporan Prestasi Mahasiswa Terintegrasi SIAK', 'Selesai', '2026-02-10'),
(13, 2, 5, 'VisionEdu Lab', 'Deteksi Fokus Siswa pada Pembelajaran Daring Real-Time', 'Selesai', '2026-07-02'),
(14, 3, 5, 'ArTech Pilkom', 'Simulasi Jaringan Komputer 3D Berbasis Browser untuk SMK', 'Selesai', '2026-07-05'),
(15, 1, 5, 'NexaCode UPI', 'Asisten Koding Interaktif Bahasa Indonesia bagi Pemula', 'Selesai', '2026-07-08'),
(16, 4, 5, 'KaryaUX Pilkom', 'Desain Sistem Layanan Konseling Akademik Mahasiswa Berkelanjutan', 'Selesai', '2026-07-10'),
(17, 6, 5, 'PacketShield UPI', 'Analisis Lalu Lintas Anomali DNS Menggunakan Machine Learning', 'Selesai', '2026-07-14'),
(18, 2, 5, 'StatPulse UPI', 'Pemodelan Prediktif Daya Serap Lulusan Bidang TIK', 'Selesai', '2026-07-18'),
(19, 3, 5, 'MediaKita UPI', 'Modul Interaktif Pemrograman Python Berbasis Gamifikasi', 'Selesai', '2026-07-20'),
(20, 5, 5, 'GraphBuilders UPI', 'Penjadwalan Ujian Bebas Bentrok Berbasis Pewarnaan Graf', 'Selesai', '2026-07-22'),
(21, 1, 5, 'SmartLab Pilkom', 'Sistem Monitoring Kehadiran & Praktikum Berbasis QR Dinamis', 'Bimbingan', '2026-09-01'),
(22, 2, 5, 'AI-Tutor UPI', 'Chatbot Evaluasi Pemahaman Algoritma Mahasiswa Tingkat Awal', 'Pelaksanaan', '2026-09-03'),
(23, 2, 5, 'DataVision Pilkom', 'Analisis Sentimen Kurikulum Merdeka Bidang Informatika', 'Bimbingan', '2026-09-06'),
(24, 7, 5, 'EdTech Pioneers', 'Platform Asesmen Diagnostik Literasi Digital Siswa SMA', 'Bimbingan', '2026-09-10'),
(25, 6, 5, 'ZeroTrust UPI', 'Simulasi Pertahanan Serangan Phishing untuk Civitas Kampus', 'Pelaksanaan', '2026-09-12'),
(26, 7, 5, 'InovasiKampus Tim', 'Aplikasi Bank Soal Adaptif Berbasis Taksonomi Bloom', 'Pendaftaran', '2026-12-08'),
(27, 8, 5, 'SmartCampus Pilkom', 'Peta Interaktif Aksesibilitas Gedung Kampus UPI Bumi Siliwangi', 'Pendaftaran', '2026-12-02'),
(28, 3, 5, 'Lumina EduTeam', 'Media Pembelajaran Basis Data Relasional Berbasis Visualisasi', 'Pendaftaran', '2026-12-04'),
(29, 4, 5, 'UXplorers UPI', 'Prototipe Portal Beasiswa dan Kompetisi Mahasiswa Terpadu', 'Pendaftaran', '2026-12-07'),
(30, 8, 5, 'Prevenger', 'web basis data dunia', 'Bimbingan', '2026-12-13');

-- --------------------------------------------------------

--
-- Table structure for table `tingkat_lomba`
--

CREATE TABLE `tingkat_lomba` (
  `id_tingkat` int NOT NULL,
  `nama_tingkat` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bobot_poin_dasar` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tingkat_lomba`
--

INSERT INTO `tingkat_lomba` (`id_tingkat`, `nama_tingkat`, `bobot_poin_dasar`) VALUES
(1, 'Lokal / Prodi', 10),
(2, 'Universitas', 20),
(3, 'Regional / Wilayah', 35),
(4, 'Nasional', 60),
(5, 'Internasional', 100);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_rekomendasi_dosen`
-- (See below for the actual view)
--
CREATE TABLE `v_rekomendasi_dosen` (
`daftar_keahlian_kbk` text
,`email` varchar(100)
,`gelar_belakang` varchar(50)
,`gelar_depan` varchar(30)
,`id_ta` int
,`jumlah_bimbingan_lampau` bigint
,`jumlah_penelitian` bigint
,`jumlah_pengabdian` bigint
,`kuota_maksimal` bigint
,`kuota_terpakai` bigint
,`nama_dosen_lengkap` varchar(182)
,`nama_lengkap` varchar(100)
,`nidn` varchar(20)
,`nip` varchar(25)
,`semester` enum('Ganjil','Genap')
,`sisa_kuota` bigint
,`skor_rekam_jejak` bigint
,`status_aktif` tinyint(1)
,`tahun_ajaran` varchar(20)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_track_record_lomba`
-- (See below for the actual view)
--
CREATE TABLE `v_track_record_lomba` (
`bobot_poin_dasar` int
,`estimasi_poin_siak` int
,`id_lomba` int
,`id_tingkat` int
,`jumlah_kemenangan` decimal(23,0)
,`jumlah_laporan_selesai` bigint
,`jumlah_tim_mendaftar` bigint
,`nama_lomba` varchar(150)
,`nama_tingkat` varchar(50)
,`penyelenggara` varchar(150)
,`persentase_kemenangan` decimal(29,2)
,`sumber_info` enum('Rekomendasi Admin','Mandiri Mahasiswa')
,`tanggal_mulai` date
,`tanggal_selesai` date
);

-- --------------------------------------------------------

--
-- Structure for view `v_rekomendasi_dosen`
--
DROP TABLE IF EXISTS `v_rekomendasi_dosen`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_rekomendasi_dosen`  AS SELECT `d`.`nidn` AS `nidn`, `d`.`nip` AS `nip`, `d`.`gelar_depan` AS `gelar_depan`, `d`.`nama_lengkap` AS `nama_lengkap`, `d`.`gelar_belakang` AS `gelar_belakang`, concat_ws(' ',nullif(`d`.`gelar_depan`,''),`d`.`nama_lengkap`,nullif(`d`.`gelar_belakang`,'')) AS `nama_dosen_lengkap`, `d`.`email` AS `email`, `d`.`status_aktif` AS `status_aktif`, `ta`.`id_ta` AS `id_ta`, `ta`.`tahun_ajaran` AS `tahun_ajaran`, `ta`.`semester` AS `semester`, coalesce(`k`.`kuota_maksimal`,3) AS `kuota_maksimal`, coalesce(`k`.`kuota_terpakai`,0) AS `kuota_terpakai`, (coalesce(`k`.`kuota_maksimal`,3) - coalesce(`k`.`kuota_terpakai`,0)) AS `sisa_kuota`, (select count(0) from `riwayat_penelitian` `rp` where (`rp`.`nidn` = `d`.`nidn`)) AS `jumlah_penelitian`, (select count(0) from `riwayat_pengabdian` `rpg` where (`rpg`.`nidn` = `d`.`nidn`)) AS `jumlah_pengabdian`, (select count(0) from `riwayat_bimbingan_lampau` `rbl` where (`rbl`.`nidn` = `d`.`nidn`)) AS `jumlah_bimbingan_lampau`, ((((select count(0) from `riwayat_penelitian` `rp` where (`rp`.`nidn` = `d`.`nidn`)) * 10) + ((select count(0) from `riwayat_pengabdian` `rpg` where (`rpg`.`nidn` = `d`.`nidn`)) * 8)) + ((select count(0) from `riwayat_bimbingan_lampau` `rbl` where (`rbl`.`nidn` = `d`.`nidn`)) * 15)) AS `skor_rekam_jejak`, (select group_concat(distinct concat(`bk`.`nama_kbk`,' (',`kd`.`tingkat_fokus`,')') separator '; ') from (`keahlian_dosen` `kd` join `bidang_keahlian_kbk` `bk` on((`bk`.`id_kbk` = `kd`.`id_kbk`))) where (`kd`.`nidn` = `d`.`nidn`)) AS `daftar_keahlian_kbk` FROM ((`dosen` `d` join `tahun_akademik` `ta` on((`ta`.`status_aktif` = 1))) left join `kuota_bimbingan_dosen` `k` on(((`k`.`nidn` = `d`.`nidn`) and (`k`.`id_ta` = `ta`.`id_ta`)))) WHERE ((`d`.`status_aktif` = 1) AND ((coalesce(`k`.`kuota_maksimal`,3) - coalesce(`k`.`kuota_terpakai`,0)) > 0))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_track_record_lomba`
--
DROP TABLE IF EXISTS `v_track_record_lomba`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_track_record_lomba`  AS SELECT `il`.`id_lomba` AS `id_lomba`, `il`.`nama_lomba` AS `nama_lomba`, `il`.`penyelenggara` AS `penyelenggara`, `tl`.`id_tingkat` AS `id_tingkat`, `tl`.`nama_tingkat` AS `nama_tingkat`, `tl`.`bobot_poin_dasar` AS `bobot_poin_dasar`, `il`.`sumber_info` AS `sumber_info`, `il`.`estimasi_poin_siak` AS `estimasi_poin_siak`, `il`.`tanggal_mulai` AS `tanggal_mulai`, `il`.`tanggal_selesai` AS `tanggal_selesai`, count(distinct `t`.`id_tim`) AS `jumlah_tim_mendaftar`, count(distinct `lhl`.`id_laporan`) AS `jumlah_laporan_selesai`, coalesce(sum((case when (`lhl`.`status_menang` = 1) then 1 else 0 end)),0) AS `jumlah_kemenangan`, round(coalesce(((sum((case when (`lhl`.`status_menang` = 1) then 1 else 0 end)) * 100.0) / nullif(count(distinct `t`.`id_tim`),0)),0),2) AS `persentase_kemenangan` FROM (((`info_lomba` `il` join `tingkat_lomba` `tl` on((`tl`.`id_tingkat` = `il`.`id_tingkat`))) left join `tim_lomba` `t` on((`t`.`id_lomba` = `il`.`id_lomba`))) left join `laporan_hasil_lomba` `lhl` on((`lhl`.`id_tim` = `t`.`id_tim`))) GROUP BY `il`.`id_lomba`, `il`.`nama_lomba`, `il`.`penyelenggara`, `tl`.`id_tingkat`, `tl`.`nama_tingkat`, `tl`.`bobot_poin_dasar`, `il`.`sumber_info`, `il`.`estimasi_poin_siak`, `il`.`tanggal_mulai`, `il`.`tanggal_selesai``tanggal_selesai`  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_prodi`
--
ALTER TABLE `admin_prodi`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `uk_admin_username` (`username`),
  ADD UNIQUE KEY `uk_admin_email` (`email`);

--
-- Indexes for table `anggota_tim_lomba`
--
ALTER TABLE `anggota_tim_lomba`
  ADD PRIMARY KEY (`nim`,`id_tim`),
  ADD KEY `fk_anggota_tim` (`id_tim`);

--
-- Indexes for table `bidang_keahlian_kbk`
--
ALTER TABLE `bidang_keahlian_kbk`
  ADD PRIMARY KEY (`id_kbk`);

--
-- Indexes for table `dokumentasi_karya`
--
ALTER TABLE `dokumentasi_karya`
  ADD PRIMARY KEY (`id_dokumentasi`),
  ADD KEY `fk_dokumentasi_laporan` (`id_laporan`);

--
-- Indexes for table `dosen`
--
ALTER TABLE `dosen`
  ADD PRIMARY KEY (`nidn`),
  ADD UNIQUE KEY `uk_dosen_email` (`email`);

--
-- Indexes for table `draf_ide_proposal`
--
ALTER TABLE `draf_ide_proposal`
  ADD PRIMARY KEY (`id_draf`),
  ADD KEY `fk_draf_tim` (`id_tim`);

--
-- Indexes for table `info_lomba`
--
ALTER TABLE `info_lomba`
  ADD PRIMARY KEY (`id_lomba`),
  ADD KEY `fk_lomba_admin` (`id_admin`),
  ADD KEY `fk_lomba_tingkat` (`id_tingkat`);

--
-- Indexes for table `judul_final_lomba`
--
ALTER TABLE `judul_final_lomba`
  ADD PRIMARY KEY (`id_judul_final`),
  ADD UNIQUE KEY `uk_judul_final_tim` (`id_tim`);

--
-- Indexes for table `kategori_info_lomba`
--
ALTER TABLE `kategori_info_lomba`
  ADD PRIMARY KEY (`id_lomba`,`id_kategori`),
  ADD KEY `fk_kat_lomba_kategori` (`id_kategori`);

--
-- Indexes for table `kategori_lomba`
--
ALTER TABLE `kategori_lomba`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `kategori_peringkat`
--
ALTER TABLE `kategori_peringkat`
  ADD PRIMARY KEY (`id_peringkat`);

--
-- Indexes for table `keahlian_dosen`
--
ALTER TABLE `keahlian_dosen`
  ADD PRIMARY KEY (`nidn`,`id_kbk`),
  ADD KEY `fk_keahlian_kbk` (`id_kbk`);

--
-- Indexes for table `klaim_reimbursement`
--
ALTER TABLE `klaim_reimbursement`
  ADD PRIMARY KEY (`id_reimburse`),
  ADD UNIQUE KEY `uk_reimburse_laporan` (`id_laporan`),
  ADD KEY `fk_reimburse_admin` (`id_admin`);

--
-- Indexes for table `kuota_bimbingan_dosen`
--
ALTER TABLE `kuota_bimbingan_dosen`
  ADD PRIMARY KEY (`id_kuota`),
  ADD UNIQUE KEY `uk_kuota_dosen_ta` (`nidn`,`id_ta`),
  ADD KEY `fk_kuota_ta` (`id_ta`);

--
-- Indexes for table `laporan_hasil_lomba`
--
ALTER TABLE `laporan_hasil_lomba`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `uk_laporan_tim` (`id_tim`),
  ADD KEY `fk_laporan_peringkat` (`id_peringkat`);

--
-- Indexes for table `log_bimbingan`
--
ALTER TABLE `log_bimbingan`
  ADD PRIMARY KEY (`id_bimbingan`),
  ADD KEY `fk_bimbingan_tim` (`id_tim`),
  ADD KEY `fk_bimbingan_dosen` (`nidn`);

--
-- Indexes for table `log_penolakan_pembimbing`
--
ALTER TABLE `log_penolakan_pembimbing`
  ADD PRIMARY KEY (`id_log_tolak`),
  ADD UNIQUE KEY `uk_log_tolak_pengajuan` (`id_pengajuan`);

--
-- Indexes for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`nim`),
  ADD UNIQUE KEY `uk_mahasiswa_email` (`email`),
  ADD KEY `fk_mahasiswa_prodi` (`kode_prodi`);

--
-- Indexes for table `pencairan_apresiasi`
--
ALTER TABLE `pencairan_apresiasi`
  ADD PRIMARY KEY (`id_apresiasi`),
  ADD UNIQUE KEY `uk_apresiasi_laporan` (`id_laporan`),
  ADD KEY `fk_apresiasi_admin` (`id_admin`);

--
-- Indexes for table `pengajuan_pembimbing`
--
ALTER TABLE `pengajuan_pembimbing`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD KEY `fk_pengajuan_tim` (`id_tim`),
  ADD KEY `fk_pengajuan_dosen` (`nidn`),
  ADD KEY `fk_pengajuan_unary` (`id_pengajuan_sebelumnya`);

--
-- Indexes for table `prodi`
--
ALTER TABLE `prodi`
  ADD PRIMARY KEY (`kode_prodi`);

--
-- Indexes for table `relevansi_lomba_kbk`
--
ALTER TABLE `relevansi_lomba_kbk`
  ADD PRIMARY KEY (`id_lomba`,`id_kbk`),
  ADD KEY `fk_rel_lomba_kbk` (`id_kbk`);

--
-- Indexes for table `rincian_biaya_awal`
--
ALTER TABLE `rincian_biaya_awal`
  ADD PRIMARY KEY (`id_biaya`),
  ADD KEY `fk_biaya_tim` (`id_tim`);

--
-- Indexes for table `riwayat_bimbingan_lampau`
--
ALTER TABLE `riwayat_bimbingan_lampau`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `fk_riwayat_dosen` (`nidn`);

--
-- Indexes for table `riwayat_penelitian`
--
ALTER TABLE `riwayat_penelitian`
  ADD PRIMARY KEY (`id_penelitian`),
  ADD KEY `fk_penelitian_dosen` (`nidn`);

--
-- Indexes for table `riwayat_pengabdian`
--
ALTER TABLE `riwayat_pengabdian`
  ADD PRIMARY KEY (`id_pengabdian`),
  ADD KEY `fk_pengabdian_dosen` (`nidn`);

--
-- Indexes for table `sertifikat_lomba`
--
ALTER TABLE `sertifikat_lomba`
  ADD PRIMARY KEY (`id_sertifikat`),
  ADD KEY `fk_sertifikat_laporan` (`id_laporan`),
  ADD KEY `fk_sertifikat_mahasiswa` (`nim`);

--
-- Indexes for table `surat_dispensasi`
--
ALTER TABLE `surat_dispensasi`
  ADD PRIMARY KEY (`id_dispen`),
  ADD KEY `fk_dispen_tim` (`id_tim`);

--
-- Indexes for table `surat_tugas`
--
ALTER TABLE `surat_tugas`
  ADD PRIMARY KEY (`id_surat_tugas`),
  ADD UNIQUE KEY `uk_surat_tugas_tim` (`id_tim`),
  ADD KEY `fk_surat_tugas_admin` (`id_admin`);

--
-- Indexes for table `tahun_akademik`
--
ALTER TABLE `tahun_akademik`
  ADD PRIMARY KEY (`id_ta`);

--
-- Indexes for table `tim_lomba`
--
ALTER TABLE `tim_lomba`
  ADD PRIMARY KEY (`id_tim`),
  ADD KEY `fk_tim_lomba` (`id_lomba`),
  ADD KEY `fk_tim_ta` (`id_ta`);

--
-- Indexes for table `tingkat_lomba`
--
ALTER TABLE `tingkat_lomba`
  ADD PRIMARY KEY (`id_tingkat`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_prodi`
--
ALTER TABLE `admin_prodi`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `bidang_keahlian_kbk`
--
ALTER TABLE `bidang_keahlian_kbk`
  MODIFY `id_kbk` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `dokumentasi_karya`
--
ALTER TABLE `dokumentasi_karya`
  MODIFY `id_dokumentasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `draf_ide_proposal`
--
ALTER TABLE `draf_ide_proposal`
  MODIFY `id_draf` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `info_lomba`
--
ALTER TABLE `info_lomba`
  MODIFY `id_lomba` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `judul_final_lomba`
--
ALTER TABLE `judul_final_lomba`
  MODIFY `id_judul_final` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `kategori_lomba`
--
ALTER TABLE `kategori_lomba`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kategori_peringkat`
--
ALTER TABLE `kategori_peringkat`
  MODIFY `id_peringkat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `klaim_reimbursement`
--
ALTER TABLE `klaim_reimbursement`
  MODIFY `id_reimburse` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `kuota_bimbingan_dosen`
--
ALTER TABLE `kuota_bimbingan_dosen`
  MODIFY `id_kuota` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `laporan_hasil_lomba`
--
ALTER TABLE `laporan_hasil_lomba`
  MODIFY `id_laporan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `log_bimbingan`
--
ALTER TABLE `log_bimbingan`
  MODIFY `id_bimbingan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `log_penolakan_pembimbing`
--
ALTER TABLE `log_penolakan_pembimbing`
  MODIFY `id_log_tolak` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `pencairan_apresiasi`
--
ALTER TABLE `pencairan_apresiasi`
  MODIFY `id_apresiasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `pengajuan_pembimbing`
--
ALTER TABLE `pengajuan_pembimbing`
  MODIFY `id_pengajuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `rincian_biaya_awal`
--
ALTER TABLE `rincian_biaya_awal`
  MODIFY `id_biaya` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `riwayat_bimbingan_lampau`
--
ALTER TABLE `riwayat_bimbingan_lampau`
  MODIFY `id_riwayat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `riwayat_penelitian`
--
ALTER TABLE `riwayat_penelitian`
  MODIFY `id_penelitian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `riwayat_pengabdian`
--
ALTER TABLE `riwayat_pengabdian`
  MODIFY `id_pengabdian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sertifikat_lomba`
--
ALTER TABLE `sertifikat_lomba`
  MODIFY `id_sertifikat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `surat_dispensasi`
--
ALTER TABLE `surat_dispensasi`
  MODIFY `id_dispen` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `surat_tugas`
--
ALTER TABLE `surat_tugas`
  MODIFY `id_surat_tugas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `tahun_akademik`
--
ALTER TABLE `tahun_akademik`
  MODIFY `id_ta` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tim_lomba`
--
ALTER TABLE `tim_lomba`
  MODIFY `id_tim` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `tingkat_lomba`
--
ALTER TABLE `tingkat_lomba`
  MODIFY `id_tingkat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `anggota_tim_lomba`
--
ALTER TABLE `anggota_tim_lomba`
  ADD CONSTRAINT `fk_anggota_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`),
  ADD CONSTRAINT `fk_anggota_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `dokumentasi_karya`
--
ALTER TABLE `dokumentasi_karya`
  ADD CONSTRAINT `fk_dokumentasi_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`);

--
-- Constraints for table `draf_ide_proposal`
--
ALTER TABLE `draf_ide_proposal`
  ADD CONSTRAINT `fk_draf_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `info_lomba`
--
ALTER TABLE `info_lomba`
  ADD CONSTRAINT `fk_lomba_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`),
  ADD CONSTRAINT `fk_lomba_tingkat` FOREIGN KEY (`id_tingkat`) REFERENCES `tingkat_lomba` (`id_tingkat`);

--
-- Constraints for table `judul_final_lomba`
--
ALTER TABLE `judul_final_lomba`
  ADD CONSTRAINT `fk_judul_final_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `kategori_info_lomba`
--
ALTER TABLE `kategori_info_lomba`
  ADD CONSTRAINT `fk_kat_lomba_info` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  ADD CONSTRAINT `fk_kat_lomba_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_lomba` (`id_kategori`);

--
-- Constraints for table `keahlian_dosen`
--
ALTER TABLE `keahlian_dosen`
  ADD CONSTRAINT `fk_keahlian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  ADD CONSTRAINT `fk_keahlian_kbk` FOREIGN KEY (`id_kbk`) REFERENCES `bidang_keahlian_kbk` (`id_kbk`);

--
-- Constraints for table `klaim_reimbursement`
--
ALTER TABLE `klaim_reimbursement`
  ADD CONSTRAINT `fk_reimburse_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`),
  ADD CONSTRAINT `fk_reimburse_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`);

--
-- Constraints for table `kuota_bimbingan_dosen`
--
ALTER TABLE `kuota_bimbingan_dosen`
  ADD CONSTRAINT `fk_kuota_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  ADD CONSTRAINT `fk_kuota_ta` FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik` (`id_ta`);

--
-- Constraints for table `laporan_hasil_lomba`
--
ALTER TABLE `laporan_hasil_lomba`
  ADD CONSTRAINT `fk_laporan_peringkat` FOREIGN KEY (`id_peringkat`) REFERENCES `kategori_peringkat` (`id_peringkat`),
  ADD CONSTRAINT `fk_laporan_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `log_bimbingan`
--
ALTER TABLE `log_bimbingan`
  ADD CONSTRAINT `fk_bimbingan_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  ADD CONSTRAINT `fk_bimbingan_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `log_penolakan_pembimbing`
--
ALTER TABLE `log_penolakan_pembimbing`
  ADD CONSTRAINT `fk_log_tolak_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_pembimbing` (`id_pengajuan`);

--
-- Constraints for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `fk_mahasiswa_prodi` FOREIGN KEY (`kode_prodi`) REFERENCES `prodi` (`kode_prodi`);

--
-- Constraints for table `pencairan_apresiasi`
--
ALTER TABLE `pencairan_apresiasi`
  ADD CONSTRAINT `fk_apresiasi_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`),
  ADD CONSTRAINT `fk_apresiasi_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`);

--
-- Constraints for table `pengajuan_pembimbing`
--
ALTER TABLE `pengajuan_pembimbing`
  ADD CONSTRAINT `fk_pengajuan_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`),
  ADD CONSTRAINT `fk_pengajuan_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`),
  ADD CONSTRAINT `fk_pengajuan_unary` FOREIGN KEY (`id_pengajuan_sebelumnya`) REFERENCES `pengajuan_pembimbing` (`id_pengajuan`);

--
-- Constraints for table `relevansi_lomba_kbk`
--
ALTER TABLE `relevansi_lomba_kbk`
  ADD CONSTRAINT `fk_rel_lomba_info` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  ADD CONSTRAINT `fk_rel_lomba_kbk` FOREIGN KEY (`id_kbk`) REFERENCES `bidang_keahlian_kbk` (`id_kbk`);

--
-- Constraints for table `rincian_biaya_awal`
--
ALTER TABLE `rincian_biaya_awal`
  ADD CONSTRAINT `fk_biaya_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `riwayat_bimbingan_lampau`
--
ALTER TABLE `riwayat_bimbingan_lampau`
  ADD CONSTRAINT `fk_riwayat_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`);

--
-- Constraints for table `riwayat_penelitian`
--
ALTER TABLE `riwayat_penelitian`
  ADD CONSTRAINT `fk_penelitian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`);

--
-- Constraints for table `riwayat_pengabdian`
--
ALTER TABLE `riwayat_pengabdian`
  ADD CONSTRAINT `fk_pengabdian_dosen` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`);

--
-- Constraints for table `sertifikat_lomba`
--
ALTER TABLE `sertifikat_lomba`
  ADD CONSTRAINT `fk_sertifikat_laporan` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_hasil_lomba` (`id_laporan`),
  ADD CONSTRAINT `fk_sertifikat_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`);

--
-- Constraints for table `surat_dispensasi`
--
ALTER TABLE `surat_dispensasi`
  ADD CONSTRAINT `fk_dispen_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `surat_tugas`
--
ALTER TABLE `surat_tugas`
  ADD CONSTRAINT `fk_surat_tugas_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_prodi` (`id_admin`),
  ADD CONSTRAINT `fk_surat_tugas_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`);

--
-- Constraints for table `tim_lomba`
--
ALTER TABLE `tim_lomba`
  ADD CONSTRAINT `fk_tim_lomba` FOREIGN KEY (`id_lomba`) REFERENCES `info_lomba` (`id_lomba`),
  ADD CONSTRAINT `fk_tim_ta` FOREIGN KEY (`id_ta`) REFERENCES `tahun_akademik` (`id_ta`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
