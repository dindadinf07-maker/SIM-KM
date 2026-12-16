<?php
/*SIM-KM UPI — Konfigurasi Database (PDO) & Helper Global*/

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Konfigurasi Koneksi Database (User Khusus Aplikasi, BUKAN root)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'sim_kompetisi');
define('DB_USER', 'sim_kompetisi_user');
define('DB_PASS', 'SimKompetisi2026!');

/*Menghitung base URL aplikasi secara otomatis (mendukung subfolder /SIM-KM atau virtual host root).*/
function app_base_path(): string
{
    static $basePath = null;
    if ($basePath !== null) {
        return $basePath;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(dirname(__DIR__));

    if ($docRoot && $appRoot) {
        $normDoc = str_replace('\\', '/', rtrim($docRoot, '\\/'));
        $normApp = str_replace('\\', '/', rtrim($appRoot, '\\/'));
        if (stripos($normApp, $normDoc) === 0) {
            $rel = substr($normApp, strlen($normDoc));
            $basePath = rtrim($rel, '/');
            return $basePath;
        }
    }

    $basePath = '';
    return $basePath;
}

function base_url(string $path = ''): string
{
    $base = app_base_path();
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}

/*Mengembalikan instance PDO tunggal untuk aplikasi.*/
function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database SIM-KM gagal. Pastikan layanan MySQL aktif dan database_setup.sql telah diimpor.');
    }
}

$pdo = get_pdo();

// ============================================================================
// PROTEKSI XSS & CSRF
// ============================================================================

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menghasilkan / mengambil token CSRF sesi aktif.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input hidden HTML untuk form POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validasi token CSRF menggunakan hash_equals.
 */
function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? '');
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($submitted === '' || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $submitted);
}

function require_csrf(string $redirectUrl = ''): void
{
    if (!verify_csrf()) {
        if ($redirectUrl !== '') {
            set_flash('error', 'Sesi formulir tidak valid atau kedaluwarsa (CSRF). Silakan coba kembali.');
            header('Location: ' . $redirectUrl);
            exit;
        }
        http_response_code(403);
        exit('Permintaan ditolak: token CSRF tidak valid.');
    }
}

// ============================================================================
// FORMATTER RUPIAH & TANGGAL INDONESIA
// ============================================================================

/**
 * Format angka menjadi mata uang Rupiah (contoh: Rp 1.250.000).
 */
function format_rupiah(float|int|string|null $nominal, bool $withPrefix = true): string
{
    $angka = (float)($nominal ?? 0);
    $formatted = number_format($angka, 0, ',', '.');
    return $withPrefix ? 'Rp ' . $formatted : $formatted;
}

/**
 * Format tanggal MySQL (YYYY-MM-DD atau YYYY-MM-DD HH:MM:SS) ke format Indonesia.
 */
function format_tanggal_indonesia(?string $tanggal, bool $withTime = false): string
{
    if (empty($tanggal) || $tanggal === '0000-00-00' || $tanggal === '0000-00-00 00:00:00') {
        return '-';
    }

    $timestamp = strtotime($tanggal);
    if ($timestamp === false) {
        return e($tanggal);
    }

    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $hari  = date('d', $timestamp);
    $bln   = $bulan[(int)date('n', $timestamp)] ?? '';
    $tahun = date('Y', $timestamp);

    $hasil = "{$hari} {$bln} {$tahun}";
    if ($withTime) {
        $hasil .= ', ' . date('H:i', $timestamp) . ' WIB';
    }
    return $hasil;
}

// ============================================================================
// HELPER TAUTAN WHATSAPP (Kontak Dosen Pembimbing)
// ============================================================================

/**
 * Membangun tautan Chat WhatsApp dari nomor HP dosen.
 * Normalisasi: awalan 0 -> 62, awalan 8 -> 62, dan 62 tetap. Mengembalikan '' bila nomor tidak valid.
 */
