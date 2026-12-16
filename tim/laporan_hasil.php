<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/rekomendasi_helper.php';
require_login();

$user = current_user();
$role = $user['role'];

// Ambil daftar tim yang dapat diakses user
if ($role === 'Mahasiswa') {
    $stmtAcc = $pdo->prepare("
        SELECT t.id_tim, t.nama_tim, t.status_tim, il.nama_lomba
        FROM anggota_tim_lomba atl
        INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        WHERE atl.nim = :nim
        ORDER BY t.id_tim DESC
    ");
    $stmtAcc->execute([':nim' => $user['id']]);
    $accessibleTeams = $stmtAcc->fetchAll();
} elseif ($role === 'Dosen') {
    $stmtAcc = $pdo->prepare("
        SELECT DISTINCT t.id_tim, t.nama_tim, t.status_tim, il.nama_lomba
        FROM pengajuan_pembimbing pp
        INNER JOIN tim_lomba t ON t.id_tim = pp.id_tim
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        WHERE pp.nidn = :nidn AND pp.status_pengajuan = 'Disetujui'
        ORDER BY t.id_tim DESC
    ");
    $stmtAcc->execute([':nidn' => $user['id']]);
    $accessibleTeams = $stmtAcc->fetchAll();
} elseif ($role === 'Admin Prodi') {
    $accessibleTeams = $pdo->query("
        SELECT t.id_tim, t.nama_tim, t.status_tim, il.nama_lomba
        FROM tim_lomba t
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        ORDER BY t.id_tim DESC
    ")->fetchAll();
} else {
    // Peran di luar Mahasiswa / Dosen / Admin Prodi tidak berhak mengakses laporan tim.
    $accessibleTeams = [];
}

$requestedIdTim = (int)($_GET['id_tim'] ?? ($_POST['id_tim'] ?? ($accessibleTeams[0]['id_tim'] ?? 0)));
$isAuthorized   = false;
foreach ($accessibleTeams as $at) {
    if ((int)$at['id_tim'] === $requestedIdTim) {
        $isAuthorized = true;
        break;
    }
}

if ($requestedIdTim > 0 && !$isAuthorized) {
    set_flash('error', 'Anda tidak memiliki hak akses ke laporan tim tersebut.');
    header('Location: ' . base_url('dashboard.php'));
    exit;
}

// Ambil detail tim, anggota, laporan, biaya, klaim
$teamDetail      = null;
$anggotaList     = [];
$biayaList       = [];
$totalBiayaAwal  = 0.0;
$laporan         = null;
$sertifikatList  = [];
$dokumentasiList = [];
$klaimReimburse  = null;
$klaimApresiasi  = null;
$approvedAdvisor = null;

if ($requestedIdTim > 0) {
    $stmtT = $pdo->prepare("
        SELECT t.*, il.nama_lomba, il.penyelenggara, tl.nama_tingkat, ta.tahun_ajaran, ta.semester
        FROM tim_lomba t
        INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
        INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
        INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
        WHERE t.id_tim = :id_tim
        LIMIT 1
    ");
    $stmtT->execute([':id_tim' => $requestedIdTim]);
    $teamDetail = $stmtT->fetch() ?: null;

    $stmtAng = $pdo->prepare("
        SELECT m.nim, m.nama_depan, m.nama_belakang, p.nama_prodi, atl.peran_anggota
        FROM anggota_tim_lomba atl
        INNER JOIN mahasiswa m ON m.nim = atl.nim
        INNER JOIN prodi p ON p.kode_prodi = m.kode_prodi
        WHERE atl.id_tim = :id_tim
        ORDER BY (atl.peran_anggota = 'Ketua') DESC, m.nama_depan ASC
    ");
    $stmtAng->execute([':id_tim' => $requestedIdTim]);
    $anggotaList = $stmtAng->fetchAll();

    $stmtAdv = $pdo->prepare("
        SELECT pp.nidn,
               CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen
        FROM pengajuan_pembimbing pp
        INNER JOIN dosen d ON d.nidn = pp.nidn
        WHERE pp.id_tim = :id_tim AND pp.status_pengajuan = 'Disetujui'
        ORDER BY pp.id_pengajuan DESC LIMIT 1
    ");
    $stmtAdv->execute([':id_tim' => $requestedIdTim]);
    $approvedAdvisor = $stmtAdv->fetch() ?: null;

    $isMandiriTim = tim_is_mandiri($pdo, $requestedIdTim, (string)($teamDetail['status_tim'] ?? 'Pendaftaran'));

    $stmtB = $pdo->prepare("SELECT * FROM rincian_biaya_awal WHERE id_tim = :id_tim ORDER BY tanggal_transaksi DESC, id_biaya DESC");
    $stmtB->execute([':id_tim' => $requestedIdTim]);
    $biayaList = $stmtB->fetchAll();
    foreach ($biayaList as $b) {
        $totalBiayaAwal += (float)$b['nominal'];
    }

    $stmtL = $pdo->prepare("
        SELECT lhl.*, kp.nama_peringkat
        FROM laporan_hasil_lomba lhl
        INNER JOIN kategori_peringkat kp ON kp.id_peringkat = lhl.id_peringkat
        WHERE lhl.id_tim = :id_tim
        LIMIT 1
    ");
    $stmtL->execute([':id_tim' => $requestedIdTim]);
    $laporan = $stmtL->fetch() ?: null;

    if ($laporan) {
        $idLap = (int)$laporan['id_laporan'];
        $stmtS = $pdo->prepare("
            SELECT sl.*, m.nama_depan, m.nama_belakang
            FROM sertifikat_lomba sl
            INNER JOIN mahasiswa m ON m.nim = sl.nim
            WHERE sl.id_laporan = :id_lap
        ");
        $stmtS->execute([':id_lap' => $idLap]);
        $sertifikatList = $stmtS->fetchAll();

        $stmtD = $pdo->prepare("SELECT * FROM dokumentasi_karya WHERE id_laporan = :id_lap ORDER BY id_dokumentasi ASC");
        $stmtD->execute([':id_lap' => $idLap]);
        $dokumentasiList = $stmtD->fetchAll();

        $stmtKr = $pdo->prepare("SELECT * FROM klaim_reimbursement WHERE id_laporan = :id_lap LIMIT 1");
        $stmtKr->execute([':id_lap' => $idLap]);
        $klaimReimburse = $stmtKr->fetch() ?: null;

        $stmtPa = $pdo->prepare("SELECT * FROM pencairan_apresiasi WHERE id_laporan = :id_lap LIMIT 1");
        $stmtPa->execute([':id_lap' => $idLap]);
        $klaimApresiasi = $stmtPa->fetch() ?: null;
    }
}

// Proses POST (khusus Mahasiswa anggota tim)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $teamDetail && $role === 'Mahasiswa') {
    $redirectUrl = base_url('tim/laporan_hasil.php?id_tim=' . $requestedIdTim);
    require_csrf($redirectUrl);

    $action = $_POST['action'] ?? '';

    try {
        // 1. Tambah rincian_biaya_awal
        if ($action === 'add_biaya') {
            $namaPengeluaran = trim($_POST['nama_pengeluaran'] ?? '');
            $sumberDana      = $_POST['sumber_dana_talangan'] ?? 'Pribadi/Tim';
            $nominal         = (float)($_POST['nominal'] ?? 0);
            $tglTransaksi    = $_POST['tanggal_transaksi'] ?? date('Y-m-d');

            if ($namaPengeluaran === '' || $nominal <= 0 || $tglTransaksi === '') {
                throw new RuntimeException('Nama pengeluaran, nominal (> 0), dan tanggal transaksi wajib diisi.');
            }
            if (!in_array($sumberDana, ['Pribadi/Tim', 'Kerjasama Dosen Pembimbing'], true)) {
                $sumberDana = 'Pribadi/Tim';
            }

            $up = upload_berkas_aman($_FILES['bukti_struk'] ?? [], 'struk', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
            if (!$up['ok']) {
                throw new RuntimeException('Bukti struk: ' . $up['error']);
            }

            $stmt = $pdo->prepare("
                INSERT INTO rincian_biaya_awal (id_tim, nama_pengeluaran, sumber_dana_talangan, nominal, bukti_struk, tanggal_transaksi)
                VALUES (:id_tim, :nama, :sumber, :nominal, :struk, :tgl)
            ");
            $stmt->execute([
                ':id_tim'  => $requestedIdTim,
                ':nama'    => $namaPengeluaran,
                ':sumber'  => $sumberDana,
                ':nominal' => $nominal,
                ':struk'   => $up['path'],
                ':tgl'     => $tglTransaksi,
            ]);
            set_flash('success', 'Item pengeluaran biaya awal berhasil dicatat.');
        }

        // 2. Hapus rincian_biaya_awal (selama klaim reimbursement belum disetujui/cair)
        elseif ($action === 'del_biaya') {
            if ($klaimReimburse && in_array($klaimReimburse['status_pencairan'], ['Disetujui', 'Cair'], true)) {
                throw new RuntimeException('Rincian biaya tidak dapat dihapus karena klaim reimbursement sudah disetujui/cair.');
            }
            $idBiaya = (int)($_POST['id_biaya'] ?? 0);
            $pdo->prepare("DELETE FROM rincian_biaya_awal WHERE id_biaya = :id AND id_tim = :id_tim")
                ->execute([':id' => $idBiaya, ':id_tim' => $requestedIdTim]);
            set_flash('success', 'Item biaya awal berhasil dihapus.');
        }

        // 3. Submit Laporan Hasil Lomba + Sertifikat Anggota + Dokumentasi Karya
        //    (Trigger trg_kembalikan_kuota_selesai otomatis mengurangi kuota_terpakai -1)
        elseif ($action === 'submit_laporan') {
            if ($laporan) {
                throw new RuntimeException('Laporan hasil lomba untuk tim ini sudah disubmit.');
            }

            $idPeringkat     = (int)($_POST['id_peringkat'] ?? 0);
            $peringkatKustom = trim($_POST['peringkat_kustom'] ?? '');
            $statusMenang    = ((int)($_POST['status_menang'] ?? 0) === 1) ? 1 : 0;
            $tautanKarya     = trim($_POST['tautan_karya'] ?? '');

            if ($idPeringkat <= 0 || $tautanKarya === '') {
                throw new RuntimeException('Peringkat juara dan tautan karya wajib diisi.');
            }

            // Validasi & upload sertifikat tiap anggota tim
            $certNims   = $_POST['cert_nim'] ?? [];
            $certJenis  = $_POST['cert_jenis'] ?? [];
            $certNomor  = $_POST['cert_nomor'] ?? [];
            $certFiles  = $_FILES['cert_file'] ?? [];

            $uploadedCerts = [];
            foreach ($certNims as $idx => $nimAnggota) {
                $nimClean = trim((string)$nimAnggota);
                if ($nimClean === '') {
                    continue;
                }
                $singleFile = [
                    'name'     => $certFiles['name'][$idx] ?? '',
                    'type'     => $certFiles['type'][$idx] ?? '',
                    'tmp_name' => $certFiles['tmp_name'][$idx] ?? '',
                    'error'    => $certFiles['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $certFiles['size'][$idx] ?? 0,
                ];
                $upCert = upload_berkas_aman($singleFile, 'sertifikat', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
                if (!$upCert['ok']) {
                    throw new RuntimeException("Sertifikat anggota NIM {$nimClean}: " . $upCert['error']);
                }
                $jenis = ($certJenis[$idx] ?? 'Peserta') === 'Pemenang' ? 'Pemenang' : 'Peserta';
                $uploadedCerts[] = [
                    'nim'   => $nimClean,
                    'jenis' => $jenis,
                    'nomor' => trim((string)($certNomor[$idx] ?? '')),
                    'path'  => $upCert['path'],
                ];
            }
            if (empty($uploadedCerts)) {
                throw new RuntimeException('Minimal wajib mengunggah sertifikat untuk anggota tim.');
            }

            // Validasi & upload dokumentasi karya (minimal 1)
            $dokJenis = $_POST['dok_jenis'] ?? [];
            $dokKet   = $_POST['dok_keterangan'] ?? [];
            $dokFiles = $_FILES['dok_file'] ?? [];

            $uploadedDocs = [];
            $validDokJenis = ['Foto Kegiatan', 'Foto Penyerahan Hadiah', 'Tangkapan Layar Karya'];
            foreach ($dokJenis as $idx => $jenisDok) {
                if (empty($dokFiles['name'][$idx])) {
                    continue;
                }
                $singleDoc = [
                    'name'     => $dokFiles['name'][$idx] ?? '',
                    'type'     => $dokFiles['type'][$idx] ?? '',
                    'tmp_name' => $dokFiles['tmp_name'][$idx] ?? '',
                    'error'    => $dokFiles['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $dokFiles['size'][$idx] ?? 0,
                ];
                $upDoc = upload_berkas_aman($singleDoc, 'dokumentasi', ['jpg', 'jpeg', 'png', 'pdf'], 5242880);
                if (!$upDoc['ok']) {
                    throw new RuntimeException('Dokumentasi karya: ' . $upDoc['error']);
                }
                $jenisClean = in_array($jenisDok, $validDokJenis, true) ? $jenisDok : 'Foto Kegiatan';
                $uploadedDocs[] = [
                    'jenis' => $jenisClean,
                    'path'  => $upDoc['path'],
                    'ket'   => trim((string)($dokKet[$idx] ?? '')),
                ];
            }
            if (empty($uploadedDocs)) {
                throw new RuntimeException('Wajib mengunggah minimal 1 berkas dokumentasi karya/kegiatan.');
            }

            // Simpan seluruh entitas laporan dalam satu transaksi;
            // Trigger trg_kembalikan_kuota_selesai otomatis mengurangi kuota_terpakai -1 & mengubah status_tim = 'Selesai'
            $pdo->beginTransaction();

            $stmtInsLap = $pdo->prepare("
                INSERT INTO laporan_hasil_lomba
                    (id_tim, id_peringkat, peringkat_kustom, status_menang, tautan_karya, tanggal_lapor, status_verifikasi_admin)
                VALUES
                    (:id_tim, :id_peringkat, :kustom, :menang, :tautan, NOW(), 'Menunggu')
            ");
            $stmtInsLap->execute([
                ':id_tim'       => $requestedIdTim,
                ':id_peringkat' => $idPeringkat,
                ':kustom'       => $peringkatKustom !== '' ? $peringkatKustom : null,
                ':menang'       => $statusMenang,
                ':tautan'       => $tautanKarya,
            ]);
            $newIdLap = (int)$pdo->lastInsertId();

            $stmtInsCert = $pdo->prepare("
                INSERT INTO sertifikat_lomba (id_laporan, nim, jenis_sertifikat, nomor_sertifikat, file_sertifikat)
                VALUES (:id_lap, :nim, :jenis, :nomor, :file)
            ");
            foreach ($uploadedCerts as $c) {
                $stmtInsCert->execute([
                    ':id_lap' => $newIdLap,
                    ':nim'    => $c['nim'],
                    ':jenis'  => $c['jenis'],
                    ':nomor'  => $c['nomor'] !== '' ? $c['nomor'] : null,
                    ':file'   => $c['path'],
                ]);
            }

            $stmtInsDoc = $pdo->prepare("
                INSERT INTO dokumentasi_karya (id_laporan, jenis_dokumentasi, file_foto, keterangan_foto)
                VALUES (:id_lap, :jenis, :file, :ket)
            ");
            foreach ($uploadedDocs as $d) {
                $stmtInsDoc->execute([
                    ':id_lap' => $newIdLap,
                    ':jenis'  => $d['jenis'],
                    ':file'   => $d['path'],
                    ':ket'    => $d['ket'] !== '' ? $d['ket'] : null,
                ]);
            }

            $pdo->commit();
            set_flash('success', 'Laporan hasil lomba berhasil disubmit! Status tim menjadi Selesai dan kuota dosen pembimbing otomatis dikembalikan (+1 sisa kuota).');
        }

        // 4. Ajukan Klaim Reimbursement (khusus status_menang = 1)
        elseif ($action === 'ajukan_reimburse') {
            if (!$laporan || (int)$laporan['status_menang'] !== 1) {
                throw new RuntimeException('Klaim reimbursement hanya tersedia untuk tim yang berstatus menang.');
            }
            if ($klaimReimburse) {
                throw new RuntimeException('Klaim reimbursement untuk laporan ini sudah diajukan.');
            }
            if ($totalBiayaAwal <= 0) {
                throw new RuntimeException('Catat minimal 1 item pengeluaran di Rincian Biaya Awal sebelum mengajukan reimbursement.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO klaim_reimbursement (id_laporan, id_admin, total_diajukan, total_disetujui, status_pencairan, tanggal_cair)
                VALUES (:id_lap, NULL, :total, NULL, 'Diajukan', NULL)
            ");
            $stmt->execute([
                ':id_lap' => (int)$laporan['id_laporan'],
                ':total'  => $totalBiayaAwal,
            ]);
            set_flash('success', 'Klaim reimbursement sebesar ' . format_rupiah($totalBiayaAwal) . ' berhasil diajukan ke Admin Prodi.');
        }

        // 5. Ajukan Pencairan Apresiasi (khusus status_menang = 1)
        elseif ($action === 'ajukan_apresiasi') {
            if (!$laporan || (int)$laporan['status_menang'] !== 1) {
                throw new RuntimeException('Pengajuan dana apresiasi hanya tersedia untuk tim yang berstatus menang.');
            }
            if ($klaimApresiasi) {
                throw new RuntimeException('Pengajuan pencairan apresiasi untuk laporan ini sudah tercatat.');
            }
            $rekening = trim($_POST['no_rekening_tujuan'] ?? '');
            $nominalEst = max(0, (float)($_POST['nominal_apresiasi'] ?? 0));
            if ($rekening === '') {
                throw new RuntimeException('Nomor rekening tujuan dan nama bank wajib diisi.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO pencairan_apresiasi (id_laporan, id_admin, nominal_apresiasi, no_rekening_tujuan, status_transfer, tanggal_transfer)
                VALUES (:id_lap, NULL, :nominal, :rek, 'Diproses', NULL)
            ");
            $stmt->execute([
                ':id_lap'  => (int)$laporan['id_laporan'],
                ':nominal' => $nominalEst,
                ':rek'     => $rekening,
            ]);
            set_flash('success', 'Pengajuan pencairan dana apresiasi berhasil dikirim untuk diverifikasi Admin Prodi.');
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

$peringkatList = $pdo->query("SELECT * FROM kategori_peringkat ORDER BY id_peringkat ASC")->fetchAll();

$pageTitle  = 'Keuangan & Laporan Hasil Lomba';
$activeMenu = 'laporan_hasil';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (empty($accessibleTeams) || !$teamDetail): ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-10 text-center text-sm text-gray-500">
        Belum ada tim kompetisi yang tersedia.
    </div>
<?php else: ?>
    <!-- Selector Tim -->
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-gray-900"><?= e($teamDetail['nama_tim']) ?></h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($teamDetail['status_tim']) ?>">
                    <?= e($teamDetail['status_tim']) ?>
                </span>
            </div>
            <p class="text-xs text-gray-600 mt-1">
                <?= e($teamDetail['nama_lomba']) ?> &bull; <?= e($teamDetail['nama_tingkat']) ?>
                <?php if ($approvedAdvisor): ?>
                    &bull; Pembimbing: <strong><?= e($approvedAdvisor['nama_dosen']) ?></strong>
                <?php elseif (!empty($isMandiriTim)): ?>
                    &bull; <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border bg-[#000000] text-[#FFCC00] border-neutral-700 align-middle">Tanpa Pembimbing (Mandiri)</span>
                <?php endif; ?>
            </p>
        </div>

        <form method="GET" class="shrink-0">
            <select name="id_tim" onchange="this.form.submit()"
                    class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium focus:border-[#E10000] focus:outline-none">
                <?php foreach ($accessibleTeams as $at): ?>
                    <option value="<?= (int)$at['id_tim'] ?>" <?= (int)$at['id_tim'] === $requestedIdTim ? 'selected' : '' ?>>
                        <?= e($at['nama_tim']) ?> (<?= e($at['status_tim']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </section>

    <!-- 1. PENCATATAN RINCIAN BIAYA AWAL -->
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-900">1. Rincian Biaya Awal (Dana Talangan Tim / Kerjasama Dosen)</h3>
                <p class="text-xs text-gray-500 mt-0.5">Catat seluruh biaya pendaftaran, transportasi, akomodasi, atau cloud beserta bukti struk.</p>
            </div>
            <div class="px-3.5 py-1.5 rounded-lg bg-[#000000] text-white text-xs font-bold tabular-nums">
                Total Biaya: <span class="text-[#FFCC00]"><?= e(format_rupiah($totalBiayaAwal)) ?></span>
            </div>
        </div>

        <?php if ($role === 'Mahasiswa' && (!$klaimReimburse || !in_array($klaimReimburse['status_pencairan'], ['Disetujui', 'Cair'], true))): ?>
            <form method="POST" enctype="multipart/form-data" action="<?= e(base_url('tim/laporan_hasil.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60">
                <?= csrf_field() ?>
                <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                <input type="hidden" name="action" value="add_biaya">

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Nama Pengeluaran <span class="text-[#E10000]">*</span></label>
                        <input type="text" name="nama_pengeluaran" required placeholder="Contoh: Tiket Kereta / Sewa Cloud"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Sumber Dana Talangan <span class="text-[#E10000]">*</span></label>
                        <select name="sumber_dana_talangan" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            <option value="Pribadi/Tim">Pribadi/Tim</option>
                            <option value="Kerjasama Dosen Pembimbing">Kerjasama Dosen Pembimbing</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Nominal (Rp) <span class="text-[#E10000]">*</span></label>
                        <input type="number" name="nominal" min="1000" step="500" required placeholder="250000"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal <span class="text-[#E10000]">*</span></label>
                        <input type="date" name="tanggal_transaksi" value="<?= date('Y-m-d') ?>" required
                               class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Bukti Struk <span class="text-[#E10000]">*</span></label>
                        <input type="file" name="bukti_struk" required accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-xs text-gray-700 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#000000] file:text-white">
                    </div>
                </div>
                <div class="mt-3 flex justify-end">
                    <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-xs px-4 py-2 transition-colors">
                        + Tambah Biaya Awal
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Item Pengeluaran</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Sumber Dana Talangan</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Tanggal</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Nominal</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Bukti &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                    <?php if (empty($biayaList)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada rincian biaya awal yang dicatat.</td></tr>
                    <?php else: ?>
                        <?php foreach ($biayaList as $b): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-gray-900"><?= e($b['nama_pengeluaran']) ?></td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border <?= $b['sumber_dana_talangan'] === 'Kerjasama Dosen Pembimbing' ? 'bg-[#FFCC00] text-[#000000] border-amber-400' : 'bg-slate-100 text-slate-800 border-slate-200' ?>">
                                        <?= e($b['sumber_dana_talangan']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs tabular-nums"><?= e(format_tanggal_indonesia($b['tanggal_transaksi'])) ?></td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums"><?= e(format_rupiah($b['nominal'])) ?></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="<?= e(base_url($b['bukti_struk'])) ?>" target="_blank" class="text-xs font-semibold text-[#E10000] underline">Lihat Struk &nearr;</a>
                                    <?php if ($role === 'Mahasiswa' && (!$klaimReimburse || !in_array($klaimReimburse['status_pencairan'], ['Disetujui', 'Cair'], true))): ?>
                                        <form method="POST" action="<?= e(base_url('tim/laporan_hasil.php')) ?>" class="inline" onsubmit="return confirm('Hapus item biaya ini?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                                            <input type="hidden" name="action" value="del_biaya">
                                            <input type="hidden" name="id_biaya" value="<?= (int)$b['id_biaya'] ?>">
                                            <button type="submit" class="text-xs font-semibold text-[#B90000] hover:underline">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- 2. LAPORAN HASIL LOMBA, SERTIFIKAT & DOKUMENTASI -->
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-900">2. Pelaporan Hasil Lomba &amp; Pengembalian Kuota Dosen</h3>
                <p class="text-xs text-gray-500 mt-0.5">Begitu laporan hasil disubmit, status tim menjadi <strong>Selesai</strong> dan kuota dosen pembimbing otomatis dikembalikan (+1 sisa kuota).</p>
            </div>
            <?php if ($laporan): ?>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border <?= status_badge_class($laporan['status_verifikasi_admin']) ?>">
                    Verifikasi Admin: <?= e($laporan['status_verifikasi_admin']) ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($laporan): ?>
            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 rounded-xl bg-slate-50 border border-gray-200 text-sm">
                    <div>
                        <div class="text-xs text-gray-500">Capaian Peringkat</div>
                        <div class="font-bold text-gray-900 mt-0.5">
                            <?= e($laporan['nama_peringkat']) ?>
                            <?= !empty($laporan['peringkat_kustom']) ? ' — ' . e($laporan['peringkat_kustom']) : '' ?>
                        </div>
                        <div class="mt-1">
                            <?php if ((int)$laporan['status_menang'] === 1): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000] border border-amber-400">
                                    Juara / Status Menang
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-800">
                                    Partisipasi / Non-Juara
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Tanggal Lapor</div>
                        <div class="font-semibold text-gray-900 mt-0.5 tabular-nums"><?= e(format_tanggal_indonesia($laporan['tanggal_lapor'], true)) ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Tautan Karya</div>
                        <a href="<?= e($laporan['tautan_karya']) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-block mt-0.5 text-xs font-semibold text-[#E10000] underline break-all">
                            <?= e($laporan['tautan_karya']) ?> &nearr;
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">Sertifikat Anggota (<?= count($sertifikatList) ?>)</h4>
                        <div class="border border-gray-200 rounded-xl divide-y divide-gray-100">
                            <?php foreach ($sertifikatList as $sc): ?>
                                <div class="p-3 flex items-center justify-between text-xs">
                                    <div>
                                        <div class="font-semibold text-gray-900"><?= e($sc['nama_depan'] . ' ' . $sc['nama_belakang']) ?> (<?= e($sc['nim']) ?>)</div>
                                        <div class="text-gray-500"><?= e($sc['jenis_sertifikat']) ?> <?= $sc['nomor_sertifikat'] ? '&bull; No: ' . e($sc['nomor_sertifikat']) : '' ?></div>
                                    </div>
                                    <a href="<?= e(base_url($sc['file_sertifikat'])) ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-white border border-gray-300 font-semibold text-gray-800 hover:bg-gray-50">
                                        Unduh &nearr;
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">Dokumentasi Karya (<?= count($dokumentasiList) ?>)</h4>
                        <div class="border border-gray-200 rounded-xl divide-y divide-gray-100">
                            <?php foreach ($dokumentasiList as $dk): ?>
                                <div class="p-3 flex items-center justify-between text-xs">
                                    <div>
                                        <div class="font-semibold text-gray-900"><?= e($dk['jenis_dokumentasi']) ?></div>
                                        <div class="text-gray-500"><?= e($dk['keterangan_foto'] ?: '-') ?></div>
                                    </div>
                                    <a href="<?= e(base_url($dk['file_foto'])) ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-white border border-gray-300 font-semibold text-gray-800 hover:bg-gray-50">
                                        Lihat &nearr;
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($role === 'Mahasiswa'): ?>
            <form method="POST" enctype="multipart/form-data" action="<?= e(base_url('tim/laporan_hasil.php')) ?>" class="p-6 space-y-6">
                <?= csrf_field() ?>
                <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                <input type="hidden" name="action" value="submit_laporan">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Peringkat Capaian <span class="text-[#E10000]">*</span></label>
                        <select name="id_peringkat" id="selectPeringkat" required onchange="syncStatusMenang()"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                            <option value="">-- Pilih Peringkat --</option>
                            <?php foreach ($peringkatList as $pr): ?>
                                <option value="<?= (int)$pr['id_peringkat'] ?>" data-nama="<?= e($pr['nama_peringkat']) ?>">
                                    <?= e($pr['nama_peringkat']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Peringkat Khusus (Opsional)</label>
                        <input type="text" name="peringkat_kustom" placeholder="Misal: Harapan 1 / Best Paper / Top 5"
                               class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-1.5">Status Kemenangan <span class="text-[#E10000]">*</span></label>
                        <select name="status_menang" id="selectMenang" class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold focus:border-[#E10000] focus:outline-none">
                            <option value="1">Menang / Juara (Buka Klaim Dana)</option>
                            <option value="0">Peserta / Finalis (Non-Juara)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1.5">Tautan Karya (GitHub / Figma / Video Demo / Publikasi) <span class="text-[#E10000]">*</span></label>
                    <input type="url" name="tautan_karya" required placeholder="https://github.com/..."
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                </div>

                <!-- Unggah Sertifikat untuk Setiap Anggota Tim -->
                <div class="space-y-2.5 pt-2 border-t border-gray-100">
                    <h4 class="text-sm font-bold text-gray-900">Unggah Sertifikat Tiap Anggota Tim <span class="text-[#E10000]">*</span></h4>
                    <div class="space-y-2.5">
                        <?php foreach ($anggotaList as $ang): ?>
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center p-3 rounded-lg border border-gray-200 bg-slate-50/70">
                                <input type="hidden" name="cert_nim[]" value="<?= e($ang['nim']) ?>">
                                <div class="md:col-span-4 text-xs">
                                    <div class="font-bold text-gray-900"><?= e($ang['nama_depan'] . ' ' . $ang['nama_belakang']) ?></div>
                                    <div class="text-gray-500 tabular-nums"><?= e($ang['nim']) ?> &bull; <?= e($ang['peran_anggota']) ?></div>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="cert_jenis[]" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="Pemenang">Pemenang</option>
                                        <option value="Peserta">Peserta</option>
                                    </select>
                                </div>
                                <div class="md:col-span-3">
                                    <input type="text" name="cert_nomor[]" placeholder="No. Sertifikat (opsional)"
                                           class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="md:col-span-3">
                                    <input type="file" name="cert_file[]" required accept=".pdf,.jpg,.jpeg,.png"
                                           class="w-full text-xs text-gray-700 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-[#000000] file:text-white">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Unggah Dokumentasi Karya -->
                <div class="space-y-2.5 pt-2 border-t border-gray-100">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-bold text-gray-900">Unggah Dokumentasi Kegiatan / Karya <span class="text-[#E10000]">*</span></h4>
                        <button type="button" onclick="tambahBarisDok()" class="px-3 py-1.5 rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold">
                            + Tambah Dokumentasi
                        </button>
                    </div>
                    <div id="dokContainer" class="space-y-2.5">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center p-3 rounded-lg border border-gray-200 bg-slate-50/70">
                            <div class="md:col-span-3">
                                <select name="dok_jenis[]" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                                    <option value="Foto Kegiatan">Foto Kegiatan</option>
                                    <option value="Foto Penyerahan Hadiah">Foto Penyerahan Hadiah</option>
                                    <option value="Tangkapan Layar Karya">Tangkapan Layar Karya</option>
                                </select>
                            </div>
                            <div class="md:col-span-5">
                                <input type="text" name="dok_keterangan[]" placeholder="Keterangan foto/dokumentasi"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                            </div>
                            <div class="md:col-span-4">
                                <input type="file" name="dok_file[]" required accept=".jpg,.jpeg,.png,.pdf"
                                       class="w-full text-xs text-gray-700 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-[#000000] file:text-white">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex justify-end">
                    <button type="submit"
                            onclick="return confirm('Submit laporan pasca-lomba sekarang? Kuota dosen pembimbing akan otomatis dikembalikan.');"
                            class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-6 py-2.5 transition-colors">
                        Submit Laporan Hasil &amp; Kembalikan Kuota Dosen
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="p-6 text-sm text-gray-500">Tim belum mengunggah laporan hasil lomba.</div>
        <?php endif; ?>
    </section>

    <!-- 3. KLAIM REIMBURSEMENT & PENCAIRAN APRESIASI (KHUSUS STATUS MENANG = 1) -->
    <section class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
        <div>
            <h3 class="text-base font-bold text-gray-900">3. Klaim Reimbursement &amp; Pencairan Dana Apresiasi</h3>
            <p class="text-xs text-gray-500 mt-0.5">Fitur pengajuan dana khusus bagi tim yang meraih prestasi menang (<code class="bg-gray-100 px-1 rounded">status_menang = 1</code>).</p>
        </div>

        <?php if (!$laporan || (int)$laporan['status_menang'] !== 1): ?>
            <div class="p-4 rounded-lg bg-[#FFCC00]/25 border border-amber-400 text-[#000000] text-sm">
                Menu pengajuan <strong>Klaim Reimbursement</strong> dan <strong>Pencairan Apresiasi</strong> hanya terbuka apabila laporan hasil lomba telah disubmit dengan status <strong>Menang / Juara</strong>.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Klaim Reimbursement -->
                <div class="p-5 rounded-xl border border-gray-200 bg-slate-50/50 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-bold text-gray-900">Klaim Reimbursement Biaya</h4>
                        <?php if ($klaimReimburse): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($klaimReimburse['status_pencairan']) ?>">
                                <?= e($klaimReimburse['status_pencairan']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($klaimReimburse): ?>
                        <div class="space-y-1.5 text-xs text-gray-700 tabular-nums">
                            <div>Total Diajukan: <strong class="text-gray-900"><?= e(format_rupiah($klaimReimburse['total_diajukan'])) ?></strong></div>
                            <div>Total Disetujui Admin: <strong class="text-emerald-700"><?= $klaimReimburse['total_disetujui'] !== null ? e(format_rupiah($klaimReimburse['total_disetujui'])) : 'Menunggu verifikasi' ?></strong></div>
                            <div>Tanggal Cair: <strong><?= e(format_tanggal_indonesia($klaimReimburse['tanggal_cair'] ?? null)) ?></strong></div>
                        </div>
                    <?php elseif ($role === 'Mahasiswa'): ?>
                        <div class="text-xs text-gray-600">
                            Total akumulasi dari Rincian Biaya Awal tim:
                            <strong class="text-base text-gray-900 block mt-1 tabular-nums"><?= e(format_rupiah($totalBiayaAwal)) ?></strong>
                        </div>
                        <form method="POST" action="<?= e(base_url('tim/laporan_hasil.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                            <input type="hidden" name="action" value="ajukan_reimburse">
                            <button type="submit" <?= $totalBiayaAwal <= 0 ? 'disabled' : '' ?>
                                    class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] disabled:bg-gray-300 text-white font-semibold text-xs px-4 py-2.5 transition-colors">
                                Ajukan Klaim Reimbursement (<?= e(format_rupiah($totalBiayaAwal)) ?>)
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Pencairan Apresiasi -->
                <div class="p-5 rounded-xl border border-gray-200 bg-slate-50/50 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-bold text-gray-900">Pencairan Dana Apresiasi Prestasi</h4>
                        <?php if ($klaimApresiasi): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($klaimApresiasi['status_transfer']) ?>">
                                <?= e($klaimApresiasi['status_transfer']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($klaimApresiasi): ?>
                        <div class="space-y-1.5 text-xs text-gray-700 tabular-nums">
                            <div>Rekening Tujuan: <strong class="text-gray-900"><?= e($klaimApresiasi['no_rekening_tujuan']) ?></strong></div>
                            <div>Nominal Apresiasi: <strong class="text-emerald-700"><?= (float)$klaimApresiasi['nominal_apresiasi'] > 0 ? e(format_rupiah($klaimApresiasi['nominal_apresiasi'])) : 'Menunggu penetapan Admin' ?></strong></div>
                            <div>Tanggal Transfer: <strong><?= e(format_tanggal_indonesia($klaimApresiasi['tanggal_transfer'] ?? null)) ?></strong></div>
                        </div>
                    <?php elseif ($role === 'Mahasiswa'): ?>
                        <form method="POST" action="<?= e(base_url('tim/laporan_hasil.php')) ?>" class="space-y-2.5">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_tim" value="<?= $requestedIdTim ?>">
                            <input type="hidden" name="action" value="ajukan_apresiasi">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Bank &amp; No. Rekening Tujuan <span class="text-[#E10000]">*</span></label>
                                <input type="text" name="no_rekening_tujuan" required placeholder="Contoh: BNI 0887654321 a.n. Ahmad Fauzi"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-[#E10000] focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Usulan Nominal Apresiasi (opsional, ditetapkan Admin)</label>
                                <input type="number" name="nominal_apresiasi" min="0" step="50000" value="0"
                                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs tabular-nums focus:border-[#E10000] focus:outline-none">
                            </div>
                            <button type="submit"
                                    class="w-full rounded-lg bg-[#FFCC00] hover:bg-amber-400 text-[#000000] font-bold text-xs px-4 py-2.5 transition-colors">
                                Ajukan Pencairan Apresiasi
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<template id="tplDokRow">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center p-3 rounded-lg border border-gray-200 bg-slate-50/70">
        <div class="md:col-span-3">
            <select name="dok_jenis[]" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="Foto Kegiatan">Foto Kegiatan</option>
                <option value="Foto Penyerahan Hadiah">Foto Penyerahan Hadiah</option>
                <option value="Tangkapan Layar Karya">Tangkapan Layar Karya</option>
            </select>
        </div>
        <div class="md:col-span-5">
            <input type="text" name="dok_keterangan[]" placeholder="Keterangan foto/dokumentasi"
                   class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
        </div>
        <div class="md:col-span-4">
            <input type="file" name="dok_file[]" accept=".jpg,.jpeg,.png,.pdf"
                   class="w-full text-xs text-gray-700 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-[#000000] file:text-white">
        </div>
    </div>
</template>

<script>
function syncStatusMenang() {
    const selP = document.getElementById('selectPeringkat');
    const selM = document.getElementById('selectMenang');
    if (!selP || !selM) return;
    const nama = (selP.options[selP.selectedIndex]?.getAttribute('data-nama') || '').toLowerCase();
    if (nama.includes('juara')) {
        selM.value = '1';
    } else if (nama.includes('peserta') || nama.includes('finalis')) {
        selM.value = '0';
    }
}

function tambahBarisDok() {
    const tpl = document.getElementById('tplDokRow');
    const container = document.getElementById('dokContainer');
    if (tpl && container) {
        container.appendChild(tpl.content.cloneNode(true));
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>