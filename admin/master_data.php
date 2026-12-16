<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Admin Prodi']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('admin/master_data.php'));
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            // ================= TAHUN AKADEMIK =================
            case 'add_ta':
                $tahun    = trim($_POST['tahun_ajaran'] ?? '');
                $semester = $_POST['semester'] ?? 'Ganjil';
                if ($tahun === '' || !in_array($semester, ['Ganjil', 'Genap'], true)) {
                    throw new RuntimeException('Tahun ajaran dan semester wajib diisi dengan benar.');
                }
                $stmt = $pdo->prepare("INSERT INTO tahun_akademik (tahun_ajaran, semester, status_aktif) VALUES (:tahun, :semester, 0)");
                $stmt->execute([':tahun' => $tahun, ':semester' => $semester]);
                set_flash('success', "Tahun akademik {$tahun} ({$semester}) berhasil ditambahkan.");
                break;

            case 'update_ta':
                $idTa     = (int)($_POST['id_ta'] ?? 0);
                $tahun    = trim($_POST['tahun_ajaran'] ?? '');
                $semester = $_POST['semester'] ?? 'Ganjil';
                if ($idTa <= 0 || $tahun === '' || !in_array($semester, ['Ganjil', 'Genap'], true)) {
                    throw new RuntimeException('Data tahun akademik tidak valid.');
                }
                $stmt = $pdo->prepare("UPDATE tahun_akademik SET tahun_ajaran = :tahun, semester = :semester WHERE id_ta = :id");
                $stmt->execute([':tahun' => $tahun, ':semester' => $semester, ':id' => $idTa]);
                set_flash('success', 'Data tahun akademik berhasil diperbarui.');
                break;

            case 'set_ta_aktif':
                $idTa = (int)($_POST['id_ta'] ?? 0);
                if ($idTa <= 0) {
                    throw new RuntimeException('Tahun akademik tidak valid.');
                }
                $pdo->beginTransaction();
                $pdo->exec("UPDATE tahun_akademik SET status_aktif = 0");
                $pdo->prepare("UPDATE tahun_akademik SET status_aktif = 1 WHERE id_ta = :id")
                    ->execute([':id' => $idTa]);
                $pdo->commit();
                set_flash('success', 'Tahun akademik aktif berhasil diperbarui. Seluruh halaman kini mengacu ke periode ini.');
                break;

            case 'del_ta':
                $idTa = (int)($_POST['id_ta'] ?? 0);
                $stmt = $pdo->prepare("SELECT status_aktif FROM tahun_akademik WHERE id_ta = :id LIMIT 1");
                $stmt->execute([':id' => $idTa]);
                $st = $stmt->fetchColumn();
                if ($st === false) {
                    throw new RuntimeException('Tahun akademik tidak ditemukan.');
                }
                if ((int)$st === 1) {
                    throw new RuntimeException('Tahun akademik yang sedang aktif tidak dapat dihapus.');
                }
                $used = (int)$pdo->query("SELECT COUNT(*) FROM tim_lomba WHERE id_ta = " . $idTa)->fetchColumn();
                if ($used > 0) {
                    throw new RuntimeException("Tidak dapat dihapus: masih ada {$used} tim lomba pada periode ini.");
                }
                $pdo->prepare("DELETE FROM tahun_akademik WHERE id_ta = :id")->execute([':id' => $idTa]);
                set_flash('success', 'Tahun akademik berhasil dihapus.');
                break;

            // ================= BIDANG KEAHLIAN KBK =================
            case 'add_kbk':
                $nama = trim($_POST['nama_kbk'] ?? '');
                $desc = trim($_POST['deskripsi_kbk'] ?? '');
                if ($nama === '') {
                    throw new RuntimeException('Nama bidang keahlian KBK wajib diisi.');
                }
                $stmt = $pdo->prepare("INSERT INTO bidang_keahlian_kbk (nama_kbk, deskripsi_kbk) VALUES (:nama, :desk)");
                $stmt->execute([':nama' => $nama, ':desk' => $desc !== '' ? $desc : null]);
                set_flash('success', 'Bidang keahlian KBK berhasil ditambahkan.');
                break;

            case 'update_kbk':
                $id   = (int)($_POST['id_kbk'] ?? 0);
                $nama = trim($_POST['nama_kbk'] ?? '');
                $desc = trim($_POST['deskripsi_kbk'] ?? '');
                if ($id <= 0 || $nama === '') {
                    throw new RuntimeException('Nama bidang keahlian KBK wajib diisi.');
                }
                $stmt = $pdo->prepare("UPDATE bidang_keahlian_kbk SET nama_kbk = :nama, deskripsi_kbk = :desk WHERE id_kbk = :id");
                $stmt->execute([':nama' => $nama, ':desk' => $desc !== '' ? $desc : null, ':id' => $id]);
                set_flash('success', 'Bidang keahlian KBK berhasil diperbarui.');
                break;

            case 'del_kbk':
                $id  = (int)($_POST['id_kbk'] ?? 0);
                $rel = (int)$pdo->query("SELECT COUNT(*) FROM relevansi_lomba_kbk WHERE id_kbk = " . $id)->fetchColumn();
                $ahl = (int)$pdo->query("SELECT COUNT(*) FROM keahlian_dosen WHERE id_kbk = " . $id)->fetchColumn();
                if ($rel > 0 || $ahl > 0) {
                    throw new RuntimeException("Tidak dapat dihapus: KBK masih dirujuk oleh {$rel} relevansi lomba dan {$ahl} keahlian dosen.");
                }
                $pdo->prepare("DELETE FROM bidang_keahlian_kbk WHERE id_kbk = :id")->execute([':id' => $id]);
                set_flash('success', 'Bidang keahlian KBK berhasil dihapus.');
                break;

            // ================= KATEGORI LOMBA =================
            case 'add_kategori':
                $nama = trim($_POST['nama_kategori'] ?? '');
                $ket  = trim($_POST['keterangan'] ?? '');
                if ($nama === '') {
                    throw new RuntimeException('Nama kategori lomba wajib diisi.');
                }
                $stmt = $pdo->prepare("INSERT INTO kategori_lomba (nama_kategori, keterangan) VALUES (:nama, :ket)");
                $stmt->execute([':nama' => $nama, ':ket' => $ket !== '' ? $ket : null]);
                set_flash('success', 'Kategori lomba berhasil ditambahkan.');
                break;

            case 'update_kategori':
                $id   = (int)($_POST['id_kategori'] ?? 0);
                $nama = trim($_POST['nama_kategori'] ?? '');
                $ket  = trim($_POST['keterangan'] ?? '');
                if ($id <= 0 || $nama === '') {
                    throw new RuntimeException('Nama kategori lomba wajib diisi.');
                }
                $stmt = $pdo->prepare("UPDATE kategori_lomba SET nama_kategori = :nama, keterangan = :ket WHERE id_kategori = :id");
                $stmt->execute([':nama' => $nama, ':ket' => $ket !== '' ? $ket : null, ':id' => $id]);
                set_flash('success', 'Kategori lomba berhasil diperbarui.');
                break;

            case 'del_kategori':
                $id   = (int)($_POST['id_kategori'] ?? 0);
                $used = (int)$pdo->query("SELECT COUNT(*) FROM kategori_info_lomba WHERE id_kategori = " . $id)->fetchColumn();
                if ($used > 0) {
                    throw new RuntimeException("Tidak dapat dihapus: kategori masih dipakai oleh {$used} informasi lomba.");
                }
                $pdo->prepare("DELETE FROM kategori_lomba WHERE id_kategori = :id")->execute([':id' => $id]);
                set_flash('success', 'Kategori lomba berhasil dihapus.');
                break;

            // ================= TINGKAT LOMBA =================
            case 'add_tingkat':
                $nama  = trim($_POST['nama_tingkat'] ?? '');
                $bobot = max(0, (int)($_POST['bobot_poin_dasar'] ?? 0));
                if ($nama === '') {
                    throw new RuntimeException('Nama tingkat lomba wajib diisi.');
                }
                $stmt = $pdo->prepare("INSERT INTO tingkat_lomba (nama_tingkat, bobot_poin_dasar) VALUES (:nama, :bobot)");
                $stmt->execute([':nama' => $nama, ':bobot' => $bobot]);
                set_flash('success', 'Tingkat lomba berhasil ditambahkan.');
                break;

            case 'update_tingkat':
                $id    = (int)($_POST['id_tingkat'] ?? 0);
                $nama  = trim($_POST['nama_tingkat'] ?? '');
                $bobot = max(0, (int)($_POST['bobot_poin_dasar'] ?? 0));
                if ($id <= 0 || $nama === '') {
                    throw new RuntimeException('Nama tingkat lomba wajib diisi.');
                }
                $stmt = $pdo->prepare("UPDATE tingkat_lomba SET nama_tingkat = :nama, bobot_poin_dasar = :bobot WHERE id_tingkat = :id");
                $stmt->execute([':nama' => $nama, ':bobot' => $bobot, ':id' => $id]);
                set_flash('success', 'Tingkat lomba berhasil diperbarui.');
                break;

            case 'del_tingkat':
                $id   = (int)($_POST['id_tingkat'] ?? 0);
                $used = (int)$pdo->query("SELECT COUNT(*) FROM info_lomba WHERE id_tingkat = " . $id)->fetchColumn();
                if ($used > 0) {
                    throw new RuntimeException("Tidak dapat dihapus: tingkat masih dipakai oleh {$used} informasi lomba.");
                }
                $pdo->prepare("DELETE FROM tingkat_lomba WHERE id_tingkat = :id")->execute([':id' => $id]);
                set_flash('success', 'Tingkat lomba berhasil dihapus.');
                break;

            default:
                throw new RuntimeException('Aksi tidak dikenali.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $ex->getMessage());
    }

    header('Location: ' . base_url('admin/master_data.php'));
    exit;
}

