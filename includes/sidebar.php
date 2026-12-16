<?php
/**
 * Wajib dipanggil melalui includes/header.php
 * @var PDO $pdo
 */

$user       = current_user();
$role       = $user['role'] ?? '';
$activeMenu = $activeMenu ?? 'dashboard';

// Hitung notifikasi badge ringkas per role untuk aksen Kuning UPI (#FFCC00)
$badgeCounts = [
    'pengajuan_masuk'   => 0,
    'bimbingan_pending' => 0,
    'admin_verif'       => 0,
    'mhs_alert'         => 0,
];

try {
    if ($role === 'Dosen' && !empty($user['id'])) {
        $stmtP = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pembimbing WHERE nidn = :nidn AND status_pengajuan = 'Menunggu'");
        $stmtP->execute([':nidn' => $user['id']]);
        $badgeCounts['pengajuan_masuk'] = (int)$stmtP->fetchColumn();

        $stmtB = $pdo->prepare("SELECT COUNT(*) FROM log_bimbingan WHERE nidn = :nidn AND status_validasi = 'Menunggu'");
        $stmtB->execute([':nidn' => $user['id']]);
        $badgeCounts['bimbingan_pending'] = (int)$stmtB->fetchColumn();
    } elseif ($role === 'Admin Prodi') {
        $qLap = (int)$pdo->query("SELECT COUNT(*) FROM laporan_hasil_lomba WHERE status_verifikasi_admin = 'Menunggu'")->fetchColumn();
        $qSrt = (int)$pdo->query("SELECT COUNT(*) FROM surat_dispensasi WHERE status_surat IN ('Diajukan', 'Diproses')")->fetchColumn()
              + (int)$pdo->query("SELECT COUNT(*) FROM surat_tugas WHERE status_verifikasi = 'Diajukan'")->fetchColumn();
        $qKeu = (int)$pdo->query("SELECT COUNT(*) FROM klaim_reimbursement WHERE status_pencairan IN ('Diajukan', 'Disetujui')")->fetchColumn()
              + (int)$pdo->query("SELECT COUNT(*) FROM pencairan_apresiasi WHERE status_transfer = 'Diproses'")->fetchColumn();
        $badgeCounts['admin_verif'] = $qLap + $qSrt + $qKeu;
    } elseif ($role === 'Mahasiswa' && !empty($user['id'])) {
        $stmtM = $pdo->prepare("
            SELECT COUNT(*)
            FROM pengajuan_pembimbing pp
            INNER JOIN anggota_tim_lomba atl ON atl.id_tim = pp.id_tim
            WHERE atl.nim = :nim
              AND pp.status_pengajuan IN ('Ditolak', 'Kadaluarsa')
              AND NOT EXISTS (
                  SELECT 1 FROM pengajuan_pembimbing pp2
                  WHERE pp2.id_tim = pp.id_tim
                    AND pp2.status_pengajuan IN ('Menunggu', 'Disetujui')
              )
        ");
        $stmtM->execute([':nim' => $user['id']]);
        $badgeCounts['mhs_alert'] = (int)$stmtM->fetchColumn();
    }
} catch (Throwable $e) {
    // Abaikan error minor badge sidebar
}

// Definisi menu dinamis per role sesuai PRD.md
$menuGroups = [];

if ($role === 'Mahasiswa') {
    $menuGroups = [
        [
            'heading' => 'Menu Utama',
            'items'   => [
                ['slug' => 'dashboard',        'label' => 'Dashboard',          'href' => base_url('dashboard.php'),                    'icon' => 'home'],
                ['slug' => 'katalog_lomba',    'label' => 'Katalog Lomba',      'href' => base_url('mahasiswa/katalog_lomba.php'),      'icon' => 'trophy'],
                ['slug' => 'daftar_dosen',     'label' => 'Dosen Pembimbing',   'href' => base_url('mahasiswa/daftar_dosen.php'),       'icon' => 'academic'],
                ['slug' => 'daftar_tim',       'label' => 'Daftar Tim Lomba',   'href' => base_url('mahasiswa/daftar_tim.php'),         'icon' => 'users'],
                ['slug' => 'tim_saya',         'label' => 'Tim & Riwayat Lomba', 'href' => base_url('mahasiswa/tim_saya.php'),           'icon' => 'academic', 'badge' => $badgeCounts['mhs_alert']],
            ],
        ],
        [
            'heading' => 'Siklus Kompetisi',
            'items'   => [
                ['slug' => 'workspace',      'label' => 'Ruang Bimbingan',           'href' => base_url('tim/workspace.php'),      'icon' => 'document'],
                ['slug' => 'laporan_hasil',  'label' => 'Hasil Lomba & Klaim Dana',  'href' => base_url('tim/laporan_hasil.php'), 'icon' => 'clipboard'],
            ],
        ],
    ];
} elseif ($role === 'Dosen') {
    $menuGroups = [
        [
            'heading' => 'Menu Utama',
            'items'   => [
                ['slug' => 'dashboard',            'label' => 'Dashboard',             'href' => base_url('dashboard.php'),                    'icon' => 'home'],
                ['slug' => 'permintaan_bimbingan', 'label' => 'Permintaan Bimbingan',  'href' => base_url('dosen/permintaan_bimbingan.php'),   'icon' => 'inbox',    'badge' => $badgeCounts['pengajuan_masuk']],
                ['slug' => 'workspace',            'label' => 'Ruang Bimbingan & ACC', 'href' => base_url('tim/workspace.php'),                'icon' => 'document', 'badge' => $badgeCounts['bimbingan_pending']],
                ['slug' => 'profil_kepakaran',     'label' => 'Profil & Kepakaran',    'href' => base_url('dosen/profil_kepakaran.php'),       'icon' => 'academic'],
            ],
        ],
    ];
} elseif ($role === 'Admin Prodi') {
    $menuGroups = [
        [
            'heading' => 'Administrasi Prodi',
            'items'   => [
                ['slug' => 'dashboard',           'label' => 'Dashboard',                     'href' => base_url('dashboard.php'),                'icon' => 'home'],
                ['slug' => 'lomba',               'label' => 'Kelola Info Lomba',             'href' => base_url('admin/lomba.php'),              'icon' => 'trophy'],
                ['slug' => 'master_data',         'label' => 'Master Data & Referensi',       'href' => base_url('admin/master_data.php'),        'icon' => 'database'],
                ['slug' => 'dosen_kuota',         'label' => 'Monitoring Dosen',              'href' => base_url('admin/dosen_kuota.php'),        'icon' => 'users'],
                ['slug' => 'verifikasi_surat',    'label' => 'Verifikasi Surat',              'href' => base_url('admin/verifikasi_surat.php'),   'icon' => 'mail'],
                ['slug' => 'workspace',           'label' => 'Monitoring Bimbingan',          'href' => base_url('tim/workspace.php'),            'icon' => 'document'],
                ['slug' => 'verifikasi_keuangan', 'label' => 'Verifikasi Laporan & Keuangan',  'href' => base_url('admin/verifikasi_keuangan.php'), 'icon' => 'clipboard', 'badge' => $badgeCounts['admin_verif']],
            ],
        ],
        [
            'heading' => 'Analitik & Pelaporan',
            'items'   => [
                ['slug' => 'laporan_agregat',    'label' => 'Laporan Agregat',      'href' => base_url('laporan/index.php'),    'icon' => 'chart'],
            ],
        ],
    ];
}

function sidebar_icon_svg(string $name, bool $isActive): string
{
    $colorClass = $isActive ? 'text-[#FFCC00]' : 'text-gray-400 group-hover:text-white';
    $paths = match ($name) {
        'home'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>',
        'trophy'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0"/>',
        'users'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/>',
        'academic'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5"/>',
        'document'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>',
        'mail'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>',
        'clipboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>',
        'currency'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'inbox'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z"/>',
        'database'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125"/>',
        'chart'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>',
        default     => '<circle cx="12" cy="12" r="4"/>',
    };

    return '<svg class="w-5 h-5 shrink-0 ' . $colorClass . ' transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">' . $paths . '</svg>';
}
?>

<!-- Backdrop mobile -->
<div id="sidebar-backdrop" class="fixed inset-0 bg-black/60 z-30 hidden lg:hidden" onclick="toggleSidebar(false)"></div>

<!-- Master Sidebar (#000000 dengan aksen #E10000 & #FFCC00) -->
<aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 bg-[#000000] text-gray-300 flex flex-col transform -translate-x-full lg:translate-x-0 lg:static transition-transform duration-200 ease-in-out border-r border-neutral-800">
    <!-- Garis Identitas Resmi UPI -->
    <div class="h-1.5 w-full flex shrink-0">
        <div class="w-2/3 bg-[#E10000]"></div>
        <div class="w-1/3 bg-[#FFCC00]"></div>
    </div>

    <!-- Brand Logo -->
    <div class="px-5 py-5 border-b border-neutral-800 flex items-center justify-between">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="flex items-center gap-3 group">
            <div class="bg-white p-1.5 rounded-xl shadow-sm w-11 h-11 flex items-center justify-center shrink-0">
                <img src="<?= e(base_url('Assets/LOGO-UPI.png')) ?>" alt="Logo UPI" class="h-full w-full object-contain">
            </div>
            <div>
                <div class="text-base font-bold text-white tracking-tight leading-tight">SIM-KM <span class="text-[#FFCC00]">PILKOM</span></div>
            </div>
        </a>
        <button type="button" class="lg:hidden text-gray-400 hover:text-white p-1" onclick="toggleSidebar(false)" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Navigasi Utama -->
    <nav class="flex-1 overflow-y-auto py-4 space-y-6">
        <?php foreach ($menuGroups as $group): ?>
            <div>
                <div class="px-5 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                    <?= e($group['heading']) ?>
                </div>
                <ul class="space-y-1">
                    <?php foreach ($group['items'] as $item): ?>
                        <?php $isActive = ($activeMenu === $item['slug']); ?>
                        <li>
                            <a href="<?= e($item['href']) ?>"
                               onclick="toggleSidebar(false)"
                               class="group flex items-center justify-between px-4 py-2.5 text-sm transition-colors border-l-4 <?= $isActive ? 'bg-white/10 text-white border-[#E10000] font-semibold' : 'border-transparent text-gray-300 hover:bg-white/5 hover:text-white' ?>">
                                <span class="flex items-center gap-3 min-w-0">
                                    <?= sidebar_icon_svg($item['icon'], $isActive) ?>
                                    <span class="truncate"><?= e($item['label']) ?></span>
                                </span>
                                <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                                    <span class="ml-2 inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#FFCC00] text-[#000000] tabular-nums">
                                        <?= (int)$item['badge'] ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </nav>

    <!-- Footer Sidebar & Tombol Keluar -->
    <div class="p-4 border-t border-neutral-800 bg-neutral-950/60">
        <div class="flex items-center gap-3 mb-3 px-1">
            <div class="w-8 h-8 rounded-full bg-[#FFCC00] text-[#000000] font-bold text-xs flex items-center justify-center shrink-0">
                <?= e(strtoupper(substr($user['nama'] ?? 'U', 0, 2))) ?>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-white truncate"><?= e($user['nama'] ?? 'Pengguna') ?></p>
                <p class="text-[11px] text-gray-400 truncate"><?= e($role) ?></p>
            </div>
        </div>
        <a href="<?= e(base_url('logout.php')) ?>"
           class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-white bg-neutral-900 hover:bg-[#E10000] border border-neutral-800 hover:border-[#E10000] transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
            </svg>
            Keluar Sistem
        </a>
    </div>
</aside>
