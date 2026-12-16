# Design System & UI Architecture
## SIM-KM — Sistem Informasi dan Manajemen Kompetisi Mahasiswa (UPI)

Dokumen ini merupakan standar tunggal antarmuka pengguna (*Single Source of Truth*) untuk seluruh halaman PHP pada aplikasi **SIM-KM Prodi Pendidikan Ilmu Komputer UPI**. Seluruh implementasi front-end **wajib** mematuhi aturan warna, tipografi, komponen, dan tata letak di bawah ini.

---

## 1. Teknologi Styling & Konfigurasi CDN

Aplikasi menggunakan **Tailwind CSS via CDN** pada `includes/layout_header.php` (dan `login.php`) dengan konfigurasi tema kustom agar token warna resmi UPI dapat digunakan secara konsisten di seluruh halaman:

```html
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          upi: {
            red: '#E10000',
            'red-dark': '#B90000',
            yellow: '#FFCC00',
            black: '#000000',
            dark: '#111827',
            canvas: '#F8FAFC',
          }
        },
        fontFamily: {
          sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
        }
      }
    }
  }
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
```

---

## 2. Palet Warna Resmi Universitas Pendidikan Indonesia (UPI)

### 2.1 Warna Inti Identitas UPI
| Peran Warna | Nama Token | Kode HEX | Aturan Penggunaan Baku |
|---|---|---|---|
| **Primer Utama** | Merah UPI | `#E10000` | Tombol aksi utama (*Primary CTA*), indikator menu aktif di sidebar (aksen garis kiri & highlight), aksen header penting, border fokus input aktif. |
| **Primer Hover** | Merah UPI Gelap | `#B90000` | State `:hover` dan `:active` pada tombol Primary CTA dan tautan aksi primer. |
| **Aksen Sekunder** | Kuning UPI | `#FFCC00` | Badge prestasi/juara (`status_menang = 1`), highlight rekomendasi dosen pembimbing terbaik (skor #1 / Top Match), indikator status *Menunggu* / *Diproses*, serta aksen garis pendamping branding UPI. **WAJIB menggunakan teks hitam `#000000`** agar kontras terbaca jelas. |
| **Struktur & Teks Utama** | Hitam UPI | `#000000` / `#111827` | Latar belakang sidebar navigasi (`#111827` tema gelap elegan dengan aksen garis Merah `#E10000` & Kuning `#FFCC00`), teks di atas latar Kuning UPI (`#000000`), serta teks judul/isi utama (`#111827`). |
| **Permukaan & Kanvas** | Putih UPI & Kanvas | `#FFFFFF` & `#F8FAFC` | `#FFFFFF` untuk latar kartu (*card*), tabel, modal, dan topbar. `#F8FAFC` untuk kanvas latar area konten utama agar kartu putih terangkat rapi. |

### 2.2 Warna Semantik Pendukung Status
Digunakan secara terbatas untuk kejelasan status transaksi database (tetap menjaga kontras minimum WCAG AA):

| Status / Kondisi | Latar | Teks | Border |
|---|---|---|---|
| **Disetujui / Terbit / Tervalidasi / Cair / Terkirim / Selesai** | `bg-emerald-50` (`#ECFDF5`) | `text-emerald-800` (`#065F46`) | `border-emerald-200` |
| **Menunggu / Diproses / Diajukan / Top Rekomendasi / Juara** | `bg-[#FFCC00]` | `text-[#000000]` | `border-amber-400` |
| **Ditolak / Kadaluarsa / Revisi / Kuota Penuh** | `bg-red-50` (`#FEF2F2`) | `text-[#B90000]` | `border-red-200` |
| **Bimbingan / Pelaksanaan / Info Netral** | `bg-slate-100` (`#F1F5F9`) | `text-slate-800` (`#1E293B`) | `border-slate-200` |

> **Aturan Kontras Keras**: Jangan pernah menaruh teks putih (`#FFFFFF`) atau abu-abu terang di atas latar Kuning UPI (`#FFCC00`). Selalu gunakan `text-black` (`#000000`) di atas `#FFCC00`.

---

## 3. Tipografi & Hierarki Skala Font

Semua halaman memakai font `Inter` (fallback `system-ui, sans-serif`) dengan aturan ukuran yang seragam dan tidak boleh diubah per halaman:

| Elemen | Kelas Tailwind Wajib | Keterangan |
|---|---|---|
| **Judul Halaman (Topbar / Header)** | `text-xl font-bold text-gray-900 tracking-tight` | 20px, huruf tebal, warna `#111827` |
| **Judul Section / Kartu** | `text-base font-semibold text-gray-900` | 16px, semi-bold |
| **Subjudul / Deskripsi Halaman** | `text-sm text-gray-500` | 14px, abu-abu netral |
| **Teks Isi / Sel Tabel / Label Input** | `text-sm text-gray-800` | 14px, ukuran baca standar |
| **Header Kolom Tabel (`th`)** | `text-xs font-semibold uppercase tracking-wider text-gray-600` | 12px, uppercase |
| **Badge / Caption / Timestamp** | `text-xs font-medium` | 12px |
| **Angka Kuota, NIM, NIDN, Nominal Rp** | Tambahkan `tabular-nums` | Menjaga kolom angka sejajar vertikal |

---

## 4. Aturan Konsistensi Layout Induk (WAJIB)

### 4.1 Single Master Layout Rule
Semua halaman terautentikasi **WAJIB** menggunakan pasangan file layout tunggal:
- `includes/layout_header.php` — Memuat `<head>`, konfigurasi Tailwind CDN, **Sidebar Navigasi tetap**, **Topbar tetap**, dan pembuka `<main>`.
- `includes/layout_footer.php` — Memuat penutup `</main>`, footer ringkas institusional, dan skrip interaksi global (toggle sidebar mobile, konfirmasi aksi, modal handler).

**Larangan Mutlak Konsistensi**:
1. **DILARANG** membuat sidebar atau topbar salinan/kustom di dalam halaman modul individual.
2. **DILARANG** mengubah lebar sidebar (`w-64` / `256px` pada desktop), tinggi topbar (`h-16` / `64px`), ukuran font standar, maupun gaya tabel antar halaman.
3. Setiap halaman hanya perlu mendefinisikan variabel konfigurasi sebelum memanggil `require_once __DIR__ . '/../includes/layout_header.php';`:
   - `$pageTitle` (string judul halaman di topbar & `<title>`)
   - `$activeMenu` (slug menu aktif untuk menyalakan indikator Merah UPI di sidebar)

### 4.2 Anatomi Kerangka Layout Master

```text
+-------------------------------------------------------------------+
| SIDEBAR (#111827, w-64)  | TOPBAR (#FFFFFF, h-16, border-b)       |
|--------------------------|----------------------------------------|
| [Garis Merah #E10000]    | Judul Halaman ($pageTitle)             |
| [Garis Kuning #FFCC00]   |            [TA Aktif] [User & Role]    |
| SIM-KM UPI               |----------------------------------------|
| Pendidikan Ilmu Komputer |                                        |
|--------------------------| MAIN CONTENT CANVAS (#F8FAFC, p-6)     |
| > Dashboard (Aktif)      | +------------------------------------+ |
|   Info Lomba             | | White Card (#FFFFFF, border,       | |
|   Tim & Pembimbing       | | rounded-xl, shadow-sm)             | |
|   Bimbingan & Surat      | +------------------------------------+ |
|   Pelaporan & Keuangan   |                                        |
|   Laporan Agregat        |                                        |
|--------------------------|----------------------------------------|
| Logout                   | Footer: SIM-KM Pilkom UPI              |
+-------------------------------------------------------------------+
```

#### Spesifikasi Sidebar (`#111827`)
- Lebar tetap: `w-64 shrink-0 bg-[#111827] text-gray-300 flex flex-col`.
- Header branding sidebar memiliki aksen strip 2 warna resmi UPI di bagian atas/bawah logo: garis `bg-[#E10000]` dan `bg-[#FFCC00]`.
- **Item Menu Aktif**: `bg-white/10 text-white border-l-4 border-[#E10000] font-semibold` (ikon berwarna `#FFCC00` atau `#E10000`).
- **Item Menu Non-Aktif**: `border-l-4 border-transparent text-gray-300 hover:bg-white/5 hover:text-white`.
- Daftar menu dirender otomatis berdasarkan `$_SESSION['role']` (`Admin Prodi`, `Dosen`, `Mahasiswa`).

#### Spesifikasi Topbar (`#FFFFFF`)
- Tinggi tetap: `h-16 bg-white border-b border-gray-200 px-6 flex items-center justify-between`.
- Kiri: Tombol hamburger (mobile `< lg`) + `$pageTitle` (`text-xl font-bold text-gray-900`).
- Kanan: Pill Tahun Akademik aktif (`TA 2026/2027 - Ganjil`), nama lengkap user, badge role, dan tombol Logout.

#### Spesifikasi Area Konten (`#F8FAFC`)
- `flex-1 bg-[#F8FAFC] p-6` dengan kontainer dalam `max-w-7xl mx-auto space-y-6`.

---

## 5. Spesifikasi Komponen UI Baku

### 5.1 Tombol (Buttons)
Semua tombol menggunakan `inline-flex items-center justify-center gap-2 rounded-lg font-medium text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed`:

- **Primary CTA (Merah UPI)**:
  `bg-[#E10000] hover:bg-[#B90000] text-white px-4 py-2.5 focus:ring-[#E10000]`
  *(Digunakan untuk: Simpan, Ajukan Pembimbing, Terbitkan Surat, Verifikasi, Submit Laporan).*
- **Accent Highlight / Rekomendasi (Kuning UPI)**:
  `bg-[#FFCC00] hover:bg-amber-400 text-[#000000] font-semibold px-4 py-2.5 focus:ring-[#FFCC00]`
  *(Digunakan untuk: Aksi khusus prestasi/klaim pemenang atau pilih rekomendasi terbaik).*
- **Secondary / Outline (Netral)**:
  `bg-white hover:bg-gray-50 text-gray-800 border border-gray-300 px-4 py-2.5 focus:ring-gray-400`
- **Dark / Neutral Action**:
  `bg-[#111827] hover:bg-black text-white px-4 py-2.5 focus:ring-gray-900`
- **Button Small (aksi dalam tabel)**:
  Gunakan varian `px-3 py-1.5 text-xs` dengan warna konsisten di atas.

### 5.2 Kartu (Cards) & Stat Cards
- **Standard Content Card**:
  `bg-white border border-gray-200 rounded-xl shadow-sm`
  Header kartu (opsional): `px-6 py-4 border-b border-gray-200 flex items-center justify-between`
  Body kartu: `p-6`
- **Stat / KPI Card (Dashboard & Laporan Agregat)**:
  `bg-white border border-gray-200 rounded-xl shadow-sm p-5 border-t-4` (gunakan `border-t-[#E10000]` untuk metrik utama, `border-t-[#FFCC00]` untuk metrik prestasi/menunggu, atau `border-t-[#111827]` untuk metrik total/kuota).

### 5.3 Tabel Data Baku (Konsisten di Semua Halaman)
Seluruh tabel data **wajib** memakai struktur dan kelas berikut tanpa variasi gaya antar halaman:

```html
<div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-left">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Kolom</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
        <tr class="hover:bg-gray-50 transition-colors">
          <td class="px-4 py-3.5 align-middle">Nilai</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
```
- **Empty State**: Jika tidak ada data, tampilkan 1 baris `colspan` penuh dengan pesan netral `py-10 text-center text-sm text-gray-500`.

### 5.4 Badge Status Baku
Semua badge memakai `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border`:
- **Juara / Prestasi / Top Rekomendasi / Menunggu / Diproses / Diajukan**:
  `bg-[#FFCC00] text-[#000000] border-amber-400`
- **Disetujui / Terbit / Tervalidasi / Terverifikasi / Cair / Terkirim / Selesai**:
  `bg-emerald-50 text-emerald-800 border-emerald-200`
- **Ditolak / Kadaluarsa / Revisi / Kuota Habis**:
  `bg-red-50 text-[#B90000] border-red-200`
- **Rekomendasi Admin**:
  `bg-[#E10000] text-white border-[#E10000]`
- **Mandiri Mahasiswa**:
  `bg-gray-100 text-gray-900 border-gray-300`

### 5.5 Form Input, Select & Upload Berkas
- Label: `block text-sm font-medium text-gray-800 mb-1.5` (tanda `*` merah `text-[#E10000]` untuk field wajib).
- Input / Select / Textarea:
  `w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20`
- Input Disabled / Gated (misalnya `surat_tugas` sebelum judul ACC):
  Menampilkan banner peringatan berwarna Kuning UPI (`bg-[#FFCC00]/25 border border-[#FFCC00] text-[#000000] rounded-lg p-4 text-sm`) yang menjelaskan syarat yang belum terpenuhi secara jelas.

### 5.6 Banner Alert & Flash Message
- Sukses: `bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 p-4 rounded-r-lg text-sm`
- Peringatan / Batas Waktu 3x24 Jam / Menunggu: `bg-[#FFCC00]/20 border-l-4 border-[#FFCC00] text-[#000000] p-4 rounded-r-lg text-sm`
- Error / Penolakan / Validasi Gagal: `bg-red-50 border-l-4 border-[#E10000] text-[#B90000] p-4 rounded-r-lg text-sm`

### 5.7 Halaman Autentikasi (`login.php`)
- Menggunakan tata letak split/centered card tanpa sidebar:
  - Latar belakang utama `#F8FAFC` dengan panel aksen `#111827` dan strip Merah `#E10000` + Kuning `#FFCC00`.
  - Card login `#FFFFFF` (`border border-gray-200 rounded-2xl shadow-lg p-8`) memuat logo/judul **SIM-KM UPI**, input Email/Username, Password, dan tombol Primary CTA `#E10000`.

---

## 6. Pola Interaksi Khusus Fitur Inti

1. **Kartu Rekomendasi Dosen Pembimbing**:
   - Dosen peringkat #1 atau skor tertinggi diberi badge `bg-[#FFCC00] text-[#000000]` bertuliskan `Rekomendasi Terbaik`.
   - Menampilkan progress bar / pill sisa kuota (`kuota_terpakai / kuota_maksimal`, misal `1 / 3 Aktif`) serta rincian skor (Kecocokan KBK, Penelitian, Pengabdian, Bimbingan Lampau).
2. **Indikator Countdown 3x24 Jam**:
   - Pada pengajuan berstatus `Menunggu`, tampilkan sisa waktu menuju `batas_waktu_respon` dengan badge `#FFCC00` + teks hitam `#000000` (atau merah `#B90000` bila kurang dari 12 jam).
3. **Checklist Syarat Surat Tugas & Klaim Kemenangan**:
   - Komponen langkah/checklist vertikal atau horizontal ringkas yang menunjukkan status centang hijau bila syarat terpenuhi, atau terkunci bila syarat belum dipenuhi.

---

## 7. Checklist Kepatuhan Desain (Design QA)

Sebelum setiap file PHP dinyatakan selesai, pastikan hal berikut terpenuhi:
- [ ] Halaman memanggil `includes/layout_header.php` dan `includes/layout_footer.php` (kecuali `login.php` dan endpoint action).
- [ ] Tidak ada perubahan struktur sidebar, topbar, ukuran font, maupun markup `<table>` di luar standar dokumen ini.
- [ ] Semua tombol CTA utama memakai `#E10000` (hover `#B90000`).
- [ ] Semua elemen berlatar `#FFCC00` menggunakan warna teks `#000000`.
- [ ] Seluruh tabel dibungkus `overflow-x-auto` agar responsif di layar kecil.
- [ ] Angka nominal (Rp), NIM, NIDN, dan kuota menggunakan `tabular-nums`.
