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
                OR gdk.maLo LIKE :kw_malo
            )";
            $params[':kw_ct']   = $kw;
            $params[':kw_gd']   = $kw;
            $params[':kw_sku']  = $kw;
            $params[':kw_ten']  = $kw;
            $params[':kw_lo']   = $kw;
            $params[':kw_malo'] = $kw;
        }

        if (!empty($filters['nguon'])) {
            $nguon = trim((string)$filters['nguon']);
            $condOut = "(gdk.loaiGiaoDich IN ('XUAT', 'PHAN_BO_GIU_CHO') OR (gdk.loaiGiaoDich = 'DIEU_CHUYEN' AND gdk.soLuongThayDoi < 0))";
            if (strpos($nguon, 'kho:') === 0) {
                $sql .= " AND $condOut AND vt.maKho = :nguonKho";
                $params[':nguonKho'] = substr($nguon, 4);
            } elseif (strpos($nguon, 'vt:') === 0) {
                $sql .= " AND $condOut AND gdk.maViTri = :nguonVt";
                $params[':nguonVt'] = substr($nguon, 3);
            } else {
                $sql .= " AND $condOut AND (vt.maKho = :nguonRaw OR gdk.maViTri = :nguonRaw2)";
                $params[':nguonRaw']  = $nguon;
                $params[':nguonRaw2'] = $nguon;
            }
        }

        if (!empty($filters['dich'])) {
            $dich = trim((string)$filters['dich']);
            $condIn = "(gdk.loaiGiaoDich IN ('NHAP', 'DIEU_CHINH_KIEM_KE') OR (gdk.loaiGiaoDich = 'DIEU_CHUYEN' AND gdk.soLuongThayDoi > 0))";
            if (strpos($dich, 'kho:') === 0) {
                $sql .= " AND $condIn AND vt.maKho = :dichKho";
                $params[':dichKho'] = substr($dich, 4);
            } elseif (strpos($dich, 'vt:') === 0) {
                $sql .= " AND $condIn AND gdk.maViTri = :dichVt";
                $params[':dichVt'] = substr($dich, 3);
            } else {
                $sql .= " AND $condIn AND (vt.maKho = :dichRaw OR gdk.maViTri = :dichRaw2)";
                $params[':dichRaw']  = $dich;
                $params[':dichRaw2'] = $dich;
            }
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

        if (!empty($filters['maNhanVien'])) {
            $sql .= " AND gdk.maNhanVien = :maNhanVien";
            $params[':maNhanVien'] = trim((string)$filters['maNhanVien']);
        }

        if (!empty($filters['trangThai']) && $filters['trangThai'] === 'DANG_XU_LY') {
            $sql .= " AND 1 = 0";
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
            ORDER BY CASE WHEN loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END, maKho ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách vị trí lưu kho cho bộ lọc nguồn / đích
     */
    public function getLocations(): array
    {
        $stmt = $this->db->query("
            SELECT vt.maViTri, vt.maKho, vt.maKe, vt.tang, vt.oChua, k.tenKho
            FROM vi_tri_luu_kho vt
            INNER JOIN kho k ON vt.maKho = k.maKho
            WHERE k.trangThai = 'HOAT_DONG'
            ORDER BY vt.maKho ASC, vt.maViTri ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách nhân viên thực hiện cho bộ lọc
     */
    public function getEmployees(): array
    {
        $stmt = $this->db->query("
            SELECT maNhanVien, hoTen, chucDanh
            FROM nhan_vien
            WHERE trangThai = 1
            ORDER BY hoTen ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chuẩn hóa nhãn loại dịch chuyển, loại chứng từ và hướng Nguồn -> Đích
     */
    public static function describeMovement(array $gd): array
    {
        $loaiMap = [
            'NHAP'               => ['label' => 'Nhập kho', 'badge' => 'success'],
            'XUAT'               => ['label' => 'Xuất kho', 'badge' => 'danger'],
            'PHAN_BO_GIU_CHO'    => ['label' => 'Phân bổ giữ chỗ', 'badge' => 'warning'],
            'DIEU_CHUYEN'        => ['label' => 'Điều chuyển vị trí', 'badge' => 'info'],
            'DIEU_CHINH_KIEM_KE' => ['label' => 'Điều chỉnh kiểm kê', 'badge' => 'secondary'],
        ];
        $chungTuMap = [
            'PHIEU_PHAN_BO'     => 'Phiếu phân bổ',
            'PHIEU_NHAP_KHO'    => 'Phiếu nhập kho',
            'PHIEU_NHAP'        => 'Phiếu nhập kho',
            'PHIEU_XUAT_KHO'    => 'Phiếu xuất kho',
            'PHIEU_XUAT'        => 'Phiếu xuất kho',
            'LENH_DIEU_CHUYEN'  => 'Lệnh điều chuyển',
            'DIEU_CHUYEN'       => 'Lệnh điều chuyển',
            'PHIEU_KIEM_KE'     => 'Phiếu kiểm kê',
            'DE_XUAT_HANG_LOI'  => 'Đề xuất xử lý hàng lỗi',
        ];

        $type      = (string)($gd['loaiGiaoDich'] ?? '');
        $docType   = (string)($gd['loaiChungTu'] ?? '');
        $maKho     = (string)($gd['maKho'] ?? '');
        $maViTri   = (string)($gd['maViTri'] ?? '');
        $maChungTu = (string)($gd['maChungTu'] ?? '');
        $delta     = (float)($gd['soLuongThayDoi'] ?? 0);
        $locLabel  = $maKho . ($maViTri !== '' ? ' (' . $maViTri . ')' : '');

        if ($type === 'NHAP') {
            $nguon = 'NCC / Sản xuất';
            $dich  = $locLabel;
        } elseif ($type === 'XUAT') {
            $nguon = $locLabel;
            $dich  = 'Sản xuất / Xuất kho';
        } elseif ($type === 'PHAN_BO_GIU_CHO') {
            $nguon = $locLabel;
            $dich  = 'Giữ chỗ (' . $maChungTu . ')';
        } elseif ($type === 'DIEU_CHUYEN') {
            if ($delta < 0) {
                $nguon = $locLabel;
                $dich  = 'Vị trí tiếp nhận (' . $maChungTu . ')';
            } else {
                $nguon = 'Vị trí xuất phát (' . $maChungTu . ')';
                $dich  = $locLabel;
            }
        } else {
            $nguon = 'Kiểm kê (' . $maChungTu . ')';
            $dich  = $locLabel;
        }

        return [
            'loaiInfo'     => $loaiMap[$type] ?? ['label' => $type, 'badge' => 'secondary'],
            'loaiChungTu'  => $chungTuMap[$docType] ?? $docType,
            'nguon'        => $nguon,
            'dich'         => $dich,
            'trangThai'    => 'Hoàn tất',
        ];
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