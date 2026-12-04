<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Báo cáo tổng hợp Xuất - Nhập - Tồn theo mặt hàng.
 */
class BaoCaoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getWarehouses(): array
    {
        return $this->db->query(
            "SELECT maKho, tenKho, loaiKho
             FROM kho
             WHERE trangThai = 'HOAT_DONG'
             ORDER BY maKho ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tổng hợp xuất - nhập - tồn theo mặt hàng trong kỳ [tuNgay, denNgay].
     */
    public function getXuatNhapTonSummary(array $filters = []): array
    {
        $maKho    = trim((string)($filters['maKho'] ?? ''));
        $loaiHang = trim((string)($filters['loaiHang'] ?? ''));
        $keyword  = trim((string)($filters['keyword'] ?? ''));
        $tuNgay   = trim((string)($filters['tuNgay'] ?? date('Y-m-01')));
        $denNgay  = trim((string)($filters['denNgay'] ?? date('Y-m-d')));

        $khoTkFilter  = $maKho !== '' ? ' AND vt_tk.maKho = :maKhoTk' : '';
        $khoGdkFilter = $maKho !== '' ? ' AND vt_gd.maKho = :maKhoGd' : '';

        $sql = "SELECT
                    mh.maSKU,
                    mh.tenHang,
                    mh.loaiHang,
                    mh.donViTinh,
                    COALESCE(tk_agg.tonHienTai, 0) AS tonHienTai,
                    COALESCE(gd_agg.nhapTrongKy, 0) AS nhapTrongKy,
                    COALESCE(gd_agg.xuatTrongKy, 0) AS xuatTrongKy,
                    COALESCE(gd_agg.netSauDenNgay, 0) AS netSauDenNgay,
                    COALESCE(gd_agg.soLuotGiaoDich, 0) AS soLuotGiaoDich
                FROM mat_hang mh
                LEFT JOIN (
                    SELECT
                        tk.maSKU,
                        SUM(tk.soLuongThucTe) AS tonHienTai
                    FROM ton_kho tk
                    INNER JOIN vi_tri_luu_kho vt_tk ON vt_tk.maViTri = tk.maViTri
                    WHERE 1=1 {$khoTkFilter}
                    GROUP BY tk.maSKU
                ) tk_agg ON tk_agg.maSKU = mh.maSKU
                LEFT JOIN (
                    SELECT
                        gdk.maSKU,
                        SUM(CASE WHEN gdk.loaiGiaoDich = 'NHAP'
                                  AND DATE(gdk.ngayGiaoDich) BETWEEN :tuNgay1 AND :denNgay1
                                 THEN ABS(gdk.soLuongThayDoi) ELSE 0 END) AS nhapTrongKy,
                        SUM(CASE WHEN gdk.loaiGiaoDich = 'XUAT'
                                  AND DATE(gdk.ngayGiaoDich) BETWEEN :tuNgay2 AND :denNgay2
                                 THEN ABS(gdk.soLuongThayDoi) ELSE 0 END) AS xuatTrongKy,
                        SUM(CASE WHEN gdk.loaiGiaoDich IN ('NHAP', 'XUAT', 'DIEU_CHINH_KIEM_KE')
                                  AND DATE(gdk.ngayGiaoDich) > :denNgay3
                                 THEN gdk.soLuongThayDoi ELSE 0 END) AS netSauDenNgay,
                        SUM(CASE WHEN gdk.loaiGiaoDich IN ('NHAP', 'XUAT')
                                  AND DATE(gdk.ngayGiaoDich) BETWEEN :tuNgay3 AND :denNgay4
                                 THEN 1 ELSE 0 END) AS soLuotGiaoDich
                    FROM giao_dich_kho gdk
                    INNER JOIN vi_tri_luu_kho vt_gd ON vt_gd.maViTri = gdk.maViTri
                    WHERE 1=1 {$khoGdkFilter}
                    GROUP BY gdk.maSKU
                ) gd_agg ON gd_agg.maSKU = mh.maSKU
                WHERE 1=1";

        $params = [
            'tuNgay1'  => $tuNgay,
            'denNgay1' => $denNgay,
            'tuNgay2'  => $tuNgay,
            'denNgay2' => $denNgay,
            'denNgay3' => $denNgay,
            'tuNgay3'  => $tuNgay,
            'denNgay4' => $denNgay,
        ];

        if ($maKho !== '') {
            $params['maKhoTk'] = $maKho;
            $params['maKhoGd'] = $maKho;
        }
        if ($loaiHang !== '') {
            $sql .= " AND mh.loaiHang = :loaiHang";
            $params['loaiHang'] = $loaiHang;
        }
        if ($keyword !== '') {
            $sql .= " AND (mh.maSKU LIKE :kw1 OR mh.tenHang LIKE :kw2)";
            $kw = '%' . $keyword . '%';
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
        }

        $sql .= " ORDER BY mh.maSKU ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $tonHienTai = (float)$r['tonHienTai'];
            $netSau     = (float)$r['netSauDenNgay'];
            $nhap       = (float)$r['nhapTrongKy'];
            $xuat       = (float)$r['xuatTrongKy'];

            $tonCuoi = round($tonHienTai - $netSau, 3);
            $tonDau  = round($tonCuoi - $nhap + $xuat, 3);

            $r['tonDauKy']  = $tonDau;
            $r['nhapKy']    = round($nhap, 3);
            $r['xuatKy']    = round($xuat, 3);
            $r['tonCuoiKy'] = $tonCuoi;
            $r['soLuot']    = (int)$r['soLuotGiaoDich'];
        }
        unset($r);

        return $rows;
    }
}
