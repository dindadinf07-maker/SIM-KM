<?php

require_once __DIR__ . '/../config/database.php';
require_role(['Dosen']);

$user = current_user();
$nidn = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(base_url('dosen/profil_kepakaran.php'));
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_kbk') {
            $kbkInput = $_POST['kbk'] ?? []; // [id_kbk => '' | 'Utama' | 'Pendukung']
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM keahlian_dosen WHERE nidn = :nidn")->execute([':nidn' => $nidn]);
            $ins = $pdo->prepare("INSERT INTO keahlian_dosen (nidn, id_kbk, tingkat_fokus) VALUES (:nidn, :id_kbk, :fokus)");

            foreach ($kbkInput as $idKbk => $fokus) {
                if (in_array($fokus, ['Utama', 'Pendukung'], true) && (int)$idKbk > 0) {
                    $ins->execute([
                        ':nidn'   => $nidn,
                        ':id_kbk' => (int)$idKbk,
                        ':fokus'  => $fokus,
                    ]);
                }
            }
            $pdo->commit();
            set_flash('success', 'Bidang keahlian KBK Anda berhasil diperbarui.');
        } elseif ($action === 'add_penelitian') {
            $judul = trim($_POST['judul_penelitian'] ?? '');
            $tahun = (int)($_POST['tahun'] ?? date('Y'));
            $fokus = trim($_POST['bidang_fokus'] ?? '');
            if ($judul === '' || $fokus === '' || $tahun < 1990 || $tahun > 2100) {
                set_flash('error', 'Lengkapi judul, tahun, dan bidang fokus penelitian.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO riwayat_penelitian (nidn, judul_penelitian, tahun, bidang_fokus) VALUES (:nidn, :judul, :tahun, :fokus)");
                $stmt->execute([':nidn' => $nidn, ':judul' => $judul, ':tahun' => $tahun, ':fokus' => $fokus]);
                set_flash('success', 'Riwayat penelitian berhasil ditambahkan.');
            }
        } elseif ($action === 'del_penelitian') {
            $id = (int)($_POST['id_penelitian'] ?? 0);
            $pdo->prepare("DELETE FROM riwayat_penelitian WHERE id_penelitian = :id AND nidn = :nidn")->execute([':id' => $id, ':nidn' => $nidn]);
            set_flash('success', 'Riwayat penelitian dihapus.');
        } elseif ($action === 'add_pengabdian') {
            $judul = trim($_POST['judul_pengabdian'] ?? '');
            $tahun = (int)($_POST['tahun'] ?? date('Y'));
            $mitra = trim($_POST['mitra_lokasi'] ?? '');
            if ($judul === '' || $mitra === '' || $tahun < 1990 || $tahun > 2100) {
                set_flash('error', 'Lengkapi judul, tahun, dan mitra/lokasi pengabdian.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO riwayat_pengabdian (nidn, judul_pengabdian, tahun, mitra_lokasi) VALUES (:nidn, :judul, :tahun, :mitra)");
                $stmt->execute([':nidn' => $nidn, ':judul' => $judul, ':tahun' => $tahun, ':mitra' => $mitra]);
                set_flash('success', 'Riwayat pengabdian berhasil ditambahkan.');
            }
        } elseif ($action === 'del_pengabdian') {
            $id = (int)($_POST['id_pengabdian'] ?? 0);
            $pdo->prepare("DELETE FROM riwayat_pengabdian WHERE id_pengabdian = :id AND nidn = :nidn")->execute([':id' => $id, ':nidn' => $nidn]);
            set_flash('success', 'Riwayat pengabdian dihapus.');
        } elseif ($action === 'add_bimbingan') {
            $namaLomba = trim($_POST['nama_lomba'] ?? '');
            $tahun     = (int)($_POST['tahun'] ?? date('Y'));
            $capaian   = trim($_POST['capaian_prestasi'] ?? '');
            if ($namaLomba === '' || $capaian === '' || $tahun < 1990 || $tahun > 2100) {
                set_flash('error', 'Lengkapi nama lomba, tahun, dan capaian prestasi.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO riwayat_bimbingan_lampau (nidn, nama_lomba, tahun, capaian_prestasi) VALUES (:nidn, :lomba, :tahun, :capaian)");
                $stmt->execute([':nidn' => $nidn, ':lomba' => $namaLomba, ':tahun' => $tahun, ':capaian' => $capaian]);
                set_flash('success', 'Riwayat bimbingan lampau berhasil ditambahkan.');
            }
        } elseif ($action === 'del_bimbingan') {
            $id = (int)($_POST['id_riwayat'] ?? 0);
            $pdo->prepare("DELETE FROM riwayat_bimbingan_lampau WHERE id_riwayat = :id AND nidn = :nidn")->execute([':id' => $id, ':nidn' => $nidn]);
            set_flash('success', 'Riwayat bimbingan lampau dihapus.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Terjadi kesalahan saat menyimpan data profil.');
    }

    header('Location: ' . base_url('dosen/profil_kepakaran.php'));
    exit;
}

$kbkMaster = $pdo->query("SELECT id_kbk, nama_kbk, deskripsi_kbk FROM bidang_keahlian_kbk ORDER BY id_kbk ASC")->fetchAll();

$stmtK = $pdo->prepare("SELECT id_kbk, tingkat_fokus FROM keahlian_dosen WHERE nidn = :nidn");
$stmtK->execute([':nidn' => $nidn]);
$myKbk = [];
foreach ($stmtK->fetchAll() as $r) {
    $myKbk[(int)$r['id_kbk']] = $r['tingkat_fokus'];
}

$stmtP = $pdo->prepare("SELECT * FROM riwayat_penelitian WHERE nidn = :nidn ORDER BY tahun DESC, id_penelitian DESC");
$stmtP->execute([':nidn' => $nidn]);
$penelitianList = $stmtP->fetchAll();

$stmtPg = $pdo->prepare("SELECT * FROM riwayat_pengabdian WHERE nidn = :nidn ORDER BY tahun DESC, id_pengabdian DESC");
$stmtPg->execute([':nidn' => $nidn]);
$pengabdianList = $stmtPg->fetchAll();

$stmtBl = $pdo->prepare("SELECT * FROM riwayat_bimbingan_lampau WHERE nidn = :nidn ORDER BY tahun DESC, id_riwayat DESC");
$stmtBl->execute([':nidn' => $nidn]);
$bimbinganLampauList = $stmtBl->fetchAll();

$pageTitle  = 'Profil & Kepakaran Dosen';
$activeMenu = 'profil_kepakaran';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Bagian 1: Bidang Keahlian KBK (Utama / Pendukung) -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold text-gray-900">Bidang Keahlian (KBK)</h2>
            <p class="text-xs text-gray-500 mt-0.5">Pilihan fokus Utama dan Pendukung digunakan dalam pencocokan otomatis rekomendasi dosen pembimbing.</p>
        </div>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FFCC00] text-[#000000] border border-amber-400">
            NIDN <?= e($nidn) ?>
        </span>
    </div>

    <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="p-6 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_kbk">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($kbkMaster as $kbk): ?>
                <?php
                $kid = (int)$kbk['id_kbk'];
                $val = $myKbk[$kid] ?? '';
                ?>
                <div class="p-4 rounded-xl border <?= $val !== '' ? 'border-[#E10000]/40 bg-red-50/20' : 'border-gray-200 bg-white' ?> flex flex-col justify-between gap-3">
                    <div>
                        <div class="font-semibold text-sm text-gray-900"><?= e($kbk['nama_kbk']) ?></div>
                        <p class="text-xs text-gray-500 mt-1"><?= e($kbk['deskripsi_kbk']) ?></p>
                    </div>
                    <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                        <?php foreach (['' => 'Tidak Dipilih', 'Utama' => 'Utama', 'Pendukung' => 'Pendukung'] as $optVal => $optLabel): ?>
                            <label class="cursor-pointer flex-1">
                                <input type="radio" name="kbk[<?= $kid ?>]" value="<?= e($optVal) ?>" class="peer sr-only" <?= $val === $optVal ? 'checked' : '' ?>>
                                <div class="text-center py-1.5 px-2 rounded-lg border text-xs font-semibold transition-colors
                                            border-gray-200 bg-white text-gray-600 hover:bg-gray-50
                                            <?= $optVal === 'Utama' ? 'peer-checked:bg-[#E10000] peer-checked:text-white peer-checked:border-[#E10000]' : ($optVal === 'Pendukung' ? 'peer-checked:bg-[#FFCC00] peer-checked:text-[#000000] peer-checked:border-amber-400' : 'peer-checked:bg-gray-800 peer-checked:text-white peer-checked:border-gray-800') ?>">
                                    <?= e($optLabel) ?>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-5 py-2.5 transition-colors">
                Simpan Bidang Keahlian KBK
            </button>
        </div>
    </form>
</section>

<!-- Bagian 2: Riwayat Penelitian -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-base font-semibold text-gray-900">Riwayat Penelitian (<?= count($penelitianList) ?>)</h3>
        <p class="text-xs text-gray-500 mt-0.5">Digunakan untuk menambah bobot skor relevansi riset terhadap topik kompetisi.</p>
    </div>
    <div class="p-6 border-b border-gray-100 bg-slate-50/60">
        <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_penelitian">
            <div class="md:col-span-5">
                <label class="block text-xs font-medium text-gray-700 mb-1">Judul Penelitian <span class="text-[#E10000]">*</span></label>
                <input type="text" name="judul_penelitian" required placeholder="Judul penelitian..."
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-gray-700 mb-1">Bidang Fokus <span class="text-[#E10000]">*</span></label>
                <input type="text" name="bidang_fokus" required placeholder="Contoh: Kecerdasan Buatan & Sains Data"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-700 mb-1">Tahun</label>
                <input type="number" name="tahun" min="1995" max="2035" value="<?= date('Y') ?>" required
                       class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm text-center tabular-nums focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                    + Tambah
                </button>
            </div>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Judul Penelitian</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Bidang Fokus</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-center">Tahun</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($penelitianList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada riwayat penelitian.</td></tr>
                <?php else: ?>
                    <?php foreach ($penelitianList as $item): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900"><?= e($item['judul_penelitian']) ?></td>
                            <td class="px-4 py-3 text-xs text-gray-600"><?= e($item['bidang_fokus']) ?></td>
                            <td class="px-4 py-3 text-center tabular-nums font-semibold"><?= (int)$item['tahun'] ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="inline" onsubmit="return confirm('Hapus riwayat penelitian ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_penelitian">
                                    <input type="hidden" name="id_penelitian" value="<?= (int)$item['id_penelitian'] ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Bagian 3: Riwayat Pengabdian kepada Masyarakat -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-base font-semibold text-gray-900">Riwayat Pengabdian (<?= count($pengabdianList) ?>)</h3>
    </div>
    <div class="p-6 border-b border-gray-100 bg-slate-50/60">
        <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_pengabdian">
            <div class="md:col-span-5">
                <label class="block text-xs font-medium text-gray-700 mb-1">Judul Pengabdian <span class="text-[#E10000]">*</span></label>
                <input type="text" name="judul_pengabdian" required placeholder="Judul kegiatan PkM..."
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-gray-700 mb-1">Mitra / Lokasi <span class="text-[#E10000]">*</span></label>
                <input type="text" name="mitra_lokasi" required placeholder="Contoh: MGMP RPL Kota Bandung"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-700 mb-1">Tahun</label>
                <input type="number" name="tahun" min="1995" max="2035" value="<?= date('Y') ?>" required
                       class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm text-center tabular-nums focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                    + Tambah
                </button>
            </div>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Judul Pengabdian</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Mitra / Lokasi</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-center">Tahun</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($pengabdianList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada riwayat pengabdian.</td></tr>
                <?php else: ?>
                    <?php foreach ($pengabdianList as $item): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900"><?= e($item['judul_pengabdian']) ?></td>
                            <td class="px-4 py-3 text-xs text-gray-600"><?= e($item['mitra_lokasi']) ?></td>
                            <td class="px-4 py-3 text-center tabular-nums font-semibold"><?= (int)$item['tahun'] ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="inline" onsubmit="return confirm('Hapus riwayat pengabdian ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_pengabdian">
                                    <input type="hidden" name="id_pengabdian" value="<?= (int)$item['id_pengabdian'] ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Bagian 4: Riwayat Bimbingan Lomba Lampau -->
<section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-base font-semibold text-gray-900">Riwayat Bimbingan Lomba Lampau (<?= count($bimbinganLampauList) ?>)</h3>
    </div>
    <div class="p-6 border-b border-gray-100 bg-slate-50/60">
        <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_bimbingan">
            <div class="md:col-span-5">
                <label class="block text-xs font-medium text-gray-700 mb-1">Nama Kompetisi <span class="text-[#E10000]">*</span></label>
                <input type="text" name="nama_lomba" required placeholder="Contoh: GEMASTIK XVII - Pengembangan Perangkat Lunak"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-gray-700 mb-1">Capaian Prestasi <span class="text-[#E10000]">*</span></label>
                <input type="text" name="capaian_prestasi" required placeholder="Contoh: Juara 1 Nasional"
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-700 mb-1">Tahun</label>
                <input type="number" name="tahun" min="1995" max="2035" value="<?= date('Y') ?>" required
                       class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm text-center tabular-nums focus:border-[#E10000] focus:outline-none">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2 transition-colors">
                    + Tambah
                </button>
            </div>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Nama Kompetisi</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Capaian Prestasi</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-center">Tahun</th>
                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                <?php if (empty($bimbinganLampauList)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada riwayat bimbingan lomba lampau.</td></tr>
                <?php else: ?>
                    <?php foreach ($bimbinganLampauList as $item): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900"><?= e($item['nama_lomba']) ?></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFCC00] text-[#000000] border border-amber-400">
                                    <?= e($item['capaian_prestasi']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center tabular-nums font-semibold"><?= (int)$item['tahun'] ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="<?= e(base_url('dosen/profil_kepakaran.php')) ?>" class="inline" onsubmit="return confirm('Hapus riwayat bimbingan ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del_bimbingan">
                                    <input type="hidden" name="id_riwayat" value="<?= (int)$item['id_riwayat'] ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white">Hapus</button>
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
