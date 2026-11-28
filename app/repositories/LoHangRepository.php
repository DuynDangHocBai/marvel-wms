<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository tra cứu thông tin theo lô.
 * Chỉ thực hiện SELECT, không thay đổi dữ liệu.
 */
class LoHangRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Tra cứu danh sách lô theo các điều kiện tìm kiếm.
     */
    public function getAll(array $filters = []): array
    {
        $sql = "
            SELECT
                l.maLo,
                l.soLo,
                l.maSKU,
                m.tenHang,
                m.donViTinh,
                m.loaiHang,
                l.ngaySanXuat,
                l.ngayNhap,
                l.ngayHetHan,
                l.trangThaiChatLuong,
                l.trangThai,
                COALESCE(SUM(tk.soLuongThucTe), 0) AS soLuongTon,
                COALESCE(SUM(tk.soLuongGiuCho), 0) AS soLuongGiuCho,
                GROUP_CONCAT(DISTINCT k.tenKho ORDER BY k.tenKho SEPARATOR ', ') AS danhSachKho,
                GROUP_CONCAT(DISTINCT vt.maViTri ORDER BY vt.maViTri SEPARATOR ', ') AS danhSachViTri,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM chi_tiet_phieu_nhap_kho ctpn
                        WHERE ctpn.maLo = l.maLo
                    ) THEN 'CO_PHIEU_NHAP'
                    ELSE 'CHUA_XAC_DINH'
                END AS nguonLo
            FROM lo_hang l
            INNER JOIN mat_hang m ON m.maSKU = l.maSKU
            LEFT JOIN ton_kho tk ON tk.maLo = l.maLo
            LEFT JOIN vi_tri_luu_kho vt ON vt.maViTri = tk.maViTri
            LEFT JOIN kho k ON k.maKho = vt.maKho
            WHERE 1 = 1
        ";

        $params = [];

        if (!empty($filters['maLo'])) {
            $sql .= " AND (l.maLo LIKE :maLo OR l.soLo LIKE :soLo)";
            $keyword = '%' . trim($filters['maLo']) . '%';
            $params['maLo'] = $keyword;
            $params['soLo'] = $keyword;
        }

        if (!empty($filters['maSKU'])) {
            $sql .= " AND m.maSKU LIKE :maSKU";
            $params['maSKU'] = '%' . trim($filters['maSKU']) . '%';
        }

        if (!empty($filters['tenHang'])) {
            $sql .= " AND m.tenHang LIKE :tenHang";
            $params['tenHang'] = '%' . trim($filters['tenHang']) . '%';
        }

        $dateFilters = [
            'ngayNhapTu' => ['l.ngayNhap', '>='],
            'ngayNhapDen' => ['l.ngayNhap', '<='],
            'ngaySanXuatTu' => ['l.ngaySanXuat', '>='],
            'ngaySanXuatDen' => ['l.ngaySanXuat', '<='],
            'hanTu' => ['l.ngayHetHan', '>='],
            'hanDen' => ['l.ngayHetHan', '<='],
        ];

        foreach ($dateFilters as $key => [$column, $operator]) {
            if (!empty($filters[$key])) {
                $sql .= " AND {$column} {$operator} :{$key}";
                $params[$key] = $filters[$key];
            }
        }

        if (!empty($filters['trangThaiChatLuong'])) {
            $sql .= " AND l.trangThaiChatLuong = :trangThaiChatLuong";
            $params['trangThaiChatLuong'] = $filters['trangThaiChatLuong'];
        }

        if (!empty($filters['trangThai'])) {
            $sql .= " AND l.trangThai = :trangThai";
            $params['trangThai'] = $filters['trangThai'];
        }

        if (($filters['nguonLo'] ?? '') === 'CO_PHIEU_NHAP') {
            $sql .= " AND EXISTS (
                SELECT 1 FROM chi_tiet_phieu_nhap_kho ctpn
                WHERE ctpn.maLo = l.maLo
            )";
        } elseif (($filters['nguonLo'] ?? '') === 'CHUA_XAC_DINH') {
            $sql .= " AND NOT EXISTS (
                SELECT 1 FROM chi_tiet_phieu_nhap_kho ctpn
                WHERE ctpn.maLo = l.maLo
            )";
        }

        $sql .= "
            GROUP BY
                l.maLo, l.soLo, l.maSKU, m.tenHang, m.donViTinh,
                m.loaiHang, l.ngaySanXuat, l.ngayNhap, l.ngayHetHan,
                l.trangThaiChatLuong, l.trangThai
            ORDER BY l.ngayNhap DESC, l.maLo ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin chi tiết một lô hàng.
     */
    public function getById(string $maLo): ?array
    {
        $sql = "
            SELECT
                l.maLo,
                l.soLo,
                l.maSKU,
                m.tenHang,
                m.loaiHang,
                m.nhomHang,
                m.donViTinh,
                l.ngaySanXuat,
                l.ngayNhap,
                l.ngayHetHan,
                l.trangThaiChatLuong,
                l.trangThai,
                COALESCE(SUM(tk.soLuongThucTe), 0) AS soLuongTon,
                COALESCE(SUM(tk.soLuongGiuCho), 0) AS soLuongGiuCho,
                GROUP_CONCAT(
                    DISTINCT CONCAT(k.tenKho, ' - ', vt.maViTri)
                    ORDER BY k.tenKho
                    SEPARATOR ' | '
                ) AS viTriLuuTru,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM chi_tiet_phieu_nhap_kho ctpn
                        WHERE ctpn.maLo = l.maLo
                    ) THEN 'CO_PHIEU_NHAP'
                    ELSE 'CHUA_XAC_DINH'
                END AS nguonLo
            FROM lo_hang l
            INNER JOIN mat_hang m ON m.maSKU = l.maSKU
            LEFT JOIN ton_kho tk ON tk.maLo = l.maLo
            LEFT JOIN vi_tri_luu_kho vt ON vt.maViTri = tk.maViTri
            LEFT JOIN kho k ON k.maKho = vt.maKho
            WHERE l.maLo = :maLo
            GROUP BY
                l.maLo, l.soLo, l.maSKU, m.tenHang, m.loaiHang,
                m.nhomHang, m.donViTinh, l.ngaySanXuat, l.ngayNhap,
                l.ngayHetHan, l.trangThaiChatLuong, l.trangThai
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maLo' => $maLo]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }
}
