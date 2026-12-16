<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/rekomendasi_helper.php';
require_role(['Mahasiswa']);

cek_dan_kadaluarsakan_pengajuan($pdo);

$user = current_user();
$nim  = $user['id'];

// Helper internal untuk mengecek apakah tim masih boleh diedit (belum di-ACC pembimbing & belum ada laporan)
function cek_tim_boleh_diedit(PDO $pdo, int $idTim, string $nimKetua): void
{
    $stmtT = $pdo->prepare("SELECT id_tim FROM tim_lomba WHERE id_tim = :id_tim LIMIT 1 FOR UPDATE");
    $stmtT->execute([':id_tim' => $idTim]);
    if (!$stmtT->fetch()) {
        throw new RuntimeException('Tim tidak ditemukan.');
    }

    $stmtPeran = $pdo->prepare("SELECT peran_anggota FROM anggota_tim_lomba WHERE id_tim = :id_tim AND nim = :nim LIMIT 1");
    $stmtPeran->execute([':id_tim' => $idTim, ':nim' => $nimKetua]);
    if ($stmtPeran->fetchColumn() !== 'Ketua') {
        throw new RuntimeException('Hanya Ketua Tim yang dapat melakukan perubahan pada tim.');
    }

    $stmtAcc = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pembimbing WHERE id_tim = :id_tim AND status_pengajuan = 'Disetujui'");
    $stmtAcc->execute([':id_tim' => $idTim]);
    if ((int)$stmtAcc->fetchColumn() > 0) {
        throw new RuntimeException('Tim sudah di-ACC dosen pembimbing sehingga data tim tidak dapat diubah.');
    }

    $stmtLap = $pdo->prepare("SELECT COUNT(*) FROM laporan_hasil_lomba WHERE id_tim = :id_tim");
    $stmtLap->execute([':id_tim' => $idTim]);
    if ((int)$stmtLap->fetchColumn() > 0) {
        throw new RuntimeException('Tim sudah menyelesaikan laporan hasil lomba sehingga data tim tidak dapat diubah.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'lanjut_mandiri') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));

    $idTim = (int)($_POST['id_tim'] ?? 0);
    try {
        $pdo->beginTransaction();

        $stmtK = $pdo->prepare("
            SELECT t.nama_tim, atl.peran_anggota
            FROM anggota_tim_lomba atl
            INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
            WHERE atl.id_tim = :id_tim AND atl.nim = :nim
            LIMIT 1
        ");
        $stmtK->execute([':id_tim' => $idTim, ':nim' => $nim]);
        $row = $stmtK->fetch();
        if (!$row) {
            throw new RuntimeException('Anda tidak terdaftar pada tim tersebut.');
        }
        if ($row['peran_anggota'] !== 'Ketua') {
            throw new RuntimeException('Hanya Ketua Tim yang dapat mengubah status bimbingan tim.');
        }

        $stmtA = $pdo->prepare("
            SELECT status_pengajuan FROM pengajuan_pembimbing
            WHERE id_tim = :id_tim AND status_pengajuan IN ('Menunggu', 'Disetujui')
            LIMIT 1
        ");
        $stmtA->execute([':id_tim' => $idTim]);
        if ($existing = $stmtA->fetchColumn()) {
            throw new RuntimeException("Tim sudah memiliki pengajuan pembimbing berstatus {$existing}.");
        }

        $pdo->prepare("UPDATE tim_lomba SET status_tim = 'Bimbingan' WHERE id_tim = :id_tim")
            ->execute([':id_tim' => $idTim]);

        $pdo->commit();
        set_flash('success', "Tim \"{$row['nama_tim']}\" kini aktif sebagai Persiapan Lomba • Tanpa Pembimbing (Mandiri).");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }
    header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_tim') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));
    $idTim = (int)($_POST['id_tim'] ?? 0);

    try {
        $pdo->beginTransaction();
        cek_tim_boleh_diedit($pdo, $idTim, $nim);

        $stmtT = $pdo->prepare("SELECT id_tim, id_ta, nama_tim FROM tim_lomba WHERE id_tim = :id_tim LIMIT 1");
        $stmtT->execute([':id_tim' => $idTim]);
        $tRow = $stmtT->fetch();

        $pdo->prepare("DELETE FROM anggota_tim_lomba WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("UPDATE pengajuan_pembimbing SET id_pengajuan_sebelumnya = NULL WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("
            DELETE lpp FROM log_penolakan_pembimbing lpp
            INNER JOIN pengajuan_pembimbing pp ON pp.id_pengajuan = lpp.id_pengajuan
            WHERE pp.id_tim = :id_tim
        ")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM pengajuan_pembimbing WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM draf_ide_proposal WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM judul_final_lomba WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM log_bimbingan WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM surat_dispensasi WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM surat_tugas WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM rincian_biaya_awal WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);
        $pdo->prepare("DELETE FROM tim_lomba WHERE id_tim = :id_tim")->execute([':id_tim' => $idTim]);

        $pdo->commit();
        set_flash('success', "Tim \"{$tRow['nama_tim']}\" berhasil dihapus beserta seluruh data turunannya.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }
    header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajukan_ulang') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));

    $idTim      = (int)($_POST['id_tim'] ?? 0);
    $nidnTarget = trim($_POST['nidn'] ?? '');
    $prevId     = (int)($_POST['id_pengajuan_sebelumnya'] ?? 0);

    try {
        $pdo->beginTransaction();

        $stmtCekMhs = $pdo->prepare("
            SELECT t.id_tim, t.id_ta, t.nama_tim
            FROM anggota_tim_lomba atl
            INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
            WHERE atl.id_tim = :id_tim AND atl.nim = :nim
            LIMIT 1
        ");
        $stmtCekMhs->execute([':id_tim' => $idTim, ':nim' => $nim]);
        $tRow = $stmtCekMhs->fetch();
        if (!$tRow) {
            throw new RuntimeException('Anda tidak terdaftar pada tim tersebut.');
        }

        $stmtAktif = $pdo->prepare("
            SELECT status_pengajuan FROM pengajuan_pembimbing
            WHERE id_tim = :id_tim AND status_pengajuan IN ('Menunggu', 'Disetujui')
            LIMIT 1
        ");
        $stmtAktif->execute([':id_tim' => $idTim]);
        if ($existing = $stmtAktif->fetchColumn()) {
            throw new RuntimeException("Tim sudah memiliki pengajuan berstatus {$existing}.");
        }

        $stmtD = $pdo->prepare("
            SELECT d.status_aktif,
                   COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
                   COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai
            FROM dosen d
            LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta
            WHERE d.nidn = :nidn
            LIMIT 1
        ");
        $stmtD->execute([':nidn' => $nidnTarget, ':id_ta' => (int)$tRow['id_ta']]);
        $dRow = $stmtD->fetch();
        if (!$dRow || (int)$dRow['status_aktif'] !== 1 || ((int)$dRow['kuota_maksimal'] - (int)$dRow['kuota_terpakai']) <= 0) {
            throw new RuntimeException('Dosen yang dipilih tidak aktif atau kuotanya sudah penuh.');
        }

        $validPrevId = null;
        if ($prevId > 0) {
            $stmtP = $pdo->prepare("SELECT id_pengajuan FROM pengajuan_pembimbing WHERE id_pengajuan = :pid AND id_tim = :tid LIMIT 1");
            $stmtP->execute([':pid' => $prevId, ':tid' => $idTim]);
            if ($stmtP->fetchColumn()) {
                $validPrevId = $prevId;
            }
        }

        $ins = $pdo->prepare("
            INSERT INTO pengajuan_pembimbing
                (id_tim, nidn, id_pengajuan_sebelumnya, waktu_pengajuan, batas_waktu_respon, status_pengajuan)
            VALUES
                (:id_tim, :nidn, :prev_id, NOW(), DATE_ADD(NOW(), INTERVAL 72 HOUR), 'Menunggu')
        ");
        $ins->execute([
            ':id_tim'  => $idTim,
            ':nidn'    => $nidnTarget,
            ':prev_id' => $validPrevId,
        ]);

        $pdo->commit();
        set_flash('success', "Permohonan pembimbing baru untuk tim \"{$tRow['nama_tim']}\" berhasil dikirim (tertaut ke pengajuan sebelumnya).");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }
    header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_info_tim') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));
    $idTim    = (int)($_POST['id_tim'] ?? 0);
    $namaTim  = trim($_POST['nama_tim'] ?? '');
    $ideJudul = trim($_POST['ide_judul_awal'] ?? '');

    try {
        $pdo->beginTransaction();
        cek_tim_boleh_diedit($pdo, $idTim, $nim);

        if ($namaTim === '') {
            throw new RuntimeException('Nama tim wajib diisi.');
        }
        $pdo->prepare("UPDATE tim_lomba SET nama_tim = :nama, ide_judul_awal = :ide WHERE id_tim = :id_tim")
            ->execute([':nama' => $namaTim, ':ide' => $ideJudul, ':id_tim' => $idTim]);
        $pdo->commit();
        set_flash('success', "Informasi tim \"{$namaTim}\" berhasil diperbarui.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }
    header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_anggota') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));
    $idTim       = (int)($_POST['id_tim'] ?? 0);
    $nimBaru     = trim($_POST['nim'] ?? '');
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $prodiInput  = trim($_POST['kode_prodi'] ?? '');
    $emailBaru   = trim($_POST['email'] ?? '');
    $noHpBaru    = trim($_POST['no_hp'] ?? '');

    try {
        $pdo->beginTransaction();
        cek_tim_boleh_diedit($pdo, $idTim, $nim);

        if ($nimBaru === '' || $namaLengkap === '') {
            throw new RuntimeException('NIM dan Nama Lengkap wajib diisi.');
        }
        $stmtCek = $pdo->prepare("SELECT COUNT(*) FROM anggota_tim_lomba WHERE id_tim = :id_tim AND nim = :nim");
        $stmtCek->execute([':id_tim' => $idTim, ':nim' => $nimBaru]);
        if ((int)$stmtCek->fetchColumn() > 0) {
            throw new RuntimeException('NIM tersebut sudah terdaftar sebagai anggota tim ini.');
        }

        // Validasi kode_prodi ke tabel prodi
        $kodeProdiValid = null;
        if ($prodiInput !== '') {
            $stmtProdi = $pdo->prepare("SELECT kode_prodi FROM prodi WHERE kode_prodi = :p OR LOWER(nama_prodi) = LOWER(:p) LIMIT 1");
            $stmtProdi->execute([':p' => $prodiInput]);
            $foundProdi = $stmtProdi->fetchColumn();
            if ($foundProdi !== false) {
                $kodeProdiValid = $foundProdi;
            }
        }
        if ($kodeProdiValid === null) {
            $kodeProdiValid = $pdo->query("SELECT kode_prodi FROM prodi LIMIT 1")->fetchColumn();
        }

        $stmtMhs = $pdo->prepare("SELECT nim, kode_prodi, email, no_hp FROM mahasiswa WHERE nim = :nim LIMIT 1");
        $stmtMhs->execute([':nim' => $nimBaru]);
        $mhsRow = $stmtMhs->fetch();

        $namaParts = explode(' ', $namaLengkap, 2);
        $namaDepan = $namaParts[0] ?? $namaLengkap;
        $namaBlkg  = $namaParts[1] ?? '';

        if (!$mhsRow) {
            $emailSimpan = $emailBaru !== '' ? $emailBaru : (strtolower($nimBaru) . '@upi.edu');
            $noHpSimpan  = $noHpBaru !== '' ? $noHpBaru : '-';
            $pdo->prepare("INSERT INTO mahasiswa (nim, kode_prodi, nama_depan, nama_belakang, angkatan, email, password, no_hp) VALUES (:nim, :kode, :depan, :belakang, 2026, :email, :pass, :no_hp)")
                ->execute([
                    ':nim'      => $nimBaru,
                    ':kode'     => $kodeProdiValid,
                    ':depan'    => $namaDepan,
                    ':belakang' => $namaBlkg,
                    ':email'    => $emailSimpan,
                    ':pass'     => password_hash('password123', PASSWORD_DEFAULT),
                    ':no_hp'    => $noHpSimpan,
                ]);
        } else {
            $updateFields = ['nama_depan = :depan', 'nama_belakang = :belakang'];
            $updateParams = [':nim' => $nimBaru, ':depan' => $namaDepan, ':belakang' => $namaBlkg];
            if ($prodiInput !== '') {
                $updateFields[] = 'kode_prodi = :kode';
                $updateParams[':kode'] = $kodeProdiValid;
            }
            if ($emailBaru !== '') {
                $updateFields[] = 'email = :email';
                $updateParams[':email'] = $emailBaru;
            }
            if ($noHpBaru !== '') {
                $updateFields[] = 'no_hp = :no_hp';
                $updateParams[':no_hp'] = $noHpBaru;
            }
            $pdo->prepare('UPDATE mahasiswa SET ' . implode(', ', $updateFields) . ' WHERE nim = :nim')->execute($updateParams);
        }

        $pdo->prepare("INSERT INTO anggota_tim_lomba (nim, id_tim, peran_anggota, status_konfirmasi) VALUES (:nim, :id_tim, 'Anggota', 'Bergabung')")
            ->execute([':nim' => $nimBaru, ':id_tim' => $idTim]);

        $pdo->commit();
        set_flash('success', "Anggota \"{$namaLengkap}\" (NIM {$nimBaru}) berhasil ditambahkan ke tim.");
        header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif&tambah_anggota=' . $idTim . '#form-aksi'));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_anggota') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));
    $idTim       = (int)($_POST['id_tim'] ?? 0);
    $nimLama     = trim($_POST['nim_lama'] ?? '');
    $nimBaru     = trim($_POST['nim'] ?? '');
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $prodiInput  = trim($_POST['nama_prodi'] ?? '');
    $emailBaru   = trim($_POST['email'] ?? '');
    $noHpBaru    = trim($_POST['no_hp'] ?? '');

    try {
        $pdo->beginTransaction();
        cek_tim_boleh_diedit($pdo, $idTim, $nim);

        if ($nimLama === '' || $nimBaru === '' || $namaLengkap === '') {
            throw new RuntimeException('NIM dan Nama Lengkap wajib diisi.');
        }

        $stmtCekLama = $pdo->prepare("SELECT peran_anggota FROM anggota_tim_lomba WHERE id_tim = :id_tim AND nim = :nim LIMIT 1");
        $stmtCekLama->execute([':id_tim' => $idTim, ':nim' => $nimLama]);
        $peranTarget = $stmtCekLama->fetchColumn();
        if (!$peranTarget) {
            throw new RuntimeException('Anggota tidak ditemukan pada tim ini.');
        }
        if ($peranTarget === 'Ketua') {
            throw new RuntimeException('Data Ketua Tim tidak dapat diubah melalui menu ini.');
        }

        if ($nimBaru !== $nimLama) {
            $stmtCekBaru = $pdo->prepare("SELECT COUNT(*) FROM anggota_tim_lomba WHERE id_tim = :id_tim AND nim = :nim");
            $stmtCekBaru->execute([':id_tim' => $idTim, ':nim' => $nimBaru]);
            if ((int)$stmtCekBaru->fetchColumn() > 0) {
                throw new RuntimeException('NIM baru sudah terdaftar sebagai anggota tim ini.');
            }
        }

        // Cek apakah email sudah dipakai mahasiswa dengan NIM berbeda
        if ($emailBaru !== '') {
            $stmtEmail = $pdo->prepare("SELECT nim FROM mahasiswa WHERE email = :email AND nim <> :nim LIMIT 1");
            $stmtEmail->execute([':email' => $emailBaru, ':nim' => $nimBaru]);
            if ($stmtEmail->fetchColumn()) {
                throw new RuntimeException("Email {$emailBaru} sudah digunakan oleh mahasiswa lain.");
            }
        }

        // Cocokkan teks nama_prodi ke kode_prodi di tabel prodi (jika cocok)
        $kodeProdiValid = null;
        if ($prodiInput !== '') {
            $stmtProdi = $pdo->prepare("SELECT kode_prodi FROM prodi WHERE LOWER(nama_prodi) LIKE LOWER(:p) OR LOWER(kode_prodi) = LOWER(:exact) LIMIT 1");
            $stmtProdi->execute([':p' => '%' . $prodiInput . '%', ':exact' => $prodiInput]);
            $foundProdi = $stmtProdi->fetchColumn();
            if ($foundProdi !== false) {
                $kodeProdiValid = $foundProdi;
            }
        }

        $namaParts = explode(' ', $namaLengkap, 2);
        $namaDepan = $namaParts[0] ?? $namaLengkap;
        $namaBlkg  = $namaParts[1] ?? '';

        $stmtMhs = $pdo->prepare("SELECT nim, kode_prodi FROM mahasiswa WHERE nim = :nim LIMIT 1");
        $stmtMhs->execute([':nim' => $nimBaru]);
        $mhsRow = $stmtMhs->fetch();

        if (!$mhsRow) {
            $stmtOldMhs = $pdo->prepare("SELECT kode_prodi FROM mahasiswa WHERE nim = :nim LIMIT 1");
            $stmtOldMhs->execute([':nim' => $nimLama]);
            $fallbackKode = $kodeProdiValid ?: ($stmtOldMhs->fetchColumn() ?: $pdo->query("SELECT kode_prodi FROM prodi LIMIT 1")->fetchColumn());

            $emailSimpan = $emailBaru !== '' ? $emailBaru : (strtolower($nimBaru) . '@upi.edu');
            $noHpSimpan  = $noHpBaru !== '' ? $noHpBaru : '-';

            $pdo->prepare("INSERT INTO mahasiswa (nim, kode_prodi, nama_depan, nama_belakang, angkatan, email, password, no_hp) VALUES (:nim, :kode, :depan, :belakang, 2026, :email, :pass, :no_hp)")
                ->execute([
                    ':nim'      => $nimBaru,
                    ':kode'     => $fallbackKode,
                    ':depan'    => $namaDepan,
                    ':belakang' => $namaBlkg,
                    ':email'    => $emailSimpan,
                    ':pass'     => password_hash('password123', PASSWORD_DEFAULT),
                    ':no_hp'    => $noHpSimpan,
                ]);
        } else {
            $updateFields = [
                'nama_depan = :depan',
                'nama_belakang = :belakang',
                'no_hp = :no_hp',
            ];
            $updateParams = [
                ':nim'      => $nimBaru,
                ':depan'    => $namaDepan,
                ':belakang' => $namaBlkg,
                ':no_hp'    => $noHpBaru !== '' ? $noHpBaru : '-',
            ];

            if ($kodeProdiValid !== null) {
                $updateFields[] = 'kode_prodi = :kode';
                $updateParams[':kode'] = $kodeProdiValid;
            }
            if ($emailBaru !== '') {
                $updateFields[] = 'email = :email';
                $updateParams[':email'] = $emailBaru;
            }

            $pdo->prepare('UPDATE mahasiswa SET ' . implode(', ', $updateFields) . ' WHERE nim = :nim')
                ->execute($updateParams);
        }

        if ($nimBaru !== $nimLama) {
            $pdo->prepare("UPDATE anggota_tim_lomba SET nim = :nimBaru WHERE id_tim = :id_tim AND nim = :nimLama")
                ->execute([':nimBaru' => $nimBaru, ':id_tim' => $idTim, ':nimLama' => $nimLama]);
        }

        $pdo->commit();
        set_flash('success', "Data anggota \"{$namaLengkap}\" (NIM {$nimBaru}) berhasil diperbarui.");
        header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif&edit_anggota=' . urlencode($nimLama) . '&id_tim=' . $idTim . '#form-aksi'));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_anggota') {
    require_csrf(base_url('mahasiswa/tim_saya.php'));
    $idTim     = (int)($_POST['id_tim'] ?? 0);
    $nimTarget = trim($_POST['nim'] ?? '');

    try {
        $pdo->beginTransaction();
        cek_tim_boleh_diedit($pdo, $idTim, $nim);

        $stmtTarget = $pdo->prepare("SELECT peran_anggota FROM anggota_tim_lomba WHERE id_tim = :id_tim AND nim = :nimTarget LIMIT 1");
        $stmtTarget->execute([':id_tim' => $idTim, ':nimTarget' => $nimTarget]);
        $targetPeran = $stmtTarget->fetchColumn();
        if (!$targetPeran) {
            throw new RuntimeException('Anggota tidak ditemukan pada tim ini.');
        }
        if ($targetPeran === 'Ketua') {
            throw new RuntimeException('Ketua Tim tidak dapat dihapus dari susunan anggota.');
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM anggota_tim_lomba WHERE id_tim = :id_tim");
        $stmtCount->execute([':id_tim' => $idTim]);
        if ((int)$stmtCount->fetchColumn() <= 1) {
            throw new RuntimeException('Tim harus memiliki setidaknya satu anggota.');
        }

        $pdo->prepare("DELETE FROM anggota_tim_lomba WHERE id_tim = :id_tim AND nim = :nimTarget")
            ->execute([':id_tim' => $idTim, ':nimTarget' => $nimTarget]);
        $pdo->commit();
        set_flash('success', "Anggota NIM {$nimTarget} berhasil dihapus dari tim.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }
    header('Location: ' . base_url('mahasiswa/tim_saya.php?tab=aktif'));
    exit;
}

// Daftar prodi untuk dropdown tambah/edit anggota
$daftarProdi = $pdo->query("SELECT kode_prodi, nama_prodi FROM prodi ORDER BY nama_prodi ASC")->fetchAll();

// Ambil seluruh tim mahasiswa
$stmtTeams = $pdo->prepare("
    SELECT
        t.*,
        il.nama_lomba,
        il.sumber_info,
        il.estimasi_poin_siak,
        tl.nama_tingkat,
        ta.tahun_ajaran,
        ta.semester,
        atl.peran_anggota
    FROM anggota_tim_lomba atl
    INNER JOIN tim_lomba t ON t.id_tim = atl.id_tim
    INNER JOIN info_lomba il ON il.id_lomba = t.id_lomba
    INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
    INNER JOIN tahun_akademik ta ON ta.id_ta = t.id_ta
    WHERE atl.nim = :nim
    ORDER BY t.id_tim DESC
");
$stmtTeams->execute([':nim' => $nim]);
$teams = $stmtTeams->fetchAll();

// Query seluruh anggota (Ketua & Anggota) untuk setiap tim
$anggotaMap = [];
if (!empty($teams)) {
    $idTimList    = array_map(static fn($t) => (int)$t['id_tim'], $teams);
    $placeholders = implode(',', array_fill(0, count($idTimList), '?'));
    $stmtAnggota  = $pdo->prepare("
        SELECT atl.id_tim, atl.nim, atl.peran_anggota,
               m.nama_depan, m.nama_belakang, m.kode_prodi,
               m.email, m.no_hp,
               COALESCE(p.nama_prodi, m.kode_prodi) AS nama_prodi
        FROM anggota_tim_lomba atl
        INNER JOIN mahasiswa m ON m.nim = atl.nim
        LEFT JOIN prodi p ON p.kode_prodi = m.kode_prodi
        WHERE atl.id_tim IN ($placeholders)
        ORDER BY atl.id_tim ASC, (atl.peran_anggota = 'Ketua') DESC, m.nama_depan ASC
    ");
    $stmtAnggota->execute($idTimList);
    foreach ($stmtAnggota->fetchAll() as $a) {
        $anggotaMap[(int)$a['id_tim']][] = $a;
    }
}

// Parameter ?id_tim= hanya digunakan untuk sorot kartu tim dari Dashboard (bukan saat membuka form edit_anggota)
$isOpeningForm = isset($_GET['edit_tim']) || isset($_GET['tambah_anggota']) || isset($_GET['edit_anggota']);
$focusIdTim    = (!$isOpeningForm && isset($_GET['id_tim'])) ? (int)$_GET['id_tim'] : 0;

// Ambil riwayat pengajuan pembimbing untuk tiap tim
$stmtPeng = $pdo->prepare("
    SELECT pp.*,
           CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
           lpp.alasan_penolakan, lpp.jenis_batal, lpp.waktu_kejadian
    FROM pengajuan_pembimbing pp
    INNER JOIN dosen d ON d.nidn = pp.nidn
    LEFT JOIN log_penolakan_pembimbing lpp ON lpp.id_pengajuan = pp.id_pengajuan
    WHERE pp.id_tim = :id_tim
    ORDER BY pp.id_pengajuan DESC
");

$teamMeta = [];
if (!empty($teams)) {
    $stmtLapMeta = $pdo->prepare("
        SELECT lhl.id_laporan, lhl.status_verifikasi_admin, lhl.status_menang, lhl.peringkat_kustom,
               kp.nama_peringkat
        FROM laporan_hasil_lomba lhl
        LEFT JOIN kategori_peringkat kp ON kp.id_peringkat = lhl.id_peringkat
        WHERE lhl.id_tim = :id_tim
        LIMIT 1
    ");
    $stmtBiaya  = $pdo->prepare("SELECT COALESCE(SUM(nominal), 0) FROM rincian_biaya_awal WHERE id_tim = :id_tim");
    $stmtKlaim  = $pdo->prepare("SELECT * FROM klaim_reimbursement WHERE id_laporan = :id_lap LIMIT 1");
    $stmtApr    = $pdo->prepare("SELECT * FROM pencairan_apresiasi WHERE id_laporan = :id_lap LIMIT 1");
    $stmtCekAcc = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pembimbing WHERE id_tim = :id_tim AND status_pengajuan = 'Disetujui'");

    foreach ($teams as $team) {
        $idTim = (int)$team['id_tim'];

        $stmtLapMeta->execute([':id_tim' => $idTim]);
        $laporan = $stmtLapMeta->fetch() ?: null;

        $stmtBiaya->execute([':id_tim' => $idTim]);
        $totalBiaya = (float)$stmtBiaya->fetchColumn();

        $klaim     = null;
        $apresiasi = null;
        if ($laporan) {
            $idLap = (int)$laporan['id_laporan'];
            $stmtKlaim->execute([':id_lap' => $idLap]);
            $klaim = $stmtKlaim->fetch() ?: null;
            $stmtApr->execute([':id_lap' => $idLap]);
            $apresiasi = $stmtApr->fetch() ?: null;
        }

        $stmtCekAcc->execute([':id_tim' => $idTim]);
        $sudahAcc = ((int)$stmtCekAcc->fetchColumn() > 0);

        $tahapan   = ringkasan_tahapan_tim($pdo, $idTim);
        $isMandiri = (bool)$tahapan['mandiri'];
        $isSelesai = ($laporan !== null);

        $timStatus = 'aktif';
        if ($isSelesai) {
            $timStatus = 'selesai';
        } elseif ($sudahAcc) {
            $timStatus = 'approved';
        } elseif ($isMandiri) {
            $timStatus = 'mandiri';
        }

        $teamMeta[$idTim] = [
            'tahapan'     => $tahapan,
            'mandiri'     => $isMandiri,
            'laporan'     => $laporan,
            'total_biaya' => $totalBiaya,
            'klaim'       => $klaim,
            'apresiasi'   => $apresiasi,
            'selesai'     => $isSelesai,
            'status'      => $timStatus,
        ];
    }
}

// Pemisahan tab: Aktif & Draf Berjalan vs Riwayat Kompetisi Selesai
$activeTab = (($_GET['tab'] ?? '') === 'riwayat') ? 'riwayat' : 'aktif';
if ($focusIdTim > 0 && isset($teamMeta[$focusIdTim])) {
    $activeTab = $teamMeta[$focusIdTim]['selesai'] ? 'riwayat' : 'aktif';
}

$teamsAktif   = [];
$teamsRiwayat = [];
foreach ($teams as $t) {
    $m = $teamMeta[(int)$t['id_tim']] ?? null;
    if ($m && $m['selesai']) {
        $teamsRiwayat[] = $t;
    } else {
        $teamsAktif[] = $t;
    }
}
$daftarTampil = ($activeTab === 'riwayat') ? $teamsRiwayat : $teamsAktif;

$panelEditInfoTim   = null;
$panelTambahAnggota = null;
$panelEditAnggota   = null;

if (isset($_GET['edit_tim']) && is_numeric($_GET['edit_tim'])) {
    $_editIdTim = (int)$_GET['edit_tim'];
    foreach ($teams as $_t) {
        if ((int)$_t['id_tim'] === $_editIdTim) {
            $panelEditInfoTim = $_t;
            break;
        }
    }
}
if (isset($_GET['tambah_anggota']) && is_numeric($_GET['tambah_anggota'])) {
    $_tambahIdTim = (int)$_GET['tambah_anggota'];
    foreach ($teams as $_t) {
        if ((int)$_t['id_tim'] === $_tambahIdTim) {
            $panelTambahAnggota = $_t;
            break;
        }
    }
}
if (isset($_GET['edit_anggota']) && isset($_GET['id_tim']) && is_numeric($_GET['id_tim'])) {
    $_editAnggotaNim   = trim($_GET['edit_anggota'] ?? '');
    $_editAnggotaIdTim = (int)$_GET['id_tim'];
    foreach (($anggotaMap[$_editAnggotaIdTim] ?? []) as $_a) {
        if ($_a['nim'] === $_editAnggotaNim && $_a['peran_anggota'] !== 'Ketua') {
            $panelEditAnggota = $_a;
            $panelEditAnggota['id_tim'] = $_editAnggotaIdTim;
            break;
        }
    }
}

$pageTitle  = 'Tim & Riwayat Lomba';
$activeMenu = 'tim_saya';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white border border-gray-200 rounded-xl shadow-sm p-5">
    <div>
        <h2 class="text-base font-bold text-gray-900">Tim &amp; Riwayat Lomba</h2>
        <p class="text-xs text-gray-500 mt-0.5">
            Pantau tahapan siklus tim, status pembimbing (atau mode Mandiri), riwayat hasil kompetisi, serta history keuangan.
        </p>
    </div>
    <a href="<?= e(base_url('mahasiswa/daftar_tim.php')) ?>"
       class="inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors shrink-0">
        + Daftarkan Tim Baru
    </a>
</div>

<?php if (empty($teams)): ?>
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-10 text-center text-sm text-gray-500">
        Anda belum tergabung dalam tim lomba apa pun.
    </div>
<?php else: ?>
    <!-- Tab: Kompetisi Aktif vs Riwayat Selesai -->
    <div class="border-b border-gray-200 bg-white rounded-xl px-4 pt-3 flex flex-wrap gap-2">
        <?php
        $tabs = [
            'aktif'   => 'Kompetisi Aktif & Draf Berjalan (' . count($teamsAktif) . ')',
            'riwayat' => 'Riwayat Kompetisi Selesai (' . count($teamsRiwayat) . ')',
        ];
        foreach ($tabs as $slug => $label):
            $isTabActive = ($activeTab === $slug);
        ?>
            <a href="<?= e(base_url('mahasiswa/tim_saya.php?tab=' . $slug)) ?>"
               class="px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors <?= $isTabActive ? 'border-[#E10000] text-[#E10000]' : 'border-transparent text-gray-500 hover:text-gray-900' ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($daftarTampil)): ?>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-10 text-center text-sm text-gray-500">
            <?= $activeTab === 'riwayat'
                ? 'Belum ada tim yang menyelesaikan kompetisi (laporan hasil terverifikasi).'
                : 'Tidak ada tim aktif atau draf berjalan saat ini.' ?>
        </div>
    <?php else: ?>

    <?php if ($panelEditInfoTim): ?>
        <div id="form-aksi" class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-6 scroll-mt-24">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-900">Edit Info Tim</h3>
                <a href="?tab=aktif" class="text-xs text-[#E10000] hover:underline font-medium">Batal</a>
            </div>
            <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php?tab=aktif')) ?>" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_info_tim">
                <input type="hidden" name="id_tim" value="<?= (int)$panelEditInfoTim['id_tim'] ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Nama Tim <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nama_tim" required value="<?= e($panelEditInfoTim['nama_tim']) ?>"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Ide Judul Awal <span class="text-[#E10000]">*</span></label>
                    <textarea name="ide_judul_awal" required rows="3"
                              class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20"><?= e($panelEditInfoTim['ide_judul_awal']) ?></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <a href="?tab=aktif" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">Batal</a>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-[#E10000] text-white hover:bg-[#B90000]">Simpan</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($panelTambahAnggota): ?>
        <div id="form-aksi" class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-6 scroll-mt-24">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-900">Tambah Anggota Tim</h3>
                <a href="?tab=aktif" class="text-xs text-[#E10000] hover:underline font-medium">Batal</a>
            </div>
            <p class="text-xs text-gray-500 mb-4">Isi data anggota baru. NIM akan otomatis terdaftar ke tabel mahasiswa jika belum ada.</p>
            <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php?tab=aktif')) ?>" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_anggota">
                <input type="hidden" name="id_tim" value="<?= (int)$panelTambahAnggota['id_tim'] ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Nama Lengkap <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nama_lengkap" required
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">NIM <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nim" required inputmode="numeric" maxlength="10"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Program Studi</label>
                    <input type="text" name="nama_prodi" value="<?= e($panelEditAnggota['nama_prodi'] ?? '') ?>"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Email</label>
                    <input type="email" name="email"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">No. HP / WhatsApp</label>
                    <input type="tel" name="no_hp"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <a href="?tab=aktif" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">Batal</a>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-[#E10000] text-white hover:bg-[#B90000]">Simpan</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($panelEditAnggota): ?>
        <?php
        $_namaLengkap = trim(($panelEditAnggota['nama_depan'] ?? '') . ' ' . ($panelEditAnggota['nama_belakang'] ?? ''));
        ?>
        <div id="form-aksi" class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-6 scroll-mt-24">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-900">Edit Anggota</h3>
                <a href="?tab=aktif" class="text-xs text-[#E10000] hover:underline font-medium">Batal</a>
            </div>
            <p class="text-xs text-gray-500 mb-4">Ubah data anggota tim. Perubahan NIM, nama, program studi, email dan no HP akan disimpan ke tabel mahasiswa.</p>
            <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php?tab=aktif')) ?>" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_anggota">
                <input type="hidden" name="id_tim" value="<?= (int)$panelEditAnggota['id_tim'] ?>">
                <input type="hidden" name="nim_lama" value="<?= e($panelEditAnggota['nim']) ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Nama Lengkap <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nama_lengkap" required value="<?= e($_namaLengkap) ?>"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">NIM <span class="text-[#E10000]">*</span></label>
                    <input type="text" name="nim" required inputmode="numeric" maxlength="10" value="<?= e($panelEditAnggota['nim']) ?>"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Program Studi</label>
                    <input type="text" name="nama_prodi" value="<?= e($panelEditAnggota['nama_prodi'] ?? '') ?>"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">Email</label>
                    <input type="email" name="email" value="<?= e($panelEditAnggota['email'] ?? '') ?>"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-800 mb-1">No. HP / WhatsApp</label>
                    <input type="tel" name="no_hp" value="<?= e(($panelEditAnggota['no_hp'] ?? '') === '-' ? '' : ($panelEditAnggota['no_hp'] ?? '')) ?>"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-[#E10000] focus:outline-none focus:ring-2 focus:ring-[#E10000]/20">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <a href="?tab=aktif" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">Batal</a>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-[#E10000] text-white hover:bg-[#B90000]">Simpan</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="space-y-5">
        <?php foreach ($daftarTampil as $team): ?>
            <?php
            $idTim     = (int)$team['id_tim'];
            $meta      = $teamMeta[$idTim] ?? null;
            $tahapan   = $meta['tahapan'] ?? ['label' => $team['status_tim'], 'badge' => status_badge_class($team['status_tim']), 'hasil' => null, 'verifikasi' => null];
            $isMandiri = (bool)($meta['mandiri'] ?? false);
            $isRiwayat = (bool)($meta['selesai'] ?? false);
            $isKetua   = ($team['peran_anggota'] === 'Ketua');

            $stmtPeng->execute([':id_tim' => $idTim]);
            $pengList = $stmtPeng->fetchAll();

            $latestPeng   = $pengList[0] ?? null;
            $approvedPeng = null;
            $pendingPeng  = null;
            $excludeNidns = [];
            foreach ($pengList as $pg) {
                if ($pg['status_pengajuan'] === 'Disetujui' && $approvedPeng === null) {
                    $approvedPeng = $pg;
                }
                if ($pg['status_pengajuan'] === 'Menunggu' && $pendingPeng === null) {
                    $pendingPeng = $pg;
                }
                if (in_array($pg['status_pengajuan'], ['Ditolak', 'Kadaluarsa'], true)) {
                    $excludeNidns[] = $pg['nidn'];
                }
            }

            // Satu sumber kebenaran apakah tim ini boleh diedit
            $bisaEditTim = (!$isRiwayat && $isKetua && $approvedPeng === null);

            $needsAlternative = (!$approvedPeng && !$pendingPeng && $latestPeng && in_array($latestPeng['status_pengajuan'], ['Ditolak', 'Kadaluarsa'], true));
            $belumAjukan      = empty($pengList);
            $altDosenData     = ($needsAlternative || $belumAjukan)
                ? get_rekomendasi_dosen_untuk_tim($pdo, $idTim, (int)$team['id_lomba'], (int)$team['id_ta'], $excludeNidns)
                : ['kandidat' => []];
            ?>
            <section id="tim-<?= $idTim ?>"
                     class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden scroll-mt-24 <?= $focusIdTim === $idTim ? 'ring-2 ring-[#E10000] border-[#E10000]' : '' ?>">
                <div class="p-6 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-bold text-gray-900"><?= e($team['nama_tim']) ?></h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($tahapan['badge']) ?>">
                                    <?= e($tahapan['label']) ?>
                                </span>
                                <?php if ($isMandiri): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#000000] text-[#FFCC00] border border-neutral-800">
                                        Tanpa Pembimbing (Mandiri)
                                    </span>
                                <?php endif; ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= $isKetua ? 'bg-[#FFCC00] text-[#000000] border-amber-400' : 'bg-slate-100 text-slate-800 border-slate-200' ?>">
                                    Peran: <?= e($team['peran_anggota']) ?>
                                </span>
                                <?php if ($isRiwayat && !empty($tahapan['hasil'])): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?= str_starts_with((string)$tahapan['hasil'], 'Menang') ? 'bg-[#E10000] text-white border border-[#E10000]' : 'bg-slate-100 text-slate-700 border border-slate-200' ?>">
                                        <?= e($tahapan['hasil']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="text-sm text-gray-800 font-medium">
                                <?= e($team['nama_lomba']) ?> <span class="text-gray-400">&bull;</span> <?= e($team['nama_tingkat']) ?> (<?= e($team['tahun_ajaran']) ?> <?= e($team['semester']) ?>)
                            </div>
                            <div class="text-xs text-gray-500">
                                <strong>Ide Awal:</strong> <?= e($team['ide_judul_awal']) ?>
                            </div>

                            <div class="pt-2">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1.5">Susunan Anggota Tim (Ketua &amp; Anggota)</div>
                                <?php $anggotaTim = $anggotaMap[$idTim] ?? []; ?>
                                <?php if (empty($anggotaTim)): ?>
                                    <div class="text-xs text-gray-500">Belum ada anggota tercatat.</div>
                                <?php else: ?>
                                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                                        <table class="w-full divide-y divide-gray-200 text-left">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Nama &amp; Prodi</th>
                                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">NIM</th>
                                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600">Kontak (No HP &amp; Email)</th>
                                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Peran</th>
                                                    <?php if ($bisaEditTim): ?>
                                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 text-right whitespace-nowrap">Aksi</th>
                                                    <?php endif; ?>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-800">
                                                <?php foreach ($anggotaTim as $anggota): ?>
                                                    <?php
                                                    $namaLengkap    = trim(($anggota['nama_depan'] ?? '') . ' ' . ($anggota['nama_belakang'] ?? ''));
                                                    $isKetuaAnggota = $anggota['peran_anggota'] === 'Ketua';
                                                    $noHp           = $anggota['no_hp'] ?? null;
                                                    $email          = $anggota['email'] ?? null;
                                                    $hpView         = ($noHp !== null && $noHp !== '' && $noHp !== '-') ? e($noHp) : '-';
                                                    $emailView      = ($email !== null && $email !== '' && $email !== '-') ? e($email) : '-';
                                                    ?>
                                                    <tr class="hover:bg-gray-50 transition-colors">
                                                        <td class="px-4 py-3.5 align-middle min-w-[180px]">
                                                            <div class="text-sm font-semibold text-gray-900"><?= e($namaLengkap) ?></div>
                                                            <div class="text-xs text-gray-500"><?= e($anggota['nama_prodi'] ?? '-') ?></div>
                                                        </td>
                                                        <td class="px-4 py-3.5 align-middle text-xs tabular-nums font-medium text-gray-900 whitespace-nowrap">
                                                            <?= e($anggota['nim']) ?>
                                                        </td>
                                                        <td class="px-4 py-3.5 align-middle">
                                                            <div class="text-sm text-gray-900 font-medium whitespace-nowrap"><?= $hpView ?></div>
                                                            <div class="text-xs text-gray-500"><?= $emailView ?></div>
                                                        </td>
                                                        <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= $isKetuaAnggota ? 'bg-[#FFCC00] text-[#000000] border-amber-400' : 'bg-slate-100 text-slate-800 border-slate-200' ?>">
                                                                <?= e($anggota['peran_anggota']) ?>
                                                            </span>
                                                        </td>
                                                        <?php if ($bisaEditTim): ?>
                                                            <td class="px-4 py-3.5 align-middle text-right whitespace-nowrap">
                                                                <?php if (!$isKetuaAnggota): ?>
                                                                    <div class="inline-flex items-center justify-end gap-2">
                                                                        <a href="?tab=aktif&amp;edit_anggota=<?= urlencode($anggota['nim']) ?>&amp;id_tim=<?= $idTim ?>#form-aksi"
                                                                           class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border border-[#E10000] text-[#E10000] hover:bg-[#E10000] hover:text-white transition-colors">
                                                                            Edit
                                                                        </a>
                                                                        <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php?tab=aktif')) ?>" class="inline-block"
                                                                              onsubmit="return confirm('Hapus anggota ini dari tim?');">
                                                                            <?= csrf_field() ?>
                                                                            <input type="hidden" name="action" value="hapus_anggota">
                                                                            <input type="hidden" name="id_tim" value="<?= $idTim ?>">
                                                                            <input type="hidden" name="nim" value="<?= e($anggota['nim']) ?>">
                                                                            <button type="submit"
                                                                                    class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border border-red-200 text-[#B90000] hover:bg-[#E10000] hover:text-white transition-colors">
                                                                                Hapus
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <span class="text-xs text-gray-400">—</span>
                                                                <?php endif; ?>
                                                            </td>
                                                        <?php endif; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <?php if ($isRiwayat): ?>
                                <a href="<?= e(base_url('tim/laporan_hasil.php?id_tim=' . $idTim)) ?>"
                                   class="inline-flex items-center justify-center rounded-lg bg-white border border-[#E10000] text-[#E10000] hover:bg-[#E10000] hover:text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                    Lihat Laporan Hasil &amp; Biaya &rarr;
                                </a>
                            <?php elseif ($approvedPeng || $isMandiri): ?>
                                <a href="<?= e(base_url('tim/workspace.php?id_tim=' . $idTim)) ?>"
                                   class="inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                    Buka Ruang Kerja Bimbingan &rarr;
                                </a>
                                <a href="<?= e(base_url('tim/laporan_hasil.php?id_tim=' . $idTim)) ?>"
                                   class="inline-flex items-center justify-center rounded-lg bg-white border border-[#E10000] text-[#E10000] hover:bg-[#E10000] hover:text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                    Laporkan Hasil &amp; Biaya &rarr;
                                </a>
                            <?php elseif ($belumAjukan): ?>
                                <a href="<?= e(base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . $idTim)) ?>"
                                   class="inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                    Pilih Dosen Pembimbing &rarr;
                                </a>
                                <?php if ($isKetua): ?>
                                    <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php')) ?>"
                                          onsubmit="return confirm('Aktifkan tim ini sebagai Tanpa Pembimbing (Mandiri) dan langsung mulai Persiapan Lomba?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="lanjut_mandiri">
                                        <input type="hidden" name="id_tim" value="<?= $idTim ?>">
                                        <button type="submit"
                                                class="inline-flex items-center justify-center rounded-lg bg-[#FFCC00] hover:bg-amber-400 text-[#000000] font-semibold text-sm px-4 py-2.5 transition-colors">
                                            Lanjut Tanpa Pembimbing
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($bisaEditTim): ?>
                                <a href="?tab=aktif&amp;edit_tim=<?= $idTim ?>#form-aksi"
                                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#FFCC00] hover:bg-amber-400 text-[#000000] font-semibold text-sm px-4 py-2.5 transition-colors">
                                    Edit Info Tim
                                </a>
                                <a href="?tab=aktif&amp;tambah_anggota=<?= $idTim ?>#form-aksi"
                                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                    + Tambah Anggota
                                </a>
                                <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php')) ?>"
                                      onsubmit="return confirm('Hapus tim &quot;<?= e($team['nama_tim']) ?>&quot; beserta seluruh data turunannya? Tindakan ini tidak dapat dibatalkan.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="hapus_tim">
                                    <input type="hidden" name="id_tim" value="<?= $idTim ?>">
                                    <button type="submit"
                                            class="inline-flex items-center justify-center rounded-lg bg-[#E10000] hover:bg-[#B90000] text-white font-semibold text-sm px-4 py-2.5 transition-colors">
                                        Hapus Tim
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Blok informasi pembimbing / hasil / keuangan -->
                    <?php if ($isRiwayat): ?>
                        <div class="space-y-3">
                            <div class="p-4 rounded-lg bg-slate-50 border border-gray-200 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                                <div>
                                    <div class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold">Hasil Kompetisi</div>
                                    <div class="font-bold text-gray-900 mt-1">
                                        <?= e($tahapan['hasil'] ?? ($meta['laporan'] && (int)$meta['laporan']['status_menang'] === 1 ? 'Menang' : 'Partisipasi / Tidak Menang')) ?>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        Peringkat: <?= e(($meta['laporan']['peringkat_kustom'] ?? '') !== '' ? $meta['laporan']['peringkat_kustom'] : ($meta['laporan']['nama_peringkat'] ?? '-')) ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold">Status Verifikasi Admin</div>
                                    <div class="mt-1">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($meta['laporan']['status_verifikasi_admin'] ?? '-') ?>">
                                            <?= e($meta['laporan']['status_verifikasi_admin'] ?? '-') ?>
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold">Info Pembimbing</div>
                                    <div class="mt-1">
                                        <?php if ($approvedPeng): ?>
                                            <span class="font-medium text-gray-900"><?= e($approvedPeng['nama_dosen']) ?></span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                Tanpa Pembimbing (Mandiri)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- History Keuangan -->
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1.5">History Keuangan</div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="p-4 rounded-lg bg-white border border-gray-200">
                                        <div class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold">Total Biaya Awal</div>
                                        <div class="text-base font-bold text-gray-900 tabular-nums mt-1"><?= e(format_rupiah($meta['total_biaya'])) ?></div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">Akumulasi rincian biaya awal tim</div>
                                    </div>
                                    <div class="p-4 rounded-lg bg-white border border-gray-200">
                                        <div class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold">Klaim Reimbursement</div>
                                        <?php if (!empty($meta['klaim'])): ?>
                                            <div class="mt-1">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($meta['klaim']['status_pencairan']) ?>">
                                                    <?= e($meta['klaim']['status_pencairan']) ?>
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1 tabular-nums">Diajukan: <strong><?= e(format_rupiah($meta['klaim']['total_diajukan'])) ?></strong></div>
                                            <div class="text-xs text-gray-600 tabular-nums">Disetujui: <strong><?= $meta['klaim']['total_disetujui'] !== null ? e(format_rupiah($meta['klaim']['total_disetujui'])) : 'Menunggu' ?></strong></div>
                                        <?php else: ?>
                                            <div class="text-xs text-gray-500 mt-1">Belum diajukan</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-4 rounded-lg bg-white border border-gray-200">
                                        <div class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold">Dana Apresiasi</div>
                                        <?php if (!empty($meta['apresiasi'])): ?>
                                            <div class="mt-1">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= status_badge_class($meta['apresiasi']['status_transfer']) ?>">
                                                    <?= e($meta['apresiasi']['status_transfer']) ?>
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1 tabular-nums">
                                                Nominal: <strong><?= (float)$meta['apresiasi']['nominal_apresiasi'] > 0 ? e(format_rupiah($meta['apresiasi']['nominal_apresiasi'])) : 'Menunggu penetapan Admin' ?></strong>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-xs text-gray-500 mt-1">Belum diajukan</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($isMandiri): ?>
                        <div class="p-4 rounded-lg bg-[#FFCC00]/20 border border-amber-400 text-[#000000] text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <span class="font-bold">Tanpa Pembimbing (Mandiri):</span> Tim berjalan aktif sebagai Persiapan Lomba tanpa dosen pembimbing.
                            </div>
                            <span class="text-xs font-medium">Akses penuh Ruang Kerja &amp; Pelaporan terbuka</span>
                        </div>
                    <?php elseif ($approvedPeng): ?>
                        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm text-emerald-900">
                            <div>
                                <span class="font-semibold">Dosen Pembimbing Disetujui:</span> <?= e($approvedPeng['nama_dosen']) ?>
                            </div>
                            <span class="text-xs font-medium text-emerald-800">Siap bimbingan, unggah draf &amp; pengajuan surat</span>
                        </div>
                    <?php elseif ($pendingPeng): ?>
                        <div class="p-4 rounded-lg bg-[#FFCC00]/20 border border-amber-400 text-[#000000] text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <span class="font-bold">Menunggu Respon Dosen:</span> <?= e($pendingPeng['nama_dosen']) ?>
                                <?php if (!empty($pendingPeng['id_pengajuan_sebelumnya'])): ?>
                                    <span class="text-xs">(Pengajuan ulang tertaut #<?= (int)$pendingPeng['id_pengajuan_sebelumnya'] ?>)</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-xs font-semibold tabular-nums">
                                Batas respon: <?= e(format_tanggal_indonesia($pendingPeng['batas_waktu_respon'], true)) ?>
                            </div>
                        </div>
                    <?php elseif ($needsAlternative): ?>
                        <div class="p-4 rounded-lg bg-red-50 border-l-4 border-[#E10000] text-[#B90000] space-y-1 text-sm">
                            <div class="font-bold">
                                Pengajuan ke <?= e($latestPeng['nama_dosen']) ?> Berstatus <?= e($latestPeng['status_pengajuan']) ?>
                                (<?= e($latestPeng['jenis_batal'] ?? $latestPeng['status_pengajuan']) ?>)
                            </div>
                            <div class="text-xs text-gray-800">
                                <strong>Keterangan:</strong> <?= e($latestPeng['alasan_penolakan'] ?? 'Melewati batas respon 3x24 jam.') ?>
                            </div>
                            <div class="text-xs text-gray-700 pt-1">
                                Silakan pilih salah satu <strong>rekomendasi dosen alternatif</strong> di bawah untuk langsung mengajukan permohonan baru (otomatis tertaut ke pengajuan #<?= (int)$latestPeng['id_pengajuan'] ?>).
                            </div>
                        </div>

                        <div class="border border-gray-200 rounded-xl overflow-hidden">
                            <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-700">Rekomendasi Dosen Alternatif (Sisa Kuota Tersedia)</span>
                                <a href="<?= e(base_url('mahasiswa/pilih_pembimbing.php?id_tim=' . $idTim)) ?>" class="text-xs font-semibold text-[#E10000] hover:underline">
                                    Lihat Detail Skor &rarr;
                                </a>
                            </div>
                            <?php if (empty($altDosenData['kandidat'])): ?>
                                <div class="p-6 text-center text-xs text-gray-500">Belum ada dosen alternatif tersedia saat ini.</div>
                            <?php else: ?>
                                <div class="divide-y divide-gray-100">
                                    <?php foreach (array_slice($altDosenData['kandidat'], 0, 3) as $idxAlt => $cand): ?>
                                        <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white hover:bg-gray-50">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <?php if ($idxAlt === 0): ?>
                                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#FFCC00] text-[#000000]">Alternatif Terbaik</span>
                                                    <?php endif; ?>
                                                    <span class="font-semibold text-sm text-gray-900"><?= e($cand['nama_dosen_lengkap']) ?></span>
                                                    <span class="text-xs font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full tabular-nums">
                                                        Sisa Kuota: <?= (int)$cand['sisa_kuota'] ?>/<?= (int)$cand['kuota_maksimal'] ?>
                                                    </span>
                                                    <span class="text-xs font-bold text-[#B90000] tabular-nums">Skor: <?= (int)$cand['total_skor'] ?></span>
                                                </div>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    KBK Cocok: <?= !empty($cand['matched_kbk']) ? e(implode(', ', $cand['matched_kbk'])) : e(implode('; ', $cand['all_kbk'])) ?>
                                                </div>
                                            </div>
                                            <form method="POST" action="<?= e(base_url('mahasiswa/tim_saya.php')) ?>" class="shrink-0"
                                                  onsubmit="return confirm('Ajukan <?= e($cand['nama_dosen_lengkap']) ?> sebagai dosen pembimbing alternatif?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="ajukan_ulang">
                                                <input type="hidden" name="id_tim" value="<?= $idTim ?>">
                                                <input type="hidden" name="nidn" value="<?= e($cand['nidn']) ?>">
                                                <input type="hidden" name="id_pengajuan_sebelumnya" value="<?= (int)$latestPeng['id_pengajuan'] ?>">
                                                <button type="submit"
                                                        class="px-4 py-2 rounded-lg text-xs font-semibold bg-[#E10000] hover:bg-[#B90000] text-white transition-colors">
                                                    Ajukan Ulang Pembimbing
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($focusIdTim > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const target = document.getElementById('tim-<?= $focusIdTim ?>');
    if (target) { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
});
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>