<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Tìm kiếm đơn yêu cầu nhập kho (Cao Xuân Nguyên - QLK)
 * Bảng chính: phieu_nhap_kho (đơn yêu cầu nhập) + chi_tiet_phieu_nhap_kho
 * Use Case chỉ đọc (Read) - không thay đổi dữ liệu.
 */
class YeuCauNhapRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Tìm kiếm danh sách đơn yêu cầu nhập kho theo điều kiện.
     *
     * @param array $filters maDon, maKho, nguoiYeuCau, tuNgay, denNgay, trangThai
     */
    public function search(array $filters = []): array
    {
        $sql = "SELECT pn.maPhieuNhap, pn.maDonMua, pn.maKho, k.tenKho,
                       pn.maNCC, ncc.tenNCC,
                       pn.ngayLap, pn.ngayHenGiao, pn.ngayNhap,
                       pn.maNhanVienLap, nv.hoTen AS tenNguoiYeuCau,
                       pn.tongSoLuong, pn.tongTheTich, pn.trangThai, pn.ghiChu,
                       (SELECT COUNT(*) FROM chi_tiet_phieu_nhap_kho ct WHERE ct.maPhieuNhap = pn.maPhieuNhap) AS soDongHang
                FROM phieu_nhap_kho pn
                JOIN kho k ON pn.maKho = k.maKho
                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC
                LEFT JOIN nhan_vien nv ON pn.maNhanVienLap = nv.maNhanVien
                WHERE 1=1";

        $params = [];

        // 3.1. Tìm kiếm theo mã đơn yêu cầu
        if (!empty($filters['maDon'])) {
            $sql .= " AND pn.maPhieuNhap LIKE :maDon";
            $params['maDon'] = '%' . trim($filters['maDon']) . '%';
        }

        if (!empty($filters['maKho'])) {
            $sql .= " AND pn.maKho = :maKho";
            $params['maKho'] = $filters['maKho'];
        }

        if (!empty($filters['nguoiYeuCau'])) {
            $sql .= " AND pn.maNhanVienLap = :nguoiYeuCau";
            $params['nguoiYeuCau'] = $filters['nguoiYeuCau'];
        }

        // 3.2. Tìm kiếm theo khoảng thời gian (theo ngày lập)
        if (!empty($filters['tuNgay'])) {
            $sql .= " AND DATE(pn.ngayLap) >= :tuNgay";
            $params['tuNgay'] = $filters['tuNgay'];
        }
        if (!empty($filters['denNgay'])) {
            $sql .= " AND DATE(pn.ngayLap) <= :denNgay";
            $params['denNgay'] = $filters['denNgay'];
        }

        // 3.3. Tìm kiếm theo trạng thái
        if (!empty($filters['trangThai'])) {
            $sql .= " AND pn.trangThai = :trangThai";
            $params['trangThai'] = $filters['trangThai'];
        }

        $sql .= " ORDER BY pn.ngayLap DESC, pn.maPhieuNhap DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Thông tin chi tiết 1 đơn yêu cầu nhập kho (thông tin chung + danh sách hàng hóa cần nhập).
     */
    public function findByMa(string $maPhieuNhap): ?array
    {
        $sql = "SELECT pn.maPhieuNhap, pn.maDonMua, pn.maKho, k.tenKho, k.diaDiem,
                       pn.maNCC, ncc.tenNCC, ncc.soDienThoai AS sdtNCC,
                       pn.ngayLap, pn.ngayHenGiao, pn.ngayNhap,
                       pn.maNhanVienLap, nv.hoTen AS tenNguoiYeuCau, nv.chucDanh AS chucDanhNguoiYeuCau,
                       pn.tongSoLuong, pn.tongTheTich, pn.trangThai, pn.ghiChu
                FROM phieu_nhap_kho pn
                JOIN kho k ON pn.maKho = k.maKho
                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC
                LEFT JOIN nhan_vien nv ON pn.maNhanVienLap = nv.maNhanVien
                WHERE pn.maPhieuNhap = :ma
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ma' => $maPhieuNhap]);
        $don = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$don) {
            return null;
        }

        $itemSql = "SELECT ct.id, ct.maLo, lh.soLo, lh.ngaySanXuat, lh.ngayHetHan, lh.trangThaiChatLuong,
                           ct.maSKU, mh.tenHang, mh.donViTinh, mh.loaiHang,
                           ct.soLuong, ct.donGia, ct.thanhTien, ct.theTichDonVi, ct.tongTheTich
                    FROM chi_tiet_phieu_nhap_kho ct
                    JOIN mat_hang mh ON ct.maSKU = mh.maSKU
                    LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo
                    WHERE ct.maPhieuNhap = :ma
                    ORDER BY ct.id ASC";

        $iStmt = $this->db->prepare($itemSql);
        $iStmt->execute(['ma' => $maPhieuNhap]);
        $don['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);

        $tongTien = 0.0;
        foreach ($don['items'] as $it) {
            $tongTien += (float)$it['thanhTien'];
        }
        $don['tongGiaTri'] = $tongTien;

        return $don;
    }

    /**
     * Danh mục kho hoạt động (bộ lọc "Kho nhập").
     */
    public function getWarehouses(): array
    {
        $stmt = $this->db->query("SELECT maKho, tenKho FROM kho WHERE trangThai = 'HOAT_DONG' ORDER BY maKho ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách người đã lập đơn yêu cầu nhập (bộ lọc "Người yêu cầu").
     */
    public function getRequesters(): array
    {
        $sql = "SELECT DISTINCT nv.maNhanVien, nv.hoTen
                FROM phieu_nhap_kho pn
                JOIN nhan_vien nv ON pn.maNhanVienLap = nv.maNhanVien
                ORDER BY nv.hoTen ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
