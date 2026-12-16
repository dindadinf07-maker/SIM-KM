<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/rekomendasi_helper.php';
require_role(['Admin Prodi']);

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('admin/verifikasi_surat.php'));
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'update_dispensasi') {
            $idDispen   = (int)($_POST['id_dispen'] ?? 0);
            $nomorSurat = trim($_POST['nomor_surat'] ?? '');
            $status     = $_POST['status_surat'] ?? 'Diproses';
            if (!in_array($status, ['Diajukan', 'Diproses', 'Terbit', 'Ditolak'], true)) {
                throw new RuntimeException('Status surat dispensasi tidak valid.');
            }
            if ($status === 'Terbit' && $nomorSurat === '') {
                throw new RuntimeException('Nomor surat wajib diisi sebelum menerbitkan surat dispensasi.');
            }

            $stmt = $pdo->prepare("
                UPDATE surat_dispensasi
                SET nomor_surat = :nomor, status_surat = :status
                WHERE id_dispen = :id
            ");
            $stmt->execute([
                ':nomor'  => $nomorSurat !== '' ? $nomorSurat : null,
                ':status' => $status,
                ':id'     => $idDispen,
            ]);
            set_flash('success', 'Status surat dispensasi berhasil diperbarui.');
        } elseif ($action === 'update_surat_tugas') {
            $idSt       = (int)($_POST['id_surat_tugas'] ?? 0);
            $nomorSurat = trim($_POST['nomor_surat'] ?? '');
            $tglTerbit  = $_POST['tanggal_terbit'] ?? date('Y-m-d');
            $status     = $_POST['status_verifikasi'] ?? 'Terbit';

            if (!in_array($status, ['Diajukan', 'Terbit', 'Ditolak'], true)) {
                throw new RuntimeException('Status verifikasi surat tugas tidak valid.');
            }

            $stmtCur = $pdo->prepare("SELECT * FROM surat_tugas WHERE id_surat_tugas = :id LIMIT 1");
            $stmtCur->execute([':id' => $idSt]);
            $cur = $stmtCur->fetch();
            if (!$cur) {
                throw new RuntimeException('Data surat tugas tidak ditemukan.');
            }

            $filePath = $cur['file_surat_tugas'];
            if (!empty($_FILES['file_surat_tugas']['name'])) {
                $up = upload_berkas_aman($_FILES['file_surat_tugas'], 'surat_tugas', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
                if (!$up['ok']) {
                    throw new RuntimeException($up['error']);
                }
                $filePath = $up['path'];
            }

            if ($status === 'Terbit' && $nomorSurat === '') {
                throw new RuntimeException('Nomor surat tugas wajib diisi untuk status Terbit.');
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                UPDATE surat_tugas
                SET id_admin = :id_admin,
                    nomor_surat = :nomor,
                    tanggal_terbit = :tgl,
                    file_surat_tugas = :file,
                    status_verifikasi = :status
                WHERE id_surat_tugas = :id
            ");
            $stmt->execute([
                ':id_admin' => (int)$user['id'],
                ':nomor'    => $nomorSurat !== '' ? $nomorSurat : null,
                ':tgl'      => $status === 'Terbit' ? ($tglTerbit !== '' ? $tglTerbit : date('Y-m-d')) : null,
                ':file'     => $filePath,
                ':status'   => $status,
                ':id'       => $idSt,
            ]);

            if ($status === 'Terbit') {
                $pdo->prepare("UPDATE tim_lomba SET status_tim = 'Pelaksanaan' WHERE id_tim = :id_tim AND status_tim = 'Bimbingan'")
                    ->execute([':id_tim' => (int)$cur['id_tim']]);
            }
            $pdo->commit();
            set_flash('success', 'Verifikasi Surat Tugas berhasil disimpan.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    header('Location: ' . base_url('admin/verifikasi_surat.php'));
    exit;
}

// Ambil seluruh Surat Tugas
$suratTugasList = $pdo->query("
    SELECT
        st.*,
        t.nama_tim,
        il.nama_lomba,
        jf.judul_fix,
        jf.status_acc_dosbing,
        (
            SELECT CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, ''))
            FROM pengajuan_pembimbing pp
            INNER JOIN dosen d ON d.nidn = pp.nidn
            WHERE pp.id_tim = t.id_tim AND pp.status_pengajuan = 'Disetujui'
            ORDER BY pp.id_pengajuan DESC LIMIT 1
        ) AS nama_pembimbing
    FROM surat_tugas st
    INNER JOIN tim_lomba t ON t.id_tim = st.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    LEFT JOIN judul_final_lomba jf ON jf.id_tim = t.id_tim
    ORDER BY FIELD(st.status_verifikasi, 'Diajukan', 'Terbit', 'Ditolak'), st.id_surat_tugas DESC
")->fetchAll();

// Ambil seluruh Surat Dispensasi
$dispensasiList = $pdo->query("
    SELECT sd.*, t.nama_tim, il.nama_lomba
    FROM surat_dispensasi sd
    INNER JOIN tim_lomba t ON t.id_tim = sd.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    ORDER BY FIELD(sd.status_surat, 'Diajukan', 'Diproses', 'Terbit', 'Ditolak'), sd.id_dispen DESC
")->fetchAll();

$pageTitle  = 'Verifikasi & Penerbitan Surat';
$activeMenu = 'verifikasi_surat';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Bagian 1: Surat Tugas -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h2 class="text-base font-bold text-gray-900">Verifikasi Surat Tugas Kompetisi (<?= count($suratTugasList) ?>)</h2>
            <p class="text-xs text-gray-500 mt-0.5">Isi nomor surat, tanggal terbit, dan unggah file PDF surat tugas resmi untuk tim yang judul finalnya sudah ACC.</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tim, Lomba &amp; Judul Final</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Pembimbing</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Penerbitan Nomor &amp; Unggah Berkas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($suratTugasList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan surat tugas.</td></tr>
                <?php else: ?>
                    <?php foreach ($suratTugasList as $st): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3.5 align-top max-w-xs">
                                <div class="font-bold text-gray-900"><?= e($st['nama_tim']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($st['nama_lomba']) ?></div>
                                <div class="text-xs text-gray-700 mt-1">
                                    <strong>Judul ACC:</strong> <?= e($st['judul_fix'] ?? '-') ?>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-top text-xs font-medium text-gray-800">
                                <?= e($st['nama_pembimbing'] ?? '-') ?>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($st['status_verifikasi']) ?>">
                                    <?= e($st['status_verifikasi']) ?>
                                </span>
                                <?php if (!empty($st['file_surat_tugas'])): ?>
                                    <div class="mt-1.5">
                                        <a href="<?= e(base_url($st['file_surat_tugas'])) ?>" target="_blank" class="text-xs font-semibold text-[#E10000] underline">
                                            File Tersimpan &nearr;
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <form method="POST" enctype="multipart/form-data" action="<?= e(base_url('admin/verifikasi_surat.php')) ?>" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-w-md">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_surat_tugas">
                                    <input type="hidden" name="id_surat_tugas" value="<?= (int)$st['id_surat_tugas'] ?>">
                                    <input type="text" name="nomor_surat" value="<?= e($st['nomor_surat'] ?? '') ?>" placeholder="Nomor Surat (ST-...)"
                                           class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#E10000] focus:outline-none">
                                    <input type="date" name="tanggal_terbit" value="<?= e($st['tanggal_terbit'] ?? date('Y-m-d')) ?>"
                                           class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#E10000] focus:outline-none">
                                    <input type="file" name="file_surat_tugas" accept=".pdf,.jpg,.jpeg,.png"
                                           class="sm:col-span-2 text-xs text-gray-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-gray-900 file:text-white">
                                    <select name="status_verifikasi" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold focus:border-[#E10000] focus:outline-none">
                                        <option value="Diajukan" <?= $st['status_verifikasi'] === 'Diajukan' ? 'selected' : '' ?>>Diajukan</option>
                                        <option value="Terbit" <?= $st['status_verifikasi'] === 'Terbit' ? 'selected' : '' ?>>Terbit</option>
                                        <option value="Ditolak" <?= $st['status_verifikasi'] === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                    </select>
                                    <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white text-xs font-semibold px-3 py-1.5">
                                        Simpan &amp; Terbitkan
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

<!-- Bagian 2: Surat Dispensasi -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-base font-bold text-gray-900">Verifikasi Surat Dispensasi Perkuliahan (<?= count($dispensasiList) ?>)</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tim &amp; Kompetisi</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Periode &amp; Keperluan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Proses Verifikasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($dispensasiList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan surat dispensasi.</td></tr>
                <?php else: ?>
                    <?php foreach ($dispensasiList as $sd): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-bold text-gray-900"><?= e($sd['nama_tim']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($sd['nama_lomba']) ?></div>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <div class="text-xs font-semibold text-gray-800 tabular-nums">
                                    <?= e(format_tanggal_indonesia($sd['tanggal_izin_mulai'])) ?> – <?= e(format_tanggal_indonesia($sd['tanggal_izin_selesai'])) ?>
                                </div>
                                <div class="text-xs text-gray-600 mt-0.5"><?= e($sd['keperluan']) ?></div>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($sd['status_surat']) ?>">
                                    <?= e($sd['status_surat']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right">
                                <form method="POST" action="<?= e(base_url('admin/verifikasi_surat.php')) ?>" class="inline-flex flex-wrap items-center justify-end gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_dispensasi">
                                    <input type="hidden" name="id_dispen" value="<?= (int)$sd['id_dispen'] ?>">
                                    <input type="text" name="nomor_surat" value="<?= e($sd['nomor_surat'] ?? '') ?>" placeholder="Nomor Surat"
                                           class="w-44 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#E10000] focus:outline-none">
                                    <select name="status_surat" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold focus:border-[#E10000] focus:outline-none">
                                        <?php foreach (['Diajukan', 'Diproses', 'Terbit', 'Ditolak'] as $opt): ?>
                                            <option value="<?= e($opt) ?>" <?= $sd['status_surat'] === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
