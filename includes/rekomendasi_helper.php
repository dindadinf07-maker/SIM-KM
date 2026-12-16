<?php

declare(strict_types=1);

function get_rekomendasi_dosen_untuk_tim(PDO $pdo, int $idTim, int $idLomba, int $idTa, array $excludeNidns = []): array
{
    // Ambil KBK relevan lomba
    $stmtLk = $pdo->prepare("
        SELECT rlk.id_kbk, rlk.bobot_kesesuaian, bk.nama_kbk
        FROM relevansi_lomba_kbk rlk
        INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = rlk.id_kbk
        WHERE rlk.id_lomba = :id_lomba
    ");
    $stmtLk->execute([':id_lomba' => $idLomba]);
    $lombaKbkMap = [];
    foreach ($stmtLk->fetchAll() as $lk) {
        $lombaKbkMap[(int)$lk['id_kbk']] = $lk;
    }

    $kbkKeywords = [];
    foreach ($lombaKbkMap as $lk) {
        foreach (preg_split('/[\s,&\/]+/', strtolower($lk['nama_kbk'])) as $w) {
            if (strlen($w) >= 4) {
                $kbkKeywords[] = $w;
            }
        }
    }
    $kbkKeywords = array_unique($kbkKeywords);

    $stmtCand = $pdo->prepare("
        SELECT
            d.nidn,
            CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen_lengkap,
            d.email,
            COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
            COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
            (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota
        FROM dosen d
        LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta
        WHERE d.status_aktif = 1
          AND (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) > 0
    ");
    $stmtCand->execute([':id_ta' => $idTa]);
    $candidates = $stmtCand->fetchAll();

    $stmtKeahlian   = $pdo->prepare("SELECT kd.id_kbk, kd.tingkat_fokus, bk.nama_kbk FROM keahlian_dosen kd INNER JOIN bidang_keahlian_kbk bk ON bk.id_kbk = kd.id_kbk WHERE kd.nidn = :nidn");
    $stmtPenelitian = $pdo->prepare("SELECT judul_penelitian, bidang_fokus FROM riwayat_penelitian WHERE nidn = :nidn");
    $stmtPengabdian = $pdo->prepare("SELECT judul_pengabdian, mitra_lokasi FROM riwayat_pengabdian WHERE nidn = :nidn");
    $stmtLampau     = $pdo->prepare("SELECT nama_lomba, capaian_prestasi FROM riwayat_bimbingan_lampau WHERE nidn = :nidn");

    $result = [];
    foreach ($candidates as $cand) {
        $nidnCand = $cand['nidn'];
        if (in_array($nidnCand, $excludeNidns, true)) {
            continue;
        }

        // 1. Kecocokan KBK
        $stmtKeahlian->execute([':nidn' => $nidnCand]);
        $keahlianRows = $stmtKeahlian->fetchAll();
        $skorKbk = 0;
        $matchedKbk = [];
        $allKbk = [];
        foreach ($keahlianRows as $kr) {
            $allKbk[] = $kr['nama_kbk'] . ' (' . $kr['tingkat_fokus'] . ')';
            $kid = (int)$kr['id_kbk'];
            if (isset($lombaKbkMap[$kid])) {
                $bobot = (int)$lombaKbkMap[$kid]['bobot_kesesuaian'];
                $faktor = ($kr['tingkat_fokus'] === 'Utama') ? 1.0 : 0.6;
                $skorKbk += (int)round($bobot * $faktor);
                $matchedKbk[] = $kr['nama_kbk'] . ' [' . $kr['tingkat_fokus'] . ']';
            }
        }

        // 2. Riwayat Penelitian
        $stmtPenelitian->execute([':nidn' => $nidnCand]);
        $penRows = $stmtPenelitian->fetchAll();
        $skorPenelitian = 0;
        foreach ($penRows as $pr) {
            $haystack = strtolower($pr['bidang_fokus'] . ' ' . $pr['judul_penelitian']);
            $rel = false;
            foreach ($kbkKeywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $rel = true;
                    break;
                }
            }
            $skorPenelitian += $rel ? 15 : 5;
        }

        // 3. Riwayat Pengabdian
        $stmtPengabdian->execute([':nidn' => $nidnCand]);
        $pgRows = $stmtPengabdian->fetchAll();
        $skorPengabdian = 0;
        foreach ($pgRows as $pgr) {
            $haystack = strtolower($pgr['judul_pengabdian'] . ' ' . $pgr['mitra_lokasi']);
            $rel = false;
            foreach ($kbkKeywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $rel = true;
                    break;
                }
            }
            $skorPengabdian += $rel ? 10 : 3;
        }

        // 4. Riwayat Bimbingan Lampau
        $stmtLampau->execute([':nidn' => $nidnCand]);
        $blRows = $stmtLampau->fetchAll();
        $skorLampau = 0;
        foreach ($blRows as $blr) {
            $skorLampau += 15;
            if (preg_match('/juara|best|finalis/i', $blr['capaian_prestasi'])) {
                $skorLampau += 10;
            }
        }

        $cand['skor_kbk']        = $skorKbk;
        $cand['skor_penelitian'] = $skorPenelitian;
        $cand['skor_pengabdian'] = $skorPengabdian;
        $cand['skor_lampau']     = $skorLampau;
        $cand['total_skor']      = $skorKbk + $skorPenelitian + $skorPengabdian + $skorLampau;
        $cand['jml_penelitian']  = count($penRows);
        $cand['jml_pengabdian']  = count($pgRows);
        $cand['jml_lampau']      = count($blRows);
        $cand['matched_kbk']     = $matchedKbk;
        $cand['all_kbk']         = $allKbk;

        $result[] = $cand;
    }

    usort($result, static function (array $a, array $b): int {
        return [$b['total_skor'], $b['sisa_kuota'], $a['nama_dosen_lengkap']]
           <=> [$a['total_skor'], $a['sisa_kuota'], $b['nama_dosen_lengkap']];
    });

    return [
        'lomba_kbk' => array_values($lombaKbkMap),
        'kandidat'  => $result,
    ];
}

function tim_is_mandiri(PDO $pdo, int $idTim, ?string $statusTim = null): bool
{
    $stmtAktif = $pdo->prepare("
        SELECT COUNT(*) FROM pengajuan_pembimbing
        WHERE id_tim = :id_tim AND status_pengajuan IN ('Menunggu', 'Disetujui')
    ");
    $stmtAktif->execute([':id_tim' => $idTim]);
    if ((int)$stmtAktif->fetchColumn() > 0) {
        return false;
    }

    if ($statusTim === null) {
        $stmtS = $pdo->prepare("SELECT status_tim FROM tim_lomba WHERE id_tim = :id_tim LIMIT 1");
        $stmtS->execute([':id_tim' => $idTim]);
        $statusTim = (string)($stmtS->fetchColumn() ?: 'Pendaftaran');
    }

    return $statusTim !== 'Pendaftaran';
}

/**
 * Menghitung tahapan siklus tim berbasis relasi database
 * (pengajuan_pembimbing, log_bimbingan, laporan_hasil_lomba) untuk
 * ditampilkan pada dashboard.php & mahasiswa/tim_saya.php.
 *
 * @return array{tahap:int,label:string,badge:string,mandiri:bool,hasil:?string,verifikasi:?string}
 */
function ringkasan_tahapan_tim(PDO $pdo, int $idTim): array
{
    $stmtT = $pdo->prepare("SELECT status_tim FROM tim_lomba WHERE id_tim = :id_tim LIMIT 1");
    $stmtT->execute([':id_tim' => $idTim]);
    $statusTim = (string)($stmtT->fetchColumn() ?: 'Pendaftaran');

    $stmtP = $pdo->prepare("
        SELECT
            SUM(CASE WHEN status_pengajuan = 'Disetujui' THEN 1 ELSE 0 END) AS jml_disetujui,
            SUM(CASE WHEN status_pengajuan = 'Menunggu'  THEN 1 ELSE 0 END) AS jml_menunggu
        FROM pengajuan_pembimbing
        WHERE id_tim = :id_tim
    ");
    $stmtP->execute([':id_tim' => $idTim]);
    $stat = $stmtP->fetch() ?: ['jml_disetujui' => 0, 'jml_menunggu' => 0];

    $stmtLast = $pdo->prepare("
        SELECT status_pengajuan FROM pengajuan_pembimbing
        WHERE id_tim = :id_tim ORDER BY id_pengajuan DESC LIMIT 1
    ");
    $stmtLast->execute([':id_tim' => $idTim]);
    $statusTerakhir = $stmtLast->fetchColumn() ?: null;

    $hasApproved = ((int)$stat['jml_disetujui']) > 0;
    $hasPending  = ((int)$stat['jml_menunggu']) > 0;
    $mandiri     = (!$hasApproved && !$hasPending && $statusTim !== 'Pendaftaran');

    $stmtL = $pdo->prepare("
        SELECT lhl.status_verifikasi_admin, lhl.status_menang, lhl.peringkat_kustom, kp.nama_peringkat
        FROM laporan_hasil_lomba lhl
        LEFT JOIN kategori_peringkat kp ON kp.id_peringkat = lhl.id_peringkat
        WHERE lhl.id_tim = :id_tim LIMIT 1
    ");
    $stmtL->execute([':id_tim' => $idTim]);
    $lap = $stmtL->fetch() ?: null;

    $hasil = null;
    if ($lap) {
        $namaPer = trim((string)(!empty($lap['peringkat_kustom']) ? $lap['peringkat_kustom'] : ($lap['nama_peringkat'] ?? '')));
        $hasil   = ((int)$lap['status_menang'] === 1)
            ? ('Menang' . ($namaPer !== '' ? ' • ' . $namaPer : ''))
            : 'Partisipasi / Tidak Menang';
    }

    $base = [
        'tahap'      => 1,
        'label'      => 'Draf / Belum Ajukan Pembimbing',
        'badge'      => 'bg-slate-100 text-slate-800 border-slate-200',
        'mandiri'    => $mandiri,
        'hasil'      => $hasil,
        'verifikasi' => $lap['status_verifikasi_admin'] ?? null,
    ];

    if ($lap) {
        if ($lap['status_verifikasi_admin'] === 'Terverifikasi') {
            return array_merge($base, [
                'tahap' => 5,
                'label' => 'Kompetisi Selesai • Terverifikasi',
                'badge' => 'bg-[#E10000] text-white border-[#E10000]',
            ]);
        }
        return array_merge($base, [
            'tahap' => 4,
            'label' => $lap['status_verifikasi_admin'] === 'Revisi'
                ? 'Lomba Selesai • Perlu Revisi Laporan'
                : 'Lomba Selesai • Menunggu Verifikasi Admin',
            'badge' => 'bg-[#FFCC00] text-[#000000] border-amber-400',
        ]);
    }

    if ($hasApproved) {
        return array_merge($base, [
            'tahap' => 3,
            'label' => 'Proses Bimbingan & Administrasi',
            'badge' => 'bg-[#000000] text-[#FFCC00] border-neutral-700',
        ]);
    }

    if ($mandiri) {
        return array_merge($base, [
            'tahap' => 1,
            'label' => 'Persiapan Lomba • Tanpa Pembimbing',
            'badge' => 'bg-[#FFCC00] text-[#000000] border-amber-400',
        ]);
    }

    if ($hasPending) {
        return array_merge($base, [
            'tahap' => 2,
            'label' => 'Menunggu ACC Pembimbing',
            'badge' => 'bg-[#FFCC00] text-[#000000] border-amber-400',
        ]);
    }

    if (in_array((string)$statusTerakhir, ['Ditolak', 'Kadaluarsa'], true)) {
        return array_merge($base, [
            'tahap' => 2,
            'label' => 'Pengajuan Pembimbing Ditolak',
            'badge' => 'bg-red-50 text-[#B90000] border-red-200',
        ]);
    }

    return $base;
}

/**
 * Mengunggah berkas secara aman ke folder uploads/<subdir>/.
 * Mengembalikan array ['ok' => bool, 'path' => string, 'error' => string].
 */
function upload_berkas_aman(array $file, string $subdir, array $allowedExts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'Berkas gagal diunggah atau tidak dipilih.'];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        return ['ok' => false, 'path' => '', 'error' => "Ukuran berkas melebihi batas maksimal {$mb} MB."];
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Format berkas tidak diizinkan. Gunakan: ' . implode(', ', $allowedExts)];
    }

    $cleanSubdir = trim($subdir, '/\\');
    $targetDir   = dirname(__DIR__) . '/uploads/' . $cleanSubdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Gagal membuat direktori penyimpanan berkas.'];
    }

    $safeName = $cleanSubdir . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $targetDir . '/' . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'path' => '', 'error' => 'Gagal memindahkan berkas ke penyimpanan server.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $cleanSubdir . '/' . $safeName, 'error' => ''];
}
