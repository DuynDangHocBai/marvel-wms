<?php

namespace App\Repositories;

use App\Core\Database;
use App\Services\NhatKyService;
use PDO;
use Exception;

/**
 * Repository quản lý Kế hoạch sản xuất & Lệnh sản xuất bánh kẹo (Prompt 4 - LKH).
 */
class LenhSanXuatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lấy danh sách kế hoạch sản xuất đã được BGD duyệt (BR-01) còn số lượng chưa giao lệnh.
     */
    public function getApprovedPlans(): array
    {
        $sql = "SELECT kh.maKeHoach, kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.maXuong,
                       xsx.tenXuong, kh.ghiChu,
                       SUM(ct.soLuongSanXuat) AS tongSanXuat,
                       SUM(ct.soLuongDaGiaoLenh) AS tongDaGiao,
                       SUM(ct.soLuongSanXuat - ct.soLuongDaGiaoLenh) AS tongConLai
                FROM ke_hoach_san_xuat kh
                JOIN chi_tiet_ke_hoach_san_xuat ct ON kh.maKeHoach = ct.maKeHoach
                LEFT JOIN xuong_san_xuat xsx ON kh.maXuong = xsx.maXuong
                WHERE kh.trangThai = 'DA_DUYET'
                GROUP BY kh.maKeHoach, kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.maXuong, xsx.tenXuong, kh.ghiChu
                HAVING tongConLai > 0
                ORDER BY kh.ngayLap DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy chi tiết kế hoạch sản xuất kèm từng dòng thành phẩm và số còn lại.
     */
    public function getPlanDetail(string $maKeHoach): ?array
    {
        $sql = "SELECT kh.maKeHoach, kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.maXuong,
                       xsx.tenXuong, kh.trangThai, kh.ghiChu
                FROM ke_hoach_san_xuat kh
                LEFT JOIN xuong_san_xuat xsx ON kh.maXuong = xsx.maXuong
                WHERE kh.maKeHoach = :maKeHoach
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maKeHoach' => $maKeHoach]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            return null;
        }

        $detailSql = "SELECT ct.id, ct.maKeHoach, ct.maSKU, m.tenHang, m.donViTinh,
                             ct.soLuongSanXuat, ct.soLuongDaGiaoLenh,
                             (ct.soLuongSanXuat - ct.soLuongDaGiaoLenh) AS soLuongConLai
                      FROM chi_tiet_ke_hoach_san_xuat ct
                      JOIN mat_hang m ON ct.maSKU = m.maSKU
                      WHERE ct.maKeHoach = :maKeHoach
                      ORDER BY ct.id ASC";

        $dStmt = $this->db->prepare($detailSql);
        $dStmt->execute(['maKeHoach' => $maKeHoach]);
        $details = $dStmt->fetchAll(PDO::FETCH_ASSOC);
        $plan['chiTiet'] = $details;
        $plan['items'] = $details;

        return $plan;
    }

    /**
     * Danh sách các xưởng sản xuất đang hoạt động (kèm thành phẩm 1-1 và kho NVL).
     */
    public function getXuongList(): array
    {
        $sql = "SELECT x.maXuong, x.tenXuong, x.maSKU, x.viTri, x.congSuat, x.maKhoNVL,
                       k.tenKho AS tenKhoNVL, m.tenHang AS tenThanhPham
                FROM xuong_san_xuat x
                LEFT JOIN kho k ON x.maKhoNVL = k.maKho
                LEFT JOIN mat_hang m ON x.maSKU = m.maSKU
                WHERE x.trangThai = 'HOAT_DONG'
                ORDER BY x.maXuong ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy xưởng chuyên trách 1-1 cho một mã thành phẩm.
     */
    public function getDedicatedWorkshopForSku(string $maSKU): ?array
    {
        $sql = "SELECT x.maXuong, x.tenXuong, x.maSKU, x.maKhoNVL, k.tenKho AS tenKhoNVL
                FROM xuong_san_xuat x
                LEFT JOIN kho k ON x.maKhoNVL = k.maKho
                WHERE x.maSKU = :maSKU AND x.trangThai = 'HOAT_DONG'
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maSKU' => $maSKU]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Danh sách kho nguyên vật liệu / bao bì đang hoạt động.
     */
    public function getKhoNVLList(): array
    {
        $sql = "SELECT maKho, tenKho, loaiKho
                FROM kho
                WHERE loaiKho IN ('KHO_NVL', 'KHO_BAO_BI')
                  AND trangThai = 'HOAT_DONG'
                ORDER BY CASE WHEN loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END, maKho ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Gom nhóm sản lượng còn lại theo mã thành phẩm (GROUP BY maSKU) từ nhiều KHSX đã duyệt.
     */
    public function getGroupedPlanItems(array $maKeHoachList): array
    {
        $maKeHoachList = array_values(array_unique(array_filter(array_map('trim', $maKeHoachList))));
        if (empty($maKeHoachList)) {
            return [
                'plans' => [],
                'groupedItems' => [],
            ];
        }

        $placeholders = implode(',', array_fill(0, count($maKeHoachList), '?'));

        $planSql = "SELECT kh.maKeHoach, kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh,
                           kh.trangThai, kh.ghiChu
                    FROM ke_hoach_san_xuat kh
                    WHERE kh.maKeHoach IN ({$placeholders})
                    ORDER BY kh.ngayHoanThanh ASC, kh.ngayLap ASC, kh.maKeHoach ASC";
        $pStmt = $this->db->prepare($planSql);
        $pStmt->execute($maKeHoachList);
        $plans = $pStmt->fetchAll(PDO::FETCH_ASSOC);

        $detailSql = "SELECT ct.id, ct.maKeHoach, kh.ngayHoanThanh, kh.ngayBatDau,
                             ct.maSKU, m.tenHang, m.donViTinh,
                             ct.soLuongSanXuat, ct.soLuongDaGiaoLenh,
                             (ct.soLuongSanXuat - ct.soLuongDaGiaoLenh) AS soLuongConLai,
                             xsx.maXuong, xsx.tenXuong, xsx.maKhoNVL, k.tenKho AS tenKhoNVL
                      FROM chi_tiet_ke_hoach_san_xuat ct
                      JOIN ke_hoach_san_xuat kh ON ct.maKeHoach = kh.maKeHoach
                      JOIN mat_hang m ON ct.maSKU = m.maSKU
                      LEFT JOIN xuong_san_xuat xsx ON xsx.maSKU = ct.maSKU AND xsx.trangThai = 'HOAT_DONG'
                      LEFT JOIN kho k ON xsx.maKhoNVL = k.maKho
                      WHERE ct.maKeHoach IN ({$placeholders})
                      ORDER BY ct.maSKU ASC, kh.ngayHoanThanh ASC, kh.ngayLap ASC, ct.maKeHoach ASC";
        $dStmt = $this->db->prepare($detailSql);
        $dStmt->execute($maKeHoachList);
        $rows = $dStmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $sku = $row['maSKU'];
            $sx = (float)$row['soLuongSanXuat'];
            $daGiao = (float)$row['soLuongDaGiaoLenh'];
            $conLai = max(0.0, (float)$row['soLuongConLai']);

            if (!isset($grouped[$sku])) {
                $grouped[$sku] = [
                    'maSKU'          => $sku,
                    'tenHang'        => $row['tenHang'],
                    'donViTinh'      => $row['donViTinh'],
                    'tongSanXuat'    => 0.0,
                    'tongDaGiao'     => 0.0,
                    'tongConLai'     => 0.0,
                    'maXuong'        => $row['maXuong'] ?? '',
                    'tenXuong'       => $row['tenXuong'] ?? '',
                    'maKhoNVL'       => $row['maKhoNVL'] ?? '',
                    'tenKhoNVL'      => $row['tenKhoNVL'] ?? '',
                    'sources'        => [],
                ];
            }

            $grouped[$sku]['tongSanXuat'] += $sx;
            $grouped[$sku]['tongDaGiao'] += $daGiao;
            $grouped[$sku]['tongConLai'] += $conLai;
            $grouped[$sku]['sources'][] = [
                'maKeHoach'         => $row['maKeHoach'],
                'ngayHoanThanh'     => $row['ngayHoanThanh'],
                'soLuongSanXuat'    => $sx,
                'soLuongDaGiaoLenh' => $daGiao,
                'soLuongConLai'     => $conLai,
            ];
        }

        return [
            'plans'        => $plans,
            'groupedItems' => array_values($grouped),
        ];
    }

    /**
     * Lấy định mức NVL (BOM) của một thành phẩm.
     */
    public function getBOM(string $maThanhPham): array
    {
        $sql = "SELECT dm.maThanhPham, dm.maNVL, m.tenHang AS tenNVL, m.donViTinh, dm.soLuongDinhMuc
                FROM dinh_muc_nvl dm
                JOIN mat_hang m ON dm.maNVL = m.maSKU
                WHERE dm.maThanhPham = :maThanhPham AND dm.trangThai = 'HOAT_DONG'
                ORDER BY dm.maNVL ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maThanhPham' => $maThanhPham]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy tồn kho khả dụng hiện tại của một nguyên vật liệu (theo kho chọn xuất hoặc toàn nhà máy, BR-06).
     */
    public function getTonKhaDung(string $maNVL, string $maKho = ''): float
    {
        $maKho = trim($maKho);
        if ($maKho === '') {
            $sql = "SELECT tonKhaDung FROM vw_ton_kho_kha_dung WHERE maSKU = :maSKU LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['maSKU' => $maNVL]);
            $val = $stmt->fetchColumn();
            return ($val !== false) ? (float)$val : 0.0;
        }

        // Tính tồn khả dụng tại đúng kho NVL được chọn (loại trừ cách ly/không đạt/hết hạn & giữ chỗ)
        $sqlLo = "SELECT COALESCE(SUM(tonKhaDungLo), 0.000)
                  FROM vw_ton_kho_lo
                  WHERE maSKU = :maSKU AND maKho = :maKho";
        $sLo = $this->db->prepare($sqlLo);
        $sLo->execute(['maSKU' => $maNVL, 'maKho' => $maKho]);
        $tonLoKho = (float)$sLo->fetchColumn();

        $sqlGiuCho = "SELECT COALESCE(SUM(nvl.soLuongCanCap - nvl.soLuongDaPhanBo), 0.000)
                      FROM nvl_can_cap_lenh_sx nvl
                      JOIN lenh_san_xuat lsx ON nvl.maLenhSX = lsx.maLenhSX
                      JOIN xuong_san_xuat xsx ON lsx.maXuong = xsx.maXuong
                      WHERE nvl.maSKU = :maSKU
                        AND xsx.maKhoNVL = :maKho
                        AND lsx.trangThai IN ('DA_PHAT', 'DANG_PHAN_BO')
                        AND (nvl.soLuongCanCap - nvl.soLuongDaPhanBo) > 0";
        $sGC = $this->db->prepare($sqlGiuCho);
        $sGC->execute(['maSKU' => $maNVL, 'maKho' => $maKho]);
        $giuChoKho = (float)$sGC->fetchColumn();

        return max(0.0, $tonLoKho - $giuChoKho);
    }

    /**
     * Danh sách tất cả lệnh sản xuất kèm thanh tiến độ phân bổ %.
     */
    public function getAllOrders(array $filters = []): array
    {
        $sql = "SELECT lsx.maLenhSX, lsx.maKeHoach, lsx.maXuong, xsx.tenXuong,
                       lsx.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       lsx.ngayLap, lsx.ngayBatDau, lsx.ngayHoanThanh, lsx.trangThai, lsx.ghiChu,
                       COALESCE(SUM(ct.soLuongGiao), 0) AS tongSoLuongGiao,
                       COALESCE(nvl_sum.tongCanCap, 0) AS tongNVLCanCap,
                       COALESCE(nvl_sum.tongDaPhanBo, 0) AS tongNVLDaPhanBo
                FROM lenh_san_xuat lsx
                LEFT JOIN xuong_san_xuat xsx ON lsx.maXuong = xsx.maXuong
                LEFT JOIN nhan_vien nv ON lsx.maNhanVienLap = nv.maNhanVien
                LEFT JOIN chi_tiet_lenh_san_xuat ct ON lsx.maLenhSX = ct.maLenhSX
                LEFT JOIN (
                    SELECT maLenhSX,
                           SUM(soLuongCanCap) AS tongCanCap,
                           SUM(soLuongDaPhanBo) AS tongDaPhanBo
                    FROM nvl_can_cap_lenh_sx
                    GROUP BY maLenhSX
                ) nvl_sum ON lsx.maLenhSX = nvl_sum.maLenhSX
                WHERE 1=1";

        $params = [];

        if (!empty($filters['keyword'])) {
            $sql .= " AND (lsx.maLenhSX LIKE :kw OR lsx.maKeHoach LIKE :kw2 OR xsx.tenXuong LIKE :kw3)";
            $kw = '%' . trim($filters['keyword']) . '%';
            $params['kw'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
        }

        if (!empty($filters['trangThai'])) {
            $sql .= " AND lsx.trangThai = :trangThai";
            $params['trangThai'] = $filters['trangThai'];
        }

        if (!empty($filters['maXuong'])) {
            $sql .= " AND lsx.maXuong = :maXuong";
            $params['maXuong'] = $filters['maXuong'];
        }

        $sql .= " GROUP BY lsx.maLenhSX, lsx.maKeHoach, lsx.maXuong, xsx.tenXuong,
                           lsx.maNhanVienLap, nv.hoTen, lsx.ngayLap, lsx.ngayBatDau,
                           lsx.ngayHoanThanh, lsx.trangThai, lsx.ghiChu, nvl_sum.tongCanCap, nvl_sum.tongDaPhanBo
                  ORDER BY lsx.ngayLap DESC, lsx.maLenhSX DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $canCap = (float)$row['tongNVLCanCap'];
            $daPB = (float)$row['tongNVLDaPhanBo'];
            $row['phanTramTienDo'] = ($canCap > 0) ? round(($daPB / $canCap) * 100, 1) : 0.0;
        }

        return $rows;
    }

    /**
     * Chi tiết lệnh sản xuất kèm các thành phẩm và NVL cần cấp.
     */
    public function getOrderDetail(string $maLenhSX): ?array
    {
        $sql = "SELECT lsx.maLenhSX, lsx.maKeHoach, lsx.maXuong, xsx.tenXuong,
                       lsx.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       lsx.ngayLap, lsx.ngayBatDau, lsx.ngayHoanThanh, lsx.trangThai, lsx.ghiChu
                FROM lenh_san_xuat lsx
                LEFT JOIN xuong_san_xuat xsx ON lsx.maXuong = xsx.maXuong
                LEFT JOIN nhan_vien nv ON lsx.maNhanVienLap = nv.maNhanVien
                WHERE lsx.maLenhSX = :maLenhSX
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maLenhSX' => $maLenhSX]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        // 1. Chi tiết thành phẩm giao sản xuất
        $itemSql = "SELECT ct.id, ct.maSKU, m.tenHang, m.donViTinh, ct.soLuongGiao
                    FROM chi_tiet_lenh_san_xuat ct
                    JOIN mat_hang m ON ct.maSKU = m.maSKU
                    WHERE ct.maLenhSX = :maLenhSX
                    ORDER BY ct.id ASC";
        $iStmt = $this->db->prepare($itemSql);
        $iStmt->execute(['maLenhSX' => $maLenhSX]);
        $order['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Danh sách NVL cần cấp và tiến độ phân bổ
        $nvlSql = "SELECT nvl.id, nvl.maSKU, m.tenHang, m.donViTinh,
                          nvl.soLuongCanCap, nvl.soLuongDaPhanBo,
                          (nvl.soLuongCanCap - nvl.soLuongDaPhanBo) AS soLuongConLai,
                          nvl.trangThai
                   FROM nvl_can_cap_lenh_sx nvl
                   JOIN mat_hang m ON nvl.maSKU = m.maSKU
                   WHERE nvl.maLenhSX = :maLenhSX
                   ORDER BY nvl.id ASC";
        $nStmt = $this->db->prepare($nvlSql);
        $nStmt->execute(['maLenhSX' => $maLenhSX]);
        $order['nvlList'] = $nStmt->fetchAll(PDO::FETCH_ASSOC);

        // Tính tổng hợp KPI
        $tongCanCap = 0.0;
        $tongDaPhanBo = 0.0;
        foreach ($order['nvlList'] as $n) {
            $tongCanCap += (float)$n['soLuongCanCap'];
            $tongDaPhanBo += (float)$n['soLuongDaPhanBo'];
        }
        $order['tongNVLCanCap'] = $tongCanCap;
        $order['tongNVLDaPhanBo'] = $tongDaPhanBo;
        $order['tongNVLConLai'] = max(0.0, $tongCanCap - $tongDaPhanBo);
        $order['phanTramTienDo'] = ($tongCanCap > 0) ? round(($tongDaPhanBo / $tongCanCap) * 100, 1) : 0.0;

        return $order;
    }

    /**
     * Sinh mã lệnh sản xuất tự động theo chuẩn LSX-YYMM-NNNN
     */
    public function generateMaLenh(): string
    {
        $prefix = 'LSX-' . date('ym') . '-';
        $sql = "SELECT maLenhSX FROM lenh_san_xuat WHERE maLenhSX LIKE :prefix ORDER BY maLenhSX DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $seq = (int) end($parts);
            $nextSeq = $seq + 1;
        } else {
            // Kiểm tra mã dạng cũ LSX2610NNN
            $oldPrefix = 'LSX' . date('ym');
            $oStmt = $this->db->prepare("SELECT maLenhSX FROM lenh_san_xuat WHERE maLenhSX LIKE :oldPrefix ORDER BY maLenhSX DESC LIMIT 1");
            $oStmt->execute(['oldPrefix' => $oldPrefix . '%']);
            $oldLast = $oStmt->fetchColumn();
            if ($oldLast) {
                $numStr = substr($oldLast, strlen($oldPrefix));
                $nextSeq = ((int)$numStr) + 1;
            } else {
                $nextSeq = 1;
            }
        }

        return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Tạo và phát hành lệnh sản xuất mới (hoặc lưu bản nháp).
     * RÀNG BUỘC:
     * - Chỉ kế hoạch DA_DUYET mới được phát lệnh.
     * - Số lượng giao <= số lượng còn lại của kế hoạch.
     * - Khi phát lệnh (DA_PHAT):
     *   + Lưu chi_tiet_lenh_san_xuat
     *   + Tính BOM và lưu nvl_can_cap_lenh_sx (trạng thái CHO_PHAN_BO)
     *   + Cộng soLuongDaGiaoLenh vào chi_tiet_ke_hoach_san_xuat
     *   + Giữ chỗ BR-06 được kích hoạt tự động qua View vw_ton_kho_kha_dung
     *   + Tuyệt đối KHÔNG sửa ton_kho
     */
    /**
     * Tạo và phát hành lệnh sản xuất mới (hoặc lưu bản nháp), hỗ trợ gom nhóm nhiều KHSX.
     * RÀNG BUỘC:
     * - 1 Xưởng = 1 SKU thành phẩm (chuyên môn hóa dây chuyền).
     * - Chỉ kế hoạch DA_DUYET mới được phát lệnh.
     * - Số lượng giao <= tổng số lượng còn lại của các KHSX đã chọn.
     * - Khi phát lệnh (DA_PHAT):
     *   + Lưu chi_tiet_lenh_san_xuat & lenh_san_xuat_ke_hoach
     *   + Trừ lùi soLuongDaGiaoLenh vào chi_tiet_ke_hoach_san_xuat theo thứ tự ngày hoàn thành sớm nhất
     *   + Tính BOM và lưu nvl_can_cap_lenh_sx (trạng thái CHO_PHAN_BO) -> giữ chỗ BR-06
     *   + Tuyệt đối KHÔNG sửa ton_kho
     */
    public function createOrder(array $orderData, string $status = 'DA_PHAT', string $maNhanVien = 'NV001', ?string $maTaiKhoan = null): string
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $maKeHoachList = $orderData['maKeHoachList'] ?? [];
            if (empty($maKeHoachList) && !empty($orderData['maKeHoach'])) {
                $maKeHoachList = [$orderData['maKeHoach']];
            }
            $maKeHoachList = array_values(array_unique(array_filter(array_map('trim', (array)$maKeHoachList))));

            if (empty($maKeHoachList)) {
                throw new Exception("Vui lòng chọn ít nhất một kế hoạch sản xuất.");
            }

            $items = $orderData['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Lệnh sản xuất phải có ít nhất một mặt hàng thành phẩm.");
            }
            if (count($items) > 1) {
                throw new Exception("Mỗi lệnh sản xuất chỉ sản xuất cố định 1 mặt hàng thành phẩm tại 1 xưởng chuyên trách.");
            }

            $targetItem = reset($items);
            $targetSku = trim((string)($targetItem['maSKU'] ?? ''));
            $targetQty = (float)($targetItem['soLuongGiao'] ?? 0);

            if ($targetSku === '' || $targetQty <= 0) {
                throw new Exception("Số lượng giao sản xuất phải lớn hơn 0.");
            }

            // Kiểm tra ánh xạ 1-1 Xưởng - Thành phẩm
            $dedicated = $this->getDedicatedWorkshopForSku($targetSku);
            if (!$dedicated) {
                throw new Exception("Thành phẩm {$targetSku} chưa được cấu hình xưởng chuyên trách (1-1).");
            }
            $maXuong = $dedicated['maXuong'];
            $maKhoNVL = trim((string)($orderData['maKhoNVL'] ?? ''));

            // 1. Khóa và kiểm tra tất cả kế hoạch sản xuất đã chọn (ưu tiên ngày hoàn thành sớm nhất trước)
            $khPlaceholders = implode(',', array_fill(0, count($maKeHoachList), '?'));
            $planStmt = $this->db->prepare(
                "SELECT * FROM ke_hoach_san_xuat
                 WHERE maKeHoach IN ({$khPlaceholders})
                 ORDER BY ngayHoanThanh ASC, ngayLap ASC, maKeHoach ASC
                 FOR UPDATE"
            );
            $planStmt->execute($maKeHoachList);
            $plans = $planStmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($plans) !== count($maKeHoachList)) {
                throw new Exception("Một hoặc nhiều kế hoạch sản xuất không tồn tại.");
            }

            foreach ($plans as $plan) {
                if ($plan['trangThai'] !== 'DA_DUYET') {
                    throw new Exception("Kế hoạch sản xuất {$plan['maKeHoach']} không ở trạng thái ĐÃ DUYỆT (BR-01).");
                }
            }

            $orderedPlanIds = array_column($plans, 'maKeHoach');
            $primaryPlanId = $orderedPlanIds[0];

            // 2. Khóa chi tiết kế hoạch sản xuất của thành phẩm mục tiêu theo thứ tự ngày hoàn thành sớm nhất
            $lockSql = "SELECT ct.id, ct.maKeHoach, ct.maSKU, ct.soLuongSanXuat, ct.soLuongDaGiaoLenh,
                               (ct.soLuongSanXuat - ct.soLuongDaGiaoLenh) AS soLuongConLai,
                               kh.ngayHoanThanh
                        FROM chi_tiet_ke_hoach_san_xuat ct
                        JOIN ke_hoach_san_xuat kh ON ct.maKeHoach = kh.maKeHoach
                        WHERE ct.maKeHoach IN ({$khPlaceholders})
                          AND ct.maSKU = ?
                        ORDER BY kh.ngayHoanThanh ASC, kh.ngayLap ASC, ct.maKeHoach ASC
                        FOR UPDATE";
            $lockStmt = $this->db->prepare($lockSql);
            $lockStmt->execute(array_merge($maKeHoachList, [$targetSku]));
            $planItemRows = $lockStmt->fetchAll(PDO::FETCH_ASSOC);

            $totalAvailable = 0.0;
            foreach ($planItemRows as $r) {
                $totalAvailable += max(0.0, (float)$r['soLuongConLai']);
            }

            if ($targetQty > $totalAvailable + 0.0001) {
                throw new Exception("Số lượng nhập vượt quá hạn mức còn lại của kế hoạch sản xuất (Tối đa: {$totalAvailable})");
            }

            // Tính nhu cầu BOM & kiểm tra tồn kho khả dụng (BR-05) nếu phát lệnh chính thức
            $boms = $this->getBOM($targetSku);
            $bomTotal = [];
            foreach ($boms as $b) {
                $nvlSku = $b['maNVL'];
                $need = round($targetQty * (float)$b['soLuongDinhMuc'], 3);
                $bomTotal[$nvlSku] = ($bomTotal[$nvlSku] ?? 0.0) + $need;
            }

            if ($status === 'DA_PHAT') {
                foreach ($bomTotal as $nvlSku => $needQty) {
                    $avail = $this->getTonKhaDung($nvlSku, $maKhoNVL);
                    if ($needQty > $avail + 0.0001) {
                        throw new Exception("Kho nguyên liệu không đủ tồn khả dụng để cấp phát {$nvlSku} (Cần: {$needQty}, Khả dụng: {$avail}).");
                    }
                }
            }

            // 3. Sinh mã lệnh
            $maLenhSX = $this->generateMaLenh();

            // 4. Thêm bản ghi lenh_san_xuat
            $insertHeaderSql = "INSERT INTO lenh_san_xuat
                                (maLenhSX, maKeHoach, maXuong, maNhanVienLap, ngayLap, ngayBatDau, ngayHoanThanh, trangThai, ghiChu)
                                VALUES
                                (:maLenhSX, :maKeHoach, :maXuong, :maNhanVienLap, NOW(), :ngayBatDau, :ngayHoanThanh, :trangThai, :ghiChu)";
            $stmtHeader = $this->db->prepare($insertHeaderSql);
            $stmtHeader->execute([
                'maLenhSX'       => $maLenhSX,
                'maKeHoach'      => $primaryPlanId,
                'maXuong'        => $maXuong,
                'maNhanVienLap'  => $maNhanVien,
                'ngayBatDau'     => $orderData['ngayBatDau'],
                'ngayHoanThanh'  => $orderData['ngayHoanThanh'],
                'trangThai'      => $status,
                'ghiChu'         => $orderData['ghiChu'] ?? '',
            ]);

            // 5. Thêm chi tiết thành phẩm giao lệnh
            $stmtDetail = $this->db->prepare(
                "INSERT INTO chi_tiet_lenh_san_xuat (maLenhSX, maSKU, soLuongGiao)
                 VALUES (:maLenhSX, :maSKU, :soLuongGiao)"
            );
            $stmtDetail->execute([
                'maLenhSX'    => $maLenhSX,
                'maSKU'       => $targetSku,
                'soLuongGiao' => $targetQty,
            ]);

            // 6. Nếu phát lệnh (DA_PHAT): trừ lùi tiến độ từng KHSX theo thứ tự ngày hoàn thành sớm nhất & ghi lenh_san_xuat_ke_hoach + giữ chỗ NVL BR-06
            $deductionBreakdown = [];
            if ($status === 'DA_PHAT') {
                $stmtUpdatePlan = $this->db->prepare(
                    "UPDATE chi_tiet_ke_hoach_san_xuat
                     SET soLuongDaGiaoLenh = soLuongDaGiaoLenh + :qty
                     WHERE id = :id"
                );
                $stmtLinkPlan = $this->db->prepare(
                    "INSERT INTO lenh_san_xuat_ke_hoach (maLenhSX, maKeHoach, maSKU, soLuongPhanBo)
                     VALUES (:maLenhSX, :maKeHoach, :maSKU, :soLuongPhanBo)"
                );

                $remainToAssign = $targetQty;
                foreach ($planItemRows as $row) {
                    if ($remainToAssign <= 0.0001) {
                        break;
                    }
                    $rowAvail = max(0.0, (float)$row['soLuongConLai']);
                    if ($rowAvail <= 0) {
                        continue;
                    }
                    $take = min($remainToAssign, $rowAvail);
                    $stmtUpdatePlan->execute([
                        'qty' => $take,
                        'id'  => $row['id'],
                    ]);
                    $stmtLinkPlan->execute([
                        'maLenhSX'      => $maLenhSX,
                        'maKeHoach'     => $row['maKeHoach'],
                        'maSKU'         => $targetSku,
                        'soLuongPhanBo' => $take,
                    ]);
                    $deductionBreakdown[] = [
                        'maKeHoach' => $row['maKeHoach'],
                        'soLuong'   => $take,
                    ];
                    $remainToAssign = round($remainToAssign - $take, 3);
                }

                if (!empty($bomTotal)) {
                    $stmtNVL = $this->db->prepare(
                        "INSERT INTO nvl_can_cap_lenh_sx (maLenhSX, maSKU, soLuongCanCap, soLuongDaPhanBo, trangThai)
                         VALUES (:maLenhSX, :maSKU, :soLuongCanCap, 0.000, 'CHO_PHAN_BO')"
                    );
                    foreach ($bomTotal as $nvlSku => $needQty) {
                        $stmtNVL->execute([
                            'maLenhSX'      => $maLenhSX,
                            'maSKU'         => $nvlSku,
                            'soLuongCanCap' => $needQty,
                        ]);
                    }
                }
            }

            // 7. Ghi nhật ký hệ thống
            NhatKyService::ghi(
                $maTaiKhoan,
                'lenh-san-xuat',
                ($status === 'DA_PHAT' ? 'PHAT_LENH' : 'LUU_BAN_NHAP'),
                "Tạo lệnh sản xuất {$maLenhSX} cho xưởng {$maXuong} (" . implode(', ', $orderedPlanIds) . ") trạng thái {$status}.",
                null,
                [
                    'maLenhSX'   => $maLenhSX,
                    'maXuong'    => $maXuong,
                    'maSKU'      => $targetSku,
                    'soLuong'    => $targetQty,
                    'khsx'       => $orderedPlanIds,
                    'truLui'     => $deductionBreakdown,
                ]
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $maLenhSX;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

