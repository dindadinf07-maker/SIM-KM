<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/laporan_helper.php';
require_login();

$taAktif  = get_tahun_akademik_aktif($pdo);
$taList   = $pdo->query("SELECT id_ta, tahun_ajaran, semester, status_aktif FROM tahun_akademik ORDER BY id_ta DESC")->fetchAll();
$idTa     = isset($_GET['id_ta']) ? (int)$_GET['id_ta'] : 0; // 0 = Semua Tahun Akademik
$idTaKuota = (int)($taAktif['id_ta'] ?? ($taList[0]['id_ta'] ?? 0));

$laporanLomba    = get_laporan_track_record_lomba($pdo, $idTa);
$laporanDosen    = get_laporan_kinerja_dosen($pdo, $idTa, $idTaKuota);
$laporanKeuangan = get_laporan_keuangan_ta($pdo, $idTa);

// Export CSV langsung
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $reportType = $_GET['report'] ?? 'lomba';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_simkm_' . $reportType . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM agar terbaca rapi di Excel
    fwrite($out, "\xEF\xBB\xBF");

    if ($reportType === 'dosen') {
        fputcsv($out, ['NIDN', 'Nama Dosen', 'Status', 'Kuota Maksimal', 'Kuota Terpakai', 'Sisa Kuota', 'Tim Dibimbing', 'Prestasi Menang', 'Win Rate (%)']);
        foreach ($laporanDosen as $r) {
            fputcsv($out, [
                $r['nidn'],
                $r['nama_dosen'],
                ((int)$r['status_aktif'] === 1 ? 'Aktif' : 'Nonaktif'),
                $r['kuota_maksimal'],
                $r['kuota_terpakai'],
                $r['sisa_kuota'],
                $r['jumlah_tim_dibimbing'],
                $r['jumlah_prestasi_menang'],
                $r['persentase_kemenangan'],
            ]);
        }
    } elseif ($reportType === 'keuangan') {
        fputcsv($out, ['Tahun Ajaran', 'Semester', 'Tim', 'Tim Menang', 'Total Dana Talangan', 'Reimburse Cair', 'Apresiasi Terkirim', 'Total Tersalurkan']);
        foreach ($laporanKeuangan as $r) {
            fputcsv($out, [
                $r['tahun_ajaran'],
                $r['semester'],
                $r['jumlah_tim'],
                $r['jumlah_tim_menang'],
                $r['total_dana_talangan'],
                $r['total_reimburse_cair'],
                $r['total_apresiasi_terkirim'],
                $r['total_dana_tersalurkan'],
            ]);
        }
    } else {
        fputcsv($out, ['Nama Lomba', 'Penyelenggara', 'Tingkat', 'Sumber Info', 'Total Tim', 'Menang', 'Win Rate (%)']);
        foreach ($laporanLomba as $r) {
            fputcsv($out, [
                $r['nama_lomba'],
                $r['penyelenggara'],
                $r['nama_tingkat'],
                $r['sumber_info'],
                $r['jumlah_tim_mendaftar'],
                $r['jumlah_menang'],
                $r['persentase_kemenangan'],
            ]);
        }
    }
    fclose($out);
    exit;
}

$pageTitle  = 'Laporan Agregat Kompetisi';
$activeMenu = 'laporan_agregat';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
@media print {
    #app-sidebar, #sidebar-backdrop, header, footer, .no-print {
        display: none !important;
    }
    body, main {
        background: #FFFFFF !important;
        padding: 0 !important;
    }
    section {
        box-shadow: none !important;
        break-inside: avoid;
        margin-bottom: 18px;
    }
}
</style>

