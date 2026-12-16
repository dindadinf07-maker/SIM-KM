<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Admin Prodi']);

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('admin/verifikasi_keuangan.php'));
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'verif_laporan') {
            $idLap  = (int)($_POST['id_laporan'] ?? 0);
            $status = $_POST['status_verifikasi_admin'] ?? 'Terverifikasi';
            if (!in_array($status, ['Menunggu', 'Terverifikasi', 'Revisi'], true)) {
                throw new RuntimeException('Status verifikasi laporan tidak valid.');
            }
            $pdo->prepare("UPDATE laporan_hasil_lomba SET status_verifikasi_admin = :st WHERE id_laporan = :id")
                ->execute([':st' => $status, ':id' => $idLap]);
            set_flash('success', 'Status verifikasi laporan hasil lomba berhasil diperbarui.');
        } elseif ($action === 'verif_reimburse') {
            $idReimburse    = (int)($_POST['id_reimburse'] ?? 0);
            $totalDisetujui = max(0, (float)($_POST['total_disetujui'] ?? 0));
            $status         = $_POST['status_pencairan'] ?? 'Disetujui';
            $tglCair        = $_POST['tanggal_cair'] ?? '';

            if (!in_array($status, ['Diajukan', 'Disetujui', 'Cair', 'Ditolak'], true)) {
                throw new RuntimeException('Status pencairan reimbursement tidak valid.');
            }
            if ($status === 'Cair' && $tglCair === '') {
                $tglCair = date('Y-m-d');
            }

            $stmt = $pdo->prepare("
                UPDATE klaim_reimbursement
                SET id_admin = :id_admin,
                    total_disetujui = :disetujui,
                    status_pencairan = :status,
                    tanggal_cair = :tgl
                WHERE id_reimburse = :id
            ");
            $stmt->execute([
                ':id_admin'  => (int)$user['id'],
                ':disetujui' => $status === 'Ditolak' ? 0 : $totalDisetujui,
                ':status'    => $status,
                ':tgl'       => $status === 'Cair' ? $tglCair : null,
                ':id'        => $idReimburse,
            ]);
            set_flash('success', 'Verifikasi klaim reimbursement berhasil disimpan.');
        } elseif ($action === 'verif_apresiasi') {
            $idApresiasi = (int)($_POST['id_apresiasi'] ?? 0);
            $nominal     = max(0, (float)($_POST['nominal_apresiasi'] ?? 0));
            $status      = $_POST['status_transfer'] ?? 'Diproses';
            $tglTransfer = $_POST['tanggal_transfer'] ?? '';

            if (!in_array($status, ['Diproses', 'Terkirim'], true)) {
                throw new RuntimeException('Status transfer apresiasi tidak valid.');
            }
            if ($status === 'Terkirim' && $nominal <= 0) {
                throw new RuntimeException('Nominal apresiasi harus lebih besar dari 0 untuk status Terkirim.');
            }
            if ($status === 'Terkirim' && $tglTransfer === '') {
                $tglTransfer = date('Y-m-d');
            }

            $stmt = $pdo->prepare("
                UPDATE pencairan_apresiasi
                SET id_admin = :id_admin,
                    nominal_apresiasi = :nominal,
                    status_transfer = :status,
                    tanggal_transfer = :tgl
                WHERE id_apresiasi = :id
            ");
            $stmt->execute([
                ':id_admin' => (int)$user['id'],
                ':nominal'  => $nominal,
                ':status'   => $status,
                ':tgl'      => $status === 'Terkirim' ? $tglTransfer : null,
                ':id'       => $idApresiasi,
            ]);
            set_flash('success', 'Status pencairan dana apresiasi berhasil diperbarui.');
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    header('Location: ' . base_url('admin/verifikasi_keuangan.php'));
    exit;
}

// 1. Klaim Reimbursement
$reimburseList = $pdo->query("
    SELECT kr.*, lhl.id_tim, lhl.status_menang, t.nama_tim, il.nama_lomba, kp.nama_peringkat, ta.tahun_ajaran, ta.semester
    FROM klaim_reimbursement kr
    INNER JOIN laporan_hasil_lomba lhl ON lhl.id_laporan = kr.id_laporan
    INNER JOIN tim_lomba t ON t.id_tim = lhl.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN kategori_peringkat kp ON kp.id_peringkat = lhl.id_peringkat
    INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
    ORDER BY FIELD(kr.status_pencairan, 'Diajukan', 'Disetujui', 'Cair', 'Ditolak'), kr.id_reimburse DESC
")->fetchAll();

// 2. Pencairan Apresiasi
$apresiasiList = $pdo->query("
    SELECT pa.*, lhl.id_tim, t.nama_tim, il.nama_lomba, tl.nama_tingkat, kp.nama_peringkat, ta.tahun_ajaran, ta.semester
    FROM pencairan_apresiasi pa
    INNER JOIN laporan_hasil_lomba lhl ON lhl.id_laporan = pa.id_laporan
    INNER JOIN tim_lomba t ON t.id_tim = lhl.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    INNER JOIN kategori_peringkat kp ON kp.id_peringkat = lhl.id_peringkat
    INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
    ORDER BY FIELD(pa.status_transfer, 'Diproses', 'Terkirim'), pa.id_apresiasi DESC
")->fetchAll();

// 3. Laporan Hasil Lomba
$laporanList = $pdo->query("
    SELECT lhl.*, t.nama_tim, il.nama_lomba, kp.nama_peringkat,
           (SELECT COUNT(*) FROM sertifikat_lomba sl WHERE sl.id_laporan = lhl.id_laporan) AS jml_sertifikat,
           (SELECT COUNT(*) FROM dokumentasi_karya dk WHERE dk.id_laporan = lhl.id_laporan) AS jml_dok
    FROM laporan_hasil_lomba lhl
    INNER JOIN tim_lomba t ON t.id_tim = lhl.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN kategori_peringkat kp ON kp.id_peringkat = lhl.id_peringkat
    ORDER BY FIELD(lhl.status_verifikasi_admin, 'Menunggu', 'Revisi', 'Terverifikasi'), lhl.tanggal_lapor DESC
")->fetchAll();

$pageTitle  = 'Verifikasi Keuangan & Laporan';
$activeMenu = 'verifikasi_keuangan';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Bagian 1: Persetujuan & Pencairan Reimbursement -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-base font-bold text-gray-900">1. Verifikasi Klaim Reimbursement (<?= count($reimburseList) ?>)</h2>
        <p class="text-xs text-gray-500 mt-0.5">Validasi total biaya awal tim pemenang, tetapkan nominal disetujui, dan catat tanggal pencairan.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tim &amp; Prestasi</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Diajukan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Persetujuan &amp; Pencairan Admin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($reimburseList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan reimbursement.</td></tr>
                <?php else: ?>
                    <?php foreach ($reimburseList as $kr): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-bold text-gray-900"><?= e($kr['nama_tim']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($kr['nama_lomba']) ?> &bull; <strong class="text-gray-700"><?= e($kr['nama_peringkat']) ?></strong></div>
                                <a href="<?= e(base_url('tim/laporan_hasil.php?id_tim=' . (int)$kr['id_tim'])) ?>" class="text-[11px] font-semibold text-[#E10000] underline">
                                    Cek Struk Biaya &nearr;
                                </a>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right font-bold tabular-nums">
                                <?= e(format_rupiah($kr['total_diajukan'])) ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($kr['status_pencairan']) ?>">
                                    <?= e($kr['status_pencairan']) ?>
                                </span>
                                <?php if (!empty($kr['tanggal_cair'])): ?>
                                    <div class="text-[11px] text-gray-500 mt-1 tabular-nums">Cair: <?= e(format_tanggal_indonesia($kr['tanggal_cair'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <form method="POST" action="<?= e(base_url('admin/verifikasi_keuangan.php')) ?>" class="flex flex-wrap items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="verif_reimburse">
                                    <input type="hidden" name="id_reimburse" value="<?= (int)$kr['id_reimburse'] ?>">
                                    <input type="number" name="total_disetujui" step="1000" min="0"
                                           value="<?= e($kr['total_disetujui'] !== null ? (float)$kr['total_disetujui'] : (float)$kr['total_diajukan']) ?>"
                                           class="w-32 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs tabular-nums focus:border-[#E10000] focus:outline-none">
                                    <select name="status_pencairan" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold">
                                        <?php foreach (['Diajukan', 'Disetujui', 'Cair', 'Ditolak'] as $stOpt): ?>
                                            <option value="<?= e($stOpt) ?>" <?= $kr['status_pencairan'] === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="date" name="tanggal_cair" value="<?= e($kr['tanggal_cair'] ?? date('Y-m-d')) ?>"
                                           class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white text-xs font-semibold px-3 py-1.5">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Bagian 2: Pencairan Dana Apresiasi Prestasi -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-base font-bold text-gray-900">2. Pencairan Dana Apresiasi Prestasi (<?= count($apresiasiList) ?>)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tim, Tingkat &amp; Peringkat</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Rekening Tujuan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Penetapan Nominal &amp; Transfer</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($apresiasiList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan pencairan apresiasi.</td></tr>
                <?php else: ?>
                    <?php foreach ($apresiasiList as $pa): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-bold text-gray-900"><?= e($pa['nama_tim']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($pa['nama_lomba']) ?> (<?= e($pa['nama_tingkat']) ?>)</div>
                                <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#FFCC00] text-[#000000]">
                                    <?= e($pa['nama_peringkat']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-middle font-mono text-xs text-gray-800">
                                <?= e($pa['no_rekening_tujuan']) ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($pa['status_transfer']) ?>">
                                    <?= e($pa['status_transfer']) ?>
                                </span>
                                <?php if (!empty($pa['tanggal_transfer'])): ?>
                                    <div class="text-[11px] text-gray-500 mt-1 tabular-nums">Transfer: <?= e(format_tanggal_indonesia($pa['tanggal_transfer'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <form method="POST" action="<?= e(base_url('admin/verifikasi_keuangan.php')) ?>" class="flex flex-wrap items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="verif_apresiasi">
                                    <input type="hidden" name="id_apresiasi" value="<?= (int)$pa['id_apresiasi'] ?>">
                                    <input type="number" name="nominal_apresiasi" step="50000" min="0" value="<?= e((float)$pa['nominal_apresiasi']) ?>"
                                           class="w-32 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs tabular-nums focus:border-[#E10000] focus:outline-none">
                                    <select name="status_transfer" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold">
                                        <option value="Diproses" <?= $pa['status_transfer'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="Terkirim" <?= $pa['status_transfer'] === 'Terkirim' ? 'selected' : '' ?>>Terkirim</option>
                                    </select>
                                    <input type="date" name="tanggal_transfer" value="<?= e($pa['tanggal_transfer'] ?? date('Y-m-d')) ?>"
                                           class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white text-xs font-semibold px-3 py-1.5">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Bagian 3: Verifikasi Laporan Hasil Lomba -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-base font-bold text-gray-900">3. Verifikasi Laporan Hasil Lomba (<?= count($laporanList) ?>)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tim &amp; Kompetisi</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Capaian &amp; Berkas</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status Admin</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php foreach ($laporanList as $lp): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3.5 align-middle">
                            <div class="font-bold text-gray-900"><?= e($lp['nama_tim']) ?></div>
                            <div class="text-xs text-gray-500"><?= e($lp['nama_lomba']) ?></div>
                            <a href="<?= e(base_url('tim/laporan_hasil.php?id_tim=' . (int)$lp['id_tim'])) ?>" class="text-[11px] font-semibold text-[#E10000] underline">
                                Lihat Detail Laporan &nearr;
                            </a>
                        </td>
                        <td class="px-4 py-3.5 align-middle text-xs">
                            <div class="font-semibold text-gray-900"><?= e($lp['nama_peringkat']) ?> <?= $lp['peringkat_kustom'] ? '(' . e($lp['peringkat_kustom']) . ')' : '' ?></div>
                            <div class="text-gray-500 mt-0.5 tabular-nums"><?= (int)$lp['jml_sertifikat'] ?> sertifikat &bull; <?= (int)$lp['jml_dok'] ?> dokumentasi</div>
                        </td>
                        <td class="px-4 py-3.5 align-middle">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($lp['status_verifikasi_admin']) ?>">
                                <?= e($lp['status_verifikasi_admin']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 align-middle text-right">
                            <form method="POST" action="<?= e(base_url('admin/verifikasi_keuangan.php')) ?>" class="inline-flex items-center gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="verif_laporan">
                                <input type="hidden" name="id_laporan" value="<?= (int)$lp['id_laporan'] ?>">
                                <select name="status_verifikasi_admin" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold">
                                    <?php foreach (['Menunggu', 'Terverifikasi', 'Revisi'] as $vOpt): ?>
                                        <option value="<?= e($vOpt) ?>" <?= $lp['status_verifikasi_admin'] === $vOpt ? 'selected' : '' ?>><?= e($vOpt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold px-3 py-1.5">
                                    Update
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
