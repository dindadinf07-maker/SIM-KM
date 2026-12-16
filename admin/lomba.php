<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Admin Prodi']);

$user = current_user();

// Proses aksi POST (Create, Update, Delete) dengan pola PRG + CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('admin/lomba.php'));
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idLomba       = (int)($_POST['id_lomba'] ?? 0);
        $namaLomba     = trim($_POST['nama_lomba'] ?? '');
        $penyelenggara = trim($_POST['penyelenggara'] ?? '');
        $idTingkat     = (int)($_POST['id_tingkat'] ?? 0);
        $sumberInfo    = $_POST['sumber_info'] ?? 'Rekomendasi Admin';
        $estimasiRaw   = trim($_POST['estimasi_poin_siak'] ?? '');
        $estimasiSiaK  = ($estimasiRaw === '') ? null : max(0, (int)$estimasiRaw);
        $tglMulai      = $_POST['tanggal_mulai'] ?? '';
        $tglSelesai    = $_POST['tanggal_selesai'] ?? '';
        $tautanInfo    = trim($_POST['tautan_info'] ?? '');
        $kategoriIds   = array_values(array_unique(array_filter(array_map('intval', $_POST['kategori_ids'] ?? []))));
        $kbkBobot      = $_POST['kbk_bobot'] ?? []; // [id_kbk => bobot]

        if ($namaLomba === '' || $penyelenggara === '' || $idTingkat <= 0 || $tglMulai === '' || $tglSelesai === '') {
            set_flash('error', 'Harap lengkapi semua kolom wajib (Nama Lomba, Penyelenggara, Tingkat, dan Tanggal).');
            header('Location: ' . base_url('admin/lomba.php' . ($idLomba > 0 ? '?edit=' . $idLomba : '')));
            exit;
        }
        if ($tglSelesai < $tglMulai) {
            set_flash('error', 'Tanggal selesai lomba tidak boleh lebih awal dari tanggal mulai.');
            header('Location: ' . base_url('admin/lomba.php' . ($idLomba > 0 ? '?edit=' . $idLomba : '')));
            exit;
        }
        if (!in_array($sumberInfo, ['Rekomendasi Admin', 'Mandiri Mahasiswa'], true)) {
            $sumberInfo = 'Rekomendasi Admin';
        }
        if ($sumberInfo === 'Rekomendasi Admin' && $estimasiSiaK === null) {
            set_flash('error', 'Info lomba Rekomendasi Admin wajib mencantumkan Estimasi Poin SIAK.');
            header('Location: ' . base_url('admin/lomba.php' . ($idLomba > 0 ? '?edit=' . $idLomba : '')));
            exit;
        }

        try {
            $pdo->beginTransaction();

            if ($idLomba > 0) {
                $stmt = $pdo->prepare("
                    UPDATE info_lomba
                    SET id_admin = :id_admin,
                        id_tingkat = :id_tingkat,
                        nama_lomba = :nama_lomba,
                        penyelenggara = :penyelenggara,
                        sumber_info = :sumber_info,
                        estimasi_poin_siak = :estimasi,
                        tanggal_mulai = :tgl_mulai,
                        tanggal_selesai = :tgl_selesai,
                        tautan_info = :tautan
                    WHERE id_lomba = :id_lomba
                ");
                $stmt->execute([
                    ':id_admin'      => (int)$user['id'],
                    ':id_tingkat'    => $idTingkat,
                    ':nama_lomba'    => $namaLomba,
                    ':penyelenggara' => $penyelenggara,
                    ':sumber_info'   => $sumberInfo,
                    ':estimasi'      => $estimasiSiaK,
                    ':tgl_mulai'     => $tglMulai,
                    ':tgl_selesai'   => $tglSelesai,
                    ':tautan'        => $tautanInfo !== '' ? $tautanInfo : null,
                    ':id_lomba'      => $idLomba,
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO info_lomba
                        (id_admin, id_tingkat, nama_lomba, penyelenggara, sumber_info, estimasi_poin_siak, tanggal_mulai, tanggal_selesai, tautan_info)
                    VALUES
                        (:id_admin, :id_tingkat, :nama_lomba, :penyelenggara, :sumber_info, :estimasi, :tgl_mulai, :tgl_selesai, :tautan)
                ");
                $stmt->execute([
                    ':id_admin'      => (int)$user['id'],
                    ':id_tingkat'    => $idTingkat,
                    ':nama_lomba'    => $namaLomba,
                    ':penyelenggara' => $penyelenggara,
                    ':sumber_info'   => $sumberInfo,
                    ':estimasi'      => $estimasiSiaK,
                    ':tgl_mulai'     => $tglMulai,
                    ':tgl_selesai'   => $tglSelesai,
                    ':tautan'        => $tautanInfo !== '' ? $tautanInfo : null,
                ]);
                $idLomba = (int)$pdo->lastInsertId();
            }

            // Sinkronkan kategori_info_lomba
            $pdo->prepare("DELETE FROM kategori_info_lomba WHERE id_lomba = :id")->execute([':id' => $idLomba]);
            if (!empty($kategoriIds)) {
                $insKat = $pdo->prepare("INSERT INTO kategori_info_lomba (id_lomba, id_kategori) VALUES (:id_lomba, :id_kat)");
                foreach ($kategoriIds as $idKat) {
                    $insKat->execute([':id_lomba' => $idLomba, ':id_kat' => $idKat]);
                }
            }

            // Sinkronkan relevansi_lomba_kbk
            $pdo->prepare("DELETE FROM relevansi_lomba_kbk WHERE id_lomba = :id")->execute([':id' => $idLomba]);
            $selectedKbk = array_map('intval', $_POST['kbk_ids'] ?? []);
            if (!empty($selectedKbk)) {
                $insKbk = $pdo->prepare("INSERT INTO relevansi_lomba_kbk (id_lomba, id_kbk, bobot_kesesuaian) VALUES (:id_lomba, :id_kbk, :bobot)");
                foreach ($selectedKbk as $idKbk) {
                    if ($idKbk <= 0) {
                        continue;
                    }
                    $bobot = isset($kbkBobot[$idKbk]) ? max(10, min(100, (int)$kbkBobot[$idKbk])) : 100;
                    $insKbk->execute([
                        ':id_lomba' => $idLomba,
                        ':id_kbk'   => $idKbk,
                        ':bobot'    => $bobot,
                    ]);
                }
            }

            $pdo->commit();
            set_flash('success', 'Data info lomba berhasil disimpan.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Gagal menyimpan info lomba: ' . $e->getMessage());
        }
        header('Location: ' . base_url('admin/lomba.php'));
        exit;
    }

    if ($action === 'delete') {
        $idLomba = (int)($_POST['id_lomba'] ?? 0);
        if ($idLomba > 0) {
            $cekTim = $pdo->prepare("SELECT COUNT(*) FROM tim_lomba WHERE id_lomba = :id");
            $cekTim->execute([':id' => $idLomba]);
            if ((int)$cekTim->fetchColumn() > 0) {
                set_flash('error', 'Lomba tidak dapat dihapus karena sudah memiliki tim peserta yang terdaftar.');
            } else {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare("DELETE FROM kategori_info_lomba WHERE id_lomba = :id")->execute([':id' => $idLomba]);
                    $pdo->prepare("DELETE FROM relevansi_lomba_kbk WHERE id_lomba = :id")->execute([':id' => $idLomba]);
                    $pdo->prepare("DELETE FROM info_lomba WHERE id_lomba = :id")->execute([':id' => $idLomba]);
                    $pdo->commit();
                    set_flash('success', 'Info lomba berhasil dihapus.');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    set_flash('error', 'Gagal menghapus info lomba.');
                }
            }
        }
        header('Location: ' . base_url('admin/lomba.php'));
        exit;
    }
}