<!-- Bar Filter & Tombol Cetak / Export -->
<section class="no-print bg-white border border-gray-200 rounded-xl shadow-sm p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <label for="id_ta" class="text-sm font-semibold text-gray-800">Filter Tahun Akademik:</label>
        <select name="id_ta" id="id_ta" onchange="this.form.submit()"
                class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            <option value="0" <?= $idTa === 0 ? 'selected' : '' ?>>Semua Tahun Akademik</option>
            <?php foreach ($taList as $ta): ?>
                <option value="<?= (int)$ta['id_ta'] ?>" <?= $idTa === (int)$ta['id_ta'] ? 'selected' : '' ?>>
                    <?= e($ta['tahun_ajaran']) ?> — <?= e($ta['semester']) ?><?= (int)$ta['status_aktif'] === 1 ? ' (Aktif)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= e(base_url('laporan/index.php?export=csv&report=lomba&id_ta=' . $idTa)) ?>"
           class="px-3 py-2 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-800 hover:bg-gray-50">
            Export CSV Lomba
        </a>
        <a href="<?= e(base_url('laporan/index.php?export=csv&report=dosen&id_ta=' . $idTa)) ?>"
           class="px-3 py-2 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-800 hover:bg-gray-50">
            Export CSV Dosen
        </a>
        <a href="<?= e(base_url('laporan/index.php?export=csv&report=keuangan&id_ta=' . $idTa)) ?>"
           class="px-3 py-2 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-800 hover:bg-gray-50">
            Export CSV Keuangan
        </a>
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-lg text-xs font-semibold bg-[#E10000] hover:bg-[#B90000] text-white transition-colors">
            Cetak / Simpan PDF
        </button>
    </div>
</section>

<!-- Header Khusus Mode Cetak -->
<div class="hidden print:block border-b-2 border-[#E10000] pb-3 mb-4">
    <h1 class="text-lg font-bold text-gray-900">Laporan Agregat SIM-KM — Prodi Pendidikan Ilmu Komputer UPI</h1>
    <p class="text-xs text-gray-600">Dicetak pada: <?= e(format_tanggal_indonesia(date('Y-m-d H:i:s'), true)) ?></p>
</div>

<!-- LAPORAN 1: TRACK RECORD LOMBA PRODI -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h2 class="text-base font-bold text-gray-900">a. Track Record Lomba Prodi Pendidikan Ilmu Komputer</h2>
            <p class="text-xs text-gray-500 mt-0.5">Kompetisi paling banyak diikuti dan paling sering dimenangkan (<code class="bg-gray-100 px-1 rounded">COUNT</code> tim &amp; <code class="bg-gray-100 px-1 rounded">SUM</code> menang).</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Kompetisi &amp; Penyelenggara</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tingkat &amp; Sumber</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Total Tim</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Laporan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Menang</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Win Rate</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php foreach ($laporanLomba as $r): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-gray-900"><?= e($r['nama_lomba']) ?></div>
                            <div class="text-xs text-gray-500"><?= e($r['penyelenggara']) ?></div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-medium text-gray-800"><?= e($r['nama_tingkat']) ?></div>
                            <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border <?= status_badge_class($r['sumber_info']) ?>">
                                <?= e($r['sumber_info']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold tabular-nums"><?= (int)$r['jumlah_tim_mendaftar'] ?></td>
                        <td class="px-4 py-3.5 text-right tabular-nums text-gray-600"><?= (int)$r['jumlah_laporan'] ?></td>
                        <td class="px-4 py-3.5 text-right font-bold text-emerald-700 tabular-nums"><?= (int)$r['jumlah_menang'] ?></td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000]">
                                <?= number_format((float)$r['persentase_kemenangan'], 1) ?>%
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- LAPORAN 2: REKAP KINERJA & KUOTA DOSEN PEMBIMBING -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-base font-bold text-gray-900">b. Rekap Kinerja &amp; Kuota Dosen Pembimbing</h2>
        <p class="text-xs text-gray-500 mt-0.5">Jumlah tim dibimbing, jumlah prestasi menang, dan sisa kuota aktif per dosen.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Dosen Pembimbing</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-center">Kuota Terpakai</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-center">Sisa Kuota</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Tim Dibimbing</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Prestasi Menang</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Win Rate</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php foreach ($laporanDosen as $d): ?>
                    <?php
                    $sisa = (int)$d['sisa_kuota'];
                    $kuotaBadge = ((int)$d['status_aktif'] !== 1)
                        ? 'bg-slate-200 text-slate-800 border-slate-300'
                        : ($sisa <= 0 ? 'bg-[#E10000] text-white border-[#E10000]' : ($sisa === 1 ? 'bg-[#FFCC00] text-[#000000] border-amber-400' : 'bg-emerald-50 text-emerald-800 border-emerald-200'));
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-gray-900"><?= e($d['nama_dosen']) ?></div>
                            <div class="text-xs text-gray-500 tabular-nums">NIDN: <?= e($d['nidn']) ?></div>
                        </td>
                        <td class="px-4 py-3.5 text-center font-semibold tabular-nums">
                            <?= (int)$d['kuota_terpakai'] ?> / <?= (int)$d['kuota_maksimal'] ?>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border tabular-nums <?= $kuotaBadge ?>">
                                <?= ((int)$d['status_aktif'] !== 1) ? 'Nonaktif' : ($sisa <= 0 ? 'Penuh (0)' : "Sisa {$sisa}") ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold tabular-nums"><?= (int)$d['jumlah_tim_dibimbing'] ?></td>
                        <td class="px-4 py-3.5 text-right font-bold text-emerald-700 tabular-nums"><?= (int)$d['jumlah_prestasi_menang'] ?></td>
                        <td class="px-4 py-3.5 text-right font-semibold tabular-nums"><?= number_format((float)$d['persentase_kemenangan'], 1) ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- LAPORAN 3: REKAPITULASI KEUANGAN KOMPETISI PER TAHUN AKADEMIK -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-base font-bold text-gray-900">c. Rekapitulasi Keuangan Kompetisi per Tahun Akademik</h2>
        <p class="text-xs text-gray-500 mt-0.5">Total dana talangan awal, realisasi reimbursement cair, dan dana apresiasi prestasi terkirim.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tahun Akademik</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Tim / Menang</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Total Dana Talangan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Reimbursement Cair</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Apresiasi Terkirim</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Total Tersalurkan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php
                $sumTalangan = 0.0; $sumReim = 0.0; $sumApr = 0.0; $sumTotal = 0.0;
                foreach ($laporanKeuangan as $k):
                    $sumTalangan += (float)$k['total_dana_talangan'];
                    $sumReim     += (float)$k['total_reimburse_cair'];
                    $sumApr      += (float)$k['total_apresiasi_terkirim'];
                    $sumTotal    += (float)$k['total_dana_tersalurkan'];
                ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3.5 font-semibold text-gray-900">
                            <?= e($k['tahun_ajaran']) ?> — <?= e($k['semester']) ?>
                            <?php if ((int)$k['status_aktif'] === 1): ?>
                                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#FFCC00] text-[#000000]">Aktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            <strong><?= (int)$k['jumlah_tim'] ?></strong> tim
                            <span class="text-xs text-emerald-700">(<?= (int)$k['jumlah_tim_menang'] ?> menang)</span>
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            <div class="font-semibold text-gray-900"><?= e(format_rupiah($k['total_dana_talangan'])) ?></div>
                            <div class="text-[11px] text-gray-500">Tim: <?= e(format_rupiah($k['talangan_pribadi'])) ?> | Dosen: <?= e(format_rupiah($k['talangan_dosen'])) ?></div>
                        </td>
                        <td class="px-4 py-3.5 text-right font-semibold text-gray-900 tabular-nums">
                            <?= e(format_rupiah($k['total_reimburse_cair'])) ?>
                            <div class="text-[11px] text-gray-500"><?= (int)$k['jumlah_klaim_reimburse'] ?> klaim</div>
                        </td>
                        <td class="px-4 py-3.5 text-right font-semibold text-gray-900 tabular-nums">
                            <?= e(format_rupiah($k['total_apresiasi_terkirim'])) ?>
                            <div class="text-[11px] text-gray-500"><?= (int)$k['jumlah_apresiasi'] ?> pengajuan</div>
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold text-[#E10000] tabular-nums">
                            <?= e(format_rupiah($k['total_dana_tersalurkan'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-gray-50 border-t-2 border-gray-200 text-sm font-bold text-gray-900">
                <tr>
                    <td colspan="2" class="px-4 py-3 text-right uppercase text-xs tracking-wider text-gray-600">Total Akumulasi</td>
                    <td class="px-4 py-3 text-right tabular-nums"><?= e(format_rupiah($sumTalangan)) ?></td>
                    <td class="px-4 py-3 text-right tabular-nums"><?= e(format_rupiah($sumReim)) ?></td>
                    <td class="px-4 py-3 text-right tabular-nums"><?= e(format_rupiah($sumApr)) ?></td>
                    <td class="px-4 py-3 text-right text-[#E10000] tabular-nums"><?= e(format_rupiah($sumTotal)) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
