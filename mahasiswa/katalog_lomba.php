<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Mahasiswa']);

$tingkatList = $pdo->query("SELECT id_tingkat, nama_tingkat FROM tingkat_lomba ORDER BY id_tingkat ASC")->fetchAll();

$search        = trim($_GET['q'] ?? '');
$filterTingkat = (int)($_GET['id_tingkat'] ?? 0);

$where  = ["v.sumber_info <> 'Mandiri Mahasiswa'"];
$params = [];
if ($search !== '') {
    $where[] = '(v.nama_lomba LIKE :q1 OR v.penyelenggara LIKE :q2)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($filterTingkat > 0) {
    $where[] = 'v.id_tingkat = :id_tingkat';
    $params[':id_tingkat'] = $filterTingkat;
}

$sql = "
    SELECT
        v.*,
        il.tautan_info,
        (SELECT GROUP_CONCAT(kl.nama_kategori SEPARATOR ', ')
         FROM kategori_info_lomba kil
         INNER JOIN kategori_lomba kl ON kl.id_kategori = kil.id_kategori
         WHERE kil.id_lomba = v.id_lomba) AS daftar_kategori,
        (SELECT GROUP_CONCAT(bk.nama_kbk SEPARATOR ', ')
         FROM relevansi_lomba_kbk rlk
         INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = rlk.id_kbk
         WHERE rlk.id_lomba = v.id_lomba) AS daftar_kbk
    FROM v_track_record_lomba v
    INNER JOIN info_lomba il ON il.id_lomba = v.id_lomba
    " . (!empty($where) ? 'WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY (v.sumber_info = 'Rekomendasi Admin') DESC, v.jumlah_tim_mendaftar DESC, v.tanggal_selesai DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$katalog = $stmt->fetchAll();

// --- Data Podium Track Record ---
$chartFavorit           = null;
$chartUnggulan          = null;
$chartKemenanganLainnya = 0;
$chartPendaftarLainnya  = 0;
$totalKemenangan        = 0;
$totalPendaftar         = 0;

foreach ($katalog as $r) {
    $totalKemenangan += (int)$r['jumlah_kemenangan'];
    $totalPendaftar  += (int)$r['jumlah_tim_mendaftar'];
}

$winRateGlobal = $totalPendaftar > 0 ? round(($totalKemenangan / $totalPendaftar) * 100) : 0;

if (!empty($katalog)) {
    // 1. Kompetisi Terfavorit = jumlah pendaftar (tim) terbanyak.
    $idxFav = 0;
    foreach ($katalog as $i => $r) {
        if ((int)$r['jumlah_tim_mendaftar'] > (int)$katalog[$idxFav]['jumlah_tim_mendaftar']) {
            $idxFav = $i;
        }
    }
    $chartFavorit = $katalog[$idxFav];

    // 2. Kompetisi Unggulan Prestasi = total kemenangan terbanyak di luar lomba terfavorit.
    $idxUng = null;
    foreach ($katalog as $i => $r) {
        if ($i === $idxFav) {
            continue;
        }
        if ($idxUng === null || (int)$r['jumlah_kemenangan'] > (int)$katalog[$idxUng]['jumlah_kemenangan']) {
            $idxUng = $i;
        }
    }
    if ($idxUng !== null) {
        $chartUnggulan = $katalog[$idxUng];
    }

    // 3. Kompetisi Lainnya = agregat sisa kemenangan & pendaftar di luar dua lomba teratas.
    foreach ($katalog as $i => $r) {
        if ($i === $idxFav || $i === $idxUng) {
            continue;
        }
        $chartKemenanganLainnya += (int)$r['jumlah_kemenangan'];
        $chartPendaftarLainnya  += (int)$r['jumlah_tim_mendaftar'];
    }
}

