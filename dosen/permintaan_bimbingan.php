<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Dosen']);

// Pastikan pengajuan lewat 72 jam otomatis berstatus Kadaluarsa
cek_dan_kadaluarsakan_pengajuan($pdo);

$user    = current_user();
$nidn    = $user['id'];
$taAktif = get_tahun_akademik_aktif($pdo);
$idTa    = (int)($taAktif['id_ta'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('dosen/permintaan_bimbingan.php'));
    $action      = $_POST['action'] ?? '';
    $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);

    if ($idPengajuan <= 0) {
        set_flash('error', 'ID pengajuan tidak valid.');
        header('Location: ' . base_url('dosen/permintaan_bimbingan.php'));
        exit;
    }

    if ($action === 'approve') {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT pp.id_pengajuan, pp.id_tim, pp.status_pengajuan, pp.batas_waktu_respon, t.id_ta, t.nama_tim
                FROM pengajuan_pembimbing pp
                INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
                WHERE pp.id_pengajuan = :id AND pp.nidn = :nidn
                FOR UPDATE
            ");
            $stmt->execute([':id' => $idPengajuan, ':nidn' => $nidn]);
            $row = $stmt->fetch();

            if (!$row) {
                throw new RuntimeException('Data pengajuan tidak ditemukan.');
            }
            if ($row['status_pengajuan'] !== 'Menunggu') {
                throw new RuntimeException('Pengajuan ini sudah berstatus ' . $row['status_pengajuan'] . '.');
            }
            if (strtotime($row['batas_waktu_respon']) < time()) {
                throw new RuntimeException('Batas waktu respon 3x24 jam telah berakhir.');
            }

            // Cek sisa kuota dosen pada id_ta tim
            $stmtK = $pdo->prepare("
                SELECT COALESCE(kuota_maksimal, 3) AS kuota_maksimal, COALESCE(kuota_terpakai, 0) AS kuota_terpakai
                FROM kuota_bimbingan_dosen
                WHERE nidn = :nidn AND id_ta = :id_ta
                FOR UPDATE
            ");
            $stmtK->execute([':nidn' => $nidn, ':id_ta' => (int)$row['id_ta']]);
            $kRow = $stmtK->fetch() ?: ['kuota_maksimal' => 3, 'kuota_terpakai' => 0];
            if (((int)$kRow['kuota_maksimal'] - (int)$kRow['kuota_terpakai']) <= 0) {
                throw new RuntimeException('Kuota bimbingan Anda pada tahun akademik ini sudah penuh.');
            }

            // Update status pengajuan menjadi Disetujui
            $upd = $pdo->prepare("UPDATE pengajuan_pembimbing SET status_pengajuan = 'Disetujui' WHERE id_pengajuan = :id");
            $upd->execute([':id' => $idPengajuan]);

            // Tambah kuota_terpakai + 1 (pengganti trigger trg_kurangi_kuota_approve)
            $updKuota = $pdo->prepare("
                INSERT INTO kuota_bimbingan_dosen (nidn, id_ta, kuota_maksimal, kuota_terpakai)
                VALUES (:nidn, :id_ta, 3, 1)
                ON DUPLICATE KEY UPDATE kuota_terpakai = kuota_terpakai + 1
            ");
            $updKuota->execute([':nidn' => $nidn, ':id_ta' => (int)$row['id_ta']]);

            // Update status tim menjadi Bimbingan
            $updTim = $pdo->prepare("UPDATE tim_lomba SET status_tim = 'Bimbingan' WHERE id_tim = :id_tim AND status_tim = 'Pendaftaran'");
            $updTim->execute([':id_tim' => (int)$row['id_tim']]);

            $pdo->commit();
            set_flash('success', "Pengajuan tim \"{$row['nama_tim']}\" disetujui. Kuota terpakai bertambah +1.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', $e->getMessage());
        }
        header('Location: ' . base_url('dosen/permintaan_bimbingan.php'));
        exit;
    }

    if ($action === 'reject') {
        $alasan = trim($_POST['alasan_penolakan'] ?? '');
        if ($alasan === '') {
            set_flash('error', 'Alasan penolakan wajib diisi saat menolak pengajuan pembimbing.');
            header('Location: ' . base_url('dosen/permintaan_bimbingan.php'));
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT id_pengajuan, status_pengajuan
                FROM pengajuan_pembimbing
                WHERE id_pengajuan = :id AND nidn = :nidn
                FOR UPDATE
            ");
            $stmt->execute([':id' => $idPengajuan, ':nidn' => $nidn]);
            $row = $stmt->fetch();

            if (!$row || $row['status_pengajuan'] !== 'Menunggu') {
                throw new RuntimeException('Pengajuan tidak valid atau sudah tidak berstatus Menunggu.');
            }

            $pdo->prepare("UPDATE pengajuan_pembimbing SET status_pengajuan = 'Ditolak' WHERE id_pengajuan = :id")
                ->execute([':id' => $idPengajuan]);

            $pdo->prepare("
                INSERT INTO log_penolakan_pembimbing (id_pengajuan, alasan_penolakan, jenis_batal, waktu_kejadian)
                VALUES (:id, :alasan, 'Ditolak Dosen', NOW())
            ")->execute([':id' => $idPengajuan, ':alasan' => $alasan]);

            $pdo->commit();
            set_flash('warning', 'Pengajuan pembimbing ditolak dan alasan telah dicatat. Mahasiswa akan mendapat rekomendasi dosen alternatif.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', $e->getMessage());
        }
        header('Location: ' . base_url('dosen/permintaan_bimbingan.php'));
        exit;
    }
}

// Ambil kuota aktif dosen
$stmtKuota = $pdo->prepare("
    SELECT COALESCE(kuota_maksimal, 3) AS kuota_maksimal, COALESCE(kuota_terpakai, 0) AS kuota_terpakai
    FROM kuota_bimbingan_dosen
    WHERE nidn = :nidn AND id_ta = :id_ta
    LIMIT 1
");
$stmtKuota->execute([':nidn' => $nidn, ':id_ta' => $idTa]);
$kuota = $stmtKuota->fetch() ?: ['kuota_maksimal' => 3, 'kuota_terpakai' => 0];
$sisaKuota = max(0, (int)$kuota['kuota_maksimal'] - (int)$kuota['kuota_terpakai']);

// Ambil daftar pengajuan pembimbing untuk dosen ini
$stmtList = $pdo->prepare("
    SELECT
        pp.*,
        t.nama_tim,
        t.ide_judul_awal,
        t.status_tim,
        t.id_ta AS tim_id_ta,
        il.nama_lomba,
        tl.nama_tingkat,
        ta.tahun_ajaran,
        ta.semester,
        lpp.alasan_penolakan,
        lpp.jenis_batal,
        (
            SELECT lhl.status_verifikasi_admin
            FROM laporan_hasil_lomba lhl
            WHERE lhl.id_tim = t.id_tim
            ORDER BY lhl.id_laporan DESC LIMIT 1
        ) AS status_laporan_lomba,
        (
            SELECT GROUP_CONCAT(
                CONCAT(m.nama_depan, ' ', m.nama_belakang, ' (', atl.peran_anggota, ' - ', p.kode_prodi, ')')
                ORDER BY (atl.peran_anggota = 'Ketua') DESC SEPARATOR ', '
            )
            FROM anggota_tim_lomba atl
            INNER JOIN mahasiswa m ON m.nim = atl.nim
            INNER JOIN prodi p ON p.kode_prodi = m.kode_prodi
            WHERE atl.id_tim = t.id_tim
        ) AS daftar_anggota
    FROM pengajuan_pembimbing pp
    INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
    LEFT JOIN log_penolakan_pembimbing lpp ON lpp.id_pengajuan = pp.id_pengajuan
    WHERE pp.nidn = :nidn
    ORDER BY pp.waktu_pengajuan DESC
");
$stmtList->execute([':nidn' => $nidn]);
$permintaanList = $stmtList->fetchAll();

// Pisahkan: 1) Menunggu Respon (Inbox Utama) vs 2) Riwayat Keputusan Pengajuan
$pendingList  = [];
$riwayatList  = [];
$countDisetujui = 0;
$countDitolak   = 0;

foreach ($permintaanList as $item) {
    if ($item['status_pengajuan'] === 'Menunggu') {
        $pendingList[] = $item;
    } else {
        $riwayatList[] = $item;
        if ($item['status_pengajuan'] === 'Disetujui') {
            $countDisetujui++;
        } else {
            $countDitolak++;
        }
    }
}

$pageTitle  = 'Permintaan Bimbingan';
$activeMenu = 'permintaan_bimbingan';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Ringkasan Kuota Dosen -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h2 class="text-base font-bold text-gray-900">Status Kuota Bimbingan Anda (TA Aktif)</h2>
        <p class="text-xs text-gray-500 mt-0.5">
            Permintaan baru wajib direspon dalam <strong>3x24 jam (72 jam)</strong> sebelum otomatis kedaluwarsa.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <a href="<?= e(base_url('tim/workspace.php')) ?>"
           class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-gray-800 border border-gray-200 transition-colors">
            Ke Ruang Bimbingan &rarr;
        </a>
        <div class="px-4 py-2 rounded-lg bg-slate-50 border border-gray-200 text-sm tabular-nums">
            Terpakai: <strong class="text-gray-900"><?= (int)$kuota['kuota_terpakai'] ?> / <?= (int)$kuota['kuota_maksimal'] ?></strong>
        </div>
        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold border <?= $sisaKuota <= 0 ? 'bg-[#E10000] text-white border-[#E10000]' : ($sisaKuota === 1 ? 'bg-[#FFCC00] text-[#000000] border-amber-400' : 'bg-emerald-50 text-emerald-800 border-emerald-200') ?> tabular-nums">
            <?= $sisaKuota <= 0 ? 'Kuota Penuh' : "Sisa Kuota: {$sisaKuota} Tim" ?>
        </span>
    </div>
</section>

<!-- BAGIAN 1: INBOX PERMINTAAN MENUNGGU RESPON -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-amber-50/50 via-white to-white">
        <div class="flex items-center gap-2.5">
            <h3 class="text-base font-bold text-gray-900">Menunggu Respon Anda</h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?= count($pendingList) > 0 ? 'bg-[#FFCC00] text-[#000000] border border-amber-400' : 'bg-slate-100 text-gray-600' ?> tabular-nums">
                <?= count($pendingList) ?>
            </span>
        </div>
        <span class="text-xs text-gray-500">Prioritas utama sebelum batas 72 jam berakhir</span>
    </div>

    <?php if (empty($pendingList)): ?>
        <div class="px-6 py-8 text-center">
            <p class="text-sm font-medium text-gray-700">Tidak ada permintaan pembimbingan baru yang menunggu respon.</p>
            <p class="text-xs text-gray-500 mt-1">Semua pengajuan masuk telah Anda tindak lanjuti. Lihat arsip keputusan di bawah atau kelola tim aktif di Ruang Bimbingan.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Tim &amp; Anggota</th>
                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Kompetisi &amp; Ide Awal</th>
                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Batas Waktu 3x24 Jam</th>
                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600 text-right">Keputusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                    <?php foreach ($pendingList as $p): ?>
                        <tr class="hover:bg-amber-50/30 transition-colors">
                            <td class="px-4 py-4 align-middle max-w-xs">
                                <div class="font-bold text-gray-900"><?= e($p['nama_tim']) ?></div>
                                <div class="text-xs text-gray-600 mt-1 leading-relaxed"><?= e($p['daftar_anggota'] ?? '-') ?></div>
                            </td>
                            <td class="px-4 py-4 align-middle max-w-sm">
                                <div class="font-semibold text-gray-900"><?= e($p['nama_lomba']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($p['nama_tingkat']) ?> &bull; <?= e($p['tahun_ajaran']) ?> <?= e($p['semester']) ?></div>
                                <div class="text-xs text-gray-700 mt-1 italic">"<?= e($p['ide_judul_awal']) ?>"</div>
                            </td>
                            <td class="px-4 py-4 align-middle whitespace-nowrap">
                                <div class="countdown-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000] border border-amber-400 tabular-nums"
                                     data-deadline="<?= e(date('c', strtotime($p['batas_waktu_respon']))) ?>">
                                    Menghitung...
                                </div>
                                <div class="text-[11px] text-gray-500 mt-1 tabular-nums">
                                    Batas: <?= e(format_tanggal_indonesia($p['batas_waktu_respon'], true)) ?>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="<?= e(base_url('dosen/permintaan_bimbingan.php')) ?>" class="inline"
                                          onsubmit="return confirm('Setujui menjadi pembimbing tim <?= e($p['nama_tim']) ?>? Kuota terpakai akan bertambah +1.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id_pengajuan" value="<?= (int)$p['id_pengajuan'] ?>">
                                        <button type="submit"
                                                <?= $sisaKuota <= 0 ? 'disabled title="Kuota bimbingan penuh"' : '' ?>
                                                class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#E10000] hover:bg-[#B90000] disabled:bg-gray-300 disabled:cursor-not-allowed text-white transition-colors">
                                            Terima Pembimbingan
                                        </button>
                                    </form>
                                    <button type="button"
                                            onclick="openRejectModal(<?= (int)$p['id_pengajuan'] ?>, <?= e(json_encode($p['nama_tim'])) ?>)"
                                            class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white border border-red-300 text-[#B90000] hover:bg-red-50 transition-colors">
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- BAGIAN 2: RIWAYAT KEPUTUSAN PENGAJUAN (ARSIP) -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-gray-900">Riwayat Keputusan Pengajuan (<?= count($riwayatList) ?>)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Arsip pengajuan yang telah Anda setujui, tolak, atau melewati batas respon.</p>
        </div>

        <!-- Tab Filter Cepat -->
        <div class="inline-flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-lg text-xs">
            <button type="button" onclick="filterRiwayat('all', this)"
                    class="tab-riwayat px-3 py-1.5 rounded-md font-semibold bg-white text-gray-900 shadow-sm transition-all">
                Semua (<?= count($riwayatList) ?>)
            </button>
            <button type="button" onclick="filterRiwayat('Disetujui', this)"
                    class="tab-riwayat px-3 py-1.5 rounded-md font-semibold text-gray-600 hover:text-gray-900 transition-all">
                Disetujui (<?= $countDisetujui ?>)
            </button>
            <button type="button" onclick="filterRiwayat('Ditolak', this)"
                    class="tab-riwayat px-3 py-1.5 rounded-md font-semibold text-gray-600 hover:text-gray-900 transition-all">
                Ditolak / Kadaluarsa (<?= $countDitolak ?>)
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Tim &amp; Anggota</th>
                    <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Kompetisi &amp; Tahun Akademik</th>
                    <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Waktu Pengajuan</th>
                    <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600">Keputusan &amp; Kondisi Tim</th>
                    <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600 text-right">Tautan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($riwayatList)): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada riwayat keputusan pengajuan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatList as $p): ?>
                        <?php
                        $isApproved = ($p['status_pengajuan'] === 'Disetujui');
                        $isTimSelesai = ($p['status_tim'] === 'Selesai') || ($p['status_laporan_lomba'] === 'Terverifikasi');
                        $filterGroup = $isApproved ? 'Disetujui' : 'Ditolak';
                        ?>
                        <tr class="row-riwayat hover:bg-gray-50 transition-colors" data-status="<?= e($filterGroup) ?>">
                            <td class="px-4 py-3.5 align-middle max-w-xs">
                                <div class="font-bold text-gray-900"><?= e($p['nama_tim']) ?></div>
                                <div class="text-xs text-gray-600 mt-1 leading-relaxed"><?= e($p['daftar_anggota'] ?? '-') ?></div>
                            </td>
                            <td class="px-4 py-3.5 align-middle max-w-sm">
                                <div class="font-semibold text-gray-900"><?= e($p['nama_lomba']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($p['nama_tingkat']) ?> &bull; <?= e($p['tahun_ajaran']) ?> <?= e($p['semester']) ?></div>
                                <div class="text-xs text-gray-600 mt-1 italic line-clamp-1">"<?= e($p['ide_judul_awal']) ?>"</div>
                            </td>
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap text-xs text-gray-600 tabular-nums">
                                <?= e(format_tanggal_indonesia($p['waktu_pengajuan'], true)) ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($p['status_pengajuan']) ?>">
                                        <?= e($p['status_pengajuan']) ?>
                                    </span>
                                    <?php if ($isApproved): ?>
                                        <?php if ($isTimSelesai): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-300">
                                                Lomba Selesai
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFCC00]/30 text-amber-900 border border-amber-300">
                                                Bimbingan Berjalan
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($p['alasan_penolakan'])): ?>
                                    <div class="text-xs text-[#B90000] mt-1 max-w-xs"><?= e($p['alasan_penolakan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right whitespace-nowrap">
                                <?php if ($isApproved): ?>
                                    <?php if ($isTimSelesai): ?>
                                        <a href="<?= e(base_url('tim/workspace.php?id_tim=' . (int)$p['id_tim'])) ?>"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors">
                                            Lihat Arsip &rarr;
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= e(base_url('tim/workspace.php?id_tim=' . (int)$p['id_tim'])) ?>"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#111827] hover:bg-black text-white transition-colors">
                                            Ruang Bimbingan &rarr;
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">Ditutup</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal Tolak Pengajuan (Wajib Alasan Penolakan) -->
<div id="modalTolak" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-md bg-white rounded-xl border border-gray-200 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-base font-bold text-gray-900">Tolak Pengajuan Pembimbingan</h3>
            <button type="button" onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-700 text-sm font-bold">&times;</button>
        </div>
        <form method="POST" action="<?= e(base_url('dosen/permintaan_bimbingan.php')) ?>" class="p-6 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="id_pengajuan" id="reject_id_pengajuan" value="">

            <div class="text-sm text-gray-700">
                Tim: <strong id="reject_nama_tim" class="text-gray-900">-</strong>
            </div>

            <div>
                <label for="alasan_penolakan" class="block text-sm font-medium text-gray-800 mb-1.5">
                    Alasan Penolakan <span class="text-[#E10000]">*</span>
                </label>
                <textarea id="alasan_penolakan" name="alasan_penolakan" rows="4" required
                          placeholder="Tuliskan alasan penolakan yang jelas agar mahasiswa dapat menyesuaikan pengajuan dosen alternatif..."
                          class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeRejectModal()"
                        class="px-4 py-2 rounded-lg text-sm font-semibold border border-gray-300 text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#E10000] hover:bg-[#B90000] text-white">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectModal(idPengajuan, namaTim) {
    document.getElementById('reject_id_pengajuan').value = idPengajuan;
    document.getElementById('reject_nama_tim').textContent = namaTim;
    document.getElementById('alasan_penolakan').value = '';
    const modal = document.getElementById('modalTolak');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeRejectModal() {
    const modal = document.getElementById('modalTolak');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function filterRiwayat(status, btnEl) {
    document.querySelectorAll('.tab-riwayat').forEach(btn => {
        btn.className = 'tab-riwayat px-3 py-1.5 rounded-md font-semibold text-gray-600 hover:text-gray-900 transition-all';
    });
    if (btnEl) {
        btnEl.className = 'tab-riwayat px-3 py-1.5 rounded-md font-semibold bg-white text-gray-900 shadow-sm transition-all';
    }
    document.querySelectorAll('.row-riwayat').forEach(row => {
        if (status === 'all' || row.getAttribute('data-status') === status) {
            row.classList.remove('hidden');
        } else {
            row.classList.add('hidden');
        }
    });
}

function updateCountdowns() {
    const badges = document.querySelectorAll('.countdown-badge');
    const now = Date.now();
    badges.forEach(el => {
        const deadlineStr = el.getAttribute('data-deadline');
        if (!deadlineStr) return;
        const diffMs = new Date(deadlineStr).getTime() - now;
        if (diffMs <= 0) {
            el.textContent = 'Waktu Habis (Kadaluarsa)';
            el.className = 'countdown-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#E10000] text-white border border-[#E10000] tabular-nums';
            return;
        }
        const totalSec = Math.floor(diffMs / 1000);
        const jam = Math.floor(totalSec / 3600);
        const mnt = Math.floor((totalSec % 3600) / 60);
        const dtk = totalSec % 60;
        el.textContent = `Sisa ${jam}j ${String(mnt).padStart(2, '0')}m ${String(dtk).padStart(2, '0')}d`;
        if (jam < 12) {
            el.className = 'countdown-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-50 text-[#B90000] border border-red-300 tabular-nums';
        }
    });
}

updateCountdowns();
setInterval(updateCountdowns, 1000);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>