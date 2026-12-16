<?php

require_once __DIR__ . '/config/database.php';

if (is_logged_in()) {
    header('Location: ' . base_url('dashboard.php'));
    exit;
}

$error     = '';
$identifier = trim($_POST['identifier'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token keamanan formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $error = 'Email/Username dan kata sandi wajib diisi.';
        } else {
            try {
                $userData = null;

                // 1. Mahasiswa: cocokkan via email atau NIM (kolom sesuai skema database_setup.sql)
                $stmt = $pdo->prepare("
                    SELECT m.nim, m.kode_prodi, m.nama_depan, m.nama_belakang, m.angkatan, m.email, m.password, p.nama_prodi
                    FROM mahasiswa m
                    INNER JOIN prodi p ON p.kode_prodi = m.kode_prodi
                    WHERE m.email = ? OR m.nim = ?
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier]);
                $row = $stmt->fetch();

                if ($row && password_verify($password, $row['password'])) {
                    $userData = [
                        'role'       => 'Mahasiswa',
                        'id'         => $row['nim'],
                        'nama'       => trim($row['nama_depan'] . ' ' . $row['nama_belakang']),
                        'email'      => $row['email'],
                        'kode_prodi' => $row['kode_prodi'],
                        'nama_prodi' => $row['nama_prodi'],
                        'angkatan'   => (int)$row['angkatan'],
                    ];
                }

                // 2. Dosen: cocokkan via email, NIP, atau NIDN (hanya akun aktif)
                if ($userData === null && $error === '') {
                    $stmt = $pdo->prepare("
                        SELECT nidn, nip, gelar_depan, nama_lengkap, gelar_belakang, email, password, status_aktif
                        FROM dosen
                        WHERE email = ? OR nip = ? OR nidn = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$identifier, $identifier, $identifier]);
                    $row = $stmt->fetch();

                    if ($row && password_verify($password, $row['password'])) {
                        if ((int)$row['status_aktif'] !== 1) {
                            $error = 'Email/Username atau kata sandi tidak valid.';
                        } else {
                            $namaGelar = trim(implode(' ', array_filter([
                                $row['gelar_depan'] ?? '',
                                $row['nama_lengkap'] ?? '',
                                $row['gelar_belakang'] ?? '',
                            ])));
                            $userData = [
                                'role'  => 'Dosen',
                                'id'    => $row['nidn'],
                                'nama'  => $namaGelar,
                                'email' => $row['email'],
                            ];
                        }
                    }
                }

                // 3. Admin Prodi: cocokkan via username atau email
                if ($userData === null && $error === '') {
                    $stmt = $pdo->prepare("
                        SELECT id_admin, nama_admin, username, email, password, jabatan
                        FROM admin_prodi
                        WHERE username = ? OR email = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$identifier, $identifier]);
                    $row = $stmt->fetch();

                    if ($row && password_verify($password, $row['password'])) {
                        $userData = [
                            'role'     => 'Admin Prodi',
                            'id'       => (int)$row['id_admin'],
                            'nama'     => $row['nama_admin'],
                            'username' => $row['username'],
                            'email'    => $row['email'],
                            'jabatan'  => $row['jabatan'],
                        ];
                    }
                }

                if ($userData !== null && $error === '') {
                    session_regenerate_id(true);
                    $_SESSION['user'] = $userData;
                    set_flash('success', 'Selamat datang kembali, ' . $userData['nama'] . ' (' . $userData['role'] . ').');
                    header('Location: ' . base_url('dashboard.php'));
                    exit;
                }

                if ($error === '') {
                    $error = 'Email/Username atau kata sandi tidak valid.';
                }
            } catch (Throwable $e) {
                error_log('SIM-KM Login Exception: ' . $e->getMessage());
                $error = 'Terjadi kesalahan sistem saat memverifikasi akun.';
            }
        }
    }
}

$flash = get_flash();
$loggedOut = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIM-KM Pendidikan Ilmu Komputer UPI</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans antialiased flex items-center justify-center p-4 sm:p-6 overflow-x-hidden">
    <div class="w-full max-w-5xl bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <!-- Panel Identitas Resmi UPI (Hitam #000000 + Merah #E10000 + Kuning #FFCC00) -->
        <div class="lg:col-span-5 bg-[#000000] text-white p-6 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-2 flex">
                <div class="w-2/3 bg-[#E10000]"></div>
                <div class="w-1/3 bg-[#FFCC00]"></div>
            </div>

            <div class="space-y-6 mt-2">
                <div class="inline-flex items-center gap-3">
                    <div class="w-14 h-14 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm ring-2 ring-[#FFCC00] shrink-0">
                        <img src="<?= e(base_url('Assets/LOGO-UPI.png')) ?>" alt="Logo UPI" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFCC00] text-[#000000] uppercase tracking-wider">
                            Prodi Pendidikan Ilmu Komputer
                        </span>
                    </div>
                </div>

                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                        Sistem Informasi &amp; Manajemen Kompetisi Mahasiswa
                    </h1>
                    <p class="mt-3 text-sm text-gray-300 leading-relaxed">
                        Portal terintegrasi untuk publikasi lomba, pendataan tim, pencarian dosen pembimbing, persuratan, hingga pelaporan prestasi.
                    </p>
                </div>

            </div>

            <div class="mt-8 pt-6 border-t border-neutral-800 text-xs text-gray-400">
                FPMIPA &bull; Universitas Pendidikan Indonesia
            </div>
        </div>

        <!-- Panel Form Login -->
        <div class="lg:col-span-7 p-6 sm:p-10 bg-white">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-gray-900">Masuk ke Akun SIM-KM</h2>
                <p class="text-sm text-gray-500 mt-1">Masukkan email UPI atau username dan kata sandi akun Anda.</p>
            </div>

            <?php if ($loggedOut): ?>
                <div class="mb-5 bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 p-3.5 rounded-r-lg text-sm">
                    Anda telah berhasil keluar dari sistem.
                </div>
            <?php endif; ?>

            <?php if ($flash): ?>
                <div class="mb-5 bg-[#FFCC00]/25 border-l-4 border-[#FFCC00] text-[#000000] p-3.5 rounded-r-lg text-sm">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="mb-5 bg-red-50 border-l-4 border-[#E10000] text-[#B90000] p-3.5 rounded-r-lg text-sm font-medium">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(base_url('login.php')) ?>" class="space-y-5" id="loginForm">
                <?= csrf_field() ?>


                <div>
                    <label for="identifier" class="block text-sm font-medium text-gray-800 mb-1.5">
                        Email UPI / Username <span class="text-[#E10000]">*</span>
                    </label>
                    <input type="text"
                           id="identifier"
                           name="identifier"
                           value="<?= e($identifier) ?>"
                           required
                           autocomplete="username"
                           placeholder="nama@upi.edu atau username"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-800 mb-1.5">
                        Kata Sandi <span class="text-[#E10000]">*</span>
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-3 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#E10000]">
                    Masuk
                </button>
            </form>

        </div>
    </div>

</body>
</html>
