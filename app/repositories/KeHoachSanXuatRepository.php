<?php

namespace App\Repositories;

use App\Core\Database;
use App\Services\NhatKyService;
use PDO;
use Exception;

class KeHoachSanXuatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(array $filters = []): array
    {
        $sql = "SELECT
                    kh.*,
                    nv.hoTen AS tenNhanVienLap,
                    COALESCE(
                        GROUP_CONCAT(DISTINCT xsx.tenXuong ORDER BY xsx.tenXuong SEPARATOR ', '),
                        'Chưa xác định'
                    ) AS tenXuong,
                    COALESCE(SUM(ct.soLuongSanXuat), 0) AS tongSanXuat,
                    COALESCE(SUM(ct.soLuongDaGiaoLenh), 0) AS tongDaGiao,
                    COALESCE(SUM(ct.soLuongSanXuat - ct.soLuongDaGiaoLenh), 0) AS tongConLai,
                    COUNT(DISTINCT ct.id) AS soMatHang
                FROM ke_hoach_san_xuat kh
                LEFT JOIN nhan_vien nv ON nv.maNhanVien = kh.maNhanVienLap
                LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.maKeHoach = kh.maKeHoach
                LEFT JOIN xuong_san_xuat xsx
                    ON xsx.maXuong = COALESCE(ct.maXuong, kh.maXuong)
                WHERE 1=1";

        $params = [];

        if (!empty($filters['keyword'])) {
            $sql .= " AND (
                kh.maKeHoach LIKE :kw
                OR kh.ghiChu LIKE :kw2
                OR EXISTS (
                    SELECT 1
                    FROM xuong_san_xuat x
                    LEFT JOIN chi_tiet_ke_hoach_san_xuat c
                        ON c.maXuong = x.maXuong
                    WHERE (c.maKeHoach = kh.maKeHoach OR x.maXuong = kh.maXuong)
                      AND x.tenXuong LIKE :kw3
                )
            )";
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
            $sql .= " AND (
                kh.maXuong = :maXuong
                OR EXISTS (
                    SELECT 1 FROM chi_tiet_ke_hoach_san_xuat c
                    WHERE c.maKeHoach = kh.maKeHoach
                      AND c.maXuong = :maXuong2
                )
            )";
            $params['maXuong'] = $filters['maXuong'];
            $params['maXuong2'] = $filters['maXuong'];
        }

        $sql .= " GROUP BY kh.maKeHoach
                  ORDER BY kh.ngayLap DESC, kh.maKeHoach DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(string $maKeHoach): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT kh.*, nv.hoTen AS tenNhanVienLap
             FROM ke_hoach_san_xuat kh
             LEFT JOIN nhan_vien nv ON nv.maNhanVien = kh.maNhanVienLap
             WHERE kh.maKeHoach = :maKeHoach
             LIMIT 1"
        );
        $stmt->execute(['maKeHoach' => $maKeHoach]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT ct.id, ct.maSKU, m.tenHang, m.donViTinh,
                    ct.soLuongSanXuat, ct.soLuongDaGiaoLenh,
                    ct.soLuongSanXuat - ct.soLuongDaGiaoLenh AS soLuongConLai,
                    ct.maXuong, xsx.tenXuong
             FROM chi_tiet_ke_hoach_san_xuat ct
             JOIN mat_hang m ON m.maSKU = ct.maSKU
             LEFT JOIN xuong_san_xuat xsx
                ON xsx.maXuong = COALESCE(ct.maXuong, :maXuong)
             WHERE ct.maKeHoach = :maKeHoach
             ORDER BY ct.id"
        );
        $stmt->execute([
            'maXuong' => $plan['maXuong'],
            'maKeHoach' => $maKeHoach
        ]);
        $plan['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            "SELECT pb.id, pb.soLuongPhanBo, pb.idChiTietDonHang,
                    dh.maDonHang, dh.ngayGiaoDuKien,
                    ctdh.maSKU, m.tenHang
             FROM phan_bo_ke_hoach_don_hang pb
             JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.id = pb.idChiTietKeHoach
             JOIN chi_tiet_don_hang ctdh ON ctdh.id = pb.idChiTietDonHang
             JOIN don_hang dh ON dh.maDonHang = ctdh.maDonHang
             JOIN mat_hang m ON m.maSKU = ctdh.maSKU
             WHERE ct.maKeHoach = :maKeHoach
             ORDER BY dh.maDonHang, ctdh.maSKU"
        );
        $stmt->execute(['maKeHoach' => $maKeHoach]);
        $plan['allocations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            "SELECT nc.maNVL, mh.tenHang, mh.donViTinh, nc.soLuongCan
             FROM nhu_cau_nvl nc
             JOIN mat_hang mh ON mh.maSKU = nc.maNVL
             WHERE nc.maKeHoach = :maKeHoach
             ORDER BY nc.maNVL"
        );
        $stmt->execute(['maKeHoach' => $maKeHoach]);
        $plan['materials'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $plan;
    }

    public function getAllWorkshops(): array
    {
        return $this->db->query(
            "SELECT maXuong, tenXuong, viTri
             FROM xuong_san_xuat
             WHERE trangThai = 'HOAT_DONG'
             ORDER BY maXuong"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Đơn hàng đang chờ sản xuất và số lượng chưa được phân bổ.
     */

    /**
     * Đơn hàng đang chờ sản xuất và số lượng chưa được phân bổ.
     */
    public function getAvailableOrderLines(): array
    {
        $sql = "SELECT
                dh.maDonHang,
                dh.ngayDat,
                dh.ngayGiaoDuKien,
                kh.tenKhachHang,
                ctdh.id AS idChiTietDonHang,
                ctdh.maSKU,
                mh.tenHang,
                mh.donViTinh,
                ctdh.soLuong,
                COALESCE(pb.daPhanBo, 0) AS daPhanBo,
                ctdh.soLuong - COALESCE(pb.daPhanBo, 0) AS soLuongConLai
            FROM don_hang dh
            LEFT JOIN khach_hang kh
                ON kh.maKhachHang = dh.maKhachHang
            JOIN chi_tiet_don_hang ctdh
                ON ctdh.maDonHang = dh.maDonHang
            JOIN mat_hang mh
                ON mh.maSKU = ctdh.maSKU
            LEFT JOIN (
                SELECT idChiTietDonHang, SUM(soLuongPhanBo) AS daPhanBo
                FROM phan_bo_ke_hoach_don_hang
                GROUP BY idChiTietDonHang
            ) pb ON pb.idChiTietDonHang = ctdh.id
            WHERE dh.trangThai = 'CHO_SAN_XUAT'
              AND ctdh.soLuong > COALESCE(pb.daPhanBo, 0)
            ORDER BY dh.ngayGiaoDuKien, dh.maDonHang, ctdh.maSKU";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }


    public function generateMaKeHoach(): string
    {
        $prefix = 'KHSX-' . date('ym') . '-';

        $stmt = $this->db->prepare(
            "SELECT maKeHoach
             FROM ke_hoach_san_xuat
             WHERE maKeHoach LIKE :prefix
             ORDER BY maKeHoach DESC
             LIMIT 1"
        );
        $stmt->execute(['prefix' => $prefix . '%']);
        $last = $stmt->fetchColumn();

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Tạo kế hoạch từ các đơn hàng đã chọn.
     * $workshopsBySku có dạng: ['SP001' => 'XUONG01']
     */
    public function createFromOrders(
        array $data,
        array $orderCodes,
        array $workshopsBySku,
        string $maNhanVien,
        ?string $maTaiKhoan = null
    ): string {
        $orderCodes = array_values(array_unique(array_filter(array_map(
            'trim',
            $orderCodes
        ))));

        if (!$orderCodes) {
            throw new Exception('Vui lòng chọn ít nhất một đơn hàng.');
        }

        $hasOuterTx = $this->db->inTransaction();

        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $placeholders = implode(',', array_fill(0, count($orderCodes), '?'));

            // Khóa các dòng đơn hàng trong lúc kiểm tra và phân bổ.
            $sql = "SELECT ctdh.id, ctdh.maDonHang, ctdh.maSKU,
                           ctdh.soLuong,
                           ctdh.soLuong - COALESCE((
                               SELECT SUM(pb.soLuongPhanBo)
                               FROM phan_bo_ke_hoach_don_hang pb
                               WHERE pb.idChiTietDonHang = ctdh.id
                           ), 0) AS soLuongConLai
                    FROM chi_tiet_don_hang ctdh
                    JOIN don_hang dh ON dh.maDonHang = ctdh.maDonHang
                    WHERE dh.trangThai = 'CHO_SAN_XUAT'
                      AND ctdh.maDonHang IN ($placeholders)
                    ORDER BY ctdh.maSKU, ctdh.maDonHang
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($orderCodes);
            $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$lines) {
                throw new Exception('Không tìm thấy dòng sản phẩm hợp lệ trong các đơn hàng đã chọn.');
            }

            $itemsBySku = [];
            foreach ($lines as $line) {
                $remaining = (float) $line['soLuongConLai'];

                if ($remaining <= 0) {
                    continue;
                }

                $sku = $line['maSKU'];

                if (empty($workshopsBySku[$sku])) {
                    throw new Exception("Chưa chọn xưởng sản xuất cho sản phẩm {$sku}.");
                }

                if (!isset($itemsBySku[$sku])) {
                    $itemsBySku[$sku] = [
                        'maSKU' => $sku,
                        'maXuong' => trim($workshopsBySku[$sku]),
                        'soLuongSanXuat' => 0,
                        'allocations' => []
                    ];
                }

                if ($itemsBySku[$sku]['maXuong'] !== trim($workshopsBySku[$sku])) {
                    throw new Exception("Sản phẩm {$sku} đang được gán nhiều xưởng khác nhau.");
                }

                $itemsBySku[$sku]['soLuongSanXuat'] += $remaining;
                $itemsBySku[$sku]['allocations'][] = [
                    'idChiTietDonHang' => (int) $line['id'],
                    'soLuongPhanBo' => $remaining
                ];
            }

            if (!$itemsBySku) {
                throw new Exception('Các đơn hàng đã chọn không còn số lượng có thể lập kế hoạch.');
            }

            // Kiểm tra các xưởng được chọn đang hoạt động.
            $workshopCodes = array_values(array_unique(array_map(
                fn($item) => $item['maXuong'],
                $itemsBySku
            )));
            $wsMarks = implode(',', array_fill(0, count($workshopCodes), '?'));

            $wsStmt = $this->db->prepare(
                "SELECT maXuong FROM xuong_san_xuat
                 WHERE trangThai = 'HOAT_DONG'
                   AND maXuong IN ($wsMarks)"
            );
            $wsStmt->execute($workshopCodes);
            $validWorkshops = $wsStmt->fetchAll(PDO::FETCH_COLUMN);

            if (count($validWorkshops) !== count($workshopCodes)) {
                throw new Exception('Có xưởng không tồn tại hoặc không còn hoạt động.');
            }

            // Kiểm tra BOM và tính tổng nhu cầu nguyên vật liệu.
            $materialNeeds = [];

            $bomStmt = $this->db->prepare(
                "SELECT maNVL, soLuongDinhMuc
                 FROM dinh_muc_nvl
                 WHERE maThanhPham = :sku
                   AND trangThai = 'HOAT_DONG'"
            );

            foreach ($itemsBySku as $sku => $item) {
                $bomStmt->execute(['sku' => $sku]);
                $bomRows = $bomStmt->fetchAll(PDO::FETCH_ASSOC);

                if (!$bomRows) {
                    throw new Exception("Sản phẩm {$sku} chưa có định mức nguyên vật liệu đang hoạt động.");
                }

                foreach ($bomRows as $bom) {
                    $nvl = $bom['maNVL'];
                    $need = (float) $bom['soLuongDinhMuc'] * $item['soLuongSanXuat'];
                    $materialNeeds[$nvl] = ($materialNeeds[$nvl] ?? 0) + $need;
                }
            }

            $maKeHoach = $this->generateMaKeHoach();

            // Header không còn gắn một xưởng cố định.
            $stmt = $this->db->prepare(
                "INSERT INTO ke_hoach_san_xuat
                    (maKeHoach, maNhanVienLap, maXuong, ngayLap,
                     ngayBatDau, ngayHoanThanh, trangThai, ghiChu)
                 VALUES
                    (:maKeHoach, :maNhanVienLap, NULL, NOW(),
                     :ngayBatDau, :ngayHoanThanh, 'CHO_DUYET', :ghiChu)"
            );
            $stmt->execute([
                'maKeHoach' => $maKeHoach,
                'maNhanVienLap' => $maNhanVien,
                'ngayBatDau' => $data['ngayBatDau'],
                'ngayHoanThanh' => $data['ngayHoanThanh'],
                'ghiChu' => $data['ghiChu'] ?? ''
            ]);

            $insertDetail = $this->db->prepare(
                "INSERT INTO chi_tiet_ke_hoach_san_xuat
                    (maKeHoach, maSKU, maXuong, soLuongSanXuat, soLuongDaGiaoLenh)
                 VALUES
                    (:maKeHoach, :maSKU, :maXuong, :soLuongSanXuat, 0)"
            );

            $insertAllocation = $this->db->prepare(
                "INSERT INTO phan_bo_ke_hoach_don_hang
                    (idChiTietKeHoach, idChiTietDonHang, soLuongPhanBo)
                 VALUES (:idChiTietKeHoach, :idChiTietDonHang, :soLuongPhanBo)"
            );

            foreach ($itemsBySku as $item) {
                $insertDetail->execute([
                    'maKeHoach' => $maKeHoach,
                    'maSKU' => $item['maSKU'],
                    'maXuong' => $item['maXuong'],
                    'soLuongSanXuat' => $item['soLuongSanXuat']
                ]);

                $detailId = (int) $this->db->lastInsertId();

                foreach ($item['allocations'] as $allocation) {
                    $insertAllocation->execute([
                        'idChiTietKeHoach' => $detailId,
                        'idChiTietDonHang' => $allocation['idChiTietDonHang'],
                        'soLuongPhanBo' => $allocation['soLuongPhanBo']
                    ]);
                }
            }

            $insertMaterial = $this->db->prepare(
                "INSERT INTO nhu_cau_nvl (maKeHoach, maNVL, soLuongCan)
                 VALUES (:maKeHoach, :maNVL, :soLuongCan)"
            );

            foreach ($materialNeeds as $maNVL => $quantity) {
                $insertMaterial->execute([
                    'maKeHoach' => $maKeHoach,
                    'maNVL' => $maNVL,
                    'soLuongCan' => $quantity
                ]);
            }

            NhatKyService::ghi(
                $maTaiKhoan,
                'ke-hoach-san-xuat',
                'TAO_MOI',
                "Tạo kế hoạch sản xuất {$maKeHoach} từ các đơn hàng được chọn.",
                null,
                [
                    'orders' => $orderCodes,
                    'items' => $itemsBySku,
                    'materials' => $materialNeeds
                ]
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
