<?php
/**
 * Setiap halaman terautentikasi WAJIB memanggil file ini.
 */

require_once __DIR__ . '/../config/database.php';
require_login();

// Jalankan pengecekan otomatis batas waktu respon pembimbing 3x24 jam (> 72 jam)
$autoExpiredCount = cek_dan_kadaluarsakan_pengajuan($pdo);

$user       = current_user();
$taAktif    = get_tahun_akademik_aktif($pdo);
$flash      = get_flash();
$pageTitle  = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? 'dashboard';

// Ringkasan identitas untuk dropdown profil (ala SIAK UPI) — disesuaikan per role
$rolePengguna   = (string)($user['role'] ?? '');
$profilProdiDasar = trim(str_replace(['(S1)', '(s1)'], '', (string)($user['nama_prodi'] ?? 'Pendidikan Ilmu Komputer')));
$profilProdiDasar = $profilProdiDasar !== '' ? $profilProdiDasar : 'Pendidikan Ilmu Komputer';

if ($rolePengguna === 'Mahasiswa') {
    // Nama lengkap (kapital tebal), NIM, Prodi + jenjang (S1)
    $profilNama          = (string)($user['nama'] ?? 'Pengguna');
    $profilProdiTampil   = $profilProdiDasar . ' (S1)';
    $profilIdentitasLabel = 'NIM';
    $profilIdentitasNilai = (string)($user['id'] ?? '-');
    $profilInisial       = strtoupper(substr($profilNama, 0, 2));
} elseif ($rolePengguna === 'Dosen') {
    // Nama lengkap + gelar (kapital tebal), NIDN, Prodi tanpa (S1)
    $profilNama          = (string)($user['nama'] ?? 'Pengguna');
    $profilProdiTampil   = $profilProdiDasar;
    $profilIdentitasLabel = 'NIDN';
    $profilIdentitasNilai = (string)($user['id'] ?? '-');
    $profilInisial       = strtoupper(substr($profilNama, 0, 2));
} else {
    // Admin Prodi: cukup "ADMIN PRODI" (inisial AD), tanpa NIDN/NIP & tanpa (S1)
    $profilNama          = 'ADMIN PRODI';
    $profilProdiTampil   = $profilProdiDasar;
    $profilIdentitasLabel = '';
    $profilIdentitasNilai = '';
    $profilInisial       = 'AD';
}

// Teks Tahun Akademik Aktif (sinkron antara badge topbar & kartu dropdown)
$profilTaTeks = $taAktif ? ($taAktif['tahun_ajaran'] . ' (' . $taAktif['semester'] . ')') : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — SIM-KM Pendidikan Ilmu Komputer UPI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        upi: {
                            red: '#E10000',
                            'red-dark': '#B90000',
                            yellow: '#FFCC00',
                            black: '#000000',
                            dark: '#111827',
                            canvas: '#F8FAFC',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    }
                }
            }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F8FAFC] text-gray-900 font-sans antialiased">