// Ambil master data referensi
$tingkatList  = $pdo->query("SELECT id_tingkat, nama_tingkat, bobot_poin_dasar FROM tingkat_lomba ORDER BY id_tingkat ASC")->fetchAll();
$kategoriList = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori_lomba ORDER BY nama_kategori ASC")->fetchAll();
$kbkList      = $pdo->query("SELECT id_kbk, nama_kbk FROM bidang_keahlian_kbk ORDER BY id_kbk ASC")->fetchAll();

// Mode Edit jika parameter ?edit=id ada
$editId   = (int)($_GET['edit'] ?? 0);
$editData = null;
$editKat  = [];
$editKbk  = [];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM info_lomba WHERE id_lomba = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editData = $stmt->fetch() ?: null;
    if ($editData) {
        $stmtK = $pdo->prepare("SELECT id_kategori FROM kategori_info_lomba WHERE id_lomba = :id");
        $stmtK->execute([':id' => $editId]);
        $editKat = array_map('intval', $stmtK->fetchAll(PDO::FETCH_COLUMN));

        $stmtB = $pdo->prepare("SELECT id_kbk, bobot_kesesuaian FROM relevansi_lomba_kbk WHERE id_lomba = :id");
        $stmtB->execute([':id' => $editId]);
        foreach ($stmtB->fetchAll() as $r) {
            $editKbk[(int)$r['id_kbk']] = (int)$r['bobot_kesesuaian'];
        }
    }
}

