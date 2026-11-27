<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Tìm kiếm & tra cứu giao dịch xuất nhập kho (Use Case 2.2.1)
 */
class GiaoDichKhoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Tìm kiếm giao dịch xuất nhập kho theo các điều kiện lọc
     */
    public function search(array $filters = []): array
    {
        $sql = "
            SELECT
                gdk.maGiaoDich,
                gdk.loaiGiaoDich,
                gdk.maChungTu,
                gdk.loaiChungTu,
                gdk.ngayGiaoDich,
                gdk.maLo,
                lh.soLo,
                lh.ngayHetHan,
                lh.trangThaiChatLuong,
                gdk.maViTri,
                vt.maKe,
                vt.tang,
                vt.oChua,
                vt.maKho,
                k.tenKho,
                k.loaiKho,
                gdk.maSKU,
                mh.tenHang,
                mh.loaiHang,
                mh.donViTinh,
                gdk.soLuongThayDoi,
                gdk.tonTruocGiaoDich,
                gdk.tonSauGiaoDich,
                gdk.maNhanVien,
                nv.hoTen AS tenNhanVien,
                gdk.ghiChu
            FROM giao_dich_kho gdk
            INNER JOIN mat_hang mh ON gdk.maSKU = mh.maSKU
            INNER JOIN lo_hang lh ON gdk.maLo = lh.maLo
            INNER JOIN vi_tri_luu_kho vt ON gdk.maViTri = vt.maViTri
            INNER JOIN kho k ON vt.maKho = k.maKho
            LEFT JOIN nhan_vien nv ON gdk.maNhanVien = nv.maNhanVien
            WHERE 1 = 1
        ";

        $params = [];

        if (!empty($filters['keyword'])) {
            $kw = '%' . trim((string)$filters['keyword']) . '%';
            $sql .= " AND (
                gdk.maChungTu LIKE :kw_ct
                OR CAST(gdk.maGiaoDich AS CHAR) LIKE :kw_gd
                OR gdk.maSKU LIKE :kw_sku
                OR mh.tenHang LIKE :kw_ten
                OR lh.soLo LIKE :kw_lo
            )";
            $params[':kw_ct']  = $kw;
            $params[':kw_gd']  = $kw;
            $params[':kw_sku'] = $kw;
            $params[':kw_ten'] = $kw;
            $params[':kw_lo']  = $kw;
        }

        if (!empty($filters['loaiGiaoDich'])) {
            $sql .= " AND gdk.loaiGiaoDich = :loaiGiaoDich";
            $params[':loaiGiaoDich'] = trim((string)$filters['loaiGiaoDich']);
        }

        if (!empty($filters['maKho'])) {
            $sql .= " AND vt.maKho = :maKho";
            $params[':maKho'] = trim((string)$filters['maKho']);
        }

        if (!empty($filters['maSKU'])) {
            $sql .= " AND gdk.maSKU = :maSKU";
            $params[':maSKU'] = trim((string)$filters['maSKU']);
        }

        if (!empty($filters['tuNgay'])) {
            $sql .= " AND DATE(gdk.ngayGiaoDich) >= :tuNgay";
            $params[':tuNgay'] = trim((string)$filters['tuNgay']);
        }

        if (!empty($filters['denNgay'])) {
            $sql .= " AND DATE(gdk.ngayGiaoDich) <= :denNgay";
            $params[':denNgay'] = trim((string)$filters['denNgay']);
        }

        $sql .= " ORDER BY gdk.ngayGiaoDich DESC, gdk.maGiaoDich DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin chi tiết một giao dịch theo mã giao dịch
     */
    public function findById(int $maGiaoDich): ?array
    {
        $sql = "
            SELECT
                gdk.*,
                lh.soLo,
                lh.ngaySanXuat,
                lh.ngayNhap,
                lh.ngayHetHan,
                lh.trangThaiChatLuong,
                vt.maKho,
                vt.maKe,
                vt.tang,
                vt.oChua,
                k.tenKho,
                mh.tenHang,
                mh.loaiHang,
                mh.donViTinh,
                nv.hoTen AS tenNhanVien,
                nv.chucDanh
            FROM giao_dich_kho gdk
            INNER JOIN mat_hang mh ON gdk.maSKU = mh.maSKU
            INNER JOIN lo_hang lh ON gdk.maLo = lh.maLo
            INNER JOIN vi_tri_luu_kho vt ON gdk.maViTri = vt.maViTri
            INNER JOIN kho k ON vt.maKho = k.maKho
            LEFT JOIN nhan_vien nv ON gdk.maNhanVien = nv.maNhanVien
            WHERE gdk.maGiaoDich = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $maGiaoDich]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Danh sách kho đang hoạt động cho bộ lọc
     */
    public function getWarehouses(): array
    {
        $stmt = $this->db->query("
            SELECT maKho, tenKho, loaiKho
            FROM kho
            WHERE trangThai = 'HOAT_DONG'
            ORDER BY maKho ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách mặt hàng cho bộ lọc
     */
    public function getProducts(): array
    {
        $stmt = $this->db->query("
            SELECT maSKU, tenHang, loaiHang, donViTinh
            FROM mat_hang
            ORDER BY maSKU ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}