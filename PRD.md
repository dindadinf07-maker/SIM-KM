# Product Requirements Document (PRD)
## SIM-KM — Sistem Informasi dan Manajemen Kompetisi Mahasiswa
**Program Studi Pendidikan Ilmu Komputer — Universitas Pendidikan Indonesia (UPI)**

---

## 1. Ringkasan Eksekutif & Tujuan Sistem

**SIM-KM** adalah aplikasi web berbasis **PHP** dan **MySQL** (mengacu pada skema database [`sim_kompetisi_clean.sql`](file:///c:/laragon/www/SIM-KM/sim_kompetisi_clean.sql)) yang dirancang untuk mengelola seluruh siklus kompetisi mahasiswa di Program Studi Pendidikan Ilmu Komputer UPI, mulai dari publikasi informasi lomba, pembentukan tim lintas prodi/angkatan, pencocokan dan pengajuan dosen pembimbing berbasis algoritma pembobotan, bimbingan dan pengajuan persuratan resmi, pelaporan pasca-lomba, hingga pengelolaan klaim reimbursement, dana apresiasi, dan pelaporan agregat eksekutif.

### Stack Teknologi
- **Backend**: PHP 8.x (PDO MySQL dengan Prepared Statements & transaksi database `InnoDB`).
- **Database**: MySQL / MariaDB (`sim_kompetisi_clean.sql`).
- **Frontend**: HTML5, Vanilla JavaScript, Tailwind CSS (via CDN) mengikuti spesifikasi pada [`DESIGN_SYSTEM.md`](file:///c:/laragon/www/SIM-KM/DESIGN_SYSTEM.md).

---

## 2. Aktor, Role & Mekanisme Autentikasi

### 2.1 Daftar Role
Sistem memiliki **3 role pengguna** dengan pemisahan hak akses (*Role-Based Access Control* / RBAC):

1. **Admin Prodi** (sumber tabel: `admin_prodi`)
   - Mengelola master data (`prodi`, `tahun_akademik`, `bidang_keahlian_kbk`, `kategori_lomba`, `tingkat_lomba`, `kategori_peringkat`, `mahasiswa`, `dosen`, `kuota_bimbingan_dosen`).
   - Mengelola dan memverifikasi `info_lomba` (baik *Rekomendasi Admin* maupun verifikasi poin SIAK untuk *Mandiri Mahasiswa*).
   - Memproses dan menerbitkan `surat_dispensasi` dan `surat_tugas`.
   - Memverifikasi `laporan_hasil_lomba`, `klaim_reimbursement`, dan `pencairan_apresiasi`.
   - Mengakses seluruh 3 Laporan Agregat Wajib.
2. **Dosen** (sumber tabel: `dosen`)
   - Mengelola profil `keahlian_dosen` (KBK), `riwayat_penelitian`, `riwayat_pengabdian`, dan `riwayat_bimbingan_lampau`.
   - Menerima, menyetujui, atau menolak `pengajuan_pembimbing` dalam batas waktu 3x24 jam (melihat sisa kuota aktif di `kuota_bimbingan_dosen`).
   - Memantau `draf_ide_proposal`, memvalidasi `log_bimbingan`, dan memberikan ACC pada `judul_final_lomba` (`status_acc_dosbing`).
   - Melihat status laporan pasca-lomba dan rincian biaya kerjasama dosen pada tim bimbingannya.
3. **Mahasiswa** (sumber tabel: `mahasiswa`)
   - Melihat daftar `info_lomba` dan menambahkan info lomba berjenis `Mandiri Mahasiswa`.
   - Membentuk `tim_lomba` dan mengundang/menambahkan `anggota_tim_lomba` lintas prodi/angkatan (dengan validasi Ketua dari Prodi Pendidikan Ilmu Komputer).
   - Mengakses rekomendasi dosen pembimbing dan mengajukan pembimbing (`pengajuan_pembimbing`), termasuk pengajuan ulang otomatis apabila ditolak/kadaluarsa.
   - Mengunggah `draf_ide_proposal` berversi, mengajukan `judul_final_lomba`, mengisi `log_bimbingan`, serta mengajukan `surat_dispensasi` dan `surat_tugas`.
   - Mengunggah `laporan_hasil_lomba`, `sertifikat_lomba`, `dokumentasi_karya`, mencatat `rincian_biaya_awal`, serta mengajukan `klaim_reimbursement` dan `pencairan_apresiasi` apabila menang.

### 2.2 Sistem Login & Kebijakan Keamanan Autentikasi
- **Kredensial Login**:
  - Pengguna masuk melalui satu halaman login terpadu (`/login.php`) dengan memilih/deteksi role otomatis atau eksplisit menggunakan **Email atau Username** + **Password**:
    - `admin_prodi`: dapat login menggunakan `username` atau `email`.
    - `dosen`: login menggunakan `email`.
    - `mahasiswa`: login menggunakan `email`.
  - Verifikasi kata sandi wajib menggunakan `password_verify()` terhadap hash yang dibuat dengan `password_hash(..., PASSWORD_DEFAULT)`.
- **Kebutuhan Perubahan Skema Database (Auth Migration)**:
  - Pada berkas awal [`sim_kompetisi_clean.sql`](file:///c:/laragon/www/SIM-KM/sim_kompetisi_clean.sql), tabel `admin_prodi`, `dosen`, dan `mahasiswa` belum memiliki kolom `password`.
  - Sebelum implementasi modul autentikasi, wajib dijalankan skrip migrasi penambahan kolom `password VARCHAR(255) NOT NULL` pada ketiga tabel berikut:
    - `ALTER TABLE admin_prodi ADD COLUMN password VARCHAR(255) NOT NULL AFTER email;`
    - `ALTER TABLE dosen ADD COLUMN password VARCHAR(255) NOT NULL AFTER email;`
    - `ALTER TABLE mahasiswa ADD COLUMN password VARCHAR(255) NOT NULL AFTER email;`
- **Keamanan Sesi & Aplikasi**:
  - `session_regenerate_id(true)` setiap kali login berhasil.
  - Middleware pengecekan sesi & role pada setiap halaman terproteksi (`require_role(['Admin Prodi'])`, dll.).
  - Proteksi CSRF token pada seluruh form `POST`.
  - Khusus `dosen`, hanya akun dengan `status_aktif = 1` yang diizinkan melakukan pembimbingan aktif.

---

## 3. Pemetaan Entitas Database (`sim_kompetisi_clean.sql`)

Seluruh fitur aplikasi bertumpu pada **32 tabel** dalam [`sim_kompetisi_clean.sql`](file:///c:/laragon/www/SIM-KM/sim_kompetisi_clean.sql):

| Domain | Tabel Terkait |
|---|---|
| **Master Pengguna & Akademik** | `prodi`, `mahasiswa`, `dosen`, `admin_prodi`, `tahun_akademik` |
| **Master Lomba & KBK** | `bidang_keahlian_kbk`, `kategori_lomba`, `tingkat_lomba`, `kategori_peringkat` |
| **Rekam Jejak & Kuota Dosen** | `keahlian_dosen`, `riwayat_penelitian`, `riwayat_pengabdian`, `riwayat_bimbingan_lampau`, `kuota_bimbingan_dosen` |
| **Info Lomba & Tim** | `info_lomba`, `kategori_info_lomba`, `relevansi_lomba_kbk`, `tim_lomba`, `anggota_tim_lomba` |
| **Pengajuan Pembimbing** | `pengajuan_pembimbing`, `log_penolakan_pembimbing` |
| **Bimbingan & Persuratan** | `draf_ide_proposal`, `judul_final_lomba`, `log_bimbingan`, `surat_dispensasi`, `surat_tugas` |
| **Pelaporan Pasca-Lomba** | `laporan_hasil_lomba`, `sertifikat_lomba`, `dokumentasi_karya` |
| **Keuangan & Apresiasi** | `rincian_biaya_awal`, `klaim_reimbursement`, `pencairan_apresiasi` |

---

## 4. Aturan Bisnis Utama (Business Rules)

### 4.a Klasifikasi Info Lomba (`info_lomba`)
1. Informasi lomba terbagi menjadi 2 jenis pada kolom `sumber_info` (`ENUM('Rekomendasi Admin', 'Mandiri Mahasiswa')`):
   - **Rekomendasi Admin**: Diinput oleh Admin Prodi (`id_admin` terisi), wajib dikaitkan dengan `id_tingkat` (`tingkat_lomba`), kategori (`kategori_info_lomba`), relevansi KBK (`relevansi_lomba_kbk`), serta memiliki nilai `estimasi_poin_siak` yang diisi Admin (berdasarkan bobot `tingkat_lomba.bobot_poin_dasar`).
   - **Mandiri Mahasiswa**: Diinput oleh Mahasiswa saat akan mendaftarkan lomba di luar daftar rekomendasi. Kolom `id_admin` dan `estimasi_poin_siak` bernilai `NULL` (status menunggu verifikasi Admin Prodi). Admin Prodi dapat meninjau, melengkapi `relevansi_lomba_kbk`, dan menetapkan `estimasi_poin_siak` kemudian.
2. Tanggal pelaksanaan (`tanggal_mulai` s.d. `tanggal_selesai`) divalidasi agar `tanggal_selesai >= tanggal_mulai`.

### 4.b Pendaftaran Tim Lomba Lintas Prodi/Angkatan (`tim_lomba`, `anggota_tim_lomba`)
1. Satu tim terikat pada satu `id_lomba` (`info_lomba`) dan satu `id_ta` aktif (`tahun_akademik`), dengan status awal `status_tim = 'Pendaftaran'`.
2. **Keanggotaan Fleksibel**: Anggota tim (`anggota_tim_lomba`) dapat berasal dari berbagai program studi (`mahasiswa.kode_prodi`) maupun angkatan (`mahasiswa.angkatan`).
3. **Validasi Wajib Ketua Tim**:
   - Setiap tim wajib memiliki tepat 1 mahasiswa dengan `peran_anggota = 'Ketua'`.
   - Mahasiswa yang ditetapkan sebagai `Ketua` **WAJIB** berasal dari Program Studi **Pendidikan Ilmu Komputer** (`prodi.nama_prodi` mengandung `'Pendidikan Ilmu Komputer'` / `kode_prodi` resmi prodi tersebut di tabel `prodi`).
   - Sistem wajib menolak penyimpanan tim apabila `Ketua` berasal dari prodi lain.
4. Anggota tambahan berperan sebagai `'Anggota'` dengan `status_konfirmasi` (`'Menunggu'` atau `'Bergabung'`).

### 4.c Algoritma Rekomendasi Dosen Pembimbing
Ketika tim memilih atau mencari dosen pembimbing pada `tahun_akademik` aktif (`id_ta`):
1. **Tahap Filter Kelayakan (Hard Constraint)**:
   - Hanya menyertakan dosen dengan `dosen.status_aktif = 1`.
   - Memiliki baris pada `kuota_bimbingan_dosen` untuk `id_ta` aktif (atau diinisialisasi otomatis default `kuota_maksimal = 3`, `kuota_terpakai = 0` jika belum ada) dengan syarat mutlak:
     $$\text{sisa\_kuota} = \text{kuota\_maksimal} - \text{kuota\_terpakai} > 0$$
   - Batas maksimal default bimbingan aktif per dosen adalah **3 tim aktif per tahun akademik** (`kuota_maksimal = 3`).
2. **Tahap Perhitungan Skor Kecocokan (Scoring)**:
   Setiap dosen yang lolos filter dihitung skor totalnya berdasarkan komponen berikut:
   - **Skor Kecocokan KBK**:
     Mencocokkan `relevansi_lomba_kbk.id_kbk` pada `id_lomba` tim dengan `keahlian_dosen.id_kbk`:
     - Jika cocok dan `keahlian_dosen.tingkat_fokus = 'Utama'`: tambah `bobot_kesesuaian * 1.0` (atau bobot penuh, mis. base `100` dikalikan faktor `1.0`).
     - Jika cocok dan `keahlian_dosen.tingkat_fokus = 'Pendukung'`: tambah `bobot_kesesuaian * 0.6`.
   - **Skor Riwayat Penelitian (`riwayat_penelitian`)**:
     Menghitung jumlah penelitian relevan (pencocokan kata kunci `bidang_fokus` / judul dengan `nama_kbk` terkait lomba, atau kontribusi dasar riwayat penelitian): `+15` poin per penelitian relevan (`+5` poin per penelitian umum sebagai rekam jejak aktif, dengan batas wajar atau agregasi terukur).
   - **Skor Riwayat Pengabdian (`riwayat_pengabdian`)**:
     Menghitung jumlah entri `riwayat_pengabdian` dosen (`+10` poin per pengabdian relevan / `+3` poin umum).
   - **Skor Riwayat Bimbingan Lomba Lampau (`riwayat_bimbingan_lampau`)**:
     Menghitung jumlah pengalaman bimbingan pada `riwayat_bimbingan_lampau` (`+15` poin per riwayat bimbingan yang relevan dengan kategori/nama lomba, dan bonus `+10` poin jika memiliki `capaian_prestasi` juara/finalis).
3. **Tahap Pengurutan (Ranking)**:
   - Daftar dosen diurutkan berdasarkan `total_skor DESC`, kemudian `sisa_kuota DESC`, lalu `nama_lengkap ASC`.
   - UI wajib menampilkan rincian transparansi skor (kecocokan KBK, jumlah penelitian, pengabdian, bimbingan lampau) serta sisa kuota masing-masing dosen.

### 4.d Pengajuan Pembimbing & Batas Waktu 3x24 Jam (`pengajuan_pembimbing`, `log_penolakan_pembimbing`)
1. **Pembuatan Pengajuan**:
   - Tim hanya dapat memiliki 1 pengajuan aktif berstatus `'Menunggu'` pada satu waktu.
   - Saat dikirim: `waktu_pengajuan = NOW()`, `batas_waktu_respon = waktu_pengajuan + 72 jam` (`+3 days`), `status_pengajuan = 'Menunggu'`.
2. **Respon Dosen**:
   - **Disetujui**: Dalam transaksi database atomik (`BEGIN ... COMMIT`), sistem memverifikasi ulang `sisa_kuota > 0` pada `kuota_bimbingan_dosen`, mengubah `status_pengajuan = 'Disetujui'`, menambah `kuota_terpakai = kuota_terpakai + 1`, dan mengubah `tim_lomba.status_tim = 'Bimbingan'`.
   - **Ditolak**: Dosen mengisi alasan penolakan; sistem mengubah `status_pengajuan = 'Ditolak'` dan mencatat ke `log_penolakan_pembimbing` (`id_pengajuan`, `alasan_penolakan`, `jenis_batal = 'Ditolak Dosen'`, `waktu_kejadian = NOW()`).
3. **Mekanisme Kadaluarsa Otomatis (3x24 Jam)**:
   - Setiap kali halaman pengajuan tim/dosen/dashboard dimuat (dan melalui helper pengecekan global saat akses aplikasi), sistem memeriksa seluruh `pengajuan_pembimbing` dengan `status_pengajuan = 'Menunggu'` dan `NOW() > batas_waktu_respon`.
   - Jika melewati 72 jam:
     - `status_pengajuan` otomatis diperbarui menjadi `'Kadaluarsa'`.
     - Sistem otomatis menyisipkan log ke `log_penolakan_pembimbing` dengan `jenis_batal = 'Kadaluarsa 3x24 Jam'`, `alasan_penolakan = 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam'`, dan `waktu_kejadian = NOW()`.
4. **Rekomendasi Ulang & Penautan Berantai**:
   - Segera setelah status menjadi `'Ditolak'` atau `'Kadaluarsa'`, sistem menampilkan notifikasi status beserta daftar rekomendasi dosen alternatif (mengecualikan dosen yang sebelumnya menolak/kadaluarsa untuk tim tersebut).
   - Pengajuan ulang menyimpan `id_pengajuan_sebelumnya` merujuk pada `id_pengajuan` sebelumnya (self-referencing FK `fk_pengajuan_unary`) sehingga riwayat eskalasi pembimbing terlacak utuh.

### 4.e Siklus Bimbingan & Persuratan (`draf_ide_proposal`, `judul_final_lomba`, `log_bimbingan`, `surat_dispensasi`, `surat_tugas`)
1. **Draf Proposal Berversi (`draf_ide_proposal`)**:
   - Tim mengunggah `judul_draf` dan `file_proposal` (PDF/DOCX).
   - Nomor versi (`versi_draf`) dihitung otomatis berurutan per tim (`1, 2, 3, ...`) dengan mencatat `tanggal_unggah`. Seluruh riwayat versi tetap tersimpan dan dapat diunduh dosen pembimbing.
2. **Penetapan Judul Final (`judul_final_lomba`)**:
   - Tim mengajukan `judul_fix`, `abstrak_singkat`, dan `tanggal_penetapan` (relasi 1:1 per tim, `uk_judul_final_tim`).
   - Dosen pembimbing meninjau dan memberikan persetujuan dengan mengubah `status_acc_dosbing` dari `0` menjadi `1`.
3. **Log Bimbingan (`log_bimbingan`)**:
   - Mahasiswa mencatat `tanggal_bimbingan` dan `topik_bahasan` (`status_validasi = 'Menunggu'`).
   - Dosen pembimbing mengisi `catatan_revisi` dan memvalidasi pertemuan (`status_validasi = 'Tervalidasi'`).
4. **Surat Dispensasi (`surat_dispensasi`)**:
   - Tim dapat mengajukan permohonan dispensasi perkuliahan (`tanggal_izin_mulai`, `tanggal_izin_selesai`, `keperluan`, status awal `'Diajukan'`).
   - Admin Prodi memproses (`'Diproses'`), menerbitkan `nomor_surat` (`'Terbit'`), atau menolak (`'Ditolak'`).
5. **Surat Tugas (`surat_tugas`) — Aturan Penguncian (Gating Rule)**:
   - Tombol dan proses pengajuan `surat_tugas` **TERKUNCI** apabila syarat berikut belum terpenuhi:
     - Tim memiliki dosen pembimbing aktif (`pengajuan_pembimbing.status_pengajuan = 'Disetujui'`), **DAN**
     - Judul final telah ditetapkan dan di-ACC dosen pembimbing (`judul_final_lomba.status_acc_dosbing = 1`).
   - Setelah syarat terpenuhi, tim dapat mengajukan surat tugas (status `'Diajukan'`). Admin Prodi memverifikasi, menginput `id_admin`, `nomor_surat`, `tanggal_terbit`, dan mengunggah `file_surat_tugas` (`status_verifikasi = 'Terbit'`), serta status tim dapat diperbarui ke `'Pelaksanaan'`.

### 4.f Pelaporan Pasca-Lomba & Pengembalian Kuota Otomatis (`laporan_hasil_lomba`, `sertifikat_lomba`, `dokumentasi_karya`, `kuota_bimbingan_dosen`)
1. **Komponen Wajib Pelaporan**:
   - Form pelaporan pasca-lomba (`laporan_hasil_lomba`) mewajibkan pengisian sekaligus:
     - Peringkat (`id_peringkat` dari `kategori_peringkat`, dan opsional `peringkat_kustom`), `status_menang` (`1` = Menang/Juara, `0` = Partisipasi/Peserta), dan `tautan_karya` (URL repositori/demo/publikasi).
     - Unggahan `sertifikat_lomba` (`nim`, `jenis_sertifikat`: `'Peserta'`/`'Pemenang'`, `nomor_sertifikat`, `file_sertifikat`) minimal 1 berkas.
     - Unggahan `dokumentasi_karya` (`jenis_dokumentasi`: `'Foto Kegiatan'`, `'Foto Penyerahan Hadiah'`, atau `'Tangkapan Layar Karya'`, `file_foto`, `keterangan_foto`) minimal 1 berkas.
2. **Pengembalian Kuota Dosen Otomatis**:
   - Begitu laporan pasca-lomba **selesai disubmit** oleh tim (tersimpan valid bersama sertifikat dan dokumentasi dalam satu transaksi database `BEGIN ... COMMIT`):
     - `tim_lomba.status_tim` diperbarui menjadi `'Selesai'`.
     - Sistem secara otomatis mencari `nidn` pembimbing yang status pengajuannya `'Disetujui'` untuk `id_tim` tersebut dan `id_ta` milik tim, lalu menjalankan pengurangan kuota:
       `kuota_terpakai = GREATEST(kuota_terpakai - 1, 0)` pada tabel `kuota_bimbingan_dosen`.
     - Validasi idempotensi wajib diterapkan (hanya berkurang jika `tim_lomba.status_tim` sebelumnya bukan `'Selesai'` dan `laporan_hasil_lomba` baru pertama kali dibuat untuk `id_tim` tersebut) sehingga pengeditan ulang/revisi laporan tidak mengurangi kuota lebih dari sekali.
3. **Verifikasi Admin**:
   - Admin Prodi memeriksa keabsahan laporan dan mengubah `status_verifikasi_admin` menjadi `'Terverifikasi'` atau `'Revisi'`.

### 4.g Pengelolaan Keuangan, Reimbursement & Apresiasi (`rincian_biaya_awal`, `klaim_reimbursement`, `pencairan_apresiasi`)
1. **Pencatatan Biaya Awal (`rincian_biaya_awal`)**:
   - Tim mencatat setiap pengeluaran (`nama_pengeluaran`, `sumber_dana_talangan`: `'Pribadi/Tim'` atau `'Kerjasama Dosen Pembimbing'`, `nominal`, `bukti_struk`, `tanggal_transaksi`).
2. **Gating Fitur Klaim Reimbursement & Dana Apresiasi**:
   - Fitur pengajuan `klaim_reimbursement` dan `pencairan_apresiasi` **HANYA TERBUKA** jika tim telah menyubmit laporan dengan `laporan_hasil_lomba.status_menang = 1`. Jika `status_menang = 0`, kedua menu/tombol klaim dinonaktifkan dengan keterangan informatif.
3. **Klaim Reimbursement (`klaim_reimbursement`)**:
   - Total pengajuan (`total_diajukan`) dihitung/direferensikan dari `SUM(rincian_biaya_awal.nominal)` tim terkait.
   - Admin Prodi melakukan verifikasi dengan mengisi `id_admin`, `total_disetujui`, mengubah `status_pencairan` (`'Diajukan'` -> `'Disetujui'` -> `'Cair'` atau `'Ditolak'`), serta mengisi `tanggal_cair`.
4. **Pencairan Apresiasi (`pencairan_apresiasi`)**:
   - Tim menginput `no_rekening_tujuan` (atau Admin menetapkan `nominal_apresiasi` sesuai prestasi/tingkat lomba).
   - Admin Prodi memverifikasi dan memproses pencairan dengan mengisi `id_admin`, `nominal_apresiasi`, `status_transfer` (`'Diproses'` -> `'Terkirim'`), dan `tanggal_transfer`.

---

## 5. Spesifikasi 3 Laporan Agregat Wajib (JOIN + COUNT/SUM)

Semua laporan wajib menyediakan filter Tahun Akademik (`id_ta`) dan opsi ekspor/cetak tampilan bersih.

### Laporan 1: Track Record Lomba Terpopuler & Paling Sering Dimenangkan
- **Tujuan**: Mengidentifikasi kompetisi dengan minat pendaftar tertinggi dan peluang kemenangan terbesar bagi Prodi Pendidikan Ilmu Komputer.
- **Tabel JOIN**: `info_lomba` + `tingkat_lomba` + `tim_lomba` + `laporan_hasil_lomba`.
- **Metrik Agregat**:
  - `jumlah_tim_mendaftar`: `COUNT(DISTINCT tim_lomba.id_tim)`
  - `jumlah_laporan_selesai`: `COUNT(DISTINCT laporan_hasil_lomba.id_laporan)`
  - `jumlah_kemenangan`: `SUM(CASE WHEN laporan_hasil_lomba.status_menang = 1 THEN 1 ELSE 0 END)`
  - `persentase_kemenangan`: Rasio kemenangan terhadap total tim/laporan.
- **Blueprint SQL**:
```sql
SELECT
    il.id_lomba,
    il.nama_lomba,
    il.penyelenggara,
    tl.nama_tingkat,
    il.sumber_info,
    COUNT(DISTINCT t.id_tim) AS jumlah_tim_mendaftar,
    SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) AS jumlah_kemenangan,
    ROUND(
        IFNULL(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(DISTINCT t.id_tim), 0), 0),
        2
    ) AS persentase_kemenangan
FROM info_lomba il
INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
LEFT JOIN tim_lomba t ON t.id_lomba = il.id_lomba
LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
GROUP BY il.id_lomba, il.nama_lomba, il.penyelenggara, tl.nama_tingkat, il.sumber_info
ORDER BY jumlah_tim_mendaftar DESC, jumlah_kemenangan DESC;
```

### Laporan 2: Rekap Beban Bimbingan, Tingkat Kemenangan & Sisa Kuota Dosen
- **Tujuan**: Memantau pemerataan beban pembimbing, efektivitas capaian juara per dosen, dan ketersediaan kuota per tahun akademik.
- **Tabel JOIN**: `dosen` + `kuota_bimbingan_dosen` + `pengajuan_pembimbing` + `tim_lomba` + `laporan_hasil_lomba`.
- **Metrik Agregat**:
  - `kuota_maksimal`, `kuota_terpakai`, `sisa_kuota` (`kuota_maksimal - kuota_terpakai`)
  - `total_tim_dibimbing`: `COUNT(DISTINCT t.id_tim)` (dari `pengajuan_pembimbing.status_pengajuan = 'Disetujui'`)
  - `total_tim_menang`: `SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END)`
  - `tingkat_kemenangan_persen`: Persentase kemenangan tim bimbingan.
- **Blueprint SQL** (dengan parameter filter `:id_ta`):
```sql
SELECT
    d.nidn,
    CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
    d.status_aktif,
    COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
    COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
    (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota,
    COUNT(DISTINCT t.id_tim) AS total_tim_dibimbing,
    SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) AS total_tim_menang,
    ROUND(
        IFNULL(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(DISTINCT lhl.id_tim), 0), 0),
        2
    ) AS tingkat_kemenangan_persen
FROM dosen d
LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta
LEFT JOIN pengajuan_pembimbing pp ON pp.nidn = d.nidn AND pp.status_pengajuan = 'Disetujui'
LEFT JOIN tim_lomba t ON t.id_tim = pp.id_tim AND t.id_ta = :id_ta
LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
GROUP BY d.nidn, d.gelar_depan, d.nama_lengkap, d.gelar_belakang, d.status_aktif, k.kuota_maksimal, k.kuota_terpakai
ORDER BY total_tim_dibimbing DESC, total_tim_menang DESC;
```

### Laporan 3: Rekap Pencairan Reimbursement & Dana Apresiasi per Tahun Akademik
- **Tujuan**: Pertanggungjawaban realisasi anggaran prodi untuk dukungan reimbursement biaya lomba dan dana apresiasi prestasi mahasiswa per tahun akademik.
- **Tabel JOIN**: `tahun_akademik` + `tim_lomba` + `laporan_hasil_lomba` + `klaim_reimbursement` + `pencairan_apresiasi`.
- **Metrik Agregat**:
  - `jumlah_tim_menang`: `COUNT(DISTINCT CASE WHEN lhl.status_menang = 1 THEN t.id_tim END)`
  - `jumlah_klaim_reimburse`: `COUNT(DISTINCT kr.id_reimburse)`
  - `total_reimburse_diajukan`: `COALESCE(SUM(kr.total_diajukan), 0)`
  - `total_reimburse_disetujui`: `COALESCE(SUM(CASE WHEN kr.status_pencairan IN ('Disetujui', 'Cair') THEN kr.total_disetujui ELSE 0 END), 0)`
  - `total_reimburse_cair`: `COALESCE(SUM(CASE WHEN kr.status_pencairan = 'Cair' THEN kr.total_disetujui ELSE 0 END), 0)`
  - `jumlah_apresiasi`: `COUNT(DISTINCT pa.id_apresiasi)`
  - `total_apresiasi_terkirim`: `COALESCE(SUM(CASE WHEN pa.status_transfer = 'Terkirim' THEN pa.nominal_apresiasi ELSE 0 END), 0)`
  - `total_dana_tersalurkan`: Penjumlahan `total_reimburse_cair + total_apresiasi_terkirim`.
- **Blueprint SQL**:
```sql
SELECT
    ta.id_ta,
    ta.tahun_ajaran,
    ta.semester,
    COUNT(DISTINCT CASE WHEN lhl.status_menang = 1 THEN t.id_tim END) AS jumlah_tim_menang,
    COUNT(DISTINCT kr.id_reimburse) AS jumlah_klaim_reimburse,
    COALESCE(SUM(kr.total_diajukan), 0) AS total_reimburse_diajukan,
    COALESCE(SUM(CASE WHEN kr.status_pencairan IN ('Disetujui', 'Cair') THEN kr.total_disetujui ELSE 0 END), 0) AS total_reimburse_disetujui,
    COALESCE(SUM(CASE WHEN kr.status_pencairan = 'Cair' THEN kr.total_disetujui ELSE 0 END), 0) AS total_reimburse_cair,
    COUNT(DISTINCT pa.id_apresiasi) AS jumlah_apresiasi,
    COALESCE(SUM(CASE WHEN pa.status_transfer = 'Terkirim' THEN pa.nominal_apresiasi ELSE 0 END), 0) AS total_apresiasi_terkirim,
    (
        COALESCE(SUM(CASE WHEN kr.status_pencairan = 'Cair' THEN kr.total_disetujui ELSE 0 END), 0) +
        COALESCE(SUM(CASE WHEN pa.status_transfer = 'Terkirim' THEN pa.nominal_apresiasi ELSE 0 END), 0)
    ) AS total_dana_tersalurkan
FROM tahun_akademik ta
LEFT JOIN tim_lomba t ON t.id_ta = ta.id_ta
LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
LEFT JOIN klaim_reimbursement kr ON kr.id_laporan = lhl.id_laporan
LEFT JOIN pencairan_apresiasi pa ON pa.id_laporan = lhl.id_laporan
GROUP BY ta.id_ta, ta.tahun_ajaran, ta.semester
ORDER BY ta.tahun_ajaran DESC, ta.semester DESC;
```

---

## 6. Rencana Struktur Direktori Aplikasi PHP

```text
SIM-KM/
├── PRD.md
├── DESIGN_SYSTEM.md
├── sim_kompetisi_clean.sql
├── database_auth_migration.sql        # Penambahan kolom password & data seed awal
├── index.php                          # Redirect sesuai status login/role
├── login.php                          # Autentikasi 3 role (email/username + password_verify)
├── logout.php
├── config/
│   ├── database.php                   # Koneksi PDO MySQL (UTF8MB4, ERRMODE_EXCEPTION)
│   └── app.php                        # Konstanta aplikasi, path upload, helper URL
├── includes/
│   ├── auth.php                       # Session guard, CSRF helper, role check
│   ├── business_helpers.php           # Auto-expire 3x24 jam, scoring dosen, kuota helper
│   ├── layout_header.php              # Master Layout Header (Sidebar + Topbar UPI)
│   └── layout_footer.php              # Master Layout Footer & Script JS global
├── admin/                             # Halaman khusus Admin Prodi
│   ├── dashboard.php
│   ├── master_data.php
│   ├── info_lomba.php
│   ├── persuratan.php                 # Surat dispensasi & surat tugas
│   ├── verifikasi_laporan.php
│   ├── keuangan.php                   # Verifikasi klaim_reimbursement & pencairan_apresiasi
│   └── laporan_agregat.php            # 3 Laporan Agregat Wajib
├── dosen/                             # Halaman khusus Dosen
│   ├── dashboard.php
│   ├── profil_keahlian.php            # KBK, penelitian, pengabdian, riwayat bimbingan
│   ├── pengajuan_masuk.php            # Terima / Tolak pengajuan (batas 72 jam)
│   └── bimbingan.php                  # Draf proposal, ACC judul final, log bimbingan
├── mahasiswa/                         # Halaman khusus Mahasiswa
│   ├── dashboard.php
│   ├── info_lomba.php                 # Lihat rekomendasi & tambah lomba mandiri
│   ├── tim.php                        # Daftar tim lintas prodi (validasi Ketua Pilkom)
│   ├── cari_pembimbing.php            # Algoritma rekomendasi dosen + pengajuan + ulang
│   ├── bimbingan.php                  # Upload draf berversi, judul final, log bimbingan
│   ├── persuratan.php                 # Ajukan surat dispensasi & surat tugas (gated)
│   ├── laporan_lomba.php              # Submit hasil, sertifikat, dokumentasi & return kuota
│   └── keuangan.php                   # Rincian biaya awal, klaim reimburse & apresiasi (gated)
└── uploads/
    ├── proposal/
    ├── surat_tugas/
    ├── sertifikat/
    ├── dokumentasi/
    └── struk/
```

---

## 7. Kriteria Penerimaan (Acceptance Criteria)

1. Ketiga role (`Admin Prodi`, `Dosen`, `Mahasiswa`) berhasil login menggunakan `email`/`username` + `password` terverifikasi `password_hash()`.
2. Pembuatan tim menolak pendaftaran jika `Ketua` tim bukan berasal dari Prodi Pendidikan Ilmu Komputer, tetapi mengizinkan `Anggota` lintas prodi dan angkatan.
3. Rekomendasi dosen hanya menampilkan `status_aktif = 1` dan `sisa_kuota > 0`, terurut menurut skor kecocokan KBK + riwayat penelitian + pengabdian + bimbingan lampau.
4. Pengajuan pembimbing yang melewati `+72 jam` otomatis berubah menjadi `'Kadaluarsa'`, tercatat di `log_penolakan_pembimbing`, dan memunculkan rekomendasi dosen alternatif dengan `id_pengajuan_sebelumnya` tertaut.
5. `surat_tugas` tidak dapat diajukan sebelum ada pembimbing `'Disetujui'` dan `judul_final_lomba.status_acc_dosbing = 1`.
6. Submit `laporan_hasil_lomba` beserta `sertifikat_lomba` dan `dokumentasi_karya` otomatis mengurangi `kuota_bimbingan_dosen.kuota_terpakai` sebanyak `1` secara aman dan idempoten.
7. Fitur `klaim_reimbursement` dan `pencairan_apresiasi` hanya terbuka bila `status_menang = 1`.
8. Ketiga laporan agregat menampilkan data akurat hasil `JOIN` + `COUNT`/`SUM` langsung dari database.
9. Seluruh halaman memakai layout master tunggal sesuai [`DESIGN_SYSTEM.md`](file:///c:/laragon/www/SIM-KM/DESIGN_SYSTEM.md).
