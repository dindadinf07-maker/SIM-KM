<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Mahasiswa']);

// Jalankan cek kadaluarsa > 72 jam terlebih dahulu sebelum merender / memproses pengajuan
cek_dan_kadaluarsakan_pengajuan($pdo);

$user = current_user();
$nim  = $user['id'];

// Daftar tim milik mahasiswa yang login
$stmtTimList = $pdo->prepare("
    SELECT t.id_tim, t.nama_tim, t.id_lomba, t.id_ta, t.status_tim, t.ide_judul_awal,
           il.nama_lomba, il.sumber_info, il.estimasi_poin_siak, tl.nama_tingkat, atl.peran_anggota
    FROM anggota_tim_lomba atl
    INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    WHERE atl.nim = :nim
    ORDER BY t.id_tim DESC
");
$stmtTimList->execute([':nim' => $nim]);
$myTeams = $stmtTimList->fetchAll();

$selectedIdTim = (int)($_GET['id_tim'] ?? ($_POST['id_tim'] ?? ($myTeams[0]['id_tim'] ?? 0)));
$activeTeam = null;
foreach ($myTeams as $t) {
    if ((int)$t['id_tim'] === $selectedIdTim) {
        $activeTeam = $t;
        break;
    }
}

// Proses pengajuan dosen pembimbing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_dosen') {
    require_csrf(base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . $selectedIdTim));

    $nidnTarget = trim($_POST['nidn'] ?? '');
    if (!$activeTeam || $nidnTarget === '') {
        set_flash('error', 'Tim atau dosen pembimbing tujuan tidak valid.');
        header('Location: ' . base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . $selectedIdTim));
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Pastikan belum ada pengajuan Menunggu atau Disetujui
        $cekAktif = $pdo->prepare("
            SELECT id_pengajuan, status_pengajuan
            FROM pengajuan_pembimbing
            WHERE id_tim = :id_tim AND status_pengajuan IN ('Menunggu', 'Disetujui')
            LIMIT 1
        ");
        $cekAktif->execute([':id_tim' => $selectedIdTim]);
        $existing = $cekAktif->fetch();
        if ($existing) {
            throw new RuntimeException('Tim ini sudah memiliki pengajuan berstatus ' . $existing['status_pengajuan'] . '.');
        }

        // Pastikan dosen aktif & masih punya sisa kuota pada id_ta tim
        $cekDosen = $pdo->prepare("
            SELECT d.status_aktif,
                   COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
                   COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai
            FROM dosen d
            LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta
            WHERE d.nidn = :nidn
            LIMIT 1
        ");
        $cekDosen->execute([':nidn' => $nidnTarget, ':id_ta' => (int)$activeTeam['id_ta']]);
        $dRow = $cekDosen->fetch();
        if (!$dRow || (int)$dRow['status_aktif'] !== 1) {
            throw new RuntimeException('Dosen yang dipilih tidak berstatus aktif.');
        }
        if (((int)$dRow['kuota_maksimal'] - (int)$dRow['kuota_terpakai']) <= 0) {
            throw new RuntimeException('Kuota bimbingan dosen yang dipilih sudah penuh.');
        }

        // Cari id_pengajuan_sebelumnya jika pernah Ditolak / Kadaluarsa
        $stmtPrev = $pdo->prepare("
            SELECT id_pengajuan
            FROM pengajuan_pembimbing
            WHERE id_tim = :id_tim AND status_pengajuan IN ('Ditolak', 'Kadaluarsa')
            ORDER BY id_pengajuan DESC
            LIMIT 1
        ");
        $stmtPrev->execute([':id_tim' => $selectedIdTim]);
        $prevId = $stmtPrev->fetchColumn();

        $ins = $pdo->prepare("
            INSERT INTO pengajuan_pembimbing
                (id_tim, nidn, id_pengajuan_sebelumnya, waktu_pengajuan, batas_waktu_respon, status_pengajuan)
            VALUES
                (:id_tim, :nidn, :prev_id, NOW(), DATE_ADD(NOW(), INTERVAL 72 HOUR), 'Menunggu')
        ");
        $ins->execute([
            ':id_tim'  => $selectedIdTim,
            ':nidn'    => $nidnTarget,
            ':prev_id' => $prevId ? (int)$prevId : null,
        ]);

        $pdo->commit();
        set_flash('success', 'Pengajuan dosen pembimbing berhasil dikirim! Batas waktu respon dosen adalah 3x24 jam (72 jam).');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    header('Location: ' . base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . $selectedIdTim));
    exit;
}

// Ambil riwayat pengajuan tim & hitung rekomendasi dosen jika tim aktif dipilih
$riwayatPengajuan = [];
$hasActiveOrApproved = false;
$rejectedOrExpiredNidns = [];
$rekomendasiDosen = [];
$lombaKbkMap = [];

if ($activeTeam) {
    $stmtR = $pdo->prepare("
        SELECT pp.*,
               CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
               lpp.alasan_penolakan, lpp.jenis_batal, lpp.waktu_kejadian
        FROM pengajuan_pembimbing pp
        INNER JOIN dosen d ON d.nidn = pp.nidn
        LEFT JOIN log_penolakan_pembimbing lpp ON lpp.id_pengajuan = pp.id_pengajuan
        WHERE pp.id_tim = :id_tim
        ORDER BY pp.id_pengajuan DESC
    ");
    $stmtR->execute([':id_tim' => (int)$activeTeam['id_tim']]);
    $riwayatPengajuan = $stmtR->fetchAll();

    foreach ($riwayatPengajuan as $rp) {
        if (in_array($rp['status_pengajuan'], ['Menunggu', 'Disetujui'], true)) {
            $hasActiveOrApproved = true;
        }
        if (in_array($rp['status_pengajuan'], ['Ditolak', 'Kadaluarsa'], true)) {
            $rejectedOrExpiredNidns[] = $rp['nidn'];
        }
    }

    // Ambil KBK relevan lomba tim ini
    $stmtLk = $pdo->prepare("
        SELECT rlk.id_kbk, rlk.bobot_kesesuaian, bk.nama_kbk
        FROM relevansi_lomba_kbk rlk
        INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = rlk.id_kbk
        WHERE rlk.id_lomba = :id_lomba
    ");
    $stmtLk->execute([':id_lomba' => (int)$activeTeam['id_lomba']]);
    foreach ($stmtLk->fetchAll() as $lk) {
        $lombaKbkMap[(int)$lk['id_kbk']] = $lk;
    }

    // Ambil seluruh kandidat dosen aktif (kuota penuh tetap ditampilkan agar transparan)
    $stmtCand = $pdo->prepare("
        SELECT
            d.nidn,
            CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen_lengkap,
            d.email,
            d.no_hp,
            COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
            COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
            (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota
        FROM dosen d
        LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta
        WHERE d.status_aktif = 1
    ");
    $stmtCand->execute([':id_ta' => (int)$activeTeam['id_ta']]);
    $candidates = $stmtCand->fetchAll();

    // Siapkan keyword KBK untuk pencocokan teks riwayat penelitian/pengabdian
    $kbkKeywords = [];
    foreach ($lombaKbkMap as $lk) {
        foreach (preg_split('/[\s,&\/]+/', strtolower($lk['nama_kbk'])) as $w) {
            if (strlen($w) >= 4) {
                $kbkKeywords[] = $w;
            }
        }
    }
    $kbkKeywords = array_unique($kbkKeywords);

    // Hitung skor kecocokan per dosen sesuai PRD 4.c
    $stmtKeahlian   = $pdo->prepare("SELECT kd.id_kbk, kd.tingkat_fokus, bk.nama_kbk FROM keahlian_dosen kd INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = kd.id_kbk WHERE kd.nidn = :nidn");
    $stmtPenelitian = $pdo->prepare("SELECT judul_penelitian, bidang_fokus FROM riwayat_penelitian WHERE nidn = :nidn");
    $stmtPengabdian = $pdo->prepare("SELECT judul_pengabdian, mitra_lokasi FROM riwayat_pengabdian WHERE nidn = :nidn");
    $stmtLampau     = $pdo->prepare("SELECT nama_lomba, capaian_prestasi FROM riwayat_bimbingan_lampau WHERE nidn = :nidn");

    foreach ($candidates as $cand) {
        $nidnCand = $cand['nidn'];
        if (in_array($nidnCand, $rejectedOrExpiredNidns, true)) {
            continue; // Kecualikan dosen yang sebelumnya menolak / kadaluarsa untuk tim ini
        }

        // 1. Skor Kecocokan KBK
        $stmtKeahlian->execute([':nidn' => $nidnCand]);
        $keahlianRows = $stmtKeahlian->fetchAll();
        $skorKbk = 0;
        $matchedKbkLabels = [];
        $allKbkLabels     = [];

        foreach ($keahlianRows as $kr) {
            $allKbkLabels[] = $kr['nama_kbk'] . ' (' . $kr['tingkat_fokus'] . ')';
            $kid = (int)$kr['id_kbk'];
            if (isset($lombaKbkMap[$kid])) {
                $bobot = (int)$lombaKbkMap[$kid]['bobot_kesesuaian'];
                $faktor = ($kr['tingkat_fokus'] === 'Utama') ? 1.0 : 0.6;
                $skorKbk += (int)round($bobot * $faktor);
                $matchedKbkLabels[] = $kr['nama_kbk'] . ' [' . $kr['tingkat_fokus'] . ']';
            }
        }

        // 2. Skor Riwayat Penelitian
        $stmtPenelitian->execute([':nidn' => $nidnCand]);
        $penRows = $stmtPenelitian->fetchAll();
        $skorPenelitian = 0;
        foreach ($penRows as $pr) {
            $haystack = strtolower($pr['bidang_fokus'] . ' ' . $pr['judul_penelitian']);
            $relevan = false;
            foreach ($kbkKeywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $relevan = true;
                    break;
                }
            }
            $skorPenelitian += $relevan ? 15 : 5;
        }

        // 3. Skor Riwayat Pengabdian
        $stmtPengabdian->execute([':nidn' => $nidnCand]);
        $pgRows = $stmtPengabdian->fetchAll();
        $skorPengabdian = 0;
        foreach ($pgRows as $pgr) {
            $haystack = strtolower($pgr['judul_pengabdian'] . ' ' . $pgr['mitra_lokasi']);
            $relevan = false;
            foreach ($kbkKeywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $relevan = true;
                    break;
                }
            }
            $skorPengabdian += $relevan ? 10 : 3;
        }

        // 4. Skor Riwayat Bimbingan Lampau
        $stmtLampau->execute([':nidn' => $nidnCand]);
        $blRows = $stmtLampau->fetchAll();
        $skorLampau = 0;
        foreach ($blRows as $blr) {
            $skorLampau += 15;
            if (preg_match('/juara|best|finalis/i', $blr['capaian_prestasi'])) {
                $skorLampau += 10;
            }
        }

        $totalSkor = $skorKbk + $skorPenelitian + $skorPengabdian + $skorLampau;

        $cand['skor_kbk']          = $skorKbk;
        $cand['skor_penelitian']   = $skorPenelitian;
        $cand['skor_pengabdian']   = $skorPengabdian;
        $cand['skor_lampau']       = $skorLampau;
        $cand['total_skor']        = $totalSkor;
        $cand['jml_penelitian']    = count($penRows);
        $cand['jml_pengabdian']    = count($pgRows);
        $cand['jml_lampau']        = count($blRows);
        $cand['matched_kbk']       = $matchedKbkLabels;
        $cand['all_kbk']           = $allKbkLabels;
        $cand['is_penuh']          = ((int)$cand['sisa_kuota'] <= 0);

        $rekomendasiDosen[] = $cand;
    }

    // Urutkan: dosen tersedia dulu (skor tertinggi), dosen kuota penuh di bagian bawah.
    usort($rekomendasiDosen, static function (array $a, array $b): int {
        if ($a['is_penuh'] !== $b['is_penuh']) {
            return ($a['is_penuh'] ? 1 : 0) <=> ($b['is_penuh'] ? 1 : 0);
        }
        if ((int)$b['total_skor'] !== (int)$a['total_skor']) {
            return (int)$b['total_skor'] <=> (int)$a['total_skor'];
        }
        return (int)$b['sisa_kuota'] <=> (int)$a['sisa_kuota'];
    });
}

$hideFull = (($_GET['hide_full'] ?? '') === '1');
$rekomendasiTampil = $hideFull
    ? array_values(array_filter($rekomendasiDosen, static fn(array $d): bool => !$d['is_penuh']))
    : $rekomendasiDosen;

$pageTitle  = 'Pilih & Request Dosen Pembimbing';
$activeMenu = 'pilih_pembimbing';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (empty($myTeams)): ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-8 text-center space-y-3">
        <p class="text-sm text-gray-600">Anda belum tergabung dalam tim kompetisi apa pun.</p>
        <a href="<?= e(base_url('mahasiswa/daftar_tim.php')) ?>"
           class="inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5">
            + Daftarkan Tim Pertama Anda
        </a>
    </div>
<?php else: ?>
    <!-- Pemilih Tim -->
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="min-w-0">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Tim Terpilih</div>
            <h2 class="text-lg font-bold text-gray-900 mt-0.5 truncate"><?= e($activeTeam['nama_tim']) ?></h2>
            <p class="text-xs text-gray-600 mt-0.5">
                Kompetisi: <strong class="text-gray-900"><?= e($activeTeam['nama_lomba']) ?></strong> (<?= e($activeTeam['nama_tingkat']) ?>)
                &bull; KBK Lomba: <?= !empty($lombaKbkMap) ? e(implode(', ', array_column($lombaKbkMap, 'nama_kbk'))) : 'Umum / Belum dipetakan' ?>
            </p>
        </div>

        <form method="GET" class="flex items-center gap-2 shrink-0">
            <select name="id_tim" onchange="this.form.submit()"
                    class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium focus:border-[#E10000] focus:outline-none">
                <?php foreach ($myTeams as $t): ?>
                    <option value="<?= (int)$t['id_tim'] ?>" <?= (int)$t['id_tim'] === (int)$activeTeam['id_tim'] ? 'selected' : '' ?>>
                        <?= e($t['nama_tim']) ?> — <?= e($t['status_tim']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </section>

    <!-- Riwayat Pengajuan Pembimbing Tim -->
    <?php if (!empty($riwayatPengajuan)): ?>
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-base font-semibold text-gray-900">Riwayat Pengajuan Pembimbing Tim Ini</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Dosen Tujuan</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Waktu Pengajuan</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Batas Respon (72 Jam)</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status &amp; Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                        <?php foreach ($riwayatPengajuan as $rp): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-gray-900">
                                    <?= e($rp['nama_dosen']) ?>
                                    <?php if (!empty($rp['id_pengajuan_sebelumnya'])): ?>
                                        <span class="ml-1 text-[11px] font-normal text-gray-500">(Pengajuan ulang dari #<?= (int)$rp['id_pengajuan_sebelumnya'] ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-xs tabular-nums"><?= e(format_tanggal_indonesia($rp['waktu_pengajuan'], true)) ?></td>
                                <td class="px-4 py-3 text-xs tabular-nums"><?= e(format_tanggal_indonesia($rp['batas_waktu_respon'], true)) ?></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($rp['status_pengajuan']) ?>">
                                        <?= e($rp['status_pengajuan']) ?>
                                    </span>
                                    <?php if (!empty($rp['alasan_penolakan'])): ?>
                                        <div class="text-xs text-[#B90000] mt-1"><?= e($rp['jenis_batal']) ?>: <?= e($rp['alasan_penolakan']) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <!-- Daftar Dosen Pembimbing -->
    <section class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900">Daftar Dosen Pembimbing</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Menampilkan <strong><?= count($rekomendasiTampil) ?></strong> dari <?= count($rekomendasiDosen) ?> dosen aktif, diurutkan berdasarkan skor kecocokan KBK lomba.
                </p>
            </div>
            <form method="GET" class="shrink-0">
                <input type="hidden" name="id_tim" value="<?= (int)$activeTeam['id_tim'] ?>">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer select-none">
                    <input type="checkbox" name="hide_full" value="1" <?= $hideFull ? 'checked' : '' ?>
                           onchange="this.form.submit()"
                           class="rounded border-gray-300 text-[#E10000] focus:ring-[#E10000]">
                    Sembunyikan dosen dengan kuota penuh
                </label>
            </form>
        </div>

        <?php if ($hasActiveOrApproved): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 p-4 rounded-r-lg text-sm">
                Tim ini sudah memiliki pengajuan pembimbing berstatus <strong>Menunggu</strong> atau <strong>Disetujui</strong>, sehingga tidak dapat mengajukan pembimbing baru secara bersamaan.
            </div>
        <?php endif; ?>

        <?php if (empty($rekomendasiTampil)): ?>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-8 text-center text-sm text-gray-500">
                <?= $hideFull ? 'Tidak ada dosen dengan kuota tersedia saat ini.' : 'Belum ada dosen pembimbing aktif.' ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-4">
                <?php $rankTersedia = 0; ?>
                <?php foreach ($rekomendasiTampil as $d): ?>
                    <?php
                    $isPenuh = (bool)$d['is_penuh'];
                    if (!$isPenuh) { $rankTersedia++; }
                    $isTop = (!$isPenuh && $rankTersedia === 1);
                    $waPesan = 'Selamat siang Bapak/Ibu ' . $d['nama_dosen_lengkap'] . ', saya ' . ($user['nama'] ?? '') . ' (NIM ' . $nim . '), mahasiswa Prodi Pendidikan Ilmu Komputer UPI. Mohon izin berkonsultasi mengenai rencana bimbingan lomba kompetisi mahasiswa. Terima kasih.';
                    $waUrl = wa_chat_link($d['no_hp'] ?? '', $waPesan);
                    ?>
                    <div class="<?= $isPenuh ? 'opacity-65 bg-slate-50' : 'bg-white' ?> border <?= $isTop ? 'border-[#FFCC00] ring-2 ring-[#FFCC00]/40' : 'border-gray-200' ?> rounded-xl shadow-sm p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                        <div class="space-y-2.5 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if ($isPenuh): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-[#B90000] border border-red-200 tabular-nums">
                                        Kuota Penuh
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#000000] text-white tabular-nums">
                                        Peringkat #<?= $rankTersedia ?>
                                    </span>
                                    <?php if ($isTop): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000] border border-amber-400">
                                            Rekomendasi Terbaik
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $isPenuh ? 'bg-red-50 text-[#B90000] border-red-200' : ((int)$d['sisa_kuota'] === 1 ? 'bg-[#FFCC00] text-[#000000] border-amber-400' : 'bg-emerald-50 text-emerald-800 border-emerald-200') ?> border tabular-nums">
                                    <?php if ($isPenuh): ?>
                                        Kuota Penuh (<?= (int)$d['kuota_terpakai'] ?>/<?= (int)$d['kuota_maksimal'] ?>)
                                    <?php else: ?>
                                        Sisa Kuota: <?= (int)$d['sisa_kuota'] ?> / <?= (int)$d['kuota_maksimal'] ?>
                                    <?php endif; ?>
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-[#B90000] border border-red-200 tabular-nums">
                                    Skor Kecocokan: <?= (int)$d['total_skor'] ?>
                                </span>
                            </div>

                            <div>
                                <h4 class="text-base font-bold text-gray-900"><?= e($d['nama_dosen_lengkap']) ?></h4>
                                <p class="text-xs text-gray-500">NIDN: <span class="tabular-nums"><?= e($d['nidn']) ?></span> &bull; <?= e($d['email']) ?></p>
                                <?php if (!empty($d['no_hp'])): ?>
                                    <p class="text-xs text-gray-500 mt-0.5">No. HP: <span class="tabular-nums"><?= e($d['no_hp']) ?></span></p>
                                <?php endif; ?>
                            </div>

                            <div class="text-xs text-gray-700 space-y-1">
                                <div>
                                    <span class="font-semibold">KBK Cocok:</span>
                                    <?= !empty($d['matched_kbk']) ? e(implode(', ', $d['matched_kbk'])) : '<span class="text-gray-400">Belum ada kecocokan langsung KBK lomba</span>' ?>
                                </div>
                                <div class="text-gray-500">
                                    <span class="font-semibold text-gray-700">Seluruh Keahlian:</span>
                                    <?= !empty($d['all_kbk']) ? e(implode('; ', $d['all_kbk'])) : '-' ?>
                                </div>
                                <div class="flex flex-wrap gap-3 pt-1 text-[11px] text-gray-600 tabular-nums">
                                    <span>Skor KBK: <strong><?= (int)$d['skor_kbk'] ?></strong></span>
                                    <span>&bull; Penelitian (<?= (int)$d['jml_penelitian'] ?>): <strong>+<?= (int)$d['skor_penelitian'] ?></strong></span>
                                    <span>&bull; Pengabdian (<?= (int)$d['jml_pengabdian'] ?>): <strong>+<?= (int)$d['skor_pengabdian'] ?></strong></span>
                                    <span>&bull; Bimbingan Lampau (<?= (int)$d['jml_lampau'] ?>): <strong>+<?= (int)$d['skor_lampau'] ?></strong></span>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 space-y-2 lg:min-w-[13rem]">
                            <?php if ($isPenuh): ?>
                                <button type="button" disabled
                                        class="w-full inline-flex items-center justify-center rounded-lg bg-gray-300 text-white font-semibold text-sm px-5 py-2.5 cursor-not-allowed">
                                    Kuota Penuh
                                </button>
                            <?php else: ?>
                                <form method="POST" action="<?= e(base_url('mahasiswa/pilih_pembimbing.php')) ?>"
                                      onsubmit="return confirm('Ajukan <?= e($d['nama_dosen_lengkap']) ?> sebagai dosen pembimbing? Batas respon otomatis 3x24 jam.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="request_dosen">
                                    <input type="hidden" name="id_tim" value="<?= (int)$activeTeam['id_tim'] ?>">
                                    <input type="hidden" name="nidn" value="<?= e($d['nidn']) ?>">
                                    <button type="submit"
                                            <?= $hasActiveOrApproved ? 'disabled' : '' ?>
                                            class="w-full inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] disabled:bg-gray-300 disabled:cursor-not-allowed text-white font-semibold text-sm px-5 py-2.5 transition-colors">
                                        Request Pembimbing
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($waUrl !== ''): ?>
                                <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener"
                                   class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold text-xs px-4 py-2 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>
                                    </svg>
                                    Chat WhatsApp
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