$pageTitle  = 'Katalog Lomba';
$activeMenu = 'katalog_lomba';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter & Aksi Cepat -->
<section class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
    <form method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
        <div class="relative flex-1 min-w-0">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama kompetisi atau penyelenggara..."
                   class="w-full rounded-xl border border-gray-300 bg-white pl-3.5 pr-9 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            <?php if ($search !== '' || $filterTingkat > 0): ?>
                <a href="<?= e(base_url('mahasiswa/katalog_lomba.php')) ?>"
                   title="Reset pencarian"
                   class="absolute inset-y-0 right-2.5 flex items-center text-xs font-bold text-gray-400 hover:text-[#E10000]">
                    &times;
                </a>
            <?php endif; ?>
        </div>
        <select name="id_tingkat" class="w-full sm:w-44 rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-[#E10000] focus:outline-none">
            <option value="">Semua Tingkat</option>
            <?php foreach ($tingkatList as $t): ?>
                <option value="<?= (int)$t['id_tingkat'] ?>" <?= $filterTingkat === (int)$t['id_tingkat'] ? 'selected' : '' ?>>
                    <?= e($t['nama_tingkat']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="rounded-xl bg-[#111827] hover:bg-black text-white text-sm font-semibold px-5 py-2.5 transition-colors shrink-0">
            Cari Lomba
        </button>
    </form>

    <a href="<?= e(base_url('mahasiswa/daftar_tim.php?mandiri=1')) ?>"
       class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#FFCC00] hover:bg-amber-400 text-[#000000] font-bold text-sm px-5 py-2.5 shadow-sm transition-colors shrink-0">
        + Ajukan Lomba
    </a>
</section>

<!-- Panggung Podium Track Record & Banner Sorotan -->
<?php if ($chartFavorit !== null): ?>
    <?php
    $podium1   = $chartUnggulan ?? $chartFavorit;
    $p1Tim     = (int)$podium1['jumlah_tim_mendaftar'];
    $p1Menang  = (int)$podium1['jumlah_kemenangan'];
    $p1Rate    = $p1Tim > 0 ? round(($p1Menang / $p1Tim) * 100) : 0;

    $p2Tim     = (int)$chartFavorit['jumlah_tim_mendaftar'];
    $p2Menang  = (int)$chartFavorit['jumlah_kemenangan'];
    $p2Rate    = $p2Tim > 0 ? round(($p2Menang / $p2Tim) * 100) : 0;

    $p3Menang  = (int)$chartKemenanganLainnya;
    $p3Tim     = (int)$chartPendaftarLainnya;
    ?>
    <section class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <!-- Strip Identitas UPI -->
        <div class="h-1.5 w-full flex">
            <div class="w-2/3 bg-[#E10000]"></div>
            <div class="w-1/3 bg-[#FFCC00]"></div>
        </div>

        <div class="p-5 sm:p-6 space-y-6">
            <!-- Header Judul & Metrik Agregat -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base sm:text-lg font-bold text-gray-900">Track Record Prestasi</h3>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-red-50 text-[#E10000] border border-red-100">
                            Hall of Fame
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        Peringkat kompetisi berdasarkan capaian gelar juara terbanyak, minat pendaftar tertinggi, dan agregat kompetisi lainnya.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#000000] text-white text-xs font-semibold">
                        <span class="text-gray-300">Total Juara:</span>
                        <span class="font-extrabold text-[#FFCC00] tabular-nums"><?= (int)$totalKemenangan ?> Kemenangan</span>
                    </div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 text-gray-800 border border-gray-200 text-xs font-semibold">
                        <span class="text-gray-500">Win Rate Prodi:</span>
                        <span class="font-extrabold text-emerald-700 tabular-nums"><?= $winRateGlobal ?>%</span>
                    </div>
                </div>
            </div>

            <!-- PANGGUNG PODIUM FULL KIRI - KANAN (2nd Kiri | 1st Tengah | 3rd Kanan) -->
            <div class="relative rounded-2xl overflow-hidden bg-gradient-to-b from-[#171717] via-[#0d0d0d] to-[#000000] border border-neutral-800 pt-7 px-4 sm:px-8 pb-0">
                <!-- Sorotan Cahaya (Spotlight) untuk Juara 1 di Tengah -->
                <div class="hidden md:block pointer-events-none absolute inset-y-0 left-1/2 -translate-x-1/2 w-1/3 bg-gradient-to-b from-[#FFCC00]/20 via-[#FFCC00]/5 to-transparent"></div>

                <!-- Grid 3 Kolom Podium Sejajar Bawah (items-end) -->
                <div class="relative z-10 grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 items-end max-w-5xl mx-auto">

                    <!-- KIRI: 2nd (Kompetisi Terfavorit) -->
                    <div class="order-2 md:order-1 flex flex-col items-center">
                        <!-- Kartu Nama Lomba di Atas Podium -->
                        <div class="w-full mb-3 bg-white rounded-xl p-3.5 shadow-lg border-t-4 border-[#E10000] text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-red-50 text-[#E10000] border border-red-200">
                                Kompetisi Terfavorit
                            </span>
                            <div class="mt-1.5 text-xs sm:text-sm font-bold text-gray-900 leading-snug line-clamp-2" title="<?= e($chartFavorit['nama_lomba']) ?>">
                                <?= e($chartFavorit['nama_lomba']) ?>
                            </div>
                            <div class="mt-1.5 text-[11px] text-gray-600 tabular-nums">
                                <strong class="text-gray-900"><?= $p2Tim ?> tim</strong> &bull;
                                <strong class="text-[#E10000]"><?= $p2Menang ?> menang</strong>
                                <span class="text-gray-400">(<?= $p2Rate ?>%)</span>
                            </div>
                        </div>

                        <!-- Balok Podium 2nd (Tinggi Sedang) -->
                        <div class="w-full h-28 sm:h-32 rounded-t-2xl bg-gradient-to-b from-[#E10000] to-[#990000] border-t-2 border-red-400/60 shadow-inner flex flex-col items-center justify-center text-white px-3">
                            <span class="text-2xl sm:text-3xl font-black italic tracking-tight drop-shadow">2nd</span>
                            <span class="text-[11px] font-semibold uppercase tracking-widest text-red-100 mt-0.5"><?= $p2Menang ?> Kemenangan</span>
                        </div>
                    </div>

                    <!-- TENGAH: 1st (Kompetisi Unggulan Prestasi — Paling Tinggi) -->
                    <div class="order-1 md:order-2 flex flex-col items-center">
                        <!-- Kartu Nama Lomba di Atas Podium -->
                        <div class="w-full mb-3 bg-white rounded-xl p-4 shadow-xl border-t-4 border-[#FFCC00] ring-2 ring-[#FFCC00]/50 text-center">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-[#FFCC00] text-[#000000]">
                                &#9733; Unggulan Prestasi
                            </span>
                            <div class="mt-1.5 text-sm sm:text-base font-extrabold text-gray-900 leading-snug line-clamp-2" title="<?= e($podium1['nama_lomba']) ?>">
                                <?= e($podium1['nama_lomba']) ?>
                            </div>
                            <div class="mt-1.5 text-xs text-gray-600 tabular-nums">
                                <strong class="text-gray-900"><?= $p1Tim ?> tim</strong> &bull;
                                <strong class="text-amber-700"><?= $p1Menang ?> menang</strong>
                                <span class="font-bold text-emerald-700">(Win Rate <?= $p1Rate ?>%)</span>
                            </div>
                        </div>

                        <!-- Balok Podium 1st (Paling Tinggi) -->
                        <div class="w-full h-36 sm:h-44 rounded-t-2xl bg-gradient-to-b from-[#FFCC00] via-amber-400 to-amber-500 border-t-2 border-yellow-200 shadow-2xl flex flex-col items-center justify-center text-[#000000] px-3">
                            <span class="text-3xl sm:text-4xl font-black italic tracking-tight">1st</span>
                            <span class="text-xs font-extrabold uppercase tracking-widest text-neutral-900 mt-1"><?= $p1Menang ?> Kemenangan</span>
                        </div>
                    </div>

                    <!-- KANAN: 3rd (Kompetisi Lainnya) -->
                    <div class="order-3 flex flex-col items-center">
                        <!-- Kartu Nama Lomba di Atas Podium -->
                        <div class="w-full mb-3 bg-white rounded-xl p-3.5 shadow-lg border-t-4 border-neutral-600 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300">
                                Kompetisi Lainnya
                            </span>
                            <div class="mt-1.5 text-xs sm:text-sm font-bold text-gray-900 leading-snug">
                                Agregat Lomba Lain
                            </div>
                            <div class="mt-1.5 text-[11px] text-gray-600 tabular-nums">
                                <?php if ($p3Tim > 0): ?>
                                    <strong class="text-gray-900"><?= $p3Tim ?> tim</strong> &bull;
                                <?php endif; ?>
                                <strong class="text-gray-900"><?= $p3Menang ?> kemenangan</strong> di luar 2 teratas
                            </div>
                        </div>

                        <!-- Balok Podium 3rd (Tingkat Ketiga) -->
                        <div class="w-full h-20 sm:h-24 rounded-t-2xl bg-gradient-to-b from-neutral-700 to-neutral-900 border-t-2 border-neutral-500/60 shadow-inner flex flex-col items-center justify-center text-white px-3">
                            <span class="text-xl sm:text-2xl font-black italic tracking-tight text-gray-200">3rd</span>
                            <span class="text-[11px] font-semibold uppercase tracking-widest text-gray-300 mt-0.5"><?= $p3Menang ?> Kemenangan</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Grid Katalog Lomba -->
<?php if (empty($katalog)): ?>
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-10 text-center text-sm text-gray-500">
        Tidak ditemukan kompetisi yang cocok dengan filter pencarian Anda.
    </div>
<?php else: ?>
    <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($katalog as $item): ?>
            <?php
            $jmlTim    = (int)$item['jumlah_tim_mendaftar'];
            $jmlMenang = (int)$item['jumlah_kemenangan'];
            $winRate   = (float)$item['persentase_kemenangan'];
            $winRateClamped = max(0, min(100, (int)round($winRate)));
            $isPopuler = $jmlTim >= 3;
            $isSeringMenang = ($jmlMenang >= 2) || ($jmlMenang >= 1 && $winRate >= 50.0);
            ?>
            <article class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6 flex flex-col justify-between gap-4 hover:border-gray-300 hover:shadow-md transition-all">
                <div class="space-y-3.5">
                    <!-- Badges Bar -->
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($item['sumber_info']) ?>">
                            <?= e($item['sumber_info']) ?>
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">
                            <?= e($item['nama_tingkat']) ?>
                        </span>
                        <?php if ($isPopuler): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#000000] text-[#FFCC00]">
                                Populer
                            </span>
                        <?php endif; ?>
                        <?php if ($isSeringMenang): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000] border border-amber-400">
                                Unggulan
                            </span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <h3 class="text-base font-bold text-gray-900 leading-snug"><?= e($item['nama_lomba']) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Penyelenggara: <span class="font-medium text-gray-700"><?= e($item['penyelenggara']) ?></span></p>
                    </div>

                    <!-- Detail Poin SIAK & Jadwal -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 border border-gray-100 text-xs">
                        <div>
                            <div class="text-gray-500">Estimasi Poin SIAK</div>
                            <?php if ($item['estimasi_poin_siak'] !== null): ?>
                                <div class="font-bold text-gray-900 text-sm tabular-nums mt-0.5"><?= (int)$item['estimasi_poin_siak'] ?> Poin</div>
                            <?php else: ?>
                                <div class="font-semibold text-amber-800 mt-0.5">Menunggu Verifikasi</div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="text-gray-500">Periode Pelaksanaan</div>
                            <div class="font-semibold text-gray-900 mt-0.5">
                                <?= e(format_tanggal_indonesia($item['tanggal_mulai'])) ?> – <?= e(format_tanggal_indonesia($item['tanggal_selesai'])) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Kategori & KBK -->
                    <div class="space-y-1.5 text-xs text-gray-600">
                        <div><span class="font-semibold text-gray-800">Kategori:</span> <?= e($item['daftar_kategori'] ?? '-') ?></div>
                        <div><span class="font-semibold text-gray-800">KBK Relevan:</span> <?= e($item['daftar_kbk'] ?? 'Belum dipetakan') ?></div>
                    </div>

                    <!-- Mini Track Record Box -->
                    <div class="p-3 rounded-xl border border-gray-200/80 bg-white space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-gray-700">
                                Track Record: <strong class="text-gray-900 tabular-nums"><?= $jmlTim ?></strong> tim &bull; <strong class="text-emerald-700 tabular-nums"><?= $jmlMenang ?></strong> menang
                            </span>
                            <span class="font-extrabold text-gray-900 tabular-nums">
                                Win rate <?= number_format($winRate, 0) ?>%
                            </span>
                        </div>
                        <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full <?= $winRateClamped >= 50 ? 'bg-emerald-600' : 'bg-[#E10000]' ?> rounded-full" style="width: <?= $winRateClamped ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-3.5 border-t border-gray-100 flex items-center justify-between gap-3">
                    <?php if (!empty($item['tautan_info'])): ?>
                        <a href="<?= e($item['tautan_info']) ?>" target="_blank" rel="noopener noreferrer"
                           class="text-xs font-semibold text-gray-600 hover:text-[#E10000] underline">
                            Lihat Info Resmi &nearr;
                        </a>
                    <?php else: ?>
                        <span class="text-xs text-gray-400">Tautan tidak tersedia</span>
                    <?php endif; ?>

                    <a href="<?= e(base_url('mahasiswa/daftar_tim.php?id_lomba=' . (int)$item['id_lomba'])) ?>"
                       class="inline-flex items-center justify-center rounded-xl bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-xs px-4 py-2.5 transition-colors">
                        Daftar &rarr;
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>