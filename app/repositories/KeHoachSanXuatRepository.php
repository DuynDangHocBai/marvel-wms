<?php

namespace App\Repositories;

use App\Core\Database;
use App\Services\NhatKyService;
use PDO;
use Exception;

/**
 * Repository quản lý Kế hoạch sản xuất bánh kẹo (KeHoachSanXuatRepository)
 */
class KeHoachSanXuatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lấy danh sách kế hoạch sản xuất kèm tổng sản lượng và tiến độ giao lệnh.
     */
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT kh.maKeHoach, kh.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       kh.maXuong, xsx.tenXuong,
                       kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu,
                       COALESCE(SUM(ct.soLuongSanXuat), 0) AS tongSanXuat,
                       COALESCE(SUM(ct.soLuongDaGiaoLenh), 0) AS tongDaGiao,
                       COALESCE(SUM(ct.soLuongSanXuat - ct.soLuongDaGiaoLenh), 0) AS tongConLai,
                       COUNT(ct.id) AS soMatHang
                FROM ke_hoach_san_xuat kh
                LEFT JOIN xuong_san_xuat xsx ON kh.maXuong = xsx.maXuong
                LEFT JOIN nhan_vien nv ON kh.maNhanVienLap = nv.maNhanVien
                LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON kh.maKeHoach = ct.maKeHoach
                WHERE 1=1";

        $params = [];

        if (!empty($filters['keyword'])) {
            $sql .= " AND (kh.maKeHoach LIKE :kw OR xsx.tenXuong LIKE :kw2 OR kh.ghiChu LIKE :kw3)";
            $kw = '%' . trim($filters['keyword']) . '%';
            $params['kw'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
        }

        if (!empty($filters['trangThai'])) {
            $sql .= " AND kh.trangThai = :trangThai";
            $params['trangThai'] = $filters['trangThai'];
        }

        if (!empty($filters['maXuong'])) {
            $sql .= " AND kh.maXuong = :maXuong";
            $params['maXuong'] = $filters['maXuong'];
        }

        $sql .= " GROUP BY kh.maKeHoach, kh.maNhanVienLap, nv.hoTen, kh.maXuong, xsx.tenXuong,
                           kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu
                  ORDER BY kh.ngayLap DESC, kh.maKeHoach DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin chi tiết một kế hoạch sản xuất kèm danh sách mặt hàng thành phẩm.
     */
    public function getById(string $maKeHoach): ?array
    {
        $sql = "SELECT kh.maKeHoach, kh.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       kh.maXuong, xsx.tenXuong, xsx.viTri AS viTriXuong,
                       kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu
                FROM ke_hoach_san_xuat kh
                LEFT JOIN xuong_san_xuat xsx ON kh.maXuong = xsx.maXuong
                LEFT JOIN nhan_vien nv ON kh.maNhanVienLap = nv.maNhanVien
                WHERE kh.maKeHoach = :maKeHoach
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maKeHoach' => $maKeHoach]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            return null;
        }

        $detailSql = "SELECT ct.id, ct.maKeHoach, ct.maSKU, m.tenHang, m.donViTinh, m.quyCachDongGoi,
                             ct.soLuongSanXuat, ct.soLuongDaGiaoLenh,
                             (ct.soLuongSanXuat - ct.soLuongDaGiaoLenh) AS soLuongConLai
                      FROM chi_tiet_ke_hoach_san_xuat ct
                      JOIN mat_hang m ON ct.maSKU = m.maSKU
                      WHERE ct.maKeHoach = :maKeHoach
                      ORDER BY ct.id ASC";

        $dStmt = $this->db->prepare($detailSql);
        $dStmt->execute(['maKeHoach' => $maKeHoach]);
        $plan['items'] = $dStmt->fetchAll(PDO::FETCH_ASSOC);

        return $plan;
    }

    /**
     * Danh sách xưởng sản xuất đang hoạt động.
     */
    public function getAllWorkshops(): array
    {
        $sql = "SELECT maXuong, tenXuong, viTri FROM xuong_san_xuat WHERE trangThai = 'HOAT_DONG' ORDER BY maXuong ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách mặt hàng thành phẩm bánh kẹo (THANH_PHAM).
     */
    public function getAllFinishedGoods(): array
    {
        $sql = "SELECT maSKU, tenHang, donViTinh, quyCachDongGoi, giaBan 
                FROM mat_hang 
                WHERE loaiHang = 'THANH_PHAM' AND trangThai = 'DANG_KINH_DOANH'
                ORDER BY maSKU ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tự động sinh mã kế hoạch sản xuất: KHSX-YYMM-NNNN
     */
    public function generateMaKeHoach(): string
    {
        $prefix = 'KHSX-' . date('ym') . '-';
        $sql = "SELECT maKeHoach FROM ke_hoach_san_xuat WHERE maKeHoach LIKE :prefix ORDER BY maKeHoach DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $seq = (int) end($parts);
            $nextSeq = $seq + 1;
        } else {
            // Kiểm tra mã định dạng cũ KHSXNNN
            $oldPrefix = 'KHSX';
            $oStmt = $this->db->query("SELECT maKeHoach FROM ke_hoach_san_xuat ORDER BY maKeHoach DESC LIMIT 1");
            $oldLast = $oStmt->fetchColumn();
            if ($oldLast && preg_match('/^KHSX(\d+)$/', $oldLast, $matches)) {
                $nextSeq = ((int)$matches[1]) + 1;
            } else {
                $nextSeq = 1;
            }
        }

        return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Lưu kế hoạch sản xuất mới và các dòng chi tiết vào CSDL.
     */
    public function create(array $data, array $items, string $maNhanVien, ?string $maTaiKhoan = null): string
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $maKeHoach = $this->generateMaKeHoach();
            $trangThai = $data['trangThai'] ?? 'CHO_DUYET';

            // 1. Thêm bản ghi header
            $insertHeaderSql = "INSERT INTO ke_hoach_san_xuat 
                                (maKeHoach, maNhanVienLap, maXuong, ngayLap, ngayBatDau, ngayHoanThanh, trangThai, ghiChu)
                                VALUES 
                                (:maKeHoach, :maNhanVienLap, :maXuong, NOW(), :ngayBatDau, :ngayHoanThanh, :trangThai, :ghiChu)";
            $stmtHeader = $this->db->prepare($insertHeaderSql);
            $stmtHeader->execute([
                'maKeHoach'      => $maKeHoach,
                'maNhanVienLap'  => $maNhanVien,
                'maXuong'        => $data['maXuong'],
                'ngayBatDau'     => $data['ngayBatDau'],
                'ngayHoanThanh'  => $data['ngayHoanThanh'],
                'trangThai'      => $trangThai,
                'ghiChu'         => $data['ghiChu'] ?? '',
            ]);

            // 2. Thêm các dòng chi tiết thành phẩm
            $insertDetailSql = "INSERT INTO chi_tiet_ke_hoach_san_xuat 
                                (maKeHoach, maSKU, soLuongSanXuat, soLuongDaGiaoLenh)
                                VALUES 
                                (:maKeHoach, :maSKU, :soLuongSanXuat, 0.000)";
            $stmtDetail = $this->db->prepare($insertDetailSql);

            foreach ($items as $item) {
                $stmtDetail->execute([
                    'maKeHoach'       => $maKeHoach,
                    'maSKU'           => $item['maSKU'],
                    'soLuongSanXuat'  => $item['soLuongSanXuat'],
                ]);
            }

            // 3. Ghi nhật ký hệ thống
            NhatKyService::ghi(
                $maTaiKhoan,
                'ke-hoach-san-xuat',
                'TAO_MOI',
                "Tạo kế hoạch sản xuất {$maKeHoach} cho xưởng {$data['maXuong']}.",
                null,
                ['data' => $data, 'items' => $items]
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $maKeHoach;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