// AMBIL DATA REFERENSI & JUMLAH PEMAKAIAN
$taList       = $pdo->query("SELECT * FROM tahun_akademik ORDER BY status_aktif DESC, tahun_ajaran DESC, semester DESC")->fetchAll();
$kbkList      = $pdo->query("SELECT * FROM bidang_keahlian_kbk ORDER BY nama_kbk ASC")->fetchAll();
$kategoriList = $pdo->query("SELECT * FROM kategori_lomba ORDER BY nama_kategori ASC")->fetchAll();
$tingkatList  = $pdo->query("SELECT * FROM tingkat_lomba ORDER BY id_tingkat ASC")->fetchAll();

$taUsage = [];
foreach ($pdo->query("SELECT id_ta, COUNT(*) AS c FROM tim_lomba GROUP BY id_ta") as $r) {
    $taUsage[(int)$r['id_ta']] = (int)$r['c'];
}

$kbkUsage = [];
foreach ($pdo->query("
    SELECT id_kbk, SUM(c) AS c FROM (
        SELECT id_kbk, COUNT(*) AS c FROM relevansi_lomba_kbk GROUP BY id_kbk
        UNION ALL
        SELECT id_kbk, COUNT(*) AS c FROM keahlian_dosen GROUP BY id_kbk
    ) x GROUP BY id_kbk
") as $r) {
    $kbkUsage[(int)$r['id_kbk']] = (int)$r['c'];
}

$kategoriUsage = [];
foreach ($pdo->query("SELECT id_kategori, COUNT(*) AS c FROM kategori_info_lomba GROUP BY id_kategori") as $r) {
    $kategoriUsage[(int)$r['id_kategori']] = (int)$r['c'];
}

$tingkatUsage = [];
foreach ($pdo->query("SELECT id_tingkat, COUNT(*) AS c FROM info_lomba GROUP BY id_tingkat") as $r) {
    $tingkatUsage[(int)$r['id_tingkat']] = (int)$r['c'];
}

$pageTitle  = 'Master Data & Referensi';
$activeMenu = 'master_data';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Pengantar -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
    <h2 class="text-base font-bold text-gray-900">Manajemen Referensi Inti Prodi</h2>
    <p class="text-xs text-gray-500 mt-0.5">
        Kelola data acuan yang digunakan di seluruh modul SIM-KM: Tahun Akademik, Bidang Keahlian KBK,
        Kategori Lomba, dan Tingkat Lomba. Perubahan langsung memengaruhi katalog lomba serta rekomendasi dosen.
    </p>
</section>

<!-- ================= 1. TAHUN AKADEMIK ================= -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h3 class="text-base font-bold text-gray-900">1. Tahun Akademik</h3>
            <p class="text-xs text-gray-500 mt-0.5">Hanya satu periode yang boleh berstatus <strong>Aktif</strong> dan menjadi acuan kuota dosen serta pendaftaran tim.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-lg bg-[#000000] text-white text-xs font-bold tabular-nums"><?= count($taList) ?> Periode</span>
    </div>

    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 flex flex-wrap items-end gap-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_ta">
        <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Tahun Ajaran <span class="text-[#E10000]">*</span></label>
            <input type="text" name="tahun_ajaran" required placeholder="2026/2027"
                   class="w-40 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Semester <span class="text-[#E10000]">*</span></label>
            <select name="semester" class="w-32 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
                <option value="Ganjil">Ganjil</option>
                <option value="Genap">Genap</option>
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
            + Tambah Periode
        </button>
    </form>

    <div class="divide-y divide-gray-100">
        <?php if (empty($taList)): ?>
            <div class="p-8 text-center text-sm text-gray-500">Belum ada data tahun akademik.</div>
        <?php else: ?>
            <?php foreach ($taList as $ta): $isAktif = ((int)$ta['status_aktif'] === 1); $nTim = $taUsage[(int)$ta['id_ta']] ?? 0; ?>
                <div class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 hover:bg-gray-50">
                    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="flex flex-wrap items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_ta">
                        <input type="hidden" name="id_ta" value="<?= (int)$ta['id_ta'] ?>">
                        <input type="text" name="tahun_ajaran" value="<?= e($ta['tahun_ajaran']) ?>" required
                               class="w-36 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                        <select name="semester" class="w-28 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                            <option value="Ganjil" <?= $ta['semester'] === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                            <option value="Genap" <?= $ta['semester'] === 'Genap' ? 'selected' : '' ?>>Genap</option>
                        </select>
                        <button type="submit" class="rounded-lg bg-white border border-gray-300 text-gray-800 hover:bg-gray-100 text-xs font-semibold px-3 py-1.5 transition-colors">
                            Simpan
                        </button>
                    </form>

                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($isAktif): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#FFCC00] text-[#000000] border border-amber-400">
                                Periode Aktif
                            </span>
                        <?php else: ?>
                            <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="set_ta_aktif">
                                <input type="hidden" name="id_ta" value="<?= (int)$ta['id_ta'] ?>">
                                <button type="submit" class="rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white text-xs font-semibold px-3 py-1.5 transition-colors">
                                    Set Aktif
                                </button>
                            </form>
                        <?php endif; ?>

                        <span class="text-[11px] text-gray-400 tabular-nums"><?= $nTim ?> tim</span>

                        <?php if (!$isAktif): ?>
                            <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" onsubmit="return confirm('Hapus periode tahun akademik ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="del_ta">
                                <input type="hidden" name="id_ta" value="<?= (int)$ta['id_ta'] ?>">
                                <button type="submit" class="rounded-lg bg-white border border-red-300 text-[#B90000] hover:bg-red-50 text-xs font-semibold px-3 py-1.5 transition-colors">
                                    Hapus
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- ================= 2. BIDANG KEAHLIAN KBK ================= -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-gray-900">2. Bidang Keahlian KBK</h3>
            <p class="text-xs text-gray-500 mt-0.5">Menjadi dasar pemetaan keahlian dosen dan relevansi lombanya.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-lg bg-[#000000] text-white text-xs font-bold tabular-nums"><?= count($kbkList) ?> KBK</span>
    </div>

    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_kbk">
        <div class="sm:col-span-4">
            <label class="block text-xs font-medium text-gray-700 mb-1">Nama KBK <span class="text-[#E10000]">*</span></label>
            <input type="text" name="nama_kbk" required placeholder="Contoh: Kecerdasan Artifisial"
                   class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
        </div>
        <div class="sm:col-span-6">
            <label class="block text-xs font-medium text-gray-700 mb-1">Deskripsi</label>
            <input type="text" name="deskripsi_kbk" placeholder="Ringkasan fokus bidang keahlian"
                   class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                + Tambah
            </button>
        </div>
    </form>

    <div class="divide-y divide-gray-100">
        <?php if (empty($kbkList)): ?>
            <div class="p-8 text-center text-sm text-gray-500">Belum ada bidang keahlian KBK.</div>
        <?php else: ?>
            <?php foreach ($kbkList as $kbk): $nUse = $kbkUsage[(int)$kbk['id_kbk']] ?? 0; ?>
                <div class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 hover:bg-gray-50">
                    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_kbk">
                        <input type="hidden" name="id_kbk" value="<?= (int)$kbk['id_kbk'] ?>">
                        <input type="text" name="nama_kbk" value="<?= e($kbk['nama_kbk']) ?>" required
                               class="w-full sm:w-64 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                        <input type="text" name="deskripsi_kbk" value="<?= e($kbk['deskripsi_kbk'] ?? '') ?>"
                               placeholder="Deskripsi"
                               class="w-full sm:flex-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                        <button type="submit" class="shrink-0 rounded-lg bg-white border border-gray-300 text-gray-800 hover:bg-gray-100 text-xs font-semibold px-3 py-1.5 transition-colors">
                            Simpan
                        </button>
                    </form>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-[11px] text-gray-400 tabular-nums"><?= $nUse ?> rujukan</span>
                        <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" onsubmit="return confirm('Hapus bidang keahlian KBK ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="del_kbk">
                            <input type="hidden" name="id_kbk" value="<?= (int)$kbk['id_kbk'] ?>">
                            <button type="submit" class="rounded-lg bg-white border border-red-300 text-[#B90000] hover:bg-red-50 text-xs font-semibold px-3 py-1.5 transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- ================= 3. KATEGORI LOMBA ================= -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-gray-900">3. Kategori Lomba</h3>
            <p class="text-xs text-gray-500 mt-0.5">Klasifikasi bidang/tema kompetisi yang digunakan pada informasi lomba.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-lg bg-[#000000] text-white text-xs font-bold tabular-nums"><?= count($kategoriList) ?> Kategori</span>
    </div>

    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_kategori">
        <div class="sm:col-span-4">
            <label class="block text-xs font-medium text-gray-700 mb-1">Nama Kategori <span class="text-[#E10000]">*</span></label>
            <input type="text" name="nama_kategori" required placeholder="Contoh: Pengembangan Aplikasi"
                   class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
        </div>
        <div class="sm:col-span-6">
            <label class="block text-xs font-medium text-gray-700 mb-1">Keterangan</label>
            <input type="text" name="keterangan" placeholder="Penjelasan singkat kategori"
                   class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                + Tambah
            </button>
        </div>
    </form>

    <div class="divide-y divide-gray-100">
        <?php if (empty($kategoriList)): ?>
            <div class="p-8 text-center text-sm text-gray-500">Belum ada kategori lomba.</div>
        <?php else: ?>
            <?php foreach ($kategoriList as $kat): $nUse = $kategoriUsage[(int)$kat['id_kategori']] ?? 0; ?>
                <div class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 hover:bg-gray-50">
                    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_kategori">
                        <input type="hidden" name="id_kategori" value="<?= (int)$kat['id_kategori'] ?>">
                        <input type="text" name="nama_kategori" value="<?= e($kat['nama_kategori']) ?>" required
                               class="w-full sm:w-64 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                        <input type="text" name="keterangan" value="<?= e($kat['keterangan'] ?? '') ?>" placeholder="Keterangan"
                               class="w-full sm:flex-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                        <button type="submit" class="shrink-0 rounded-lg bg-white border border-gray-300 text-gray-800 hover:bg-gray-100 text-xs font-semibold px-3 py-1.5 transition-colors">
                            Simpan
                        </button>
                    </form>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-[11px] text-gray-400 tabular-nums"><?= $nUse ?> lomba</span>
                        <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" onsubmit="return confirm('Hapus kategori lomba ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="del_kategori">
                            <input type="hidden" name="id_kategori" value="<?= (int)$kat['id_kategori'] ?>">
                            <button type="submit" class="rounded-lg bg-white border border-red-300 text-[#B90000] hover:bg-red-50 text-xs font-semibold px-3 py-1.5 transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- ================= 4. TINGKAT LOMBA ================= -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-gray-900">4. Tingkat Lomba</h3>
            <p class="text-xs text-gray-500 mt-0.5">Menentukan bobot poin dasar prestasi yang dikonversi ke SIAK.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-lg bg-[#000000] text-white text-xs font-bold tabular-nums"><?= count($tingkatList) ?> Tingkat</span>
    </div>

    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="p-6 border-b border-gray-100 bg-slate-50/60 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_tingkat">
        <div class="sm:col-span-5">
            <label class="block text-xs font-medium text-gray-700 mb-1">Nama Tingkat <span class="text-[#E10000]">*</span></label>
            <input type="text" name="nama_tingkat" required placeholder="Contoh: Nasional"
                   class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
        </div>
        <div class="sm:col-span-3">
            <label class="block text-xs font-medium text-gray-700 mb-1">Bobot Poin Dasar <span class="text-[#E10000]">*</span></label>
            <input type="number" name="bobot_poin_dasar" min="0" step="1" value="0" required
                   class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
        </div>
        <div class="sm:col-span-4">
            <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                + Tambah
            </button>
        </div>
    </form>

    <div class="divide-y divide-gray-100">
        <?php if (empty($tingkatList)): ?>
            <div class="p-8 text-center text-sm text-gray-500">Belum ada tingkat lomba.</div>
        <?php else: ?>
            <?php foreach ($tingkatList as $tkt): $nUse = $tingkatUsage[(int)$tkt['id_tingkat']] ?? 0; ?>
                <div class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 hover:bg-gray-50">
                    <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_tingkat">
                        <input type="hidden" name="id_tingkat" value="<?= (int)$tkt['id_tingkat'] ?>">
                        <input type="text" name="nama_tingkat" value="<?= e($tkt['nama_tingkat']) ?>" required
                               class="w-full sm:w-64 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#E10000] focus:outline-none">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-500">Poin</span>
                            <input type="number" name="bobot_poin_dasar" min="0" step="1" value="<?= (int)$tkt['bobot_poin_dasar'] ?>" required
                                   class="w-24 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm tabular-nums focus:border-[#E10000] focus:outline-none">
                        </div>
                        <button type="submit" class="shrink-0 rounded-lg bg-white border border-gray-300 text-gray-800 hover:bg-gray-100 text-xs font-semibold px-3 py-1.5 transition-colors">
                            Simpan
                        </button>
                    </form>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-[11px] text-gray-400 tabular-nums"><?= $nUse ?> lomba</span>
                        <form method="POST" action="<?= e(base_url('admin/master_data.php')) ?>" onsubmit="return confirm('Hapus tingkat lomba ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="del_tingkat">
                            <input type="hidden" name="id_tingkat" value="<?= (int)$tkt['id_tingkat'] ?>">
                            <button type="submit" class="rounded-lg bg-white border border-red-300 text-[#B90000] hover:bg-red-50 text-xs font-semibold px-3 py-1.5 transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
