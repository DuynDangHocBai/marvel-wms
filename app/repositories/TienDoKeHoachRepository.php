<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Tra cứu tiến độ kế hoạch sản xuất (UC 2.5.1 - Chỉ đọc).
 */
class TienDoKeHoachRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Danh sách xưởng sản xuất cho bộ lọc.
     */
    public function getWorkshops(): array
    {
        return $this->db->query(
            "SELECT maXuong, tenXuong FROM xuong_san_xuat ORDER BY maXuong ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tra cứu danh sách kế hoạch sản xuất kèm SL kế hoạch, SL đã thực hiện & tỷ lệ tiến độ (%).
     */
    public function search(array $filters = []): array
    {
        $sql = "SELECT
                    kh.maKeHoach,
                    kh.ngayLap,
                    kh.ngayBatDau,
                    kh.ngayHoanThanh,
                    kh.trangThai AS trangThaiGoc,
                    kh.ghiChu,
                    nv.hoTen AS tenNguoiLap,
                    COALESCE(
                        NULLIF(GROUP_CONCAT(DISTINCT xsx.tenXuong ORDER BY xsx.tenXuong SEPARATOR ', '), ''),
                        xsx_main.tenXuong,
                        'Chưa xác định'
                    ) AS tenXuong,
                    COALESCE(SUM(ct.soLuongSanXuat), 0) AS slKeHoach,
                    COALESCE(SUM(ct.soLuongDaGiaoLenh), 0) AS slDaGiaoLenh,
                    COALESCE((
                        SELECT SUM(lsx_done.slThucHien)
                        FROM (
                            SELECT
                                COALESCE(lk.maKeHoach, l.maKeHoach) AS planCode,
                                COALESCE(lk.soLuongPhanBo, ctl.soLuongGiao, 0) AS slThucHien
                            FROM lenh_san_xuat l
                            LEFT JOIN lenh_san_xuat_ke_hoach lk ON lk.maLenhSX = l.maLenhSX
                            LEFT JOIN chi_tiet_lenh_san_xuat ctl ON ctl.maLenhSX = l.maLenhSX AND lk.id IS NULL
                            WHERE l.trangThai = 'HOAN_THANH'
                        ) lsx_done
                        WHERE lsx_done.planCode = kh.maKeHoach
                    ), 0) AS slDaThucHien
                FROM ke_hoach_san_xuat kh
                LEFT JOIN nhan_vien nv ON nv.maNhanVien = kh.maNhanVienLap
                LEFT JOIN xuong_san_xuat xsx_main ON xsx_main.maXuong = kh.maXuong
                LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.maKeHoach = kh.maKeHoach
                LEFT JOIN xuong_san_xuat xsx ON xsx.maXuong = ct.maXuong
                WHERE 1=1";

        $params = [];

        if (!empty($filters['maKeHoach'])) {
            $sql .= " AND kh.maKeHoach LIKE :maKeHoach";
            $params['maKeHoach'] = '%' . trim((string)$filters['maKeHoach']) . '%';
        }
        if (!empty($filters['maXuong'])) {
            $sql .= " AND (kh.maXuong = :maXuong1 OR EXISTS (
                SELECT 1 FROM chi_tiet_ke_hoach_san_xuat ct2
                WHERE ct2.maKeHoach = kh.maKeHoach AND ct2.maXuong = :maXuong2
            ))";
            $params['maXuong1'] = $filters['maXuong'];
            $params['maXuong2'] = $filters['maXuong'];
        }
        if (!empty($filters['tuNgay'])) {
            $sql .= " AND kh.ngayHoanThanh >= :tuNgay";
            $params['tuNgay'] = $filters['tuNgay'];
        }
        if (!empty($filters['denNgay'])) {
            $sql .= " AND kh.ngayBatDau <= :denNgay";
            $params['denNgay'] = $filters['denNgay'];
        }

        $sql .= " GROUP BY kh.maKeHoach, kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh,
                           kh.trangThai, kh.ghiChu, nv.hoTen, xsx_main.tenXuong
                  ORDER BY kh.ngayLap DESC, kh.maKeHoach DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $statusFilter = trim((string)($filters['trangThai'] ?? ''));
        $result = [];

        foreach ($rows as $row) {
            $progress = self::computeProgress((float)$row['slKeHoach'], (float)$row['slDaThucHien']);
            $status = self::resolveProgressStatus((string)$row['trangThaiGoc'], $progress);
            $row['progress'] = $progress;
            $row['trangThaiTienDo'] = $status;

            if ($statusFilter !== '' && $status['code'] !== $statusFilter) {
                continue;
            }
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Chi tiết kế hoạch và tiến độ theo từng SKU + lệnh sản xuất liên quan.
     */
    public function findDetail(string $maKeHoach): ?array
    {
        $sql = "SELECT
                    kh.maKeHoach,
                    kh.ngayLap,
                    kh.ngayBatDau,
                    kh.ngayHoanThanh,
                    kh.trangThai AS trangThaiGoc,
                    kh.ghiChu,
                    nv.hoTen AS tenNguoiLap,
                    COALESCE(
                        NULLIF(GROUP_CONCAT(DISTINCT xsx.tenXuong ORDER BY xsx.tenXuong SEPARATOR ', '), ''),
                        xsx_main.tenXuong,
                        'Chưa xác định'
                    ) AS tenXuong
                FROM ke_hoach_san_xuat kh
                LEFT JOIN nhan_vien nv ON nv.maNhanVien = kh.maNhanVienLap
                LEFT JOIN xuong_san_xuat xsx_main ON xsx_main.maXuong = kh.maXuong
                LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.maKeHoach = kh.maKeHoach
                LEFT JOIN xuong_san_xuat xsx ON xsx.maXuong = ct.maXuong
                WHERE kh.maKeHoach = :ma
                GROUP BY kh.maKeHoach, kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh,
                         kh.trangThai, kh.ghiChu, nv.hoTen, xsx_main.tenXuong
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ma' => $maKeHoach]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            return null;
        }

        $itemSql = "SELECT
                        ct.id,
                        ct.maSKU,
                        mh.tenHang,
                        mh.donViTinh,
                        xsx.tenXuong,
                        ct.soLuongSanXuat AS slKeHoach,
                        ct.soLuongDaGiaoLenh AS slDaGiaoLenh,
                        COALESCE((
                            SELECT SUM(COALESCE(lk.soLuongPhanBo, ctl.soLuongGiao, 0))
                            FROM lenh_san_xuat l
                            LEFT JOIN lenh_san_xuat_ke_hoach lk ON lk.maLenhSX = l.maLenhSX AND lk.maSKU = ct.maSKU AND lk.maKeHoach = ct.maKeHoach
                            LEFT JOIN chi_tiet_lenh_san_xuat ctl ON ctl.maLenhSX = l.maLenhSX AND ctl.maSKU = ct.maSKU AND lk.id IS NULL AND l.maKeHoach = ct.maKeHoach
                            WHERE l.trangThai = 'HOAN_THANH'
                              AND (lk.id IS NOT NULL OR ctl.id IS NOT NULL)
                        ), 0) AS slDaThucHien
                    FROM chi_tiet_ke_hoach_san_xuat ct
                    JOIN mat_hang mh ON mh.maSKU = ct.maSKU
                    LEFT JOIN xuong_san_xuat xsx ON xsx.maXuong = ct.maXuong
                    WHERE ct.maKeHoach = :ma
                    ORDER BY ct.id ASC";
        $iStmt = $this->db->prepare($itemSql);
        $iStmt->execute(['ma' => $maKeHoach]);
        $items = $iStmt->fetchAll(PDO::FETCH_ASSOC);

        $totalPlan = 0.0;
        $totalDone = 0.0;
        foreach ($items as &$it) {
            $slKH = (float)$it['slKeHoach'];
            $slTH = (float)$it['slDaThucHien'];
            $totalPlan += $slKH;
            $totalDone += $slTH;
            $it['progress'] = self::computeProgress($slKH, $slTH);
        }
        unset($it);

        $orderSql = "SELECT DISTINCT
                        l.maLenhSX,
                        l.maXuong,
                        xsx.tenXuong,
                        l.ngayBatDau,
                        l.ngayHoanThanh,
                        l.trangThai,
                        COALESCE(lk.soLuongPhanBo, (SELECT SUM(ctl.soLuongGiao) FROM chi_tiet_lenh_san_xuat ctl WHERE ctl.maLenhSX = l.maLenhSX), 0) AS soLuongLenh
                     FROM lenh_san_xuat l
                     LEFT JOIN lenh_san_xuat_ke_hoach lk ON lk.maLenhSX = l.maLenhSX AND lk.maKeHoach = :ma1
                     LEFT JOIN xuong_san_xuat xsx ON xsx.maXuong = l.maXuong
                     WHERE l.maKeHoach = :ma2 OR lk.maKeHoach = :ma3
                     ORDER BY l.ngayLap DESC, l.maLenhSX DESC";
        $oStmt = $this->db->prepare($orderSql);
        $oStmt->execute(['ma1' => $maKeHoach, 'ma2' => $maKeHoach, 'ma3' => $maKeHoach]);
        $orders = $oStmt->fetchAll(PDO::FETCH_ASSOC);

        $progress = self::computeProgress($totalPlan, $totalDone);
        $plan['slKeHoach'] = $totalPlan;
        $plan['slDaThucHien'] = $totalDone;
        $plan['progress'] = $progress;
        $plan['trangThaiTienDo'] = self::resolveProgressStatus((string)$plan['trangThaiGoc'], $progress);
        $plan['items'] = $items;
        $plan['orders'] = $orders;

        return $plan;
    }

    /**
     * Tính toán tỷ lệ tiến độ (%) kèm xử lý AF 8.1 và AF 9.1.
     *
     * @return array{state: string, percent: float|null, message: string}
     */
    public static function computeProgress(float $slKeHoach, float $slDaThucHien): array
    {
        if ($slKeHoach <= 0.000001) {
            return [
                'state'   => 'ZERO_PLAN', // AF 9.1
                'percent' => null,
                'message' => 'Không thể tính tỷ lệ tiến độ do số lượng kế hoạch bằng 0.',
            ];
        }

        if ($slDaThucHien <= 0.000001) {
            return [
                'state'   => 'NO_EXECUTION', // AF 8.1
                'percent' => 0.0,
                'message' => 'Chưa có dữ liệu thực hiện để tính tiến độ.',
            ];
        }

        $pct = min(100.0, round(($slDaThucHien / $slKeHoach) * 100, 2));
        return [
            'state'   => 'OK',
            'percent' => $pct,
            'message' => '',
        ];
    }

    /**
     * Ánh xạ trạng thái tiến độ kế hoạch.
     *
     * @return array{code: string, label: string, badge: string}
     */
    public static function resolveProgressStatus(string $rawStatus, array $progress): array
    {
        if (in_array($rawStatus, ['TU_CHOI', 'DA_HUY'], true)) {
            return ['code' => 'TAM_DUNG_HUY', 'label' => 'Tạm dừng / Hủy', 'badge' => 'bg-danger'];
        }
        if ($rawStatus === 'CHO_DUYET') {
            return ['code' => 'MOI_TAO', 'label' => 'Mới tạo', 'badge' => 'bg-warning text-dark'];
        }
        if ($progress['state'] === 'OK' && (float)($progress['percent'] ?? 0) >= 100.0) {
            return ['code' => 'HOAN_THANH', 'label' => 'Hoàn thành', 'badge' => 'bg-success'];
        }
        return ['code' => 'DANG_THUC_HIEN', 'label' => 'Đang thực hiện', 'badge' => 'bg-info text-dark'];
    }
}
