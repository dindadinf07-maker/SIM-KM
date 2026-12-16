<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Mahasiswa']);

$user = current_user();
$nim  = $user['id'];

$taAktif = get_tahun_akademik_aktif($pdo);
$idTa    = (int)($taAktif['id_ta'] ?? 0);


$stmtTeams = $pdo->prepare("
    SELECT t.id_tim, t.nama_tim, t.status_tim
    FROM anggota_tim_lomba atl
    INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
    WHERE atl.nim = :nim
    ORDER BY t.id_tim DESC
");
$stmtTeams->execute([':nim' => $nim]);
$myTeams = $stmtTeams->fetchAll();

$ajukanUrl   = base_url('mahasiswa/daftar_tim.php');
$ajukanLabel = 'Daftarkan Tim Terlebih Dahulu';

if (!empty($myTeams)) {
    $ajukanUrl   = base_url('mahasiswa/pilih_pembimbing.php');
    $ajukanLabel = 'Ajukan sebagai Pembimbing';

    $teamIds = array_map(static fn(array $t): int => (int)$t['id_tim'], $myTeams);
    $place   = implode(',', array_fill(0, count($teamIds), '?'));
    $stmtBp  = $pdo->prepare("
        SELECT DISTINCT id_tim
        FROM pengajuan_pembimbing
        WHERE id_tim IN ($place)
          AND status_pengajuan IN ('Menunggu', 'Disetujui')
    ");
    $stmtBp->execute($teamIds);
    $teamsDenganPembimbing = array_map('intval', $stmtBp->fetchAll(PDO::FETCH_COLUMN));

    foreach ($myTeams as $t) {
        if (!in_array((int)$t['id_tim'], $teamsDenganPembimbing, true)) {
            $ajukanUrl = base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . (int)$t['id_tim']);
            break;
        }
    }
}

// --- Ambil seluruh dosen aktif beserta status kuota TA aktif & daftar KBK ---
$stmtDosen = $pdo->prepare("
    SELECT
        d.nidn,
        d.nama_lengkap,
        CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
        d.email,
        d.no_hp,
        COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
        COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
        (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota,
        (
            SELECT GROUP_CONCAT(CONCAT(bk.nama_kbk, ' (', kd.tingkat_fokus, ')') SEPARATOR '; ')
            FROM keahlian_dosen kd
            INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = kd.id_kbk
            WHERE kd.nidn = d.nidn
        ) AS daftar_kbk
    FROM dosen d
    LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta
    WHERE d.status_aktif = 1
    ORDER BY sisa_kuota DESC, d.nama_lengkap ASC
");
$stmtDosen->execute([':id_ta' => $idTa]);
$dosenList = $stmtDosen->fetchAll();

$totalDosen = count($dosenList);
$totalTersedia = 0;
foreach ($dosenList as $dRow) {
    if ((int)$dRow['sisa_kuota'] > 0) {
        $totalTersedia++;
    }
}

$pageTitle  = 'Dosen Pembimbing';
$activeMenu = 'daftar_dosen';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Ringkasan & Pintasan -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div class="min-w-0">
        <h2 class="text-lg font-bold text-gray-900">Direktori Dosen Pembimbing</h2>
        <p class="text-xs text-gray-600 mt-1">
            <?= (int)$totalDosen ?> dosen pembimbing aktif &bull;
            <span class="font-semibold text-emerald-700"><?= (int)$totalTersedia ?> masih tersedia</span>
            <?php if ($taAktif): ?>
                &bull; Tahun Akademik <?= e($taAktif['tahun_ajaran']) ?> (<?= e($taAktif['semester']) ?>)
            <?php endif; ?>
        </p>
    </div>
    <a href="<?= e($ajukanUrl) ?>"
       class="shrink-0 inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5 transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z"/>
        </svg>
        <?= e($ajukanLabel) ?>
    </a>
</section>

<!-- Daftar Dosen -->
<?php if (empty($dosenList)): ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-8 text-center text-sm text-gray-500">
        Belum ada dosen pembimbing aktif pada sistem.
    </div>
<?php else: ?>
    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($dosenList as $d): ?>
            <?php
            $isPenuh = ((int)$d['sisa_kuota'] <= 0);
            $inisial = strtoupper(substr(trim((string)$d['nama_lengkap']), 0, 2));
            $kbkList = array_filter(array_map('trim', explode(';', (string)($d['daftar_kbk'] ?? ''))));
            $waPesan = 'Selamat siang Bapak/Ibu ' . $d['nama_dosen'] . ', saya ' . ($user['nama'] ?? '') . ' (NIM ' . $nim . '), mahasiswa Prodi Pendidikan Ilmu Komputer UPI. Mohon izin berkonsultasi mengenai rencana bimbingan lomba kompetisi mahasiswa. Terima kasih.';
            $waUrl   = wa_chat_link($d['no_hp'] ?? '', $waPesan);
            ?>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 flex flex-col gap-3">
                <!-- Header kartu -->
                <div class="flex items-start gap-3">
                    <div class="w-11 h-11 rounded-full bg-[#E10000] text-white font-bold text-sm flex items-center justify-center shrink-0">
                        <?= e($inisial) ?>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="text-sm font-bold text-gray-900 leading-snug"><?= e($d['nama_dosen']) ?></h4>
                        <p class="text-xs text-gray-500">NIDN: <span class="tabular-nums"><?= e($d['nidn']) ?></span></p>
                    </div>
                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border tabular-nums <?= $isPenuh ? 'bg-red-50 text-[#B90000] border-red-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200' ?>">
                        <?php if ($isPenuh): ?>
                            Penuh <?= (int)$d['kuota_terpakai'] ?>/<?= (int)$d['kuota_maksimal'] ?>
                        <?php else: ?>
                            Tersedia <?= (int)$d['sisa_kuota'] ?>/<?= (int)$d['kuota_maksimal'] ?>
                        <?php endif; ?>
                    </span>
                </div>

                <!-- Kontak -->
                <div class="text-xs space-y-1">
                    <div class="text-gray-600">Email: <a href="mailto:<?= e($d['email']) ?>" class="text-[#E10000] hover:underline"><?= e($d['email']) ?></a></div>
                    <div class="text-gray-600">No. HP: <span class="tabular-nums text-gray-900"><?= e($d['no_hp']) ?></span></div>
                </div>

                <!-- Bidang keahlian / minat riset -->
                <div class="text-xs">
                    <div class="font-semibold text-gray-700 mb-1.5">Bidang Keahlian / Minat Riset</div>
                    <div class="flex flex-wrap gap-1.5">
                        <?php if (!empty($kbkList)): ?>
                            <?php foreach ($kbkList as $kbk): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-gray-700 border border-gray-200">
                                    <?= e($kbk) ?>
                                </span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-gray-400">Belum ada data bidang keahlian.</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Aksi -->
                <div class="mt-auto pt-2 flex flex-wrap items-center gap-2">
                    <?php if ($waUrl !== ''): ?>
                        <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold text-xs px-3.5 py-2 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>
                            </svg>
                            Chat WhatsApp
                        </a>
                    <?php endif; ?>

                    <?php if ($isPenuh): ?>
                        <button type="button" disabled
                                class="flex-1 inline-flex items-center justify-center rounded-lg bg-gray-300 text-white font-semibold text-xs px-4 py-2 cursor-not-allowed">
                            Kuota Penuh
                        </button>
                    <?php else: ?>
                        <a href="<?= e($ajukanUrl) ?>"
                           class="flex-1 inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-xs px-4 py-2 transition-colors">
                            Ajukan sebagai Pembimbing
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
