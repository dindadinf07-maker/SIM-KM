<?php
/**
 * Digunakan bersama oleh dashboard.php dan laporan/index.php.
 */

declare(strict_types=1);

/**
 * Laporan 1: Track Record Lomba Terpopuler & Paling Sering Dimenangkan.
 */
function get_laporan_track_record_lomba(PDO $pdo, int $idTa = 0): array
{
    $joinTaCondition = $idTa > 0 ? 'AND t.id_ta = :id_ta' : '';
    $sql = "
        SELECT
            il.id_lomba,
            il.nama_lomba,
            il.penyelenggara,
            tl.nama_tingkat,
            il.sumber_info,
            il.estimasi_poin_siak,
            COUNT(DISTINCT t.id_tim) AS jumlah_tim_mendaftar,
            COUNT(DISTINCT lhl.id_laporan) AS jumlah_laporan,
            COALESCE(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END), 0) AS jumlah_menang,
            ROUND(
                COALESCE(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(DISTINCT t.id_tim), 0), 0),
                1
            ) AS persentase_kemenangan
        FROM info_lomba il
        INNER JOIN tingkat_lomba tl ON tl.id_tingkat = il.id_tingkat
        LEFT JOIN tim_lomba t ON t.id_lomba = il.id_lomba {$joinTaCondition}
        LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
        GROUP BY
            il.id_lomba,
            il.nama_lomba,
            il.penyelenggara,
            tl.nama_tingkat,
            il.sumber_info,
            il.estimasi_poin_siak
        ORDER BY jumlah_tim_mendaftar DESC, jumlah_menang DESC, il.nama_lomba ASC
    ";
    $stmt = $pdo->prepare($sql);
    $params = $idTa > 0 ? [':id_ta' => $idTa] : [];
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Laporan 2: Rekap Kinerja, Beban Bimbingan & Sisa Kuota Dosen Pembimbing.
 */
function get_laporan_kinerja_dosen(PDO $pdo, int $idTaFilter = 0, int $idTaKuota = 0): array
{
    $kuotaTaId = $idTaFilter > 0 ? $idTaFilter : $idTaKuota;
    $joinTimTa = $idTaFilter > 0 ? 'AND t.id_ta = :id_ta_tim' : '';

    $sql = "
        SELECT
            d.nidn,
            CONCAT_WS(' ', NULLIF(d.gelar_depan, ''), d.nama_lengkap, NULLIF(d.gelar_belakang, '')) AS nama_dosen,
            d.status_aktif,
            COALESCE(k.kuota_maksimal, 3) AS kuota_maksimal,
            COALESCE(k.kuota_terpakai, 0) AS kuota_terpakai,
            (COALESCE(k.kuota_maksimal, 3) - COALESCE(k.kuota_terpakai, 0)) AS sisa_kuota,
            COUNT(DISTINCT t.id_tim) AS jumlah_tim_dibimbing,
            COALESCE(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END), 0) AS jumlah_prestasi_menang,
            ROUND(
                COALESCE(SUM(CASE WHEN lhl.status_menang = 1 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(DISTINCT t.id_tim), 0), 0),
                1
            ) AS persentase_kemenangan
        FROM dosen d
        LEFT JOIN kuota_bimbingan_dosen k ON k.nidn = d.nidn AND k.id_ta = :id_ta_kuota
        LEFT JOIN pengajuan_pembimbing pp ON pp.nidn = d.nidn AND pp.status_pengajuan = 'Disetujui'
        LEFT JOIN tim_lomba t ON t.id_tim = pp.id_tim {$joinTimTa}
        LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
        GROUP BY
            d.nidn,
            d.gelar_depan,
            d.nama_lengkap,
            d.gelar_belakang,
            d.status_aktif,
            k.kuota_maksimal,
            k.kuota_terpakai
        ORDER BY jumlah_tim_dibimbing DESC, jumlah_prestasi_menang DESC, d.nama_lengkap ASC
    ";
    $stmt = $pdo->prepare($sql);
    $params = [':id_ta_kuota' => $kuotaTaId];
    if ($idTaFilter > 0) {
        $params[':id_ta_tim'] = $idTaFilter;
    }
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Laporan 3: Rekapitulasi Keuangan Kompetisi (Dana Talangan, Reimbursement Cair, Apresiasi Prestasi) per Tahun Akademik.
 */
