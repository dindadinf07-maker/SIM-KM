<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/rekomendasi_helper.php';
require_login();

$user = current_user();
$role = $user['role'];

// Ambil daftar tim yang boleh diakses user
if ($role === 'Mahasiswa') {
    $stmtAccess = $pdo->prepare("
        SELECT t.id_tim, t.nama_tim, t.status_tim, il.nama_lomba
        FROM anggota_tim_lomba atl
        INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        WHERE atl.nim = :nim
        ORDER BY t.id_tim DESC
    ");
    $stmtAccess->execute([':nim' => $user['id']]);
    $accessibleTeams = $stmtAccess->fetchAll();
} elseif ($role === 'Dosen') {
    $stmtAccess = $pdo->prepare("
        SELECT DISTINCT t.id_tim, t.nama_tim, t.status_tim, il.nama_lomba
        FROM pengajuan_pembimbing pp
        INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        WHERE pp.nidn = :nidn AND pp.status_pengajuan = 'Disetujui'
        ORDER BY t.id_tim DESC
    ");
    $stmtAccess->execute([':nidn' => $user['id']]);
    $accessibleTeams = $stmtAccess->fetchAll();
} elseif ($role === 'Admin Prodi') {
    $accessibleTeams = $pdo->query("
        SELECT t.id_tim, t.nama_tim, t.status_tim, il.nama_lomba
        FROM tim_lomba t
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        ORDER BY t.id_tim DESC
    ")->fetchAll();
} else {
    // Peran di luar Mahasiswa / Dosen / Admin Prodi tidak berhak mengakses ruang kerja tim.
    $accessibleTeams = [];
}

$requestedIdTim = (int)($_GET['id_tim'] ?? ($_POST['id_tim'] ?? ($accessibleTeams[0]['id_tim'] ?? 0)));
$activeTab      = $_GET['tab'] ?? ($_POST['tab'] ?? 'draf');
if (!in_array($activeTab, ['draf', 'log', 'surat'], true)) {
    $activeTab = 'draf';
}

$isAuthorized = false;
foreach ($accessibleTeams as $at) {
    if ((int)$at['id_tim'] === $requestedIdTim) {
        $isAuthorized = true;
        break;
    }
}

if ($requestedIdTim > 0 && !$isAuthorized) {
    set_flash('error', 'Anda tidak memiliki hak akses ke ruang kerja tim tersebut.');
    header('Location: ' . base_url('dashboard.php'));
    exit;
}

// Ambil detail lengkap tim aktif
$teamDetail = null;
$approvedAdvisor = null;
$judulFinal = null;

if ($requestedIdTim > 0) {
    $stmtTeam = $pdo->prepare("
        SELECT t.*, il.nama_lomba, il.penyelenggara, tl.nama_tingkat, ta.tahun_ajaran, ta.semester
        FROM tim_lomba t
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
        INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
        WHERE t.id_tim = :id_tim
        LIMIT 1
    ");
    $stmtTeam->execute([':id_tim' => $requestedIdTim]);
    $teamDetail = $stmtTeam->fetch() ?: null;

    $stmtAdv = $pdo->prepare("
        SELECT pp.nidn,
               CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
               d.email
        FROM pengajuan_pembimbing pp
        INNER JOIN dosen d ON d.nidn = pp.nidn
        WHERE pp.id_tim = :id_tim AND pp.status_pengajuan = 'Disetujui'
        ORDER BY pp.id_pengajuan DESC
        LIMIT 1
    ");
    $stmtAdv->execute([':id_tim' => $requestedIdTim]);
    $approvedAdvisor = $stmtAdv->fetch() ?: null;

    $stmtJf = $pdo->prepare("SELECT * FROM judul_final_lomba WHERE id_tim = :id_tim LIMIT 1");
    $stmtJf->execute([':id_tim' => $requestedIdTim]);
    $judulFinal = $stmtJf->fetch() ?: null;
}

// Deteksi tim Tanpa Pembimbing (Mandiri): tidak ada pengajuan Menunggu/Disetujui
// namun status tim sudah bergerak melewati 'Pendaftaran'.
$isMandiriTim = ($teamDetail !== null)
    ? tim_is_mandiri($pdo, $requestedIdTim, (string)$teamDetail['status_tim'])
    : false;

// Proses aksi POST sesuai role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $teamDetail) {
    $redirectUrl = base_url('tim/workspace.php?id_tim=' . $requestedIdTim . '&tab=' . $activeTab);
    require_csrf($redirectUrl);

    $action = $_POST['action'] ?? '';

    try {
        // 1. Mahasiswa unggah draf proposal berversi
        if ($action === 'upload_draf' && $role === 'Mahasiswa') {
            $judulDraf = trim($_POST['judul_draf'] ?? '');
            if ($judulDraf === '') {
                throw new RuntimeException('Judul draf proposal wajib diisi.');
            }
            $up = upload_berkas_aman($_FILES['file_proposal'] ?? [], 'proposal', ['pdf', 'doc', 'docx'], 10485760);
            if (!$up['ok']) {
                throw new RuntimeException($up['error']);
            }

            $pdo->beginTransaction();
            $stmtVer = $pdo->prepare("SELECT COALESCE(MAX(versi_draf), 0) + 1 FROM draf_ide_proposal WHERE id_tim = :id_tim FOR UPDATE");
            $stmtVer->execute([':id_tim' => $requestedIdTim]);
            $nextVer = (int)$stmtVer->fetchColumn();

            $ins = $pdo->prepare("
                INSERT INTO draf_ide_proposal (id_tim, judul_draf, file_proposal, versi_draf, tanggal_unggah)
                VALUES (:id_tim, :judul, :file, :versi, NOW())
            ");
            $ins->execute([
                ':id_tim' => $requestedIdTim,
                ':judul'  => $judulDraf,
                ':file'   => $up['path'],
                ':versi'  => $nextVer,
            ]);
            $pdo->commit();
            set_flash('success', "Draf proposal versi {$nextVer} berhasil diunggah.");
        }

        // 2. Mahasiswa ajukan / perbarui judul final lomba
        elseif ($action === 'save_judul_final' && $role === 'Mahasiswa') {
            if ($judulFinal && (int)$judulFinal['status_acc_dosbing'] === 1) {
                throw new RuntimeException('Judul final sudah di-ACC oleh dosen pembimbing dan terkunci.');
            }
            $judulFix = trim($_POST['judul_fix'] ?? '');
            $abstrak  = trim($_POST['abstrak_singkat'] ?? '');
            if ($judulFix === '') {
                throw new RuntimeException('Judul final kompetisi wajib diisi.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO judul_final_lomba (id_tim, judul_fix, abstrak_singkat, tanggal_penetapan, status_acc_dosbing)
                VALUES (:id_tim, :judul, :abstrak, CURDATE(), 0)
                ON DUPLICATE KEY UPDATE
                    judul_fix = VALUES(judul_fix),
                    abstrak_singkat = VALUES(abstrak_singkat),
                    tanggal_penetapan = CURDATE(),
                    status_acc_dosbing = 0
            ");
            $stmt->execute([
                ':id_tim'  => $requestedIdTim,
                ':judul'   => $judulFix,
                ':abstrak' => $abstrak !== '' ? $abstrak : null,
            ]);
            set_flash('success', 'Judul final berhasil disimpan dan menunggu ACC dosen pembimbing.');
        }

        // 3. Dosen ACC / Revisi judul final
        elseif ($action === 'acc_judul_final' && $role === 'Dosen') {
            if (!$judulFinal) {
                throw new RuntimeException('Mahasiswa belum menetapkan judul final.');
            }
            $newAcc = ((int)($_POST['status_acc'] ?? 1) === 1) ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE judul_final_lomba SET status_acc_dosbing = :acc WHERE id_tim = :id_tim");
            $stmt->execute([':acc' => $newAcc, ':id_tim' => $requestedIdTim]);
            set_flash('success', $newAcc === 1 ? 'Judul final telah di-ACC! Mahasiswa kini dapat mengajukan Surat Tugas.' : 'Status ACC judul final dikembalikan menjadi Menunggu Revisi.');
        }

        // 4. Mahasiswa catat log bimbingan
        elseif ($action === 'add_log_bimbingan' && $role === 'Mahasiswa') {
            if (!$approvedAdvisor) {
                throw new RuntimeException('Tim belum memiliki dosen pembimbing yang disetujui.');
            }
            $tgl   = $_POST['tanggal_bimbingan'] ?? '';
            $topik = trim($_POST['topik_bahasan'] ?? '');
            if ($tgl === '' || $topik === '') {
                throw new RuntimeException('Tanggal dan topik bahasan bimbingan wajib diisi.');
            }
            $stmt = $pdo->prepare("
                INSERT INTO log_bimbingan (id_tim, nidn, tanggal_bimbingan, topik_bahasan, catatan_revisi, status_validasi)
                VALUES (:id_tim, :nidn, :tgl, :topik, NULL, 'Menunggu')
            ");
            $stmt->execute([
                ':id_tim' => $requestedIdTim,
                ':nidn'   => $approvedAdvisor['nidn'],
                ':tgl'    => $tgl,
                ':topik'  => $topik,
            ]);
            set_flash('success', 'Log bimbingan berhasil dicatat dan menunggu validasi dosen pembimbing.');
        }

        // 5. Dosen validasi log bimbingan
        elseif ($action === 'validate_log' && $role === 'Dosen') {
            $idBim   = (int)($_POST['id_bimbingan'] ?? 0);
            $catatan = trim($_POST['catatan_revisi'] ?? '');
            $stmt = $pdo->prepare("
                UPDATE log_bimbingan
                SET catatan_revisi = :catatan,
                    status_validasi = 'Tervalidasi'
                WHERE id_bimbingan = :id_bim AND id_tim = :id_tim AND nidn = :nidn
            ");
            $stmt->execute([
                ':catatan' => $catatan !== '' ? $catatan : 'Catatan bimbingan disetujui.',
                ':id_bim'  => $idBim,
                ':id_tim'  => $requestedIdTim,
                ':nidn'    => $user['id'],
            ]);
            set_flash('success', 'Catatan bimbingan berhasil divalidasi.');
        }

        // 6. Mahasiswa ajukan surat dispensasi
        elseif ($action === 'ajukan_dispensasi' && $role === 'Mahasiswa') {
            $mulai     = $_POST['tanggal_izin_mulai'] ?? '';
            $selesai   = $_POST['tanggal_izin_selesai'] ?? '';
            $keperluan = trim($_POST['keperluan'] ?? '');
            if ($mulai === '' || $selesai === '' || $keperluan === '') {
                throw new RuntimeException('Tanggal mulai, tanggal selesai, dan keperluan dispensasi wajib diisi.');
            }
            if ($selesai < $mulai) {
                throw new RuntimeException('Tanggal izin selesai tidak boleh lebih awal dari tanggal mulai.');
            }
            $stmt = $pdo->prepare("
                INSERT INTO surat_dispensasi (id_tim, nomor_surat, tanggal_izin_mulai, tanggal_izin_selesai, keperluan, status_surat)
                VALUES (:id_tim, NULL, :mulai, :selesai, :keperluan, 'Diajukan')
            ");
            $stmt->execute([
                ':id_tim'    => $requestedIdTim,
                ':mulai'     => $mulai,
                ':selesai'   => $selesai,
                ':keperluan' => $keperluan,
            ]);
            set_flash('success', 'Permohonan Surat Dispensasi berhasil diajukan ke Admin Prodi.');
        }

        // 7. Mahasiswa ajukan surat tugas (Wajib Pembimbing Disetujui & Judul Final ACC;
        //    tim Mandiri dikecualikan dari syarat dosbing)
        elseif ($action === 'ajukan_surat_tugas' && $role === 'Mahasiswa') {
            if (!$isMandiriTim && (!$approvedAdvisor || !$judulFinal || (int)$judulFinal['status_acc_dosbing'] !== 1)) {
                throw new RuntimeException('Pengajuan Surat Tugas terkunci: pastikan dosen pembimbing telah disetujui dan judul final sudah di-ACC.');
            }
            $cekSt = $pdo->prepare("SELECT id_surat_tugas FROM surat_tugas WHERE id_tim = :id_tim LIMIT 1");
            $cekSt->execute([':id_tim' => $requestedIdTim]);
            if ($cekSt->fetchColumn()) {
                throw new RuntimeException('Surat Tugas untuk tim ini sudah pernah diajukan.');
            }
            $pdo->prepare("INSERT INTO surat_tugas (id_tim, status_verifikasi) VALUES (:id_tim, 'Diajukan')")
                ->execute([':id_tim' => $requestedIdTim]);
            set_flash('success', 'Permohonan Surat Tugas berhasil diajukan ke Admin Prodi.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    header('Location: ' . $redirectUrl);
    exit;
}

// Ambil data tab workspace untuk tim aktif
$anggotaList    = [];
$drafList       = [];
$logList        = [];
$dispensasiList = [];
$suratTugas     = null;

if ($teamDetail) {
    $stmtAng = $pdo->prepare("
        SELECT m.nim, m.nama_depan, m.nama_belakang, m.angkatan, p.nama_prodi, atl.peran_anggota
        FROM anggota_tim_lomba atl
        INNER JOIN mahasiswa m ON m.nim = atl.nim
        INNER JOIN prodi p ON p.kode_prodi = m.kode_prodi
        WHERE atl.id_tim = :id_tim
        ORDER BY (atl.peran_anggota = 'Ketua') DESC, m.nama_depan ASC
    ");
    $stmtAng->execute([':id_tim' => $requestedIdTim]);
    $anggotaList = $stmtAng->fetchAll();

    $stmtDraf = $pdo->prepare("SELECT * FROM draf_ide_proposal WHERE id_tim = :id_tim ORDER BY versi_draf DESC, id_draf DESC");
    $stmtDraf->execute([':id_tim' => $requestedIdTim]);
    $drafList = $stmtDraf->fetchAll();

    $stmtLog = $pdo->prepare("SELECT * FROM log_bimbingan WHERE id_tim = :id_tim ORDER BY tanggal_bimbingan DESC, id_bimbingan DESC");
    $stmtLog->execute([':id_tim' => $requestedIdTim]);
    $logList = $stmtLog->fetchAll();

    $stmtDispen = $pdo->prepare("SELECT * FROM surat_dispensasi WHERE id_tim = :id_tim ORDER BY id_dispen DESC");
    $stmtDispen->execute([':id_tim' => $requestedIdTim]);
    $dispensasiList = $stmtDispen->fetchAll();

    $stmtSt = $pdo->prepare("
        SELECT st.*, a.nama_admin
        FROM surat_tugas st
        LEFT JOIN admin_prodi a ON a.id_admin = st.id_admin
        WHERE st.id_tim = :id_tim
        LIMIT 1
    ");
    $stmtSt->execute([':id_tim' => $requestedIdTim]);
    $suratTugas = $stmtSt->fetch() ?: null;
}

$hasAdvisor = ($approvedAdvisor !== null);
$isJudulAcc = ($judulFinal !== null && (int)$judulFinal['status_acc_dosbing'] === 1);
$canRequestSuratTugas = ($isMandiriTim || ($hasAdvisor && $isJudulAcc));

$pageTitle  = 'Ruang Kerja Bimbingan';
$activeMenu = 'workspace';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (empty($accessibleTeams) || !$teamDetail): ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-10 text-center space-y-3">
        <p class="text-sm text-gray-600">
            <?= $role === 'Dosen' ? 'Belum ada tim bimbingan aktif yang disetujui untuk Anda.' : 'Belum ada tim yang tersedia untuk ruang kerja bimbingan.' ?>
        </p>
        <?php if ($role === 'Mahasiswa'): ?>
            <a href="<?= e(base_url('mahasiswa/daftar_tim.php')) ?>" class="inline-flex items-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white text-sm font-semibold px-4 py-2.5">
                + Daftarkan Tim Baru
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Header Tim & Selector -->
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-gray-900"><?= e($teamDetail['nama_tim']) ?></h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($teamDetail['status_tim']) ?>">
                        <?= e($teamDetail['status_tim']) ?>
                    </span>
                </div>
                <p class="text-xs text-gray-600">
                    <?= e($teamDetail['nama_lomba']) ?> &bull; <?= e($teamDetail['nama_tingkat']) ?> &bull; TA <?= e($teamDetail['tahun_ajaran']) ?> (<?= e($teamDetail['semester']) ?>)
                </p>
                <p class="text-xs text-gray-600">
                    <strong>Dosen Pembimbing:</strong>
                    <?php if ($approvedAdvisor): ?>
                        <span class="text-emerald-800 font-semibold"><?= e($approvedAdvisor['nama_dosen']) ?></span>
                    <?php elseif ($isMandiriTim): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border bg-[#000000] text-[#FFCC00] border-neutral-700 align-middle">Tanpa Pembimbing (Mandiri)</span>
                    <?php else: ?>
                        <span class="text-[#B90000] font-semibold">Belum ada pembimbing disetujui</span>
                    <?php endif; ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
                    <select name="id_tim" onchange="this.form.submit()"
                            class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium focus:border-[#E10000] focus:outline-none">
                        <?php foreach ($accessibleTeams as $at): ?>
                            <option value="<?= (int)$at['id_tim'] ?>" <?= (int)$at['id_tim'] === $requestedIdTim ? 'selected' : '' ?>>
                                <?= e($at['nama_tim']) ?> (<?= e($at['status_tim']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <a href="<?= e(base_url('tim/laporan_hasil.php?id_tim=' . $requestedIdTim)) ?>"
                   class="inline-flex items-center justify-center rounded-lg bg-white border border-[#E10000] text-[#E10000] hover:bg-[#E10000] hover:text-white font-semibold text-xs px-3.5 py-2 transition-colors">
                    Laporan Hasil &amp; Biaya &rarr;
                </a>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 pt-3 border-t border-gray-100 text-xs">
            <?php foreach ($anggotaList as $ang): ?>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-gray-200 text-gray-800">
                    <strong class="<?= $ang['peran_anggota'] === 'Ketua' ? 'text-[#E10000]' : 'text-gray-600' ?>"><?= e($ang['peran_anggota']) ?>:</strong>
                    <?= e($ang['nama_depan'] . ' ' . $ang['nama_belakang']) ?> (<?= e($ang['nama_prodi']) ?> '<?= substr((string)$ang['angkatan'], -2) ?>)
                </span>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Navigasi Tab Workspace -->
    <div class="border-b border-gray-200 bg-white rounded-t-xl px-4 pt-3 flex flex-wrap gap-2">
        <?php
        $tabs = [
            'draf'  => 'Draf & Judul Final',
            'log'   => 'Log Bimbingan (' . count($logList) . ')',
            'surat' => 'Pengajuan Surat',
        ];
        foreach ($tabs as $slug => $label):
            $isTabActive = ($activeTab === $slug);
        ?>
            <a href="<?= e(base_url('tim/workspace.php?id_tim=' . $requestedIdTim . '&tab=' . $slug)) ?>"
               class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors <?= $isTabActive ? 'border-[#E10000] text-[#E10000]' : 'border-transparent text-gray-500 hover:text-gray-900' ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- TAB 1: DRAF PROPOSAL BERVERSI & JUDUL FINAL -->
    <?php if ($activeTab === 'draf'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Panel Judul Final & ACC Dosbing -->
            <section class="lg:col-span-5 bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Penetapan Judul Final Lomba</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Syarat wajib pengajuan Surat Tugas adalah Judul Final telah di-ACC dosen pembimbing.</p>
                    </div>
                    <?php if ($judulFinal): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= $isJudulAcc ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#FFCC00] text-[#000000] border-amber-400' ?>">
                            <?= $isJudulAcc ? 'Sudah ACC Dosbing' : 'Menunggu ACC' ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($role === 'Mahasiswa'): ?>
                    <form method="POST" action="<?= e(base_url('tim/workspace.php')) ?>" class="space-y-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                        <input type="hidden" name="tab" value="draf">
                        <input type="hidden" name="action" value="save_judul_final">

                        <div>
                            <label class="block text-sm font-medium text-gray-800 mb-1.5">Judul Final <span class="text-[#E10000]">*</span></label>
                            <input type="text" name="judul_fix" required <?= $isJudulAcc ? 'readonly' : '' ?>
                                   value="<?= e($judulFinal['judul_fix'] ?? $teamDetail['ide_judul_awal']) ?>"
                                   class="w-full rounded-lg border border-gray-300 <?= $isJudulAcc ? 'bg-gray-50' : 'bg-white' ?> px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-800 mb-1.5">Abstrak Singkat</label>
                            <textarea name="abstrak_singkat" rows="4" <?= $isJudulAcc ? 'readonly' : '' ?>
                                      placeholder="Ringkasan solusi, metode, dan luaran karya..."
                                      class="w-full rounded-lg border border-gray-300 <?= $isJudulAcc ? 'bg-gray-50' : 'bg-white' ?> px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none"><?= e($judulFinal['abstrak_singkat'] ?? '') ?></textarea>
                        </div>
                        <?php if (!$isJudulAcc): ?>
                            <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                <?= $judulFinal ? 'Perbarui Judul Final' : 'Tetapkan Judul Final' ?>
                            </button>
                        <?php else: ?>
                            <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                                Judul final telah disetujui pada <?= e(format_tanggal_indonesia($judulFinal['tanggal_penetapan'])) ?>. Menu pengajuan Surat Tugas sekarang terbuka.
                            </div>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <?php if (!$judulFinal): ?>
                        <div class="p-4 rounded-lg bg-slate-50 border border-gray-200 text-xs text-gray-500">
                            Mahasiswa belum mengajukan penetapan judul final.
                        </div>
                    <?php else: ?>
                        <div class="space-y-3 text-sm">
                            <div class="p-3.5 rounded-lg bg-slate-50 border border-gray-200">
                                <div class="text-xs text-gray-500">Judul Diajukan</div>
                                <div class="font-bold text-gray-900 mt-0.5"><?= e($judulFinal['judul_fix']) ?></div>
                                <div class="text-xs text-gray-600 mt-2"><?= e($judulFinal['abstrak_singkat'] ?: 'Tidak ada abstrak.') ?></div>
                                <div class="text-[11px] text-gray-400 mt-2">Tanggal penetapan: <?= e(format_tanggal_indonesia($judulFinal['tanggal_penetapan'])) ?></div>
                            </div>

                            <?php if ($role === 'Dosen'): ?>
                                <form method="POST" action="<?= e(base_url('tim/workspace.php')) ?>" class="flex items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                                    <input type="hidden" name="tab" value="draf">
                                    <input type="hidden" name="action" value="acc_judul_final">
                                    <?php if (!$isJudulAcc): ?>
                                        <input type="hidden" name="status_acc" value="1">
                                        <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                            ACC Judul Final
                                        </button>
                                    <?php else: ?>
                                        <input type="hidden" name="status_acc" value="0">
                                        <button type="submit" class="w-full rounded-lg bg-white border border-red-300 text-[#B90000] hover:bg-red-50 font-semibold text-xs px-4 py-2 transition-colors">
                                            Batalkan ACC (Minta Revisi)
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

            <!-- Panel Unggah & Riwayat Draf Proposal Berversi -->
            <section class="lg:col-span-7 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-base font-bold text-gray-900">Draf Proposal Berversi (<?= count($drafList) ?>)</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Setiap unggahan baru otomatis mencatat nomor versi berurutan (v1, v2, v3, ...).</p>
                </div>

                <?php if ($role === 'Mahasiswa'): ?>
                    <form method="POST" enctype="multipart/form-data" action="<?= e(base_url('tim/workspace.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 space-y-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                        <input type="hidden" name="tab" value="draf">
                        <input type="hidden" name="action" value="upload_draf">

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-5">
                                <label class="block text-xs font-medium text-gray-700 mb-1">Judul / Catatan Versi Draf <span class="text-[#E10000]">*</span></label>
                                <input type="text" name="judul_draf" required placeholder="Contoh: Revisi Bab 2 Metode AI"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-medium text-gray-700 mb-1">File Proposal (PDF/DOCX, maks 10MB) <span class="text-[#E10000]">*</span></label>
                                <input type="file" name="file_proposal" required accept=".pdf,.doc,.docx"
                                       class="w-full text-xs text-gray-700 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#000000] file:text-white hover:file:bg-[#E10000]">
                            </div>
                            <div class="sm:col-span-3">
                                <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                                    Unggah Draf
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Versi</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Judul Draf</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tanggal Unggah</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Berkas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                            <?php if (empty($drafList)): ?>
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada draf proposal yang diunggah.</td></tr>
                            <?php else: ?>
                                <?php foreach ($drafList as $dr): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000] tabular-nums">
                                                v<?= (int)$dr['versi_draf'] ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-medium text-gray-900"><?= e($dr['judul_draf']) ?></td>
                                        <td class="px-4 py-3 text-xs text-gray-600 tabular-nums"><?= e(format_tanggal_indonesia($dr['tanggal_unggah'], true)) ?></td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="<?= e(base_url($dr['file_proposal'])) ?>" target="_blank"
                                               class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-800 hover:bg-gray-50">
                                                Unduh &nearr;
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

    <!-- TAB 2: LOG BIMBINGAN -->
    <?php elseif ($activeTab === 'log'): ?>
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-base font-bold text-gray-900">Catatan &amp; Validasi Log Bimbingan</h3>
                <p class="text-xs text-gray-500 mt-0.5">Mahasiswa mencatat progres bimbingan, lalu Dosen Pembimbing mengisi catatan revisi &amp; memvalidasi.</p>
            </div>

            <?php if ($role === 'Mahasiswa'): ?>
                <form method="POST" action="<?= e(base_url('tim/workspace.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                    <input type="hidden" name="tab" value="log">
                    <input type="hidden" name="action" value="add_log_bimbingan">

                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Bimbingan <span class="text-[#E10000]">*</span></label>
                        <input type="date" name="tanggal_bimbingan" value="<?= date('Y-m-d') ?>" required
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div class="md:col-span-7">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Topik Bahasan / Progres <span class="text-[#E10000]">*</span></label>
                        <input type="text" name="topik_bahasan" required placeholder="Contoh: Diskusi arsitektur sistem dan evaluasi akurasi model"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" <?= !$hasAdvisor ? 'disabled' : '' ?>
                                class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] disabled:bg-gray-300 text-white font-semibold text-sm px-4 py-2 transition-colors">
                            + Catat Log
                        </button>
                    </div>
                </form>
                <?php if ($isMandiriTim): ?>
                    <div class="px-6 py-3 bg-[#FFCC00]/20 border-b border-amber-300 text-xs text-[#000000]">
                        Tim <strong>Tanpa Pembimbing (Mandiri)</strong> tidak memiliki dosen pembimbing sehingga pencatatan log bimbingan tidak berlaku. Proses persiapan karya, pengajuan surat, dan pelaporan hasil tetap dapat diakses penuh.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tanggal</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Topik Bahasan</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Catatan Revisi Dosen</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                            <?php if ($role === 'Dosen'): ?>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Validasi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                        <?php if (empty($logList)): ?>
                            <tr><td colspan="<?= $role === 'Dosen' ? 5 : 4 ?>" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada catatan bimbingan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logList as $log): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3.5 text-xs font-medium tabular-nums whitespace-nowrap"><?= e(format_tanggal_indonesia($log['tanggal_bimbingan'])) ?></td>
                                    <td class="px-4 py-3.5 font-medium text-gray-900"><?= e($log['topik_bahasan']) ?></td>
                                    <td class="px-4 py-3.5 text-xs text-gray-600"><?= e($log['catatan_revisi'] ?: '-') ?></td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($log['status_validasi']) ?>">
                                            <?= e($log['status_validasi']) ?>
                                        </span>
                                    </td>
                                    <?php if ($role === 'Dosen'): ?>
                                        <td class="px-4 py-3.5 text-right">
                                            <?php if ($log['status_validasi'] === 'Menunggu'): ?>
                                                <form method="POST" action="<?= e(base_url('tim/workspace.php')) ?>" class="inline-flex items-center gap-1.5">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                                                    <input type="hidden" name="tab" value="log">
                                                    <input type="hidden" name="action" value="validate_log">
                                                    <input type="hidden" name="id_bimbingan" value="<?= (int)$log['id_bimbingan'] ?>">
                                                    <input type="text" name="catatan_revisi" placeholder="Catatan revisi (opsional)"
                                                           class="w-44 rounded-lg border border-gray-300 px-2.5 py-1 text-xs focus:border-[#E10000] focus:outline-none">
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#E10000] hover:bg-[#B90000] text-white">
                                                        Validasi
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-emerald-700 font-semibold">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <!-- TAB 3: PENGAJUAN SURAT DISPENSASI & SURAT TUGAS -->
    <?php elseif ($activeTab === 'surat'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Surat Tugas (Gated by ACC Judul Final) -->
            <section class="lg:col-span-5 bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Surat Tugas Kompetisi</h3>
                    <p class="text-xs text-gray-500 mt-0.5"><?= $isMandiriTim ? 'Tim Tanpa Pembimbing (Mandiri) dapat langsung mengajukan Surat Tugas ke Admin Prodi tanpa ACC dosbing.' : 'Surat Tugas hanya dapat diajukan setelah pembimbing disetujui dan judul final di-ACC.' ?></p>
                </div>

                <!-- Checklist Syarat -->
                <div class="p-4 rounded-xl bg-slate-50 border border-gray-200 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-700">1. Dosen Pembimbing Disetujui</span>
                        <?php if ($isMandiriTim): ?>
                            <span class="font-bold text-gray-700">Tidak diperlukan (Mandiri)</span>
                        <?php else: ?>
                            <span class="font-bold <?= $hasAdvisor ? 'text-emerald-700' : 'text-[#B90000]' ?>">
                                <?= $hasAdvisor ? 'Terpenuhi' : 'Belum' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-700">2. Judul Final Di-ACC Dosbing</span>
                        <?php if ($isMandiriTim): ?>
                            <span class="font-bold text-gray-700">Tidak diperlukan (Mandiri)</span>
                        <?php else: ?>
                            <span class="font-bold <?= $isJudulAcc ? 'text-emerald-700' : 'text-[#B90000]' ?>">
                                <?= $isJudulAcc ? 'Terpenuhi' : 'Belum' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($suratTugas): ?>
                    <div class="p-4 rounded-xl border border-gray-200 space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-gray-500">Status Verifikasi</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($suratTugas['status_verifikasi']) ?>">
                                <?= e($suratTugas['status_verifikasi']) ?>
                            </span>
                        </div>
                        <div class="text-xs text-gray-700"><strong>Nomor Surat:</strong> <?= e($suratTugas['nomor_surat'] ?: 'Menunggu penerbitan Admin') ?></div>
                        <div class="text-xs text-gray-700"><strong>Tanggal Terbit:</strong> <?= e(format_tanggal_indonesia($suratTugas['tanggal_terbit'] ?? null)) ?></div>
                        <?php if (!empty($suratTugas['file_surat_tugas'])): ?>
                            <a href="<?= e(base_url($suratTugas['file_surat_tugas'])) ?>" target="_blank"
                               class="mt-2 inline-flex items-center justify-center w-full rounded-lg bg-[#000000] hover:bg-[#E10000] text-white font-semibold text-xs px-4 py-2.5 transition-colors">
                                Unduh File Surat Tugas &nearr;
                            </a>
                        <?php endif; ?>
                    </div>
                <?php elseif (!$canRequestSuratTugas): ?>
                    <div class="p-4 rounded-lg bg-[#FFCC00]/25 border border-amber-400 text-[#000000] text-xs font-medium">
                        Tombol pengajuan Surat Tugas masih terkunci. Selesaikan ACC Judul Final oleh dosen pembimbing pada tab <strong>Draf &amp; Judul Final</strong>.
                    </div>
                    <button type="button" disabled class="w-full rounded-lg bg-gray-200 text-gray-500 font-semibold text-sm px-4 py-2.5 cursor-not-allowed">
                        Ajukan Surat Tugas (Terkunci)
                    </button>
                <?php elseif ($role === 'Mahasiswa'): ?>
                    <form method="POST" action="<?= e(base_url('tim/workspace.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                        <input type="hidden" name="tab" value="surat">
                        <input type="hidden" name="action" value="ajukan_surat_tugas">
                        <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                            Ajukan Surat Tugas ke Admin Prodi
                        </button>
                    </form>
                <?php endif; ?>
            </section>

            <!-- Surat Dispensasi -->
            <section class="lg:col-span-7 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-base font-bold text-gray-900">Permohonan Surat Dispensasi Perkuliahan</h3>
                </div>

                <?php if ($role === 'Mahasiswa'): ?>
                    <form method="POST" action="<?= e(base_url('tim/workspace.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 space-y-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                        <input type="hidden" name="tab" value="surat">
                        <input type="hidden" name="action" value="ajukan_dispensasi">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Izin Mulai <span class="text-[#E10000]">*</span></label>
                                <input type="date" name="tanggal_izin_mulai" required
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Izin Selesai <span class="text-[#E10000]">*</span></label>
                                <input type="date" name="tanggal_izin_selesai" required
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="text" name="keperluan" required placeholder="Keperluan dispensasi (contoh: Mengikuti Babak Final GEMASTIK)"
                                   class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors shrink-0">
                                + Ajukan Dispensasi
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Periode Izin</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Keperluan</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Nomor Surat</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                            <?php if (empty($dispensasiList)): ?>
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan surat dispensasi.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dispensasiList as $sd): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-xs tabular-nums whitespace-nowrap">
                                            <?= e(format_tanggal_indonesia($sd['tanggal_izin_mulai'])) ?> –<br><?= e(format_tanggal_indonesia($sd['tanggal_izin_selesai'])) ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900"><?= e($sd['keperluan']) ?></td>
                                        <td class="px-4 py-3 text-xs font-mono text-gray-700"><?= e($sd['nomor_surat'] ?: '-') ?></td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($sd['status_surat']) ?>">
                                                <?= e($sd['status_surat']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
