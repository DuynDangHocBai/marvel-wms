<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Dữ liệu Tổng quan vận hành kho (Dashboard KiotViet).
 */
class DashboardRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * 4 chỉ số vận hành thực tế trên hàng KPI đầu trang.
     */
    public function getOperationalKpis(): array
    {
        $skuActive = (int) $this->db->query(
            "SELECT COUNT(*) FROM mat_hang WHERE trangThai = 'DANG_KINH_DOANH'"
        )->fetchColumn();

        $lotsInStock = (int) $this->db->query(
            "SELECT COUNT(DISTINCT maLo) FROM ton_kho WHERE soLuongThucTe > 0"
        )->fetchColumn();

        $pnkMonth = (int) $this->db->query(
            "SELECT COUNT(*) FROM phieu_nhap_kho
             WHERE YEAR(ngayLap) = YEAR(CURDATE()) AND MONTH(ngayLap) = MONTH(CURDATE())"
        )->fetchColumn();

        $pxkMonth = (int) $this->db->query(
            "SELECT COUNT(*) FROM phieu_xuat_kho
             WHERE YEAR(ngayLap) = YEAR(CURDATE()) AND MONTH(ngayLap) = MONTH(CURDATE())"
        )->fetchColumn();

        $fefoExpiring = (int) $this->db->query(
            "SELECT COUNT(DISTINCT lh.maLo)
             FROM lo_hang lh
             INNER JOIN ton_kho tk ON tk.maLo = lh.maLo
             WHERE tk.soLuongThucTe > 0
               AND lh.trangThai = 'HOAT_DONG'
               AND lh.ngayHetHan IS NOT NULL
               AND lh.ngayHetHan <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)"
        )->fetchColumn();

        $lowStock = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT m.maSKU, m.tonToiThieu, COALESCE(SUM(tk.soLuongThucTe), 0) AS ton
                FROM mat_hang m
                LEFT JOIN ton_kho tk ON tk.maSKU = m.maSKU
                WHERE m.trangThai = 'DANG_KINH_DOANH' AND m.tonToiThieu > 0
                GROUP BY m.maSKU, m.tonToiThieu
                HAVING ton < m.tonToiThieu
            ) t"
        )->fetchColumn();

        return [
            'skuActive'    => $skuActive,
            'lotsInStock'  => $lotsInStock,
            'pnkMonth'     => $pnkMonth,
            'pxkMonth'     => $pxkMonth,
            'fefoExpiring' => $fefoExpiring,
            'lowStock'     => $lowStock,
        ];
    }

    /**
     * 8 giao dịch dịch chuyển kho gần nhất cho cột trái.
     */
    public function getRecentMovements(int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        $sql = "SELECT
                    gdk.maGiaoDich,
                    gdk.ngayGiaoDich,
                    gdk.loaiGiaoDich,
                    gdk.maChungTu,
                    gdk.loaiChungTu,
                    gdk.maSKU,
                    mh.tenHang,
                    mh.donViTinh,
                    vt.maKho,
                    gdk.maViTri,
                    gdk.soLuongThayDoi
                FROM giao_dich_kho gdk
                INNER JOIN mat_hang mh ON mh.maSKU = gdk.maSKU
                INNER JOIN vi_tri_luu_kho vt ON vt.maViTri = gdk.maViTri
                ORDER BY gdk.ngayGiaoDich DESC, gdk.maGiaoDich DESC
                LIMIT {$limit}";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cảnh báo lô sắp hết hạn (FEFO <= 30 ngày) và mặt hàng dưới tồn tối thiểu cho cột phải.
     */
    public function getFefoAndLowStockAlerts(int $limit = 8): array
    {
        $fefoSql = "SELECT
                        lh.maSKU,
                        mh.tenHang,
                        mh.donViTinh,
                        COALESCE(lh.soLo, lh.maLo) AS soLo,
                        vt.maKho,
                        lh.ngayHetHan,
                        DATEDIFF(lh.ngayHetHan, CURDATE()) AS soNgayConLai,
                        SUM(tk.soLuongThucTe) AS tonHienTai
                    FROM lo_hang lh
                    INNER JOIN ton_kho tk ON tk.maLo = lh.maLo
                    INNER JOIN vi_tri_luu_kho vt ON vt.maViTri = tk.maViTri
                    INNER JOIN mat_hang mh ON mh.maSKU = lh.maSKU
                    WHERE tk.soLuongThucTe > 0
                      AND lh.trangThai = 'HOAT_DONG'
                      AND lh.ngayHetHan IS NOT NULL
                      AND lh.ngayHetHan <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY lh.maSKU, mh.tenHang, mh.donViTinh, lh.soLo, lh.maLo, vt.maKho, lh.ngayHetHan
                    ORDER BY lh.ngayHetHan ASC
                    LIMIT {$limit}";
        $fefoLots = $this->db->query($fefoSql)->fetchAll(PDO::FETCH_ASSOC);

        $lowSql = "SELECT
                        m.maSKU,
                        m.tenHang,
                        m.donViTinh,
                        m.tonToiThieu,
                        COALESCE(SUM(tk.soLuongThucTe), 0) AS tonHienTai
                   FROM mat_hang m
                   LEFT JOIN ton_kho tk ON tk.maSKU = m.maSKU
                   WHERE m.trangThai = 'DANG_KINH_DOANH' AND m.tonToiThieu > 0
                   GROUP BY m.maSKU, m.tenHang, m.donViTinh, m.tonToiThieu
                   HAVING tonHienTai < m.tonToiThieu
                   ORDER BY (m.tonToiThieu - COALESCE(SUM(tk.soLuongThucTe), 0)) DESC
                   LIMIT 4";
        $lowItems = $this->db->query($lowSql)->fetchAll(PDO::FETCH_ASSOC);

        return [
            'fefoLots' => $fefoLots,
            'lowItems' => $lowItems,
        ];
    }
}