// Filter daftar lomba
$filterSumber = $_GET['sumber'] ?? '';
$search       = trim($_GET['q'] ?? '');

$where  = [];
$params = [];
if (in_array($filterSumber, ['Rekomendasi Admin', 'Mandiri Mahasiswa'], true)) {
    $where[] = 'il.sumber_info = :sumber';
    $params[':sumber'] = $filterSumber;
}
if ($search !== '') {
    $where[] = '(il.nama_lomba LIKE :q1 OR il.penyelenggara LIKE :q2)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

$sqlLomba = "
    SELECT
        il.*,
        tl.nama_tingkat,
        tl.bobot_poin_dasar,
        a.nama_admin,
        (SELECT COUNT(*) FROM tim_lomba t WHERE t.id_lomba = il.id_lomba) AS jumlah_tim,
        (SELECT GROUP_CONCAT(kl.nama_kategori SEPARATOR ', ')
         FROM kategori_info_lomba kil
         INNER JOIN kategori_lomba kl ON kl.id_kategori = kil.id_kategori
         WHERE kil.id_lomba = il.id_lomba) AS daftar_kategori,
        (SELECT GROUP_CONCAT(CONCAT(bk.nama_kbk, ' (', rlk.bobot_kesesuaian, ')') SEPARATOR ', ')
         FROM relevansi_lomba_kbk rlk
         INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = rlk.id_kbk
         WHERE rlk.id_lomba = il.id_lomba) AS daftar_kbk
    FROM info_lomba il
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    LEFT JOIN admin_prodi a ON a.id_admin = il.id_admin
    " . (!empty($where) ? 'WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY (il.sumber_info = 'Mandiri Mahasiswa' AND il.estimasi_poin_siak IS NULL) DESC, il.id_lomba DESC
";
$stmtList = $pdo->prepare($sqlLomba);
$stmtList->execute($params);
$lombaList = $stmtList->fetchAll();

$pageTitle  = 'Kelola Info Lomba';
$activeMenu = 'lomba';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Form Tambah / Edit Info Lomba -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-gray-900">
                <?= $editData ? 'Edit / Verifikasi Info Lomba' : 'Tambah Info Lomba Rekomendasi Admin' ?>
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Lomba Rekomendasi Admin wajib memiliki Estimasi Poin SIAK serta pemetaan Kategori &amp; KBK relevan untuk rekomendasi dosen pembimbing.
            </p>
        </div>
        <?php if ($editData): ?>
            <a href="<?= e(base_url('admin/lomba.php')) ?>" class="text-xs font-semibold text-gray-600 hover:text-gray-900 border border-gray-300 rounded-lg px-3 py-1.5">
                Batal Edit
            </a>
        <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(base_url('admin/lomba.php')) ?>" class="p-6 space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_lomba" value="<?= (int)($editData['id_lomba'] ?? 0) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Nama Kompetisi <span class="text-[#E10000]">*</span></label>
                <input type="text" name="nama_lomba" required value="<?= e($editData['nama_lomba'] ?? '') ?>"
                       placeholder="Contoh: GEMASTIK XIX - Pengembangan Perangkat Lunak"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Penyelenggara <span class="text-[#E10000]">*</span></label>
                <input type="text" name="penyelenggara" required value="<?= e($editData['penyelenggara'] ?? '') ?>"
                       placeholder="Contoh: Belmawa Kemdiktisaintek"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Tingkat Lomba <span class="text-[#E10000]">*</span></label>
                <select name="id_tingkat" id="id_tingkat" required onchange="suggestPoin()"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                    <option value="">-- Pilih Tingkat --</option>
                    <?php foreach ($tingkatList as $t): ?>
                        <option value="<?= (int)$t['id_tingkat'] ?>"
                                data-bobot="<?= (int)$t['bobot_poin_dasar'] ?>"
                                <?= ((int)($editData['id_tingkat'] ?? 0) === (int)$t['id_tingkat']) ? 'selected' : '' ?>>
                            <?= e($t['nama_tingkat']) ?> (Dasar: <?= (int)$t['bobot_poin_dasar'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Sumber Info <span class="text-[#E10000]">*</span></label>
                <select name="sumber_info"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                    <?php $curSumber = $editData['sumber_info'] ?? 'Rekomendasi Admin'; ?>
                    <option value="Rekomendasi Admin" <?= $curSumber === 'Rekomendasi Admin' ? 'selected' : '' ?>>Rekomendasi Admin</option>
                    <option value="Mandiri Mahasiswa" <?= $curSumber === 'Mandiri Mahasiswa' ? 'selected' : '' ?>>Mandiri Mahasiswa</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Estimasi Poin SIAK</label>
                <input type="number" min="0" name="estimasi_poin_siak" id="estimasi_poin_siak"
                       value="<?= e($editData['estimasi_poin_siak'] ?? '') ?>"
                       placeholder="Contoh: 60"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 tabular-nums focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Tautan Info / Pedoman</label>
                <input type="url" name="tautan_info" value="<?= e($editData['tautan_info'] ?? '') ?>"
                       placeholder="https://..."
                       class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Tanggal Mulai <span class="text-[#E10000]">*</span></label>
                <input type="date" name="tanggal_mulai" required value="<?= e($editData['tanggal_mulai'] ?? '') ?>"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-1.5">Tanggal Selesai <span class="text-[#E10000]">*</span></label>
                <input type="date" name="tanggal_selesai" required value="<?= e($editData['tanggal_selesai'] ?? '') ?>"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2 border-t border-gray-100">
            <!-- Kategori Lomba -->
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-2">Kategori Lomba</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <?php foreach ($kategoriList as $kat): ?>
                        <label class="flex items-center gap-2 p-2.5 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer text-sm">
                            <input type="checkbox" name="kategori_ids[]" value="<?= (int)$kat['id_kategori'] ?>"
                                   <?= in_array((int)$kat['id_kategori'], $editKat, true) ? 'checked' : '' ?>
                                   class="rounded border-gray-300 text-[#E10000] focus:ring-[#E10000]">
                            <span class="text-gray-800"><?= e($kat['nama_kategori']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Relevansi KBK & Bobot Kesesuaian -->
            <div>
                <label class="block text-sm font-medium text-gray-800 mb-2">KBK Relevan &amp; Bobot Kesesuaian (10–100)</label>
                <div class="space-y-2">
                    <?php foreach ($kbkList as $kbk): ?>
                        <?php
                        $kid     = (int)$kbk['id_kbk'];
                        $checked = array_key_exists($kid, $editKbk);
                        $bobot   = $checked ? $editKbk[$kid] : 100;
                        ?>
                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-lg border border-gray-200 bg-white">
                            <label class="flex items-center gap-2 cursor-pointer text-sm min-w-0">
                                <input type="checkbox" name="kbk_ids[]" value="<?= $kid ?>" <?= $checked ? 'checked' : '' ?>
                                       class="rounded border-gray-300 text-[#E10000] focus:ring-[#E10000]">
                                <span class="text-gray-800 truncate"><?= e($kbk['nama_kbk']) ?></span>
                            </label>
                            <input type="number" name="kbk_bobot[<?= $kid ?>]" min="10" max="100" value="<?= (int)$bobot ?>"
                                   class="w-20 rounded-md border border-gray-300 px-2 py-1 text-xs text-right tabular-nums focus:border-[#E10000] focus:outline-none">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5 transition-colors">
                <?= $editData ? 'Simpan Perubahan Lomba' : '+ Tambah Info Lomba' ?>
            </button>
        </div>
    </form>
</section>

<!-- Filter & Daftar Info Lomba -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h3 class="text-base font-semibold text-gray-900">Daftar Informasi Lomba (<?= count($lombaList) ?>)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Lomba Mandiri Mahasiswa tanpa estimasi poin SIAK ditempatkan di atas agar mudah diverifikasi.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama lomba..."
                   class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
            <select name="sumber" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                <option value="">Semua Sumber</option>
                <option value="Rekomendasi Admin" <?= $filterSumber === 'Rekomendasi Admin' ? 'selected' : '' ?>>Rekomendasi Admin</option>
                <option value="Mandiri Mahasiswa" <?= $filterSumber === 'Mandiri Mahasiswa' ? 'selected' : '' ?>>Mandiri Mahasiswa</option>
            </select>
            <button type="submit" class="rounded-lg bg-[#111827] hover:bg-black text-white text-xs font-semibold px-3.5 py-2">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Kompetisi &amp; Penyelenggara</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Sumber &amp; Poin SIAK</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Kategori &amp; KBK Relevan</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Jadwal</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Tim</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($lombaList)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">Tidak ada data lomba ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lombaList as $row): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3.5 align-middle">
                                <div class="font-semibold text-gray-900"><?= e($row['nama_lomba']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($row['penyelenggara']) ?> &bull; <span class="font-medium text-gray-700"><?= e($row['nama_tingkat']) ?></span></div>
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($row['sumber_info']) ?>">
                                    <?= e($row['sumber_info']) ?>
                                </span>
                                <div class="mt-1.5">
                                    <?php if ($row['estimasi_poin_siak'] !== null): ?>
                                        <span class="text-xs font-bold text-gray-900 tabular-nums">Poin SIAK: <?= (int)$row['estimasi_poin_siak'] ?></span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFCC00] text-[#000000]">
                                            Menunggu Verifikasi Poin
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-xs text-gray-600 max-w-xs">
                                <div><strong class="text-gray-800">Kat:</strong> <?= e($row['daftar_kategori'] ?? '-') ?></div>
                                <div class="mt-0.5"><strong class="text-gray-800">KBK:</strong> <?= e($row['daftar_kbk'] ?? '-') ?></div>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-xs text-gray-700 whitespace-nowrap">
                                <?= e(format_tanggal_indonesia($row['tanggal_mulai'])) ?><br>
                                <span class="text-gray-400">s.d.</span> <?= e(format_tanggal_indonesia($row['tanggal_selesai'])) ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right font-semibold tabular-nums">
                                <?= (int)$row['jumlah_tim'] ?>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="<?= e(base_url('admin/lomba.php?edit=' . (int)$row['id_lomba'])) ?>"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-800 hover:bg-gray-50">
                                        Edit / Verifikasi
                                    </a>
                                    <form method="POST" action="<?= e(base_url('admin/lomba.php')) ?>" class="inline"
                                          onsubmit="return confirm('Hapus info lomba ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_lomba" value="<?= (int)$row['id_lomba'] ?>">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white transition-colors">
                                            Hapus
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

<script>
function suggestPoin() {
    const sel = document.getElementById('id_tingkat');
    const poinInput = document.getElementById('estimasi_poin_siak');
    if (!sel || !poinInput) return;
    const opt = sel.options[sel.selectedIndex];
    const bobot = opt ? opt.getAttribute('data-bobot') : '';
    if (bobot && poinInput.value === '') {
        poinInput.value = bobot;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