function get_laporan_keuangan_ta(PDO $pdo, int $idTa = 0): array
{
    $whereTa = $idTa > 0 ? 'WHERE ta.id_ta = :id_ta' : '';
    $sql = "
        SELECT
            ta.id_ta,
            ta.tahun_ajaran,
            ta.semester,
            ta.status_aktif,
            COALESCE(tim_agg.jumlah_tim, 0) AS jumlah_tim,
            COALESCE(tim_agg.jumlah_tim_menang, 0) AS jumlah_tim_menang,
            COALESCE(biaya_agg.total_talangan, 0) AS total_dana_talangan,
            COALESCE(biaya_agg.talangan_pribadi, 0) AS talangan_pribadi,
            COALESCE(biaya_agg.talangan_dosen, 0) AS talangan_dosen,
            COALESCE(reim_agg.jumlah_klaim, 0) AS jumlah_klaim_reimburse,
            COALESCE(reim_agg.total_diajukan, 0) AS total_reimburse_diajukan,
            COALESCE(reim_agg.total_cair, 0) AS total_reimburse_cair,
            COALESCE(apr_agg.jumlah_apresiasi, 0) AS jumlah_apresiasi,
            COALESCE(apr_agg.total_apresiasi_terkirim, 0) AS total_apresiasi_terkirim,
            (COALESCE(reim_agg.total_cair, 0) + COALESCE(apr_agg.total_apresiasi_terkirim, 0)) AS total_dana_tersalurkan
        FROM tahun_akademik ta
        LEFT JOIN (
            SELECT
                t.id_ta,
                COUNT(DISTINCT t.id_tim) AS jumlah_tim,
                COUNT(DISTINCT CASE WHEN lhl.status_menang = 1 THEN t.id_tim END) AS jumlah_tim_menang
            FROM tim_lomba t
            LEFT JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
            GROUP BY t.id_ta
        ) tim_agg ON tim_agg.id_ta = ta.id_ta
        LEFT JOIN (
            SELECT
                t.id_ta,
                SUM(rba.nominal) AS total_talangan,
                SUM(CASE WHEN rba.sumber_dana_talangan = 'Pribadi/Tim' THEN rba.nominal ELSE 0 END) AS talangan_pribadi,
                SUM(CASE WHEN rba.sumber_dana_talangan = 'Kerjasama Dosen Pembimbing' THEN rba.nominal ELSE 0 END) AS talangan_dosen
            FROM tim_lomba t
            INNER JOIN rincian_biaya_awal rba ON rba.id_tim = t.id_tim
            GROUP BY t.id_ta
        ) biaya_agg ON biaya_agg.id_ta = ta.id_ta
        LEFT JOIN (
            SELECT
                t.id_ta,
                COUNT(kr.id_reimburse) AS jumlah_klaim,
                SUM(kr.total_diajukan) AS total_diajukan,
                SUM(CASE WHEN kr.status_pencairan = 'Cair' THEN kr.total_disetujui ELSE 0 END) AS total_cair
            FROM tim_lomba t
            INNER JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
            INNER JOIN klaim_reimbursement kr ON kr.id_laporan = lhl.id_laporan
            GROUP BY t.id_ta
        ) reim_agg ON reim_agg.id_ta = ta.id_ta
        LEFT JOIN (
            SELECT
                t.id_ta,
                COUNT(pa.id_apresiasi) AS jumlah_apresiasi,
                SUM(CASE WHEN pa.status_transfer = 'Terkirim' THEN pa.nominal_apresiasi ELSE 0 END) AS total_apresiasi_terkirim
            FROM tim_lomba t
            INNER JOIN laporan_hasil_lomba lhl ON lhl.id_tim = t.id_tim
            INNER JOIN pencairan_apresiasi pa ON pa.id_laporan = lhl.id_laporan
            GROUP BY t.id_ta
        ) apr_agg ON apr_agg.id_ta = ta.id_ta
        {$whereTa}
        ORDER BY ta.tahun_ajaran DESC, ta.semester DESC
    ";
    $stmt = $pdo->prepare($sql);
    $params = $idTa > 0 ? [':id_ta' => $idTa] : [];
    $stmt->execute($params);
    return $stmt->fetchAll();
}
