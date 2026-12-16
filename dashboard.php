<?php

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/rekomendasi_helper.php';

/** @var PDO $pdo */
/** @var array $user */
/** @var array|null $taAktif */

$role    = $user['role'];
$idTa    = $taAktif['id_ta'] ?? 0;

$stats = [];
$rowsPrimary = [];
$rowsSecondary = [];
$teamDetailMap = [];

if ($role === 'Mahasiswa') {
    $nim = $user['id'];

    // 1. Tim aktif mahasiswa (status_tim != 'Selesai')
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT t.id_tim)
        FROM anggota_tim_lomba atl
        INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
        WHERE atl.nim = :nim AND t.status_tim <> 'Selesai'
    ");
    $stmt->execute([':nim' => $nim]);
    $timAktif = (int)$stmt->fetchColumn();

    // 2. Pengajuan pembimbing menunggu / butuh pengajuan ulang
    $stmt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN pp.status_pengajuan = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN pp.status_pengajuan IN ('Ditolak', 'Kadaluarsa')
                     AND NOT EXISTS (
                         SELECT 1 FROM pengajuan_pembimbing pp2
                         WHERE pp2.id_tim = pp.id_tim
                           AND pp2.status_pengajuan IN ('Menunggu', 'Disetujui')
                     ) THEN 1 ELSE 0 END) AS perlu_ulang
        FROM pengajuan_pembimbing pp
        INNER JOIN anggota_tim_lomba atl ON atl.id_tim = pp.id_tim
        WHERE atl.nim = :nim
    ");
    $stmt->execute([':nim' => $nim]);
    $pengajuanStat = $stmt->fetch() ?: ['menunggu' => 0, 'perlu_ulang' => 0];

    // 3. Total prestasi menang
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT lhl.id_laporan)
        FROM anggota_tim_lomba atl
        INNER JOIN laporan_hasil_lomba lhl ON lhl.id_tim = atl.id_tim
        WHERE atl.nim = :nim AND lhl.status_menang = 1
    ");
    $stmt->execute([':nim' => $nim]);
    $totalMenang = (int)$stmt->fetchColumn();

    $stats = [
        [
            'label'    => 'Tim Kompetisi Aktif',
            'value'    => $timAktif,
            'note'     => 'Sedang berjalan (belum selesai)',
            'accent'   => 'border-t-[#E10000]',
            'grad'     => 'from-red-50/60 via-white to-white',
            'iconBg'   => 'bg-[#E10000]/10 text-[#E10000]',
            'pillBg'   => 'bg-red-50 text-[#B90000] border-red-100',
            'iconPath' => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />',
        ],
        [
            'label'    => 'Pengajuan Pembimbing',
            'value'    => (int)($pengajuanStat['menunggu'] ?? 0),
            'note'     => ((int)($pengajuanStat['perlu_ulang'] ?? 0)) . ' tim perlu ajukan ulang',
            'accent'   => 'border-t-[#FFCC00]',
            'grad'     => 'from-amber-50/70 via-white to-white',
            'iconBg'   => 'bg-[#FFCC00]/25 text-amber-900',
            'pillBg'   => 'bg-amber-50 text-amber-900 border-amber-200',
            'iconPath' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />',
        ],
        [
            'label'    => 'Capaian Juara / Menang',
            'value'    => $totalMenang,
            'note'     => 'Tercatat di laporan pasca-lomba',
            'accent'   => 'border-t-[#000000]',
            'grad'     => 'from-slate-100/80 via-white to-white',
            'iconBg'   => 'bg-[#000000] text-[#FFCC00]',
            'pillBg'   => 'bg-slate-100 text-slate-800 border-slate-200',
            'iconPath' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0" />',
        ],
    ];

    // Daftar tim mahasiswa
    $stmt = $pdo->prepare("
        SELECT
            t.id_tim,
            t.nama_tim,
            t.status_tim,
            t.tanggal_daftar,
            atl.peran_anggota,
            il.nama_lomba,
            tl.nama_tingkat,
            (
                SELECT CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, ''))
                FROM pengajuan_pembimbing pp
                INNER JOIN dosen d ON d.nidn = pp.nidn
                WHERE pp.id_tim = t.id_tim AND pp.status_pengajuan = 'Disetujui'
                ORDER BY pp.id_pengajuan DESC LIMIT 1
            ) AS nama_pembimbing,
            (
                SELECT pp.status_pengajuan
                FROM pengajuan_pembimbing pp
                WHERE pp.id_tim = t.id_tim
                ORDER BY pp.id_pengajuan DESC LIMIT 1
            ) AS status_pembimbing_terakhir
        FROM anggota_tim_lomba atl
        INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
        WHERE atl.nim = :nim
        ORDER BY t.tanggal_daftar DESC, t.id_tim DESC
        LIMIT 8
    ");
    $stmt->execute([':nim' => $nim]);
    $rowsPrimary = $stmt->fetchAll();

    // Query seluruh anggota (Ketua & Anggota) untuk setiap tim — dipakai pada modal detail
    $anggotaPerTim = [];
    if (!empty($rowsPrimary)) {
        $idTimList    = array_map(static fn($r) => (int)$r['id_tim'], $rowsPrimary);
        $placeholders = implode(',', array_fill(0, count($idTimList), '?'));
        $stmtA = $pdo->prepare("
            SELECT atl.id_tim, atl.nim, atl.peran_anggota,
                   m.nama_depan, m.nama_belakang,
                   COALESCE(p.nama_prodi, m.kode_prodi) AS nama_prodi
            FROM anggota_tim_lomba atl
            INNER JOIN mahasiswa m ON m.nim = atl.nim
            LEFT JOIN prodi p ON p.kode_prodi = m.kode_prodi
            WHERE atl.id_tim IN ($placeholders)
            ORDER BY atl.id_tim ASC, (atl.peran_anggota = 'Ketua') DESC, m.nama_depan ASC
        ");
        $stmtA->execute($idTimList);
        foreach ($stmtA->fetchAll() as $a) {
            $anggotaPerTim[(int)$a['id_tim']][] = $a;
        }
    }

    foreach ($rowsPrimary as $row) {
        $tid = (int)$row['id_tim'];
        $anggota = [];
        $ketua   = '';
        foreach ($anggotaPerTim[$tid] ?? [] as $a) {
            $namaLengkap = trim(($a['nama_depan'] ?? '') . ' ' . ($a['nama_belakang'] ?? ''));
            $anggota[] = [
                'nama'  => $namaLengkap,
                'nim'   => (string)$a['nim'],
                'prodi' => (string)($a['nama_prodi'] ?? '-'),
                'peran' => (string)$a['peran_anggota'],
            ];
            if ($ketua === '' && $a['peran_anggota'] === 'Ketua') {
                $ketua = $namaLengkap;
            }
        }
        if ($ketua === '' && !empty($anggota)) {
            $ketua = $anggota[0]['nama'];
        }

        $tahapanTim = ringkasan_tahapan_tim($pdo, $tid);
        if (!empty($tahapanTim['label'])) {
            $tahapanTim['label'] = str_ireplace('Menunggu Verifikasi Admin', 'Menunggu Verifikasi', (string)$tahapanTim['label']);
        }

        $teamDetailMap[$tid] = [
            'nama_tim'       => (string)$row['nama_tim'],
            'nama_lomba'     => (string)$row['nama_lomba'],
            'nama_tingkat'   => (string)$row['nama_tingkat'],
            'status_tim'     => (string)$row['status_tim'],
            'pembimbing'     => (string)($row['nama_pembimbing'] ?? ''),
            'anggota'        => $anggota,
            'ketua'          => $ketua,
            'jumlah_anggota' => count($anggota),
            'nama_singkat'   => implode(', ', array_map(static fn($x) => $x['nama'], $anggota)),
            'tahapan'        => $tahapanTim,
        ];
    }

} elseif ($role === 'Dosen') {
    $nidn = $user['id'];

    $stmt = $pdo->prepare("
        SELECT COALESCE(kuota_maksimal, 3) AS kuota_maksimal, COALESCE(kuota_terpakai, 0) AS kuota_terpakai
        FROM kuota_bimbingan_dosen
        WHERE nidn = :nidn AND id_ta = :id_ta
        LIMIT 1
    ");
    $stmt->execute([':nidn' => $nidn, ':id_ta' => $idTa]);
    $kuota = $stmt->fetch() ?: ['kuota_maksimal' => 3, 'kuota_terpakai' => 0];
    $sisaKuota = max(0, (int)$kuota['kuota_maksimal'] - (int)$kuota['kuota_terpakai']);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pembimbing WHERE nidn = :nidn AND status_pengajuan = 'Menunggu'");
    $stmt->execute([':nidn' => $nidn]);
    $pengajuanMasuk = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM log_bimbingan WHERE nidn = :nidn AND status_validasi = 'Menunggu'");
    $stmt->execute([':nidn' => $nidn]);
    $logMenunggu = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT t.id_tim)
        FROM pengajuan_pembimbing pp
        INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
        INNER JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
        WHERE pp.nidn = :nidn AND pp.status_pengajuan = 'Disetujui' AND lhl.status_menang = 1
    ");
    $stmt->execute([':nidn' => $nidn]);
    $timMenang = (int)$stmt->fetchColumn();

    $stats = [
        ['label' => 'Kuota Bimbingan Terpakai', 'value' => $kuota['kuota_terpakai'] . ' / ' . $kuota['kuota_maksimal'], 'note' => "Sisa kuota aktif: {$sisaKuota} tim", 'accent' => 'border-t-[#E10000]', 'grad' => 'from-red-50/50 via-white to-white'],
        ['label' => 'Pengajuan Masuk',           'value' => $pengajuanMasuk, 'note' => 'Menunggu respon (batas 3x24 jam)', 'accent' => 'border-t-[#FFCC00]', 'grad' => 'from-amber-50/60 via-white to-white'],
        ['label' => 'Log Bimbingan Pending',     'value' => $logMenunggu,    'note' => 'Menunggu validasi dosen',          'accent' => 'border-t-[#000000]', 'grad' => 'from-slate-100/70 via-white to-white'],
        ['label' => 'Tim Bimbingan Juara',       'value' => $timMenang,      'note' => 'Akumulasi seluruh tahun akademik', 'accent' => 'border-t-[#E10000]', 'grad' => 'from-red-50/50 via-white to-white'],
    ];

    $stmt = $pdo->prepare("
        SELECT
            pp.id_pengajuan,
            pp.waktu_pengajuan,
            pp.batas_waktu_respon,
            pp.status_pengajuan,
            t.nama_tim,
            t.ide_judul_awal,
            il.nama_lomba,
            tl.nama_tingkat
        FROM pengajuan_pembimbing pp
        INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
        WHERE pp.nidn = :nidn
        ORDER BY FIELD(pp.status_pengajuan, 'Menunggu', 'Disetujui', 'Ditolak', 'Kadaluarsa'), pp.waktu_pengajuan DESC
        LIMIT 8
    ");
    $stmt->execute([':nidn' => $nidn]);
    $rowsPrimary = $stmt->fetchAll();

} else {
    // Role: Admin Prodi
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tim_lomba WHERE id_ta = :id_ta");
    $stmt->execute([':id_ta' => $idTa]);
    $totalTimTa = (int)$stmt->fetchColumn();

    $lombaMandiriPending = (int)$pdo->query("SELECT COUNT(*) FROM info_lomba WHERE sumber_info = 'Mandiri Mahasiswa' AND estimasi_poin_siak IS NULL")->fetchColumn();
    $laporanPending      = (int)$pdo->query("SELECT COUNT(*) FROM laporan_hasil_lomba WHERE status_verifikasi_admin = 'Menunggu'")->fetchColumn();

    $suratPending = (int)$pdo->query("SELECT COUNT(*) FROM surat_dispensasi WHERE status_surat IN ('Diajukan', 'Diproses')")->fetchColumn()
                  + (int)$pdo->query("SELECT COUNT(*) FROM surat_tugas WHERE status_verifikasi = 'Diajukan'")->fetchColumn();

    $danaPending = (float)$pdo->query("
        SELECT
            COALESCE((SELECT SUM(total_diajukan) FROM klaim_reimbursement WHERE status_pencairan IN ('Diajukan', 'Disetujui')), 0)
            + COALESCE((SELECT SUM(nominal_apresiasi) FROM pencairan_apresiasi WHERE status_transfer = 'Diproses'), 0)
    ")->fetchColumn();

    $stats = [
        ['label' => 'Tim Lomba (TA Aktif)',      'value' => $totalTimTa,                            'note' => 'Terdaftar pada semester berjalan',             'accent' => 'border-t-[#E10000]', 'grad' => 'from-red-50/50 via-white to-white'],
        ['label' => 'Antrean Verifikasi',        'value' => $lombaMandiriPending + $laporanPending, 'note' => "{$lombaMandiriPending} lomba mandiri & {$laporanPending} laporan", 'accent' => 'border-t-[#FFCC00]', 'grad' => 'from-amber-50/60 via-white to-white'],
        ['label' => 'Permohonan Surat Pending',  'value' => $suratPending,                          'note' => 'Surat dispensasi & surat tugas',               'accent' => 'border-t-[#000000]', 'grad' => 'from-slate-100/70 via-white to-white'],
        ['label' => 'Dana Menunggu Pencairan',   'value' => format_rupiah($danaPending),            'note' => 'Total reimburse & apresiasi diproses',         'accent' => 'border-t-[#FFCC00]', 'grad' => 'from-amber-50/60 via-white to-white'],
    ];

    $rowsPrimary = $pdo->query("
        SELECT nama_lomba, penyelenggara, nama_tingkat, sumber_info, jumlah_tim_mendaftar, jumlah_kemenangan, persentase_kemenangan
        FROM v_track_record_lomba
        ORDER BY jumlah_tim_mendaftar DESC, jumlah_kemenangan DESC
        LIMIT 5
    ")->fetchAll();
}
?>

<!-- Ringkasan Identitas & Status Cepat -->
<section class="relative overflow-hidden bg-gradient-to-r from-white via-white to-slate-50 border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-start gap-4">
        <div class="hidden sm:flex flex-col w-1.5 self-stretch rounded-full overflow-hidden shrink-0">
            <div class="h-2/3 bg-[#E10000]"></div>
            <div class="h-1/3 bg-[#FFCC00]"></div>
        </div>
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-lg sm:text-xl font-bold text-gray-900">Selamat datang, <?= e($user['nama']) ?></h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] !text-[#000000] border border-amber-400">
                    <?= e($role) ?>
                </span>
            </div>
            <p class="text-sm text-gray-600 mt-1">
                <?php if ($role === 'Mahasiswa'): ?>
                    Program Studi <?= e($user['nama_prodi'] ?? 'Pendidikan Ilmu Komputer') ?> &bull; NIM <span class="tabular-nums font-semibold text-gray-800"><?= e($user['id']) ?></span>
                <?php elseif ($role === 'Dosen'): ?>
                    NIDN <span class="tabular-nums font-semibold text-gray-800"><?= e($user['id']) ?></span> &bull; Pantau pengajuan bimbingan (batas respon 3x24 jam) dan validasi log mahasiswa.
                <?php else: ?>
                    <?= e($user['jabatan'] ?? 'Admin Program Studi Pendidikan Ilmu Komputer UPI') ?> &bull; Kelola verifikasi lomba, persuratan, dan laporan agregat.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <?php if ($role === 'Mahasiswa'): ?>
            <a href="<?= e(base_url('mahasiswa/daftar_tim.php')) ?>"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5 shadow-sm transition-all">
                + Daftarkan Tim
            </a>
        <?php elseif ($role === 'Dosen'): ?>
            <a href="<?= e(base_url('dosen/permintaan_bimbingan.php')) ?>"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5 shadow-sm transition-all">
                Lihat Permintaan Bimbingan
            </a>
        <?php else: ?>
            <a href="<?= e(base_url('laporan/index.php')) ?>"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5 shadow-sm transition-all">
                Buka Laporan Agregat
            </a>
        <?php endif; ?>
    </div>
</section>

<?php $gridStatistik = count($stats) === 3 ? 'grid-cols-1 md:grid-cols-3 gap-6' : 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6'; ?>
<section class="grid <?= $gridStatistik ?>">
    <?php foreach ($stats as $card): ?>
        <div class="bg-gradient-to-b <?= e($card['grad'] ?? 'from-slate-50/60 via-white to-white') ?> border border-gray-200 rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all p-6 border-t-4 <?= e($card['accent']) ?> text-center flex flex-col items-center justify-center">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-500"><?= e($card['label']) ?></div>
            <div class="mt-2 text-3xl font-extrabold text-gray-900 tabular-nums tracking-tight"><?= e($card['value']) ?></div>
            <div class="mt-2.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium border <?= e($card['pillBg'] ?? 'bg-gray-50 text-gray-600 border-gray-200') ?>">
                    <?= e($card['note']) ?>
                </span>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<!-- Tabel Ringkasan Aktivitas Role -->
<?php if ($role === 'Mahasiswa'): ?>
    <section class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4 bg-gradient-to-r from-white to-slate-50/70">
            <div>
                <h3 class="text-base font-bold text-gray-900">Tim Saya</h3>
                <p class="text-xs text-gray-500 mt-0.5">Ringkasan status tim, peran anggota, dan dosen pembimbing.</p>
            </div>
            <a href="<?= e(base_url('mahasiswa/pilih_pembimbing.php')) ?>" class="text-xs font-semibold text-[#E10000] hover:text-[#B90000]">
                Cari / Ajukan Pembimbing &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50/90">
                    <tr>
                        <th class="px-5 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-700">Nama Tim</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-700">Kompetisi &amp; Tingkat</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-700">Peran</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-700">Pembimbing</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-700">Tahapan Siklus Tim</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                    <?php if (empty($rowsPrimary)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">
                                Anda belum tergabung dalam tim kompetisi. Mulai dengan mendaftarkan tim baru.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rowsPrimary as $row): ?>
                            <?php
                            $tid     = (int)$row['id_tim'];
                            $meta    = $teamDetailMap[$tid] ?? [];
                            $tahapan = $meta['tahapan'] ?? ['label' => $row['status_tim'], 'badge' => status_badge_class($row['status_tim']), 'mandiri' => false];
                            $ketua   = (string)($meta['ketua'] ?? '');
                            $jmlAng  = (int)($meta['jumlah_anggota'] ?? 0);
                            ?>
                            <tr class="cursor-pointer hover:bg-slate-50/90 transition-colors"
                                onclick="openDetailTim(<?= $tid ?>)"
                                title="Klik untuk melihat detail tim &amp; susunan anggota">
                                <td class="px-5 py-4 align-middle text-left font-semibold text-gray-900">
                                    <?= e($row['nama_tim']) ?>
                                    <div class="text-xs font-normal text-gray-600 mt-1">
                                        <?php if ($ketua !== ''): ?>
                                            <span class="font-medium text-gray-800"><?= e($ketua) ?></span><?php if ($jmlAng > 1): ?> <span class="text-[#E10000] font-semibold">+ <?= $jmlAng - 1 ?> Anggota</span><?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-gray-400">Belum ada anggota</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($meta['nama_singkat'])): ?>
                                        <div class="text-[11px] font-normal text-gray-400 mt-0.5 line-clamp-1" title="<?= e($meta['nama_singkat']) ?>"><?= e($meta['nama_singkat']) ?></div>
                                    <?php endif; ?>
                                    <div class="text-xs font-normal text-gray-500 mt-0.5">Daftar: <?= e(format_tanggal_indonesia($row['tanggal_daftar'])) ?></div>
                                </td>
                                <td class="px-5 py-4 align-middle text-left">
                                    <div class="font-medium text-gray-900"><?= e($row['nama_lomba']) ?></div>
                                    <div class="text-xs text-gray-500 mt-0.5"><?= e($row['nama_tingkat']) ?></div>
                                </td>
                                <td class="px-5 py-4 align-middle text-center">
                                    <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold border <?= $row['peran_anggota'] === 'Ketua' ? 'bg-[#000000] text-[#FFCC00] border-black' : 'bg-slate-100 text-slate-800 border-slate-200' ?>">
                                        <?= e($row['peran_anggota']) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-4 align-middle text-center">
                                    <?php if (!empty($row['nama_pembimbing'])): ?>
                                        <span class="text-gray-900 font-medium"><?= e($row['nama_pembimbing']) ?></span>
                                    <?php elseif (!empty($tahapan['mandiri'])): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-[#000000] text-[#FFCC00] border-neutral-700">
                                            Tanpa Pembimbing (Mandiri)
                                        </span>
                                    <?php elseif (!empty($row['status_pembimbing_terakhir'])): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($row['status_pembimbing_terakhir']) ?>">
                                            <?= e($row['status_pembimbing_terakhir']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">Belum mengajukan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-4 align-middle text-center">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap border <?= e($tahapan['badge']) ?>">
                                            <?= e($tahapan['label']) ?>
                                        </span>
                                        <svg class="w-4 h-4 text-gray-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                                        </svg>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Modal Detail Tim & Susunan Anggota (Ketua & Anggota) -->
    <div id="modalDetailTim"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"
         onclick="if (event.target === this) closeDetailTim()">
        <div class="bg-white rounded-xl shadow-xl border border-gray-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="h-1.5 w-full flex shrink-0">
                <div class="w-2/3 bg-[#E10000]"></div>
                <div class="w-1/3 bg-[#FFCC00]"></div>
            </div>
            <div class="px-5 py-4 border-b border-gray-200 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 id="mdtNamaTim" class="text-base font-bold text-gray-900 truncate">Detail Tim</h3>
                    <p id="mdtLomba" class="text-xs text-gray-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeDetailTim()" class="text-gray-400 hover:text-gray-700 p-1 shrink-0" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span id="mdtStatus" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-slate-100 text-slate-800 border-slate-200"></span>
                    <span id="mdtPembimbing" class="text-gray-600"></span>
                </div>
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Susunan Anggota Tim (Ketua &amp; Anggota)</div>
                    <ul id="mdtDaftarAnggota" class="divide-y divide-gray-100 border border-gray-200 rounded-lg overflow-hidden bg-white"></ul>
                </div>
            </div>
            <div class="px-5 py-4 border-t border-gray-200 flex justify-end">
                <a id="mdtLinkTim" href="#"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                    Buka Halaman Detail Tim &rarr;
                </a>
            </div>
        </div>
    </div>

    <script>
    const DETAIL_TIM = <?= json_encode($teamDetailMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const BASE_SIMKM = <?= json_encode(base_url(''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function badgeKelasStatus(status) {
        const s = String(status || '').toLowerCase().trim();
        if (['disetujui', 'terbit', 'tervalidasi', 'terverifikasi', 'cair', 'terkirim', 'selesai', 'bergabung', 'menang'].includes(s)) {
            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        }
        if (['menunggu', 'diproses', 'diajukan', 'juara', 'rekomendasi terbaik'].includes(s)) {
            return 'bg-[#FFCC00] !text-[#000000] border-amber-400';
        }
        if (['ditolak', 'kadaluarsa', 'revisi', 'kuota penuh', 'nonaktif'].includes(s)) {
            return 'bg-red-50 text-[#B90000] border-red-200';
        }
        if (s === 'rekomendasi admin') {
            return 'bg-[#E10000] text-white border-[#E10000]';
        }
        return 'bg-slate-100 text-slate-800 border-slate-200';
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function openDetailTim(idTim) {
        const data  = DETAIL_TIM[idTim];
        const modal = document.getElementById('modalDetailTim');
        if (!data || !modal) { return; }

        document.getElementById('mdtNamaTim').textContent = data.nama_tim;
        document.getElementById('mdtLomba').textContent   = data.nama_lomba + ' \u2022 ' + data.nama_tingkat;

        const statusEl = document.getElementById('mdtStatus');
        const t = data.tahapan || null;
        statusEl.textContent = t ? t.label : data.status_tim;
        statusEl.className   = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ' + (t ? t.badge : badgeKelasStatus(data.status_tim));

        const infoPemb = (t && t.mandiri)
            ? 'Pembimbing: Tanpa Pembimbing (Mandiri)'
            : (data.pembimbing ? ('Pembimbing: ' + data.pembimbing) : 'Pembimbing: Belum ada');
        document.getElementById('mdtPembimbing').textContent = infoPemb;

        const ul = document.getElementById('mdtDaftarAnggota');
        ul.innerHTML = '';
        if (!data.anggota || data.anggota.length === 0) {
            ul.innerHTML = '<li class="px-4 py-4 text-center text-xs text-gray-500">Belum ada anggota tercatat.</li>';
        } else {
            data.anggota.forEach(function (a) {
                const badge = (a.peran === 'Ketua')
                    ? 'bg-[#000000] text-[#FFCC00] font-bold border-black'
                    : 'bg-slate-100 text-slate-800 border-slate-200';
                const li = document.createElement('li');
                li.className = 'px-4 py-3 flex flex-wrap items-center justify-between gap-2';
                li.innerHTML =
                    '<div class="min-w-0">' +
                        '<div class="text-sm font-semibold text-gray-900 truncate">' + escapeHtml(a.nama) + '</div>' +
                        '<div class="text-xs text-gray-500">NIM ' + escapeHtml(a.nim) + ' &bull; ' + escapeHtml(a.prodi) + '</div>' +
                    '</div>' +
                    '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ' + badge + '">' + escapeHtml(a.peran) + '</span>';
                ul.appendChild(li);
            });
        }

        document.getElementById('mdtLinkTim').setAttribute('href', BASE_SIMKM + 'mahasiswa/tim_saya.php?id_tim=' + encodeURIComponent(idTim));

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDetailTim() {
        const modal = document.getElementById('modalDetailTim');
        if (!modal) { return; }
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { closeDetailTim(); }
    });
    </script>

<?php elseif ($role === 'Dosen'): ?>
    <section class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Pengajuan Pembimbing Terbaru</h3>
                <p class="text-xs text-gray-500 mt-0.5">Pengajuan berstatus Menunggu memiliki batas waktu respon otomatis 3x24 jam.</p>
            </div>
            <a href="<?= e(base_url('dosen/permintaan_bimbingan.php')) ?>" class="text-xs font-semibold text-[#E10000] hover:text-[#B90000]">
                Kelola Permintaan &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tim &amp; Ide Judul</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Kompetisi</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Batas Respon</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                    <?php if (empty($rowsPrimary)): ?>
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">
                                Belum ada pengajuan pembimbing untuk akun Anda.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rowsPrimary as $row): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3.5 align-middle">
                                    <div class="font-semibold text-gray-900"><?= e($row['nama_tim']) ?></div>
                                    <div class="text-xs text-gray-500 mt-0.5 line-clamp-1"><?= e($row['ide_judul_awal']) ?></div>
                                </td>
                                <td class="px-4 py-3.5 align-middle">
                                    <div class="font-medium text-gray-900"><?= e($row['nama_lomba']) ?></div>
                                    <div class="text-xs text-gray-500 mt-0.5"><?= e($row['nama_tingkat']) ?></div>
                                </td>
                                <td class="px-4 py-3.5 align-middle tabular-nums text-xs text-gray-700">
                                    <?= e(format_tanggal_indonesia($row['batas_waktu_respon'], true)) ?>
                                </td>
                                <td class="px-4 py-3.5 align-middle">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($row['status_pengajuan']) ?>">
                                        <?= e($row['status_pengajuan']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php else: ?>
    <section class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Top 5 Track Record Lomba Terpopuler</h3>
                <p class="text-xs text-gray-500 mt-0.5">Agregasi langsung dari view <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">v_track_record_lomba</code>.</p>
            </div>
            <a href="<?= e(base_url('laporan/index.php')) ?>" class="text-xs font-semibold text-[#E10000] hover:text-[#B90000]">
                Lihat 3 Laporan Lengkap &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Nama Kompetisi</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tingkat &amp; Sumber</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Total Tim</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Menang</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Win Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                    <?php if (empty($rowsPrimary)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">
                                Belum ada data kompetisi yang tercatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rowsPrimary as $row): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3.5 align-middle">
                                    <div class="font-semibold text-gray-900"><?= e($row['nama_lomba']) ?></div>
                                    <div class="text-xs text-gray-500 mt-0.5"><?= e($row['penyelenggara']) ?></div>
                                </td>
                                <td class="px-4 py-3.5 align-middle">
                                    <span class="text-xs font-medium text-gray-700"><?= e($row['nama_tingkat']) ?></span>
                                    <div class="mt-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border <?= status_badge_class($row['sumber_info']) ?>">
                                            <?= e($row['sumber_info']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-middle text-right font-semibold tabular-nums"><?= (int)$row['jumlah_tim_mendaftar'] ?></td>
                                <td class="px-4 py-3.5 align-middle text-right font-semibold tabular-nums text-emerald-700"><?= (int)$row['jumlah_kemenangan'] ?></td>
                                <td class="px-4 py-3.5 align-middle text-right tabular-nums">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] !text-[#000000]">
                                        <?= number_format((float)$row['persentase_kemenangan'], 1) ?>%
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>