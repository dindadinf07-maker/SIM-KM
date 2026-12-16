<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Mahasiswa']);

$user    = current_user();
$taAktif = get_tahun_akademik_aktif($pdo);
$idTa    = (int)($taAktif['id_ta'] ?? 0);

$preselectedLomba = (int)($_GET['id_lomba'] ?? 0);
$defaultMandiri   = isset($_GET['mandiri']) && $_GET['mandiri'] === '1';

// Ambil data referensi form
$lombaList    = $pdo->query("
    SELECT il.id_lomba, il.nama_lomba, il.penyelenggara, il.sumber_info, il.estimasi_poin_siak, tl.nama_tingkat
    FROM info_lomba il
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    ORDER BY (il.sumber_info = 'Rekomendasi Admin') DESC, il.id_lomba DESC
")->fetchAll();
$tingkatList  = $pdo->query("SELECT id_tingkat, nama_tingkat FROM tingkat_lomba ORDER BY id_tingkat ASC")->fetchAll();
$kategoriList = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori_lomba ORDER BY nama_kategori ASC")->fetchAll();
$kbkList      = $pdo->query("SELECT id_kbk, nama_kbk FROM bidang_keahlian_kbk ORDER BY id_kbk ASC")->fetchAll();
$formErrors = [];

function buat_kode_prodi_unik(PDO $pdo, string $namaProdi): string
{
    $namaProdi = trim(preg_replace('/\s+/', ' ', $namaProdi));

    $stmtCari = $pdo->prepare("SELECT kode_prodi FROM prodi WHERE LOWER(TRIM(nama_prodi)) = LOWER(:nama) LIMIT 1");
    $stmtCari->execute([':nama' => $namaProdi]);
    $ada = $stmtCari->fetchColumn();
    if ($ada !== false) {
        return (string)$ada;
    }

    // Bangun kode dari huruf awal setiap kata nama prodi (maksimal 10 karakter).
    $kata = preg_split('/[^A-Za-z0-9]+/', strtoupper($namaProdi)) ?: [];
    $kode = '';
    foreach ($kata as $k) {
        if ($k !== '') {
            $kode .= $k[0];
        }
    }
    $kode = substr($kode !== '' ? $kode : 'PRD', 0, 10);

    // Pastikan kode belum dipakai (tambahkan angka urut bila bentrok).
    $stmtCek  = $pdo->prepare("SELECT 1 FROM prodi WHERE kode_prodi = :kode LIMIT 1");
    $kodeBase = $kode;
    $urut     = 1;
    while (true) {
        $stmtCek->execute([':kode' => $kode]);
        if ($stmtCek->fetchColumn() === false) {
            break;
        }
        $kode = substr($kodeBase, 0, 8) . $urut;
        $urut++;
    }

    $stmtIns = $pdo->prepare("INSERT INTO prodi (kode_prodi, nama_prodi, fakultas, jenjang) VALUES (:kode, :nama, 'FPMIPA', 'S1')");
    $stmtIns->execute([':kode' => $kode, ':nama' => $namaProdi]);

    return $kode;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('mahasiswa/daftar_tim.php'));

    if ($idTa <= 0) {
        $formErrors[] = 'Tidak ada Tahun Akademik aktif pada sistem.';
    }

    $isMandiri    = isset($_POST['opsi_mandiri']) && $_POST['opsi_mandiri'] === '1';
    $idLomba      = (int)($_POST['id_lomba'] ?? 0);
    $namaTim      = trim($_POST['nama_tim'] ?? '');
    $ideJudulAwal = trim($_POST['ide_judul_awal'] ?? '');

    // Kebutuhan pembimbing: 'dosen' (ajukan pembimbing) atau 'mandiri' (tanpa pembimbing)
    $kebutuhanPembimbing = ($_POST['kebutuhan_pembimbing'] ?? 'dosen') === 'mandiri' ? 'mandiri' : 'dosen';
    $tanpaPembimbing     = ($kebutuhanPembimbing === 'mandiri');

    // Field Lomba Mandiri
    $mandiriNama          = trim($_POST['mandiri_nama_lomba'] ?? '');
    $mandiriPenyelenggara = trim($_POST['mandiri_penyelenggara'] ?? '');
    $mandiriTingkat       = (int)($_POST['mandiri_id_tingkat'] ?? 0);
    $mandiriTglMulai      = $_POST['mandiri_tanggal_mulai'] ?? '';
    $mandiriTglSelesai    = $_POST['mandiri_tanggal_selesai'] ?? '';
    $mandiriTautan        = trim($_POST['mandiri_tautan_info'] ?? '');
    $mandiriKbkIds        = array_values(array_unique(array_filter(array_map('intval', $_POST['mandiri_kbk_ids'] ?? []))));
    $mandiriKatIds        = array_values(array_unique(array_filter(array_map('intval', $_POST['mandiri_kategori_ids'] ?? []))));

    // Susunan tim terpadu (satu daftar: NIM, Nama Lengkap, Program Studi, Peran, Email, No HP)
    $memberNims   = $_POST['member_nim'] ?? [];
    $memberNamas  = $_POST['member_nama'] ?? [];
    $memberProdis = $_POST['member_prodi'] ?? [];
    $memberPerans = $_POST['member_peran'] ?? [];
    $memberEmails = $_POST['member_email'] ?? [];
    $memberNoHps  = $_POST['member_no_hp'] ?? [];

    if ($namaTim === '' || $ideJudulAwal === '') {
        $formErrors[] = 'Nama tim dan ide judul awal wajib diisi.';
    }

    if ($isMandiri) {
        if ($mandiriNama === '' || $mandiriPenyelenggara === '' || $mandiriTingkat <= 0 || $mandiriTglMulai === '' || $mandiriTglSelesai === '') {
            $formErrors[] = 'Pada opsi Lomba Mandiri, nama lomba, penyelenggara, tingkat, serta tanggal mulai & selesai wajib diisi.';
        } elseif ($mandiriTglSelesai < $mandiriTglMulai) {
            $formErrors[] = 'Tanggal selesai Lomba Mandiri tidak boleh lebih awal dari tanggal mulai.';
        }
    } else {
        if ($idLomba <= 0) {
            $formErrors[] = 'Silakan pilih kompetisi dari katalog atau centang opsi Lomba Mandiri.';
        }
    }

    // Helper: cari data mahasiswa berdasarkan NIM (di-cache), null bila belum terdaftar
    $stmtCariMhs = $pdo->prepare("
        SELECT nim, kode_prodi, nama_depan, nama_belakang, angkatan, email, no_hp
        FROM mahasiswa
        WHERE nim = :nim
        LIMIT 1
    ");
    $mhsCache      = [];
    $cariMahasiswa = function (string $nim) use ($stmtCariMhs, &$mhsCache): ?array {
        if (!array_key_exists($nim, $mhsCache)) {
            $stmtCariMhs->execute([':nim' => $nim]);
            $mhsCache[$nim] = $stmtCariMhs->fetch() ?: null;
        }
        return $mhsCache[$nim];
    };

    // Susun susunan tim dari satu daftar terpadu (baris pertama = akun yang sedang login)
    $membersClean = [];
    $seenNim      = [];

    foreach ($memberNims as $idx => $rawNim) {
        $nim   = trim((string)$rawNim);
        $nama  = trim((string)($memberNamas[$idx] ?? ''));
        $prodi = trim((string)($memberProdis[$idx] ?? ''));
        $peran = strtolower(trim((string)($memberPerans[$idx] ?? 'anggota'))) === 'ketua' ? 'Ketua' : 'Anggota';

        // Lewati baris yang benar-benar kosong
        if ($nim === '' && $nama === '' && $prodi === '') {
            continue;
        }
        if (!preg_match('/^\d{7}$/', $nim)) {
            $formErrors[] = "NIM \"{$nim}\" tidak valid. NIM wajib berupa tepat 7 digit angka.";
            continue;
        }
        // Cegah duplikasi NIM dalam satu tim
        if (isset($seenNim[$nim])) {
            $formErrors[] = "NIM {$nim} tidak boleh didaftarkan lebih dari satu kali dalam tim yang sama.";
            continue;
        }
        $seenNim[$nim] = true;

        $memberEmail = trim((string)($memberEmails[$idx] ?? ''));
        $memberNoHp  = trim((string)($memberNoHps[$idx] ?? ''));

        $dataMhs = $cariMahasiswa($nim);
        if ($dataMhs) {
            // NIM sudah terdaftar: langsung gunakan data mahasiswa yang ada
            $membersClean[] = [
                'nim'        => (string)$dataMhs['nim'],
                'nama'       => trim((string)$dataMhs['nama_depan'] . ' ' . (string)$dataMhs['nama_belakang']),
                'prodi'      => $prodi,
                'kode_prodi' => (string)$dataMhs['kode_prodi'],
                'angkatan'   => (int)$dataMhs['angkatan'],
                'peran'      => $peran,
                'ada'        => true,
                'email'      => $memberEmail,
                'no_hp'      => $memberNoHp,
            ];
        } else {
            // NIM baru: Nama Lengkap & Program Studi wajib diisi untuk auto-register
            if ($nama === '' || $prodi === '') {
                $formErrors[] = "Nama lengkap dan program studi untuk NIM baru {$nim} wajib diisi.";
                continue;
            }
            $membersClean[] = [
                'nim'        => $nim,
                'nama'       => $nama,
                'prodi'      => $prodi,
                'kode_prodi' => '', // Diresolusi saat simpan (buat prodi baru bila perlu)
                'angkatan'   => 2000 + (int)substr($nim, 0, 2), // Angkatan diturunkan dari 2 digit awal NIM
                'peran'      => $peran,
                'ada'        => false,
                'email'      => $memberEmail !== '' ? $memberEmail : (strtolower($nim) . '@upi.edu'),
                'no_hp'      => $memberNoHp,
            ];
        }
    }

    // Validasi: minimal 1 anggota dan tepat 1 orang berperan sebagai Ketua (bebas prodi apa pun)
    if (empty($membersClean)) {
        $formErrors[] = 'Susunan tim minimal harus memiliki 1 anggota (Ketua Tim).';
    } else {
        $jumlahKetua = 0;
        foreach ($membersClean as $m) {
            if ($m['peran'] === 'Ketua') {
                $jumlahKetua++;
            }
        }
        if ($jumlahKetua !== 1) {
            $formErrors[] = 'Tim harus memiliki tepat 1 orang berperan sebagai Ketua (saat ini terdeteksi ' . $jumlahKetua . ' orang).';
        }
    }

    if (empty($formErrors)) {
        try {
            $pdo->beginTransaction();

            // Jika Lomba Mandiri dicentang -> buat entri baru di info_lomba tanpa estimasi_poin_siak (NULL)
            if ($isMandiri) {
                $stmtL = $pdo->prepare("
                    INSERT INTO info_lomba
                        (id_admin, id_tingkat, nama_lomba, penyelenggara, sumber_info, estimasi_poin_siak, tanggal_mulai, tanggal_selesai, tautan_info)
                    VALUES
                        (NULL, :id_tingkat, :nama_lomba, :penyelenggara, 'Mandiri Mahasiswa', NULL, :tgl_mulai, :tgl_selesai, :tautan)
                ");
                $stmtL->execute([
                    ':id_tingkat'    => $mandiriTingkat,
                    ':nama_lomba'    => $mandiriNama,
                    ':penyelenggara' => $mandiriPenyelenggara,
                    ':tgl_mulai'     => $mandiriTglMulai,
                    ':tgl_selesai'   => $mandiriTglSelesai,
                    ':tautan'        => $mandiriTautan !== '' ? $mandiriTautan : null,
                ]);
                $idLomba = (int)$pdo->lastInsertId();

                if (!empty($mandiriKatIds)) {
                    $insKat = $pdo->prepare("INSERT INTO kategori_info_lomba (id_lomba, id_kategori) VALUES (:id_lomba, :id_kat)");
                    foreach ($mandiriKatIds as $idKat) {
                        $insKat->execute([':id_lomba' => $idLomba, ':id_kat' => $idKat]);
                    }
                }
                if (!empty($mandiriKbkIds)) {
                    $insKbk = $pdo->prepare("INSERT INTO relevansi_lomba_kbk (id_lomba, id_kbk, bobot_kesesuaian) VALUES (:id_lomba, :id_kbk, 100)");
                    foreach ($mandiriKbkIds as $idKbk) {
                        $insKbk->execute([':id_lomba' => $idLomba, ':id_kbk' => $idKbk]);
                    }
                }
            }

            // Simpan tim_lomba
            // Penanda tim mandiri (tanpa pembimbing) memakai status_tim = 'Bimbingan'
            // agar tim langsung berstatus aktif "Persiapan Lomba • Tanpa Pembimbing".
            $statusTimAwal = $tanpaPembimbing ? 'Bimbingan' : 'Pendaftaran';
            $stmtT = $pdo->prepare("
                INSERT INTO tim_lomba (id_lomba, id_ta, nama_tim, ide_judul_awal, status_tim, tanggal_daftar)
                VALUES (:id_lomba, :id_ta, :nama_tim, :ide, :status_tim, CURDATE())
            ");
            $stmtT->execute([
                ':id_lomba'   => $idLomba,
                ':id_ta'      => $idTa,
                ':nama_tim'   => $namaTim,
                ':ide'        => $ideJudulAwal,
                ':status_tim' => $statusTimAwal,
            ]);
            $newIdTim = (int)$pdo->lastInsertId();

            // Tahap 1 — Pastikan seluruh NIM (Ketua & Anggota) tersedia di tabel mahasiswa.
            // NIM baru dibuatkan akunnya; program studi baru otomatis dibuatkan kode_prodinya.
            $stmtInsMhs = $pdo->prepare("
                INSERT INTO mahasiswa (nim, kode_prodi, nama_depan, nama_belakang, angkatan, email, password, no_hp)
                VALUES (:nim, :kode_prodi, :nama_depan, :nama_belakang, :angkatan, :email, :password, :no_hp)
            ");
            $stmtUpdMhs = $pdo->prepare("
                UPDATE mahasiswa SET email = :email, no_hp = :no_hp WHERE nim = :nim
            ");
            $passwordDefault = '$2y$10$uON2qtVjD/eBECtWMe6QTObL1KvIMrR/7teW1IY3w3LAANg9ULUzS';
            $prodiCache      = [];

            foreach ($membersClean as $mem) {
                // Resolusi kode_prodi: buat entri prodi baru bila nama prodi belum terdaftar
                $kunciProdi = strtolower(trim(preg_replace('/\s+/', ' ', $mem['prodi'])));
                if (!isset($prodiCache[$kunciProdi])) {
                    $prodiCache[$kunciProdi] = buat_kode_prodi_unik($pdo, $mem['prodi']);
                }
                $kodeProdi = $prodiCache[$kunciProdi];

                if ($mem['ada'] === true) {
                    // Sudah terdaftar: update email & no_hp bila ada perubahan
                    $updParams = [':nim' => $mem['nim']];
                    $updFields = [];
                    if ($mem['email'] !== '' && !isset($dataMhsEmailChecked)) {
                        // Ambil email/no_hp saat ini dari cache query
                    }
                    // Cek data saat ini dari database via query ringan
                    $stmtCekMhs2 = $pdo->prepare("SELECT email, no_hp FROM mahasiswa WHERE nim = :nim LIMIT 1");
                    $stmtCekMhs2->execute([':nim' => $mem['nim']]);
                    $curMhs = $stmtCekMhs2->fetch();
                    if ($curMhs) {
                        if ($mem['email'] !== '' && $mem['email'] !== ($curMhs['email'] ?? '')) {
                            $updFields[] = 'email = :email';
                            $updParams[':email'] = $mem['email'];
                        }
                        if ($mem['no_hp'] !== '' && $mem['no_hp'] !== ($curMhs['no_hp'] ?? '')) {
                            $updFields[] = 'no_hp = :no_hp';
                            $updParams[':no_hp'] = $mem['no_hp'];
                        }
                        if (!empty($updFields)) {
                            $pdo->prepare('UPDATE mahasiswa SET ' . implode(', ', $updFields) . ' WHERE nim = :nim')->execute($updParams);
                        }
                    }
                    continue;
                }

                $bagianKata   = preg_split('/\s+/', trim($mem['nama'])) ?: [];
                $namaDepan    = $bagianKata[0] ?? $mem['nama'];
                $namaBelakang = count($bagianKata) > 1 ? implode(' ', array_slice($bagianKata, 1)) : '';
                $emailSimpan  = $mem['email'] !== '' ? $mem['email'] : (strtolower($mem['nim']) . '@upi.edu');
                $noHpSimpan   = $mem['no_hp'] !== '' ? $mem['no_hp'] : '-';
                $stmtInsMhs->execute([
                    ':nim'           => $mem['nim'],
                    ':kode_prodi'    => $kodeProdi,
                    ':nama_depan'    => strlen($namaDepan) > 50 ? substr($namaDepan, 0, 50) : $namaDepan,
                    ':nama_belakang' => strlen($namaBelakang) > 50 ? substr($namaBelakang, 0, 50) : $namaBelakang,
                    ':angkatan'      => $mem['angkatan'],
                    ':email'         => $emailSimpan,
                    ':password'      => $passwordDefault,
                    ':no_hp'         => $noHpSimpan,
                ]);
            }

            // Tahap 2 — Setelah semua data mahasiswa dipastikan ada, simpan susunan tim.
            $stmtA = $pdo->prepare("
                INSERT INTO anggota_tim_lomba (nim, id_tim, peran_anggota, status_konfirmasi)
                VALUES (:nim, :id_tim, :peran, 'Bergabung')
            ");

            foreach ($membersClean as $mem) {
                $stmtA->execute([
                    ':nim'    => $mem['nim'],
                    ':id_tim' => $newIdTim,
                    ':peran'  => $mem['peran'],
                ]);
            }

            $pdo->commit();

            if ($tanpaPembimbing) {
                set_flash('success', "Tim \"{$namaTim}\" berhasil didaftarkan sebagai Persiapan Lomba • Tanpa Pembimbing (Mandiri). Anda langsung dapat mengakses Ruang Kerja & Laporan Hasil.");
                header('Location: ' . base_url('mahasiswa/tim_saya.php?id_tim=' . $newIdTim));
            } else {
                set_flash('success', "Tim \"{$namaTim}\" berhasil didaftarkan! Silakan pilih dan ajukan dosen pembimbing sesuai rekomendasi.");
                header('Location: ' . base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . $newIdTim));
            }
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $formErrors[] = 'Gagal mendaftarkan tim: ' . $e->getMessage();
        }
    }
}

$pageTitle  = 'Pendaftaran Tim Lomba';
$activeMenu = 'daftar_tim';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($formErrors)): ?>
    <div class="bg-red-50 border-l-4 border-[#E10000] text-[#B90000] p-4 rounded-r-lg text-sm space-y-1">
        <div class="font-bold">Pendaftaran Tim Belum Dapat Diproses:</div>
        <ul class="list-disc list-inside space-y-0.5">
            <?php foreach ($formErrors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-gray-900">Formulir Pendaftaran Tim Kompetisi</h2>
            <p class="text-xs text-gray-500 mt-0.5">Setelah tim disimpan, alur berlanjut sesuai pilihan Kebutuhan Dosen Pembimbing Anda.</p>
        </div>
        <a href="<?= e(base_url('mahasiswa/katalog_lomba.php')) ?>" class="text-xs font-semibold text-[#E10000] hover:text-[#B90000]">
            &larr; Kembali ke Katalog
        </a>
    </div>

    <form method="POST" action="<?= e(base_url('mahasiswa/daftar_tim.php')) ?>" class="p-6 space-y-6" id="formDaftarTim">
        <?= csrf_field() ?>

        <!-- 1. Pemilihan Lomba (Katalog atau Mandiri) -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider">1. Pilihan Kompetisi</h3>
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-amber-300 bg-[#FFCC00]/25 text-[#000000] text-xs font-semibold cursor-pointer">
                    <input type="checkbox" name="opsi_mandiri" id="opsi_mandiri" value="1"
                           <?= (($_POST['opsi_mandiri'] ?? ($defaultMandiri ? '1' : '0')) === '1') ? 'checked' : '' ?>
                           onchange="toggleMandiriMode()"
                           class="rounded border-gray-400 text-[#E10000] focus:ring-[#E10000]">
                    Centang jika mendaftar <strong>Lomba Mandiri</strong> (di luar katalog)
                </label>
            </div>

            <!-- Panel Pilihan Katalog -->
            <div id="panelKatalog">
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Pilih Lomba dari Katalog <span class="text-[#E10000]">*</span></label>
                <select name="id_lomba" id="select_id_lomba"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                    <option value="">-- Pilih Kompetisi --</option>
                    <?php
                    $curLomba = (int)($_POST['id_lomba'] ?? $preselectedLomba);
                    foreach ($lombaList as $l):
                        $poinInfo = $l['estimasi_poin_siak'] !== null ? ('Poin SIAK: ' . $l['estimasi_poin_siak']) : 'Mandiri (Belum Verifikasi Poin)';
                    ?>
                        <option value="<?= (int)$l['id_lomba'] ?>" <?= $curLomba === (int)$l['id_lomba'] ? 'selected' : '' ?>>
                            <?= e($l['nama_lomba']) ?> — <?= e($l['nama_tingkat']) ?> (<?= e($poinInfo) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Panel Lomba Mandiri -->
            <div id="panelMandiri" class="hidden p-5 rounded-xl border border-amber-300 bg-amber-50/40 space-y-4">
                <div class="text-xs font-semibold text-gray-800">
                    Input Lomba Mandiri Mahasiswa (Estimasi Poin SIAK akan dikosongkan / menunggu verifikasi Admin Prodi).
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Nama Kompetisi Mandiri <span class="text-[#E10000]">*</span></label>
                        <input type="text" name="mandiri_nama_lomba" value="<?= e($_POST['mandiri_nama_lomba'] ?? '') ?>"
                               placeholder="Contoh: Lomba Inovasi Digital Nasional 2026"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Penyelenggara <span class="text-[#E10000]">*</span></label>
                        <input type="text" name="mandiri_penyelenggara" value="<?= e($_POST['mandiri_penyelenggara'] ?? '') ?>"
                               placeholder="Contoh: Kemdikbud / Universitas Mitra"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Tingkat Lomba <span class="text-[#E10000]">*</span></label>
                        <select name="mandiri_id_tingkat"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            <option value="">-- Pilih Tingkat --</option>
                            <?php foreach ($tingkatList as $t): ?>
                                <option value="<?= (int)$t['id_tingkat'] ?>" <?= ((int)($_POST['mandiri_id_tingkat'] ?? 0) === (int)$t['id_tingkat']) ? 'selected' : '' ?>>
                                    <?= e($t['nama_tingkat']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Tanggal Mulai <span class="text-[#E10000]">*</span></label>
                        <input type="date" name="mandiri_tanggal_mulai" value="<?= e($_POST['mandiri_tanggal_mulai'] ?? '') ?>"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Tanggal Selesai <span class="text-[#E10000]">*</span></label>
                        <input type="date" name="mandiri_tanggal_selesai" value="<?= e($_POST['mandiri_tanggal_selesai'] ?? '') ?>"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1.5">Tautan Informasi Lomba</label>
                    <input type="url" name="mandiri_tautan_info" value="<?= e($_POST['mandiri_tautan_info'] ?? '') ?>"
                           placeholder="https://..."
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">KBK Relevan (untuk rekomendasi pembimbing)</label>
                        <div class="grid grid-cols-1 gap-1.5 max-h-40 overflow-y-auto p-2 bg-white rounded-lg border border-gray-200">
                            <?php foreach ($kbkList as $kbk): ?>
                                <label class="flex items-center gap-2 text-xs text-gray-800 cursor-pointer">
                                    <input type="checkbox" name="mandiri_kbk_ids[]" value="<?= (int)$kbk['id_kbk'] ?>" class="rounded border-gray-300 text-[#E10000]">
                                    <?= e($kbk['nama_kbk']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kategori Lomba</label>
                        <div class="grid grid-cols-1 gap-1.5 max-h-40 overflow-y-auto p-2 bg-white rounded-lg border border-gray-200">
                            <?php foreach ($kategoriList as $kat): ?>
                                <label class="flex items-center gap-2 text-xs text-gray-800 cursor-pointer">
                                    <input type="checkbox" name="mandiri_kategori_ids[]" value="<?= (int)$kat['id_kategori'] ?>" class="rounded border-gray-300 text-[#E10000]">
                                    <?= e($kat['nama_kategori']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Kebutuhan Dosen Pembimbing -->
        <?php $curKebutuhan = ($_POST['kebutuhan_pembimbing'] ?? 'dosen') === 'mandiri' ? 'mandiri' : 'dosen'; ?>
        <div class="space-y-3 pt-4 border-t border-gray-100">
            <div>
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider">2. Kebutuhan Dosen Pembimbing</h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <input type="radio" id="keb_dosen" name="kebutuhan_pembimbing" value="dosen" class="peer sr-only"
                           <?= $curKebutuhan !== 'mandiri' ? 'checked' : '' ?>>
                    <label for="keb_dosen" class="flex items-start gap-3 p-4 rounded-xl border border-gray-200 bg-white hover:border-gray-300 cursor-pointer transition-colors peer-checked:border-[#E10000] peer-checked:ring-1 peer-checked:ring-[#E10000]">
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-gray-900">Mengajukan Dosen Pembimbing</span>
                            <span class="block text-xs text-gray-500 mt-0.5">Tim diarahkan memilih dosen pembimbing &amp; menunggu persetujuan (ACC).</span>
                        </span>
                    </label>
                </div>
                <div>
                    <input type="radio" id="keb_mandiri" name="kebutuhan_pembimbing" value="mandiri" class="peer sr-only"
                           <?= $curKebutuhan === 'mandiri' ? 'checked' : '' ?>>
                    <label for="keb_mandiri" class="flex items-start gap-3 p-4 rounded-xl border border-gray-200 bg-white hover:border-gray-300 cursor-pointer transition-colors peer-checked:border-[#E10000] peer-checked:ring-1 peer-checked:ring-[#E10000]">
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-gray-900">Tanpa Pembimbing (Mandiri)</span>
                            <span class="block text-xs text-gray-500 mt-0.5">Tim langsung aktif sebagai <strong>Persiapan Lomba &bull; Tanpa Pembimbing</strong>.</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <!-- 3. Identitas Tim & Ide Awal -->
        <div class="space-y-4 pt-4 border-t border-gray-100">
            <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider">3. Identitas Tim &amp; Ide Judul Awal</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1.5">Nama Tim <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nama_tim" required value="<?= e($_POST['nama_tim'] ?? '') ?>"
                           placeholder="Contoh: Pilkom Innovators UPI"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1.5">Ide / Judul Proposal Awal <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="ide_judul_awal" required value="<?= e($_POST['ide_judul_awal'] ?? '') ?>"
                           placeholder="Contoh: Aplikasi Asesmen Adaptif Berbasis AI untuk Siswa SMK"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
            </div>
        </div>

        <!-- 4. Susunan Anggota Tim (satu daftar terpadu) -->
        <?php
        $pUserNim   = (string)$user['id'];
        $pUserNama  = (string)$user['nama'];
        $pUserProdi = (string)($user['nama_prodi'] ?? ($user['kode_prodi'] ?? ''));
        $pUserEmail = (string)($user['email'] ?? '');
        $stmtPuserHp = $pdo->prepare("SELECT no_hp FROM mahasiswa WHERE nim = :nim LIMIT 1");
        $stmtPuserHp->execute([':nim' => $pUserNim]);
        $pUserNoHp = (string)($stmtPuserHp->fetchColumn() ?? '');

        // Data yang dikirim ulang saat validasi gagal (indeks 0 = akun yang sedang login)
        $postedMemberNims   = $_POST['member_nim'] ?? [];
        $postedMemberNamas  = $_POST['member_nama'] ?? [];
        $postedMemberProdis = $_POST['member_prodi'] ?? [];
        $postedMemberPerans = $_POST['member_peran'] ?? [];

        $pPeranPendaftar = strtolower(trim((string)($postedMemberPerans[0] ?? 'ketua'))) === 'anggota' ? 'Anggota' : 'Ketua';

        // Baris anggota lain (indeks 1 dan seterusnya)
        $barisAnggota = [];
        foreach ($postedMemberNims as $i => $mn) {
            if ($i === 0) {
                continue;
            }
            $barisAnggota[] = [
                'nim'   => (string)$mn,
                'nama'  => (string)($postedMemberNamas[$i] ?? ''),
                'prodi' => (string)($postedMemberProdis[$i] ?? ''),
                'peran' => strtolower(trim((string)($postedMemberPerans[$i] ?? 'anggota'))) === 'ketua' ? 'Ketua' : 'Anggota',
            ];
        }
        if (empty($barisAnggota)) {
            $barisAnggota[] = ['nim' => '', 'nama' => '', 'prodi' => '', 'peran' => 'Anggota'];
        }
        ?>
        <div class="space-y-4 pt-4 border-t border-gray-100">
            <div>
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider">4. Susunan Anggota Tim</h3>
            </div>

            <div id="anggotaContainer" class="space-y-2.5">
                <!-- Baris 1: akun yang sedang login (tidak dapat diubah) -->
                <div id="rowPendaftar" class="anggota-row p-3 rounded-lg border border-emerald-200 bg-emerald-50/40">
                    <div class="flex flex-wrap gap-2.5 items-center">
                        <div class="w-[120px] flex-shrink-0">
                            <input type="text" name="member_nim[]" value="<?= e($pUserNim) ?>" readonly title="NIM Anda"
                                   class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700 focus:outline-none">
                        </div>
                        <div class="flex-1 min-w-[160px]">
                            <input type="text" name="member_nama[]" value="<?= e($pUserNama) ?>" readonly title="Nama Anda"
                                   class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700 focus:outline-none">
                        </div>
                        <div class="flex-1 min-w-[160px]">
                            <input type="text" name="member_prodi[]" value="<?= e($pUserProdi) ?>" readonly title="Program Studi Anda"
                                   class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700 focus:outline-none">
                        </div>
                        <div class="w-[120px] flex-shrink-0">
                            <input type="email" name="member_email[]" value="<?= e($pUserEmail) ?>" placeholder="Email"
                                   class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700 focus:outline-none">
                        </div>
                        <div class="w-[110px] flex-shrink-0">
                            <input type="tel" name="member_no_hp[]" value="<?= e($pUserNoHp) ?>" placeholder="No HP"
                                   class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700 focus:outline-none">
                        </div>
                        <div class="w-[120px] flex-shrink-0">
                            <select name="member_peran[]" onchange="sinkronPeranKetua()"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-900 focus:border-[#E10000] focus:outline-none">
                                <option value="Ketua" <?= $pPeranPendaftar === 'Ketua' ? 'selected' : '' ?>>Ketua</option>
                                <option value="Anggota" <?= $pPeranPendaftar === 'Anggota' ? 'selected' : '' ?>>Anggota</option>
                            </select>
                        </div>
                        <div class="w-[72px] flex-shrink-0 text-center text-xs font-semibold text-emerald-700">Anda</div>
                    </div>
                </div>

                <?php foreach ($barisAnggota as $baris): ?>
                    <div class="anggota-row p-3 rounded-lg border border-gray-200 bg-slate-50/70">
                        <div class="flex flex-wrap gap-2.5 items-center">
                            <div class="w-[120px] flex-shrink-0">
                                <input type="text" name="member_nim[]" inputmode="numeric" maxlength="7"
                                       value="<?= e($baris['nim']) ?>" placeholder="NIM (7 digit)"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
                            </div>
                            <div class="flex-1 min-w-[160px]">
                                <input type="text" name="member_nama[]"
                                       value="<?= e($baris['nama']) ?>" placeholder="Nama Lengkap"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
                            </div>
                            <div class="flex-1 min-w-[160px]">
                                <input type="text" name="member_prodi[]"
                                       value="<?= e($baris['prodi']) ?>" placeholder="Program Studi"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
                            </div>
                            <div class="w-[120px] flex-shrink-0">
                                <input type="email" name="member_email[]"
                                       value="<?= e($baris['email'] ?? '') ?>" placeholder="Email"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
                            </div>
                            <div class="w-[110px] flex-shrink-0">
                                <input type="tel" name="member_no_hp[]"
                                       value="<?= e($baris['no_hp'] ?? '') ?>" placeholder="No HP"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
                            </div>
                            <div class="w-[120px] flex-shrink-0">
                                <select name="member_peran[]"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-900 focus:border-[#E10000] focus:outline-none">
                                    <option value="Anggota" <?= $baris['peran'] === 'Anggota' ? 'selected' : '' ?>>Anggota</option>
                                    <option value="Ketua" <?= $baris['peran'] === 'Ketua' ? 'selected' : '' ?>>Ketua</option>
                                </select>
                            </div>
                            <button type="button" onclick="hapusBarisAnggota(this)"
                                    class="flex-shrink-0 px-3 py-2 rounded-lg text-xs font-semibold bg-red-50 border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white transition-colors">
                                Hapus
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="flex justify-end">
                <button type="button" onclick="tambahBarisAnggota()"
                        class="inline-flex items-center justify-center rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold px-3.5 py-2 transition-colors">
                    + Tambah Anggota Tim
                </button>
            </div>
        </div>

        <div class="pt-4 border-t border-gray-200 flex items-center justify-end gap-3">
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-6 py-3 transition-colors">
                Daftarkan Tim &rarr;
            </button>
        </div>
    </form>
</section>

<template id="templateAnggotaRow">
    <div class="anggota-row p-3 rounded-lg border border-gray-200 bg-slate-50/70">
        <div class="flex flex-wrap gap-2.5 items-center">
            <div class="w-[120px] flex-shrink-0">
                <input type="text" name="member_nim[]" inputmode="numeric" maxlength="7"
                       value="" placeholder="NIM (7 digit)"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
            </div>
            <div class="flex-1 min-w-[160px]">
                <input type="text" name="member_nama[]"
                       value="" placeholder="Nama Lengkap"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
            </div>
            <div class="flex-1 min-w-[160px]">
                <input type="text" name="member_prodi[]"
                       value="" placeholder="Program Studi"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
            </div>
            <div class="w-[120px] flex-shrink-0">
                <input type="email" name="member_email[]"
                       value="" placeholder="Email"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
            </div>
            <div class="w-[110px] flex-shrink-0">
                <input type="tel" name="member_no_hp[]"
                       value="" placeholder="No HP"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-1 focus:ring-[#E10000]">
            </div>
            <div class="w-[120px] flex-shrink-0">
                <select name="member_peran[]"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-900 focus:border-[#E10000] focus:outline-none">
                    <option value="Anggota" selected>Anggota</option>
                    <option value="Ketua">Ketua</option>
                </select>
            </div>
            <button type="button" onclick="hapusBarisAnggota(this)"
                    class="flex-shrink-0 px-3 py-2 rounded-lg text-xs font-semibold bg-red-50 border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white transition-colors">
                Hapus
            </button>
        </div>
    </div>
</template>

<script>
function toggleMandiriMode() {
    const cb = document.getElementById('opsi_mandiri');
    const panelKatalog = document.getElementById('panelKatalog');
    const panelMandiri = document.getElementById('panelMandiri');
    const selectLomba  = document.getElementById('select_id_lomba');
    if (!cb || !panelKatalog || !panelMandiri) return;

    if (cb.checked) {
        panelKatalog.classList.add('hidden');
        panelMandiri.classList.remove('hidden');
        if (selectLomba) selectLomba.removeAttribute('required');
    } else {
        panelKatalog.classList.remove('hidden');
        panelMandiri.classList.add('hidden');
        if (selectLomba) selectLomba.setAttribute('required', 'required');
    }
}

function tambahBarisAnggota() {
    const tpl = document.getElementById('templateAnggotaRow');
    const container = document.getElementById('anggotaContainer');
    if (!tpl || !container) return;
    container.appendChild(tpl.content.cloneNode(true));
}

function hapusBarisAnggota(btn) {
    const row = btn.closest('.anggota-row');
    if (row) row.remove();
}

document.addEventListener('DOMContentLoaded', function () {
    toggleMandiriMode();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>