function wa_chat_link(?string $noHp, string $pesan = ''): string
{
    $digits = preg_replace('/\D+/', '', (string)$noHp);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '62' . $digits;
    }
    if (strlen($digits) < 10) {
        return '';
    }
    $url = 'https://wa.me/' . $digits;
    if ($pesan !== '') {
        $url .= '?text=' . rawurlencode($pesan);
    }
    return $url;
}

// ============================================================================
// ATURAN BISNIS OTOMATIS: PENGECEKAN KADALUARSA PENGAJUAN DOSEN (> 72 JAM)
// ============================================================================

/**
 * Memeriksa pengajuan_pembimbing yang berstatus 'Menunggu' dan telah melewati
 * batas_waktu_respon (+72 jam). Otomatis mengubah status menjadi 'Kadaluarsa'
 * dan mencatat riwayat ke tabel log_penolakan_pembimbing.
 */
function cek_dan_kadaluarsakan_pengajuan(PDO $pdo): int
{
    $inTransaction = $pdo->inTransaction();
    try {
        if (!$inTransaction) {
            $pdo->beginTransaction();
        }

        $stmt = $pdo->query("
            SELECT id_pengajuan
            FROM pengajuan_pembimbing
            WHERE status_pengajuan = 'Menunggu'
              AND batas_waktu_respon < NOW()
            FOR UPDATE
        ");
        $expiredIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($expiredIds)) {
            if (!$inTransaction) {
                $pdo->commit();
            }
            return 0;
        }

        $updateStmt = $pdo->prepare("
            UPDATE pengajuan_pembimbing
            SET status_pengajuan = 'Kadaluarsa'
            WHERE id_pengajuan = :id
              AND status_pengajuan = 'Menunggu'
        ");

        $logStmt = $pdo->prepare("
            INSERT IGNORE INTO log_penolakan_pembimbing
                (id_pengajuan, alasan_penolakan, jenis_batal, waktu_kejadian)
            VALUES
                (:id, 'Tidak ada respon dosen pembimbing dalam batas waktu 3x24 jam.', 'Kadaluarsa 3x24 Jam', NOW())
        ");

        $count = 0;
        foreach ($expiredIds as $id) {
            $updateStmt->execute([':id' => $id]);
            if ($updateStmt->rowCount() > 0) {
                $logStmt->execute([':id' => $id]);
                $count++;
            }
        }

        if (!$inTransaction) {
            $pdo->commit();
        }
        return $count;
    } catch (Throwable $e) {
        if (!$inTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return 0;
    }
}

// ============================================================================
// AUTENTIKASI, OTORISASI, FLASH MESSAGE & HELPER UI
// ============================================================================

function is_logged_in(): bool
{
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['role']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function require_role(array $allowedRoles): void
{
    require_login();
    $role = $_SESSION['user']['role'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        set_flash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        header('Location: ' . base_url('dashboard.php'));
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

function get_tahun_akademik_aktif(PDO $pdo): ?array
{
    $stmt = $pdo->query("
        SELECT id_ta, tahun_ajaran, semester
        FROM tahun_akademik
        WHERE status_aktif = 1
        ORDER BY id_ta DESC
        LIMIT 1
    ");
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Mengembalikan kelas Tailwind badge status sesuai DESIGN_SYSTEM.md.
 */
function status_badge_class(string $status): string
{
    $normalized = strtolower(trim($status));
    return match ($normalized) {
        'disetujui', 'terbit', 'tervalidasi', 'terverifikasi', 'cair', 'terkirim', 'selesai', 'bergabung', 'menang'
            => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'menunggu', 'diproses', 'diajukan', 'juara', 'rekomendasi terbaik'
            => 'bg-[#FFCC00] text-[#000000] border-amber-400',
        'ditolak', 'kadaluarsa', 'revisi', 'kuota penuh', 'nonaktif'
            => 'bg-red-50 text-[#B90000] border-red-200',
        'rekomendasi admin'
            => 'bg-[#E10000] text-white border-[#E10000]',
        default
            => 'bg-slate-100 text-slate-800 border-slate-200',
    };
}
