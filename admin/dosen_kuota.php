<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Admin Prodi']);

$taList  = $pdo->query("SELECT id_ta, tahun_ajaran, semester, status_aktif FROM tahun_akademik ORDER BY id_ta DESC")->fetchAll();
$taAktif = get_tahun_akademik_aktif($pdo);
$idTa    = isset($_GET['id_ta']) ? (int)$_GET['id_ta'] : (int)($taAktif['id_ta'] ?? ($taList[0]['id_ta'] ?? 0));
$kbkList = $pdo->query("SELECT id_kbk, nama_kbk FROM bidang_keahlian_kbk ORDER BY id_kbk ASC")->fetchAll();

// Proses aksi POST: Tambah Dosen Baru, Update Kuota Maksimal, atau Toggle Status Aktif
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('admin/dosen_kuota.php?id_ta=' . $idTa));
    $action = $_POST['action'] ?? '';
    $nidn   = trim($_POST['nidn'] ?? '');

    if ($action === 'add_dosen') {
        $nidnBaru      = preg_replace('/\s+/', '', trim($_POST['nidn'] ?? ''));
        $nipBaru       = trim($_POST['nip'] ?? '');
        $gelarDepan    = trim($_POST['gelar_depan'] ?? '');
        $namaLengkap   = trim($_POST['nama_lengkap'] ?? '');
        $gelarBelakang = trim($_POST['gelar_belakang'] ?? '');
        $emailBaru     = trim($_POST['email'] ?? '');
        $noHpBaru      = trim($_POST['no_hp'] ?? '');
        $passwordRaw   = trim($_POST['password_awal'] ?? '');
        $kuotaAwal     = max(1, min(10, (int)($_POST['kuota_maksimal'] ?? 3)));
        $kbkInput      = is_array($_POST['kbk'] ?? null) ? $_POST['kbk'] : [];

        if ($nidnBaru === '' || $namaLengkap === '' || $emailBaru === '') {
            set_flash('error', 'NIDN, Nama Lengkap, dan Email UPI wajib diisi.');
            header('Location: ' . base_url('admin/dosen_kuota.php?id_ta=' . $idTa));
            exit;
        }
        if (!filter_var($emailBaru, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Format email dosen tidak valid.');
            header('Location: ' . base_url('admin/dosen_kuota.php?id_ta=' . $idTa));
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Cek duplikasi NIDN atau Email
            $stmtCek = $pdo->prepare("SELECT COUNT(*) FROM dosen WHERE nidn = :nidn OR email = :email");
            $stmtCek->execute([':nidn' => $nidnBaru, ':email' => $emailBaru]);
            if ((int)$stmtCek->fetchColumn() > 0) {
                throw new RuntimeException('NIDN atau alamat email sudah terdaftar pada sistem.');
            }

            $passwordFinal = $passwordRaw !== '' ? $passwordRaw : $nidnBaru;
            $passwordHash  = password_hash($passwordFinal, PASSWORD_DEFAULT);

            $stmtIns = $pdo->prepare("
                INSERT INTO dosen (nidn, nip, gelar_depan, nama_lengkap, gelar_belakang, email, no_hp, password_hash, status_aktif)
                VALUES (:nidn, :nip, :gd, :nama, :gb, :email, :hp, :pass, 1)
            ");
            $stmtIns->execute([
                ':nidn'  => $nidnBaru,
                ':nip'   => $nipBaru !== '' ? $nipBaru : null,
                ':gd'    => $gelarDepan !== '' ? $gelarDepan : null,
                ':nama'  => $namaLengkap,
                ':gb'    => $gelarBelakang !== '' ? $gelarBelakang : null,
                ':email' => $emailBaru,
                ':hp'    => $noHpBaru !== '' ? $noHpBaru : null,
                ':pass'  => $passwordHash,
            ]);

            // Set kuota awal pada TA yang sedang dipilih
            if ($idTa > 0) {
                $stmtK = $pdo->prepare("
                    INSERT INTO kuota_bimbingan_dosen (nidn, id_ta, kuota_maksimal, kuota_terpakai)
                    VALUES (:nidn, :id_ta, :kmax, 0)
                ");
                $stmtK->execute([':nidn' => $nidnBaru, ':id_ta' => $idTa, ':kmax' => $kuotaAwal]);
            }

            // Simpan pemetaan KBK awal jika dipilih
            if (!empty($kbkInput)) {
                $stmtKbk = $pdo->prepare("
                    INSERT INTO keahlian_dosen (nidn, id_kbk, tingkat_fokus)
                    VALUES (:nidn, :id_kbk, :fokus)
                ");
                foreach ($kbkInput as $idKbkRaw => $fokusRaw) {
                    $idKbk = (int)$idKbkRaw;
                    $fokus = trim((string)$fokusRaw);
                    if ($idKbk > 0 && in_array($fokus, ['Utama', 'Pendukung'], true)) {
                        $stmtKbk->execute([
                            ':nidn'   => $nidnBaru,
                            ':id_kbk' => $idKbk,
                            ':fokus'  => $fokus,
                        ]);
                    }
                }
            }

            $pdo->commit();
            $namaTampil = trim(implode(' ', array_filter([$gelarDepan, $namaLengkap, $gelarBelakang])));
            set_flash('success', "Dosen baru \"{$namaTampil}\" berhasil ditambahkan (Password awal: {$passwordFinal}).");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', $e->getMessage());
        }
        header('Location: ' . base_url('admin/dosen_kuota.php?id_ta=' . $idTa));
        exit;
    }

    if ($action === 'update_kuota' && $nidn !== '' && $idTa > 0) {
        $kuotaMax = max(1, min(10, (int)($_POST['kuota_maksimal'] ?? 3)));
        try {
            $stmt = $pdo->prepare("
                INSERT INTO kuota_bimbingan_dosen (nidn, id_ta, kuota_maksimal, kuota_terpakai)
                VALUES (:nidn, :id_ta, :kmax, 0)
                ON DUPLICATE KEY UPDATE kuota_maksimal = VALUES(kuota_maksimal)
            ");
            $stmt->execute([':nidn' => $nidn, ':id_ta' => $idTa, ':kmax' => $kuotaMax]);
            set_flash('success', 'Kuota maksimal dosen berhasil diperbarui.');
        } catch (Throwable $e) {
            set_flash('error', 'Gagal memperbarui kuota dosen.');
        }
        header('Location: ' . base_url('admin/dosen_kuota.php?id_ta=' . $idTa));
        exit;
    }

    if ($action === 'toggle_status' && $nidn !== '') {
        $newStatus = (int)($_POST['status_aktif'] ?? 1) === 1 ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE dosen SET status_aktif = :st WHERE nidn = :nidn");
        $stmt->execute([':st' => $newStatus, ':nidn' => $nidn]);
        set_flash('success', 'Status keaktifan dosen berhasil diperbarui.');
        header('Location: ' . base_url('admin/dosen_kuota.php?id_ta=' . $idTa));
        exit;
    }
}

$search       = trim($_GET['q'] ?? '');
$filterStatus = $_GET['status_kuota'] ?? '';

$sql = "
    SELECT
        d.nidn,
        d.nip,
        d.gelar_depan,
        d.nama_lengkap,
        d.gelar_belakang,
        CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
        d.email,
        d.no_hp,
        d.status_aktif,
        COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
        COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
        (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota,
        (
            SELECT GROUP_CONCAT(CONCAT(bk.nama_kbk, ' (', kd.tingkat_fokus, ')') ORDER BY (kd.tingkat_fokus = 'Utama') DESC, bk.id_kbk ASC SEPARATOR '; ')
            FROM keahlian_dosen kd
            INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = kd.id_kbk
            WHERE kd.nidn = d.nidn
        ) AS daftar_kbk,
        (
            SELECT COUNT(DISTINCT pp.id_tim)
            FROM pengajuan_pembimbing pp
            INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
            WHERE pp.nidn = d.nidn
              AND pp.status_pengajuan = 'Disetujui'
              AND t.id_ta = :id_ta_tim
              AND t.status_tim <> 'Selesai'
        ) AS tim_aktif_berjalan
    FROM dosen d
    LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta_kuota
    " . ($search !== '' ? "WHERE (d.nama_lengkap LIKE :q1 OR d.nidn LIKE :q2 OR d.email LIKE :q3)" : '') . "
    ORDER BY d.status_aktif DESC, sisa_kuota DESC, d.nama_lengkap ASC
";

$stmt = $pdo->prepare($sql);
$params = [':id_ta_tim' => $idTa, ':id_ta_kuota' => $idTa];
if ($search !== '') {
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
$stmt->execute($params);
$allDosen = $stmt->fetchAll();

// Ambil data detail KBK terstruktur & riwayat tim bimbingan per dosen (untuk modal Detail Profil Dosen)
$kbkPerDosen = [];
$stmtKbkAll = $pdo->query("
    SELECT kd.nidn, bk.nama_kbk, kd.tingkat_fokus
    FROM keahlian_dosen kd
    INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = kd.id_kbk
    ORDER BY (kd.tingkat_fokus = 'Utama') DESC, bk.id_kbk ASC
");
foreach ($stmtKbkAll->fetchAll() as $rowK) {
    $kbkPerDosen[(string)$rowK['nidn']][] = [
        'nama'  => (string)$rowK['nama_kbk'],
        'fokus' => (string)$rowK['tingkat_fokus'],
    ];
}

$timPerDosen = [];
$stmtTimAll = $pdo->query("
    SELECT
        pp.nidn,
        t.id_tim,
        t.nama_tim,
        t.status_tim,
        il.nama_lomba,
        tl.nama_tingkat,
        ta.tahun_ajaran,
        ta.semester,
        (
            SELECT COUNT(*)
            FROM laporan_hasil_lomba lhl
            WHERE lhl.id_tim = t.id_tim AND lhl.status_menang = 1
        ) AS is_juara,
        (
            SELECT CONCAT(m.nama_depan, ' ', m.nama_belakang)
            FROM anggota_tim_lomba atl
            INNER JOIN mahasiswa m ON m.nim = atl.nim
            WHERE atl.id_tim = t.id_tim AND atl.peran_anggota = 'Ketua'
            LIMIT 1
        ) AS nama_ketua
    FROM pengajuan_pembimbing pp
    INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
    WHERE pp.status_pengajuan = 'Disetujui'
    ORDER BY (t.status_tim <> 'Selesai') DESC, ta.id_ta DESC, t.id_tim DESC
");
foreach ($stmtTimAll->fetchAll() as $rowT) {
    $timPerDosen[(string)$rowT['nidn']][] = [
        'id_tim'       => (int)$rowT['id_tim'],
        'nama_tim'     => (string)$rowT['nama_tim'],
        'status_tim'   => (string)$rowT['status_tim'],
        'nama_lomba'   => (string)$rowT['nama_lomba'],
        'nama_tingkat' => (string)$rowT['nama_tingkat'],
        'ta'           => (string)$rowT['tahun_ajaran'] . ' ' . (string)$rowT['semester'],
        'ketua'        => (string)($rowT['nama_ketua'] ?? '-'),
        'is_juara'     => ((int)$rowT['is_juara'] > 0),
    ];
}

// Hitung ringkasan status kuota & bangun peta JSON detail dosen
$summary = ['tersedia' => 0, 'sisa1' => 0, 'penuh' => 0, 'nonaktif' => 0];
$filteredDosen  = [];
$dosenDetailMap = [];

foreach ($allDosen as $d) {
    $isAktif = ((int)$d['status_aktif'] === 1);
    $sisa    = (int)$d['sisa_kuota'];
    $nidnKey = (string)$d['nidn'];

    if (!$isAktif) {
        $kategoriKuota = 'nonaktif';
        $summary['nonaktif']++;
    } elseif ($sisa <= 0) {
        $kategoriKuota = 'penuh';
        $summary['penuh']++;
    } elseif ($sisa === 1) {
        $kategoriKuota = 'sisa1';
        $summary['sisa1']++;
    } else {
        $kategoriKuota = 'tersedia';
        $summary['tersedia']++;
    }

    $timListDosen = $timPerDosen[$nidnKey] ?? [];
    $totalJuaraDosen = 0;
    foreach ($timListDosen as $tm) {
        if (!empty($tm['is_juara'])) {
            $totalJuaraDosen++;
        }
    }

    $dosenDetailMap[$nidnKey] = [
        'nidn'            => $nidnKey,
        'nip'             => (string)($d['nip'] ?? ''),
        'nama_dosen'      => (string)$d['nama_dosen'],
        'email'           => (string)$d['email'],
        'no_hp'           => (string)($d['no_hp'] ?? ''),
        'status_aktif'    => $isAktif,
        'kuota_terpakai'  => (int)$d['kuota_terpakai'],
        'kuota_maksimal'  => (int)$d['kuota_maksimal'],
        'sisa_kuota'      => $sisa,
        'kbk'             => $kbkPerDosen[$nidnKey] ?? [],
        'tim_list'        => $timListDosen,
        'total_bimbingan' => count($timListDosen),
        'total_juara'     => $totalJuaraDosen,
    ];

    $d['kategori_kuota'] = $kategoriKuota;
    if ($filterStatus === '' || $filterStatus === $kategoriKuota) {
        $filteredDosen[] = $d;
    }
}

$pageTitle  = 'Monitoring Dosen & Kuota';
$activeMenu = 'dosen_kuota';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Kartu Ringkasan Ketersediaan Kuota -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 border-t-4 border-t-[#000000] text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold uppercase tracking-wider text-gray-800">Kuota Tersedia (&ge; 2)</div>
        <div class="mt-2 text-2xl font-bold text-gray-900 tabular-nums"><?= $summary['tersedia'] ?></div>
        <div class="mt-1 text-xs text-gray-400 font-medium">Siap menerima bimbingan</div>
    </div>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 border-t-4 border-t-[#FFCC00] text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold uppercase tracking-wider text-gray-800">Sisa 1 Kuota</div>
        <div class="mt-2 text-2xl font-bold text-gray-900 tabular-nums"><?= $summary['sisa1'] ?></div>
        <div class="mt-1 text-xs text-gray-400 font-medium">Mendekati batas maksimal</div>
    </div>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 border-t-4 border-t-[#E10000] text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold uppercase tracking-wider text-gray-800">Kuota Penuh (0 Sisa)</div>
        <div class="mt-2 text-2xl font-bold text-gray-900 tabular-nums"><?= $summary['penuh'] ?></div>
        <div class="mt-1 text-xs text-gray-400 font-medium">Terfilter dari rekomendasi</div>
    </div>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 border-t-4 border-t-[#000000] text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold uppercase tracking-wider text-gray-800">Dosen Nonaktif / Cuti</div>
        <div class="mt-2 text-2xl font-bold text-gray-900 tabular-nums"><?= $summary['nonaktif'] ?></div>
        <div class="mt-1 text-xs text-gray-400">Tidak aktif membimbing</div>
    </div>
</section>

<!-- Filter & Tabel Monitoring Kuota Dosen -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Status Kuota Pembimbingan Seluruh Dosen</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Klik nama dosen atau tombol <strong>Detail</strong> untuk melihat profil lengkap, kepakaran KBK, dan riwayat tim bimbingan.
                </p>
            </div>
            <button type="button" onclick="openAddDosenModal()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-xs sm:text-sm px-4 py-2.5 shadow-sm transition-colors shrink-0">
                + Tambah Dosen
            </button>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
            <select name="id_ta" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                <?php foreach ($taList as $ta): ?>
                    <option value="<?= (int)$ta['id_ta'] ?>" <?= ((int)$ta['id_ta'] === $idTa) ? 'selected' : '' ?>>
                        <?= e($ta['tahun_ajaran']) ?> - <?= e($ta['semester']) ?><?= (int)$ta['status_aktif'] === 1 ? ' (Aktif)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status_kuota" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="tersedia" <?= $filterStatus === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                <option value="sisa1" <?= $filterStatus === 'sisa1' ? 'selected' : '' ?>>Sisa 1</option>
                <option value="penuh" <?= $filterStatus === 'penuh' ? 'selected' : '' ?>>Kuota Penuh</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama / NIDN / email..."
                   class="flex-1 min-w-[200px] rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
            <button type="submit" class="rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold px-4 py-2">Terapkan</button>
            <?php if ($search !== '' || $filterStatus !== ''): ?>
                <a href="<?= e(base_url('admin/dosen_kuota.php?id_ta=' . $idTa)) ?>" class="text-xs font-semibold text-gray-500 hover:text-[#E10000] px-2">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Dosen &amp; NIDN</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Bidang Keahlian (KBK)</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Pemakaian Kuota</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status Ketersediaan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Aksi &amp; Pengaturan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($filteredDosen)): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Tidak ada data dosen sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredDosen as $d): ?>
                        <?php
                        $terpakai = (int)$d['kuota_terpakai'];
                        $maks     = max(1, (int)$d['kuota_maksimal']);
                        $sisa     = (int)$d['sisa_kuota'];
                        $persen   = min(100, (int)round(($terpakai / $maks) * 100));

                        if ((int)$d['status_aktif'] !== 1) {
                            $badgeClass = 'bg-slate-200 text-slate-800 border-slate-300';
                            $badgeText  = 'Nonaktif / Cuti';
                            $barClass   = 'bg-slate-400';
                        } elseif ($sisa <= 0) {
                            $badgeClass = 'bg-[#E10000] text-white border-[#E10000]';
                            $badgeText  = 'Kuota Penuh';
                            $barClass   = 'bg-[#E10000]';
                        } elseif ($sisa === 1) {
                            $badgeClass = 'bg-[#FFCC00] text-[#000000] border-amber-400';
                            $badgeText  = 'Sisa 1 Kuota';
                            $barClass   = 'bg-[#FFCC00]';
                        } else {
                            $badgeClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                            $badgeText  = 'Tersedia (Sisa ' . $sisa . ')';
                            $barClass   = 'bg-emerald-600';
                        }
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3.5 align-middle">
                                <button type="button"
                                        onclick="openDetailDosen(<?= e(json_encode((string)$d['nidn'])) ?>)"
                                        class="text-left font-semibold text-gray-900 hover:text-[#E10000] transition-colors">
                                    <?= e($d['nama_dosen']) ?>
                                </button>
                                <div class="text-xs text-gray-500 tabular-nums mt-0.5">NIDN: <?= e($d['nidn']) ?> &bull; <?= e($d['email']) ?></div>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-xs text-gray-600 max-w-xs">
                                <?= e($d['daftar_kbk'] ?: 'Belum mengatur KBK') ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle w-48">
                                <div class="flex items-center justify-between text-xs font-semibold tabular-nums mb-1">
                                    <span><?= $terpakai ?> / <?= $maks ?> Tim</span>
                                    <span class="text-gray-500"><?= (int)$d['tim_aktif_berjalan'] ?> aktif</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full <?= $barClass ?>" style="width: <?= $persen ?>%"></div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= $badgeClass ?>">
                                    <?= e($badgeText) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick="openDetailDosen(<?= e(json_encode((string)$d['nidn'])) ?>)"
                                            class="px-2.5 py-1 rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold transition-colors">
                                        Detail
                                    </button>
                                    <form method="POST" action="<?= e(base_url('admin/dosen_kuota.php?id_ta=' . $idTa)) ?>" class="inline-flex items-center gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_kuota">
                                        <input type="hidden" name="nidn" value="<?= e($d['nidn']) ?>">
                                        <input type="number" name="kuota_maksimal" min="1" max="10" value="<?= $maks ?>"
                                               class="w-14 rounded-lg border border-gray-300 px-2 py-1 text-xs text-center tabular-nums focus:border-[#E10000] focus:outline-none">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-gray-300 hover:bg-gray-100 text-xs font-semibold text-gray-800">
                                            Set Kuota
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= e(base_url('admin/dosen_kuota.php?id_ta=' . $idTa)) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="nidn" value="<?= e($d['nidn']) ?>">
                                        <input type="hidden" name="status_aktif" value="<?= (int)$d['status_aktif'] === 1 ? 0 : 1 ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold border <?= (int)$d['status_aktif'] === 1 ? 'border-red-200 text-[#B90000] hover:bg-red-50' : 'border-emerald-200 text-emerald-800 hover:bg-emerald-50' ?>">
                                            <?= (int)$d['status_aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- MODAL 1: TAMBAH DOSEN PEMBIMBING BARU -->
<div id="modalAddDosen"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4"
     onclick="if (event.target === this) closeAddDosenModal()">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <div class="h-1.5 w-full flex">
            <div class="w-2/3 bg-[#E10000]"></div>
            <div class="w-1/3 bg-[#FFCC00]"></div>
        </div>
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900">Tambah Dosen Pembimbing Baru</h3>
                <p class="text-xs text-gray-500 mt-0.5">Daftarkan akun dosen pembimbing baru beserta kuota awal dan bidang keahlian (KBK).</p>
            </div>
            <button type="button" onclick="closeAddDosenModal()" class="text-gray-400 hover:text-gray-700 p-1 text-lg font-bold">&times;</button>
        </div>

        <form method="POST" action="<?= e(base_url('admin/dosen_kuota.php?id_ta=' . $idTa)) ?>" class="p-6 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_dosen">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">NIDN <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nidn" required placeholder="Contoh: 0415089002"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">NIP (Opsional)</label>
                    <input type="text" name="nip" placeholder="18 digit NIP"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Gelar Depan</label>
                    <input type="text" name="gelar_depan" placeholder="Dr. / Prof."
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>
                <div class="sm:col-span-6">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nama_lengkap" required placeholder="Nama tanpa gelar"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Gelar Belakang</label>
                    <input type="text" name="gelar_belakang" placeholder="M.Kom. / Ph.D."
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email UPI <span class="text-[#E10000]">*</span></label>
                    <input type="email" name="email" required placeholder="nama.dosen@upi.edu"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" placeholder="08xxxxxxxxxx"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Password Awal Login</label>
                    <input type="text" name="password_awal" placeholder="Kosongkan untuk default = NIDN"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Kuota Maksimal (TA Terpilih)</label>
                    <input type="number" name="kuota_maksimal" min="1" max="10" value="3"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
                </div>
            </div>

            <!-- Pemetaan KBK Awal -->
            <?php if (!empty($kbkList)): ?>
                <div class="pt-2 border-t border-gray-100">
                    <div class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">Pemetaan Bidang Keahlian (KBK) Awal (Opsional)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-48 overflow-y-auto pr-1">
                        <?php foreach ($kbkList as $kbk): ?>
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg border border-gray-200 bg-slate-50/70">
                                <span class="text-xs font-medium text-gray-800 leading-snug"><?= e($kbk['nama_kbk']) ?></span>
                                <select name="kbk[<?= (int)$kbk['id_kbk'] ?>]" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs focus:border-[#E10000] focus:outline-none shrink-0">
                                    <option value="">Tidak Dipilih</option>
                                    <option value="Utama">Utama</option>
                                    <option value="Pendukung">Pendukung</option>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="pt-4 border-t border-gray-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeAddDosenModal()"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white text-xs sm:text-sm font-semibold transition-colors">
                    Simpan Dosen Baru
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: DETAIL PROFIL DOSEN PEMBIMBING -->
<div id="modalDetailDosen"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4"
     onclick="if (event.target === this) closeDetailDosen()">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <div class="h-1.5 w-full flex">
            <div class="w-2/3 bg-[#E10000]"></div>
            <div class="w-1/3 bg-[#FFCC00]"></div>
        </div>
        <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 id="mddNamaDosen" class="text-base sm:text-lg font-bold text-gray-900">Detail Profil Dosen</h3>
                    <span id="mddStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"></span>
                </div>
                <p id="mddSubIdentitas" class="text-xs text-gray-500 mt-1 tabular-nums"></p>
            </div>
            <button type="button" onclick="closeDetailDosen()" class="text-gray-400 hover:text-gray-700 p-1 text-lg font-bold shrink-0">&times;</button>
        </div>

        <div class="p-6 space-y-5">
            <!-- Kartu Metrik Ringkas Dosen -->
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="p-3 rounded-xl border border-gray-200 bg-slate-50/70">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Kuota TA Dipilih</div>
                    <div id="mddKuota" class="mt-1 text-lg font-extrabold text-gray-900 tabular-nums">0 / 3</div>
                </div>
                <div class="p-3 rounded-xl border border-gray-200 bg-slate-50/70">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Total Tim Dibimbing</div>
                    <div id="mddTotalTim" class="mt-1 text-lg font-extrabold text-gray-900 tabular-nums">0</div>
                </div>
                <div class="p-3 rounded-xl border border-gray-200 bg-amber-50/60">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-800">Tim Meraih Juara</div>
                    <div id="mddTotalJuara" class="mt-1 text-lg font-extrabold text-amber-900 tabular-nums">0</div>
                </div>
            </div>

            <!-- Informasi Kontak & Kepegawaian -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl border border-gray-200 bg-white text-xs">
                <div>
                    <span class="text-gray-500 block">Email Institusi</span>
                    <span id="mddEmail" class="font-semibold text-gray-900 mt-0.5 block">-</span>
                </div>
                <div>
                    <span class="text-gray-500 block">No. HP / WhatsApp</span>
                    <span id="mddNoHp" class="font-semibold text-gray-900 tabular-nums mt-0.5 block">-</span>
                </div>
            </div>

            <!-- Pemetaan Bidang Keahlian (KBK) -->
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Bidang Keahlian (KBK)</div>
                <div id="mddKbkList" class="flex flex-wrap gap-2"></div>
            </div>

            <!-- Daftar Tim Bimbingan -->
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Daftar Tim Bimbingan (Disetujui)</div>
                <ul id="mddTimList" class="divide-y divide-gray-100 border border-gray-200 rounded-xl overflow-hidden bg-white max-h-64 overflow-y-auto"></ul>
            </div>
        </div>

        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between gap-3 bg-gray-50/70">
            <a href="<?= e(base_url('admin/monitoring_bimbingan.php')) ?>"
               class="text-xs font-semibold text-[#E10000] hover:text-[#B90000]">
                Lihat Log Bimbingan di Monitoring &rarr;
            </a>
            <button type="button" onclick="closeDetailDosen()"
                    class="px-4 py-2 rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
const DOSEN_DETAIL = <?= json_encode($dosenDetailMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function escHtml(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function openAddDosenModal() {
    const m = document.getElementById('modalAddDosen');
    if (!m) return;
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeAddDosenModal() {
    const m = document.getElementById('modalAddDosen');
    if (!m) return;
    m.classList.add('hidden');
    m.classList.remove('flex');
}

function openDetailDosen(nidn) {
    const d = DOSEN_DETAIL[nidn];
    const modal = document.getElementById('modalDetailDosen');
    if (!d || !modal) return;

    document.getElementById('mddNamaDosen').textContent = d.nama_dosen;
    document.getElementById('mddSubIdentitas').textContent =
        'NIDN: ' + d.nidn + (d.nip ? ' \u2022 NIP: ' + d.nip : '');

    const stBadge = document.getElementById('mddStatusBadge');
    if (d.status_aktif) {
        stBadge.textContent = 'Aktif Membimbing';
        stBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200';
    } else {
        stBadge.textContent = 'Nonaktif / Cuti';
        stBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-slate-200 text-slate-800 border-slate-300';
    }

    document.getElementById('mddKuota').textContent      = d.kuota_terpakai + ' / ' + d.kuota_maksimal + ' Tim';
    document.getElementById('mddTotalTim').textContent   = d.total_bimbingan + ' Tim';
    document.getElementById('mddTotalJuara').textContent = d.total_juara + ' Prestasi';
    document.getElementById('mddEmail').textContent      = d.email || '-';
    document.getElementById('mddNoHp').textContent       = d.no_hp || 'Belum diisi';

    // Render KBK
    const kbkWrap = document.getElementById('mddKbkList');
    kbkWrap.innerHTML = '';
    if (!d.kbk || d.kbk.length === 0) {
        kbkWrap.innerHTML = '<span class="text-xs text-gray-400 italic">Dosen belum mengatur bidang keahlian (KBK).</span>';
    } else {
        d.kbk.forEach(function (k) {
            const isUtama = k.fokus === 'Utama';
            const cls = isUtama
                ? 'bg-[#E10000] text-white border-[#E10000]'
                : 'bg-[#FFCC00] text-[#000000] border-amber-400';
            const span = document.createElement('span');
            span.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border ' + cls;
            span.innerHTML = escHtml(k.nama) + ' <span class="opacity-85 text-[10px] uppercase">(' + escHtml(k.fokus) + ')</span>';
            kbkWrap.appendChild(span);
        });
    }

    // Render Daftar Tim Bimbingan
    const timUl = document.getElementById('mddTimList');
    timUl.innerHTML = '';
    if (!d.tim_list || d.tim_list.length === 0) {
        timUl.innerHTML = '<li class="px-4 py-5 text-center text-xs text-gray-500">Belum ada riwayat tim yang dibimbing oleh dosen ini.</li>';
    } else {
        d.tim_list.forEach(function (t) {
            const isSelesai = t.status_tim === 'Selesai';
            const stCls = isSelesai
                ? 'bg-slate-100 text-slate-700 border-slate-300'
                : 'bg-emerald-50 text-emerald-800 border-emerald-200';
            const juaraHtml = t.is_juara
                ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFCC00] text-[#000000] border border-amber-400">Meraih Juara</span>'
                : '';
            const li = document.createElement('li');
            li.className = 'px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2';
            li.innerHTML =
                '<div class="min-w-0">' +
                    '<div class="flex flex-wrap items-center gap-1.5">' +
                        '<span class="text-sm font-bold text-gray-900">' + escHtml(t.nama_tim) + '</span>' +
                        juaraHtml +
                    '</div>' +
                    '<div class="text-xs text-gray-600 mt-0.5">' + escHtml(t.nama_lomba) + ' (' + escHtml(t.nama_tingkat) + ')</div>' +
                    '<div class="text-[11px] text-gray-400 mt-0.5">Ketua: ' + escHtml(t.ketua) + ' &bull; ' + escHtml(t.ta) + '</div>' +
                '</div>' +
                '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border self-start sm:self-center shrink-0 ' + stCls + '">' +
                    (isSelesai ? 'Selesai' : escHtml(t.status_tim)) +
                '</span>';
            timUl.appendChild(li);
        });
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDetailDosen() {
    const modal = document.getElementById('modalDetailDosen');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
        closeAddDosenModal();
        closeDetailDosen();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>