<div class="min-h-screen flex">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar Baku (#FFFFFF, h-16, border-b) -->
        <header class="h-16 bg-white border-b border-gray-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-20 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button"
                        onclick="toggleSidebar(true)"
                        class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:outline-none"
                        aria-label="Buka menu navigasi">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 tracking-tight truncate"><?= e($pageTitle) ?></h1>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <?php if ($profilTaTeks): ?>
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-900 border border-gray-200">
                        <span class="w-2 h-2 rounded-full bg-[#E10000]"></span>
                        TA <?= e($profilTaTeks) ?>
                    </span>
                <?php endif; ?>

                <!-- Badge Nama Pengguna + Dropdown Profil (ala SIAK UPI) -->
                <div class="relative" id="profilDropdownWrapper">
                    <button type="button"
                            id="profilDropdownButton"
                            onclick="toggleProfilDropdown(event)"
                            aria-haspopup="true"
                            aria-expanded="false"
                            class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white hover:bg-slate-50 pl-1.5 pr-3 py-1 transition-colors focus:outline-none focus:ring-2 focus:ring-[#E10000]/30">
                        <span class="w-7 h-7 rounded-full bg-[#E10000] text-white text-xs font-bold flex items-center justify-center shrink-0">
                            <?= e($profilInisial) ?>
                        </span>
                        <span class="hidden sm:inline text-sm font-semibold text-gray-900 max-w-[12rem] truncate"><?= e($profilNama) ?></span>
                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>

                    <!-- Dropdown card putih melayang -->
                    <div id="profilDropdownMenu"
                         class="hidden absolute right-0 mt-2 w-72 max-w-[calc(100vw-2rem)] origin-top-right bg-white border border-gray-200 rounded-xl shadow-xl ring-1 ring-black/5 z-50 overflow-hidden">
                        <div class="h-1 w-full flex shrink-0">
                            <div class="w-2/3 bg-[#E10000]"></div>
                            <div class="w-1/3 bg-[#FFCC00]"></div>
                        </div>
                        <div class="px-5 py-5 text-center">
                            <div class="w-14 h-14 mx-auto rounded-full bg-[#E10000] text-white text-lg font-bold flex items-center justify-center">
                                <?= e($profilInisial) ?>
                            </div>
                            <div class="mt-3 text-sm font-bold uppercase tracking-wide text-gray-900 break-words"><?= e($profilNama) ?></div>
                            <?php if ($profilIdentitasLabel !== ''): ?>
                                <div class="mt-1 text-xs font-medium text-gray-600 tabular-nums">
                                    <?= e($profilIdentitasLabel) ?>: <?= e($profilIdentitasNilai) ?>
                                </div>
                            <?php endif; ?>
                            <div class="mt-0.5 text-xs text-gray-500"><?= e($profilProdiTampil) ?></div>
                            <?php if ($profilTaTeks): ?>
                                <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-800 border border-gray-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#E10000]"></span>
                                    Tahun Akademik: <?= e($profilTaTeks) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="border-t border-gray-200 px-4 py-3">
                            <a href="<?= e(base_url('logout.php')) ?>"
                               class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                                </svg>
                                Keluar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <script>
        function toggleProfilDropdown(event) {
            if (event) { event.stopPropagation(); }
            const menu = document.getElementById('profilDropdownMenu');
            const btn  = document.getElementById('profilDropdownButton');
            if (!menu) { return; }
            const hidden = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !hidden);
            if (btn) { btn.setAttribute('aria-expanded', hidden ? 'true' : 'false'); }
        }
        document.addEventListener('click', function (ev) {
            const wrapper = document.getElementById('profilDropdownWrapper');
            const menu    = document.getElementById('profilDropdownMenu');
            if (!wrapper || !menu || wrapper.contains(ev.target)) { return; }
            menu.classList.add('hidden');
            const btn = document.getElementById('profilDropdownButton');
            if (btn) { btn.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Escape') { return; }
            const menu = document.getElementById('profilDropdownMenu');
            if (menu) { menu.classList.add('hidden'); }
        });
        </script>

        <!-- Konten Utama (#F8FAFC) -->
        <main class="flex-1 p-4 sm:p-6">
            <div class="max-w-7xl mx-auto space-y-6">
                <?php if ($autoExpiredCount > 0): ?>
                    <div class="bg-[#FFCC00]/25 border-l-4 border-[#FFCC00] text-[#000000] p-4 rounded-r-lg text-sm flex items-start justify-between gap-3">
                        <div>
                            <span class="font-semibold">Pembaruan Otomatis 3x24 Jam:</span>
                            <?= (int)$autoExpiredCount ?> pengajuan dosen pembimbing yang melewati batas waktu respon 72 jam otomatis berstatus <strong>Kadaluarsa</strong> dan tercatat pada log penolakan.
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($flash): ?>
                    <?php
                    $alertClass = match ($flash['type']) {
                        'success' => 'bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900',
                        'warning' => 'bg-[#FFCC00]/25 border-l-4 border-[#FFCC00] text-[#000000]',
                        'error'   => 'bg-red-50 border-l-4 border-[#E10000] text-[#B90000]',
                        default   => 'bg-slate-100 border-l-4 border-slate-500 text-slate-900',
                    };
                    ?>
                    <div class="<?= $alertClass ?> p-4 rounded-r-lg text-sm flex items-center justify-between gap-3" role="alert">
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" onclick="this.parentElement.remove()" class="text-xs font-semibold opacity-70 hover:opacity-100">Tutup</button>
                    </div>
                <?php endif; ?>
