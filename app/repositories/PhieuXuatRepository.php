<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Lập phiếu xuất kho (Cao Xuân Nguyên - NVK)
 *
 * "Lệnh điều phối xuất" = Phiếu phân bổ số lượng (phieu_phan_bo_so_luong) do Quản lý kho lập
 * ở chức năng Phân bổ số lượng. Mỗi dòng chi_tiet_phan_bo cho biết lô / vị trí / số lượng cần xuất
 * và đã được giữ chỗ trong ton_kho.soLuongGiuCho.
 *
 * Khi lưu phiếu xuất:
 *   - Tạo phieu_xuat_kho (DA_XUAT) + chi_tiet_phieu_xuat_kho
 *   - ton_kho.soLuongThucTe   -= số lượng thực xuất
 *   - ton_kho.soLuongGiuCho   -= số lượng đã giữ chỗ của dòng phân bổ (giải phóng giữ chỗ)
 *   - Ghi giao_dich_kho (XUAT)
 */
class PhieuXuatRepository
{
    private PDO $db;

    /** Map loại nơi nhận của phiếu phân bổ -> loại xuất của phiếu xuất kho */
    public const LOAI_XUAT_MAP = [
        'LENH_SAN_XUAT' => 'XUAT_SAN_XUAT',
        'DON_HANG'      => 'XUAT_BAN_HANG',
        'KHO'           => 'XUAT_CHUYEN_KHO',
    ];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =====================================================================
    // LỆNH ĐIỀU PHỐI XUẤT (phiếu phân bổ chưa được lập phiếu xuất)
    // =====================================================================

    /**
     * Danh sách lệnh điều phối xuất đang chờ lập phiếu xuất, có thể lọc theo kho.
     */
    public function getPendingOrders(?string $maKho = null): array
    {
        $sql = "SELECT pb.maPhieuPhanBo, pb.maLenhSX, pb.maKhoNguon, k.tenKho,
                       pb.loaiNoiNhan, pb.maNoiNhan, pb.ngayPhanBo,
                       pb.maNhanVien, nv.hoTen AS tenNguoiPhatLenh, pb.ghiChu,
                       COUNT(ct.id) AS soDong,
                       COALESCE(SUM(ct.soLuongPhanBo), 0) AS tongCanXuat
                FROM phieu_phan_bo_so_luong pb
                JOIN kho k ON pb.maKhoNguon = k.maKho
                LEFT JOIN nhan_vien nv ON pb.maNhanVien = nv.maNhanVien
                JOIN chi_tiet_phan_bo ct ON pb.maPhieuPhanBo = ct.maPhieuPhanBo
                WHERE pb.trangThai = 'HOAN_THANH'
                  AND NOT EXISTS (
                      SELECT 1 FROM phieu_xuat_kho px
                      WHERE px.maChungTuThamChieu = pb.maPhieuPhanBo AND px.trangThai <> 'HUY'
                  )";
        $params = [];
        if (!empty($maKho)) {
            $sql .= " AND pb.maKhoNguon = :maKho";
            $params['maKho'] = $maKho;
        }
        $sql .= " GROUP BY pb.maPhieuPhanBo, pb.maLenhSX, pb.maKhoNguon, k.tenKho, pb.loaiNoiNhan,
                           pb.maNoiNhan, pb.ngayPhanBo, pb.maNhanVien, nv.hoTen, pb.ghiChu
                  ORDER BY pb.ngayPhanBo ASC, pb.maPhieuPhanBo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * B4: Thông tin kho, hàng hóa và số lượng cần xuất của 1 lệnh điều phối xuất.
     * Trả về null nếu lệnh không tồn tại hoặc đã được lập phiếu xuất.
     */
    public function getOrderForExport(string $maPhieuPhanBo): ?array
    {
        $sql = "SELECT pb.maPhieuPhanBo, pb.maLenhSX, pb.maKhoNguon, k.tenKho, k.diaDiem,
                       pb.loaiNoiNhan, pb.maNoiNhan, pb.ngayPhanBo, pb.trangThai,
                       pb.maNhanVien, nv.hoTen AS tenNguoiPhatLenh, pb.ghiChu,
                       (SELECT px.maPhieuXuat FROM phieu_xuat_kho px
                         WHERE px.maChungTuThamChieu = pb.maPhieuPhanBo AND px.trangThai <> 'HUY'
                         LIMIT 1) AS maPhieuXuatDaLap
                FROM phieu_phan_bo_so_luong pb
                JOIN kho k ON pb.maKhoNguon = k.maKho
                LEFT JOIN nhan_vien nv ON pb.maNhanVien = nv.maNhanVien
                WHERE pb.maPhieuPhanBo = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $maPhieuPhanBo]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }

        $itemSql = "SELECT ct.id, ct.maLo, lh.soLo, lh.ngayHetHan, ct.maViTri, vt.maKe, vt.tang, vt.oChua,
                           ct.maSKU, mh.tenHang, mh.donViTinh,
                           CASE WHEN mh.giaNhap > 0 THEN mh.giaNhap ELSE mh.giaBan END AS giaNhap,
                           ct.soLuongPhanBo AS soLuongCanXuat,
                           COALESCE(tk.soLuongThucTe, 0) AS soLuongTon,
                           COALESCE(tk.soLuongGiuCho, 0) AS soLuongGiuCho
                    FROM chi_tiet_phan_bo ct
                    JOIN mat_hang mh ON ct.maSKU = mh.maSKU
                    LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo
                    LEFT JOIN vi_tri_luu_kho vt ON ct.maViTri = vt.maViTri
                    LEFT JOIN ton_kho tk ON tk.maLo = ct.maLo AND tk.maViTri = ct.maViTri
                    WHERE ct.maPhieuPhanBo = :id
                    ORDER BY ct.id ASC";
        $iStmt = $this->db->prepare($itemSql);
        $iStmt->execute(['id' => $maPhieuPhanBo]);
        $order['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);
        $order['loaiXuat'] = self::LOAI_XUAT_MAP[$order['loaiNoiNhan']] ?? 'XUAT_SAN_XUAT';

        return $order;
    }

    // =====================================================================
    // PHIẾU XUẤT KHO
    // =====================================================================

    /**
     * Danh sách phiếu xuất kho đã lập.
     */
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT px.maPhieuXuat, px.loaiXuat, px.maChungTuThamChieu, px.maKho, k.tenKho,
                       px.ngayLap, px.ngayXuat, px.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       px.trangThai, px.ghiChu,
                       qc.maPhieuQC, qc.ketQuaQC,
                       COUNT(ct.id) AS soDong,
                       COALESCE(SUM(ct.soLuong), 0) AS tongSoLuong,
                       COALESCE(SUM(ct.thanhTien), 0) AS tongGiaTri
                FROM phieu_xuat_kho px
                JOIN kho k ON px.maKho = k.maKho
                LEFT JOIN nhan_vien nv ON px.maNhanVienLap = nv.maNhanVien
                LEFT JOIN vw_qc_ket_qua_moi_nhat qc ON qc.loaiNghiepVu = 'XUAT' AND qc.maChungTu = px.maPhieuXuat
                LEFT JOIN chi_tiet_phieu_xuat_kho ct ON px.maPhieuXuat = ct.maPhieuXuat
                WHERE 1=1";
        $params = [];
        if (!empty($filters['keyword'])) {
            $sql .= " AND (px.maPhieuXuat LIKE :kw1 OR COALESCE(px.maChungTuThamChieu,'') LIKE :kw2 OR COALESCE(nv.hoTen,'') LIKE :kw3)";
            $kw = '%' . trim($filters['keyword']) . '%';
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
        }
        if (!empty($filters['maKho'])) {
            $sql .= " AND px.maKho = :maKho";
            $params['maKho'] = $filters['maKho'];
        }
        if (!empty($filters['loaiXuat'])) {
            $sql .= " AND px.loaiXuat = :loaiXuat";
            $params['loaiXuat'] = $filters['loaiXuat'];
        }
        if (!empty($filters['noiNhan'])) {
            $sql .= " AND COALESCE(px.maChungTuThamChieu,'') LIKE :noiNhan";
            $params['noiNhan'] = '%' . trim($filters['noiNhan']) . '%';
        }
        if (!empty($filters['trangThai'])) {
            $stFilter = $filters['trangThai'];
            if ($stFilter === 'CHO_QC') {
                $sql .= " AND px.trangThai = 'CHO_XUAT' AND (qc.ketQuaQC IS NULL OR qc.ketQuaQC = 'CHO_KIEM')";
            } elseif ($stFilter === 'CHO_XUAT') {
                $sql .= " AND px.trangThai = 'CHO_XUAT' AND qc.ketQuaQC = 'DAT'";
            } elseif ($stFilter === 'KHONG_DAT') {
                $sql .= " AND qc.ketQuaQC = 'KHONG_DAT'";
            } else {
                $sql .= " AND px.trangThai = :trangThai";
                $params['trangThai'] = $stFilter;
            }
        }
        if (!empty($filters['tuNgay'])) {
            $sql .= " AND DATE(px.ngayLap) >= :tuNgay";
            $params['tuNgay'] = $filters['tuNgay'];
        }
        if (!empty($filters['denNgay'])) {
            $sql .= " AND DATE(px.ngayLap) <= :denNgay";
            $params['denNgay'] = $filters['denNgay'];
        }
        $sql .= " GROUP BY px.maPhieuXuat, px.loaiXuat, px.maChungTuThamChieu, px.maKho, k.tenKho,
                           px.ngayLap, px.ngayXuat, px.maNhanVienLap, nv.hoTen, px.trangThai, px.ghiChu, qc.maPhieuQC, qc.ketQuaQC
                  ORDER BY CASE px.trangThai WHEN 'CHO_XUAT' THEN 1 WHEN 'DA_XUAT' THEN 2 ELSE 3 END, px.ngayLap DESC, px.maPhieuXuat DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chi tiết 1 phiếu xuất kho.
     */
    public function findByMa(string $maPhieuXuat): ?array
    {
        $sql = "SELECT px.*, k.tenKho, k.diaDiem,
                       nvl.hoTen AS tenNhanVienLap, nvx.hoTen AS tenNhanVienXuat,
                       qc.maPhieuQC, qc.ketQuaQC, qc.ngayKiemTra AS ngayQC, qc.ghiChu AS ghiChuQC,
                       nvqc.hoTen AS tenNhanVienQC,
                       pdc.maPhieuDieuChuyen, pdc.maKhoNhap AS maKhoDich, kd.tenKho AS tenKhoDich, pdc.trangThai AS trangThaiDieuChuyen
                FROM phieu_xuat_kho px
                JOIN kho k ON px.maKho = k.maKho
                LEFT JOIN nhan_vien nvl ON px.maNhanVienLap = nvl.maNhanVien
                LEFT JOIN nhan_vien nvx ON px.maNhanVienXuat = nvx.maNhanVien
                LEFT JOIN vw_qc_ket_qua_moi_nhat qc ON qc.loaiNghiepVu = 'XUAT' AND qc.maChungTu = px.maPhieuXuat
                LEFT JOIN nhan_vien nvqc ON qc.maNhanVienQC = nvqc.maNhanVien
                LEFT JOIN phieu_dieu_chuyen_noi_bo pdc ON px.loaiXuat = 'XUAT_CHUYEN_KHO' AND px.maChungTuThamChieu = pdc.maPhieuDieuChuyen
                LEFT JOIN kho kd ON pdc.maKhoNhap = kd.maKho
                WHERE px.maPhieuXuat = :ma
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ma' => $maPhieuXuat]);
        $phieu = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$phieu) {
            return null;
        }

        $itemSql = "SELECT ct.id, ct.maLo, lh.soLo, lh.ngayHetHan, ct.maViTri, vt.maKe,
                           ct.maSKU, mh.tenHang, mh.donViTinh,
                           ct.soLuong, ct.donGia, ct.thanhTien
                    FROM chi_tiet_phieu_xuat_kho ct
                    JOIN mat_hang mh ON ct.maSKU = mh.maSKU
                    LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo
                    LEFT JOIN vi_tri_luu_kho vt ON ct.maViTri = vt.maViTri
                    WHERE ct.maPhieuXuat = :ma
                    ORDER BY ct.id ASC";
        $iStmt = $this->db->prepare($itemSql);
        $iStmt->execute(['ma' => $maPhieuXuat]);
        $phieu['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);

        $phieu['tongSoLuong'] = array_sum(array_map('floatval', array_column($phieu['items'], 'soLuong')));
        $phieu['tongGiaTri'] = array_sum(array_map('floatval', array_column($phieu['items'], 'thanhTien')));

        return $phieu;
    }

    public function getWarehouses(): array
    {
        $stmt = $this->db->query("SELECT maKho, tenKho, loaiKho FROM kho WHERE trangThai = 'HOAT_DONG' ORDER BY CASE WHEN loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END, maKho ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sinh mã phiếu xuất chuẩn PXK-YYMM-XXXX
     */
    public function generateMaPhieuXuat(): string
    {
        $prefix = 'PXK-' . date('ym') . '-';
        $stmt = $this->db->prepare("SELECT maPhieuXuat FROM phieu_xuat_kho WHERE maPhieuXuat LIKE :p ORDER BY maPhieuXuat DESC LIMIT 1 FOR UPDATE");
        $stmt->execute(['p' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = $last ? ((int)substr((string)$last, -4)) + 1 : 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    public function getCreateCatalogs(): array
    {
        $warehouses = $this->getWarehouses();
        $products = $this->db->query("SELECT maSKU, tenHang, loaiHang, donViTinh, giaNhap, giaBan FROM mat_hang WHERE trangThai='DANG_KINH_DOANH' ORDER BY maSKU ASC")->fetchAll(PDO::FETCH_ASSOC);
        $productionOrders = $this->db->query("SELECT l.maLenhSX AS maChungTu, l.maXuong, l.trangThai,
                dm.maNVL AS maSKU, mh.tenHang, mh.donViTinh,
                ROUND(SUM(ctl.soLuongGiao * dm.soLuongDinhMuc), 3) AS soLuongCanXuat
            FROM lenh_san_xuat l
            JOIN chi_tiet_lenh_san_xuat ctl ON ctl.maLenhSX = l.maLenhSX
            JOIN dinh_muc_nvl dm ON dm.maThanhPham = ctl.maSKU AND dm.trangThai = 'HOAT_DONG'
            JOIN mat_hang mh ON mh.maSKU = dm.maNVL
            WHERE l.trangThai IN ('DA_PHAT','DANG_PHAN_BO','DANG_SAN_XUAT')
            GROUP BY l.maLenhSX, l.maXuong, l.trangThai, dm.maNVL, mh.tenHang, mh.donViTinh
            ORDER BY l.ngayLap DESC, l.maLenhSX DESC, dm.maNVL ASC
            LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        $salesOrders = $this->db->query("SELECT dh.maDonHang AS maChungTu, ct.maSKU, mh.tenHang, mh.donViTinh,
                ct.soLuong AS soLuongCanXuat
            FROM don_hang dh
            JOIN chi_tiet_don_hang ct ON ct.maDonHang = dh.maDonHang
            JOIN mat_hang mh ON mh.maSKU = ct.maSKU
            WHERE dh.trangThai NOT IN ('HUY','DA_HUY','HOAN_THANH','DA_GIAO')
            ORDER BY dh.ngayDat DESC, dh.maDonHang DESC, ct.maSKU ASC
            LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        $fefoLots = $this->db->query("SELECT tk.maLo, lh.soLo, tk.maSKU, vt.maKho, k.loaiKho, lh.ngayHetHan,
                SUM(tk.soLuongThucTe) AS tongThucTe,
                SUM(GREATEST(0, tk.soLuongThucTe - tk.soLuongGiuCho)) AS tongKhaDung
            FROM ton_kho tk
            JOIN vi_tri_luu_kho vt ON vt.maViTri = tk.maViTri
            JOIN kho k ON k.maKho = vt.maKho
            JOIN lo_hang lh ON lh.maLo = tk.maLo
            WHERE tk.soLuongThucTe > 0
              AND k.trangThai = 'HOAT_DONG'
              AND k.loaiKho <> 'KHO_HANG_LOI'
              AND lh.trangThai = 'HOAT_DONG'
              AND lh.trangThaiChatLuong = 'DAT'
              AND (lh.ngayHetHan IS NULL OR lh.ngayHetHan >= CURDATE())
              AND vt.trangThai = 'HOAT_DONG'
            GROUP BY tk.maLo, lh.soLo, tk.maSKU, vt.maKho, k.loaiKho, lh.ngayHetHan
            HAVING tongKhaDung > 0
            ORDER BY CASE WHEN lh.ngayHetHan IS NULL THEN 1 ELSE 0 END ASC, lh.ngayHetHan ASC, tk.maLo ASC")->fetchAll(PDO::FETCH_ASSOC);
        return compact('warehouses', 'products', 'productionOrders', 'salesOrders', 'fefoLots');
    }

    public function generateMaPhieuDieuChuyen(): string
    {
        $prefix = 'PDC-' . date('ym') . '-';
        $stmt = $this->db->prepare("SELECT maPhieuDieuChuyen FROM phieu_dieu_chuyen_noi_bo WHERE maPhieuDieuChuyen LIKE :p ORDER BY maPhieuDieuChuyen DESC LIMIT 1 FOR UPDATE");
        $stmt->execute(['p' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = $last ? ((int)substr((string)$last, -4)) + 1 : 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    public function createOutboundReceipt(array $input, string $employeeId): string
    {
        $loaiXuat = trim((string) ($input['loaiXuat'] ?? 'XUAT_SAN_XUAT'));
        $ref = trim((string) ($input['maChungTuThamChieu'] ?? ''));
        $maKho = trim((string) ($input['maKho'] ?? ''));
        $maKhoDich = trim((string) ($input['maKhoDich'] ?? ''));
        $ghiChu = trim((string) ($input['ghiChu'] ?? ''));

        $rawItems = $input['items'] ?? null;
        if (!is_array($rawItems)) {
            if (isset($input['maSKU']) || isset($input['maLo']) || isset($input['soLuong'])) {
                $rawItems = [[
                    'maSKU'   => $input['maSKU'] ?? '',
                    'maLo'    => $input['maLo'] ?? '',
                    'soLuong' => $input['soLuong'] ?? '',
                ]];
            } else {
                $rawItems = [];
            }
        }
        $items = array_values($rawItems);

        if (!in_array($loaiXuat, ['XUAT_SAN_XUAT', 'XUAT_BAN_HANG', 'XUAT_CHUYEN_KHO'], true)) {
            throw new \DomainException('Loại nguồn xuất không hợp lệ.');
        }
        if ($employeeId === '') {
            throw new \DomainException('Tài khoản chưa liên kết mã nhân viên.');
        }
        if ($maKho === '') {
            throw new \DomainException('Vui lòng chọn Kho xuất.');
        }
        if (empty($items)) {
            throw new \DomainException('Phiếu xuất kho phải có ít nhất 1 mặt hàng.');
        }
        if ($loaiXuat === 'XUAT_CHUYEN_KHO') {
            if ($maKhoDich === '') {
                throw new \DomainException('Vui lòng chọn Kho đích cho phiếu xuất điều chuyển.');
            }
            if ($maKhoDich === $maKho) {
                throw new \DomainException('Kho đích phải khác kho nguồn.');
            }
        }

        $this->db->beginTransaction();
        try {
            $destWh = null;
            if ($loaiXuat === 'XUAT_CHUYEN_KHO') {
                $stDest = $this->db->prepare("SELECT * FROM kho WHERE maKho = :k AND trangThai = 'HOAT_DONG' FOR UPDATE");
                $stDest->execute(['k' => $maKhoDich]);
                $destWh = $stDest->fetch(PDO::FETCH_ASSOC);
                if (!$destWh) {
                    throw new \DomainException("Kho đích {$maKhoDich} không tồn tại hoặc không hoạt động.");
                }
            }

            $stProd = $this->db->prepare("SELECT maSKU, loaiHang, giaNhap, giaBan FROM mat_hang WHERE maSKU = :sku");
            $stLot = $this->db->prepare("SELECT maLo, maSKU, trangThai, trangThaiChatLuong, ngayHetHan FROM lo_hang WHERE maLo = :lo FOR UPDATE");
            $stBins = $this->db->prepare("SELECT tk.id, tk.maViTri, tk.soLuongThucTe, tk.soLuongGiuCho,
                    GREATEST(0, tk.soLuongThucTe - tk.soLuongGiuCho) AS khaDung
                FROM ton_kho tk
                JOIN vi_tri_luu_kho vt ON vt.maViTri = tk.maViTri
                WHERE tk.maLo = :lo AND vt.maKho = :kho AND tk.soLuongThucTe > 0
                ORDER BY khaDung DESC, tk.soLuongThucTe DESC FOR UPDATE");

            $seenPairs = [];
            $resolvedItems = [];

            foreach ($items as $idx => $row) {
                $rowNum = $idx + 1;
                $maSKU = trim((string) ($row['maSKU'] ?? ''));
                $maLo = trim((string) ($row['maLo'] ?? ''));
                $qtyInput = trim((string) ($row['soLuong'] ?? ''));

                if ($maSKU === '' || $maLo === '') {
                    throw new \DomainException("Dòng {$rowNum}: Vui lòng chọn đầy đủ Mặt hàng và Mã lô.");
                }
                if (!preg_match('/^\d{1,12}(?:\.\d{1,3})?$/', $qtyInput) || (float) $qtyInput <= 0) {
                    throw new \DomainException("Dòng {$rowNum}: Số lượng xuất phải lớn hơn 0 và tối đa 3 chữ số thập phân.");
                }
                $qty = round((float) $qtyInput, 3);

                $pairKey = $maSKU . '|' . $maLo;
                if (isset($seenPairs[$pairKey])) {
                    throw new \DomainException("Dòng {$rowNum}: Trùng mặt hàng {$maSKU} và mã lô {$maLo} trong cùng một phiếu.");
                }
                $seenPairs[$pairKey] = true;

                $stProd->execute(['sku' => $maSKU]);
                $prod = $stProd->fetch(PDO::FETCH_ASSOC);
                if (!$prod) {
                    throw new \DomainException("Dòng {$rowNum}: Mặt hàng {$maSKU} không tồn tại.");
                }
                if ($loaiXuat === 'XUAT_CHUYEN_KHO' && !\App\Services\SlottingPolicy::warehouseMatches($destWh, $prod)) {
                    throw new \DomainException("Dòng {$rowNum}: Kho đích {$maKhoDich} không phù hợp loại hàng {$maSKU}.");
                }
                $donGia = (float) ($prod['giaNhap'] > 0 ? $prod['giaNhap'] : $prod['giaBan']);

                $stLot->execute(['lo' => $maLo]);
                $lot = $stLot->fetch(PDO::FETCH_ASSOC);
                if (!$lot || $lot['maSKU'] !== $maSKU || $lot['trangThai'] !== 'HOAT_DONG' || $lot['trangThaiChatLuong'] !== 'DAT'
                    || ($lot['ngayHetHan'] !== null && $lot['ngayHetHan'] < date('Y-m-d'))) {
                    throw new \DomainException("Dòng {$rowNum}: Lô hàng {$maLo} không hợp lệ, đã hết hạn hoặc chưa đạt chuẩn QA/QC.");
                }

                $stBins->execute(['lo' => $maLo, 'kho' => $maKho]);
                $bins = $stBins->fetchAll(PDO::FETCH_ASSOC);

                $totalAvail = 0.0;
                foreach ($bins as $b) {
                    $totalAvail += ($loaiXuat === 'XUAT_SAN_XUAT') ? (float) $b['soLuongThucTe'] : (float) $b['khaDung'];
                }
                if ($totalAvail + 0.0001 < $qty) {
                    throw new \DomainException("Dòng {$rowNum}: Số lượng xuất vượt quá tồn khả dụng của lô {$maLo} tại kho {$maKho}.");
                }

                $resolvedItems[] = [
                    'maSKU'  => $maSKU,
                    'maLo'   => $maLo,
                    'qty'    => $qty,
                    'donGia' => $donGia,
                    'bins'   => $bins,
                ];
            }

            if ($loaiXuat === 'XUAT_CHUYEN_KHO') {
                $maPDC = $this->generateMaPhieuDieuChuyen();
                $this->db->prepare("INSERT INTO phieu_dieu_chuyen_noi_bo
                    (maPhieuDieuChuyen, maKhoXuat, maKhoNhap, ngayDieuChuyen, maNhanVienLap, trangThai, ghiChu)
                    VALUES (:pdc, :kx, :kn, NOW(), :nv, 'CHO_CHUYEN', :note)")
                    ->execute([
                        'pdc'  => $maPDC,
                        'kx'   => $maKho,
                        'kn'   => $maKhoDich,
                        'nv'   => $employeeId,
                        'note' => $ghiChu !== '' ? $ghiChu : null,
                    ]);
                $ref = $maPDC;
            }

            $maPhieuXuat = $this->generateMaPhieuXuat();
            $this->db->prepare("INSERT INTO phieu_xuat_kho
                (maPhieuXuat, loaiXuat, maChungTuThamChieu, maKho, ngayLap, maNhanVienLap, trangThai, ghiChu)
                VALUES (:ma, :loai, :ref, :kho, NOW(), :nv, 'CHO_XUAT', :note)")
                ->execute([
                    'ma'   => $maPhieuXuat,
                    'loai' => $loaiXuat,
                    'ref'  => $ref !== '' ? $ref : null,
                    'kho'  => $maKho,
                    'nv'   => $employeeId,
                    'note' => $ghiChu !== '' ? $ghiChu : null,
                ]);

            $stCt = $this->db->prepare("INSERT INTO chi_tiet_phieu_xuat_kho
                (maPhieuXuat, maLo, maViTri, maSKU, soLuong, donGia, thanhTien)
                VALUES (:px, :lo, :vt, :sku, :qty, :gia, :tt)");

            foreach ($resolvedItems as $item) {
                $remain = $item['qty'];
                foreach ($item['bins'] as $b) {
                    if ($remain <= 0.0001) break;
                    $binAvail = ($loaiXuat === 'XUAT_SAN_XUAT') ? (float) $b['soLuongThucTe'] : (float) $b['khaDung'];
                    if ($binAvail <= 0.0001) continue;
                    $take = min($remain, $binAvail);
                    $stCt->execute([
                        'px'  => $maPhieuXuat,
                        'lo'  => $item['maLo'],
                        'vt'  => $b['maViTri'],
                        'sku' => $item['maSKU'],
                        'qty' => round($take, 3),
                        'gia' => $item['donGia'],
                        'tt'  => round($take * $item['donGia'], 2),
                    ]);
                    $remain = round($remain - $take, 3);
                }
            }

            // Xuất NVL / chuyển kho đã qua phân bổ FEFO -> tự ghi nhận QC ĐẠT để sẵn sàng xuất kho;
            // Xuất bán hàng thành phẩm -> để trống QC để chuyển sang qc01 kiểm định trước khi xuất.
            if ($loaiXuat !== 'XUAT_BAN_HANG') {
                $qcCode = 'QC-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $this->db->prepare("INSERT INTO qc_phieu_kiem_tra
                    (maPhieuQC, loaiNghiepVu, maChungTu, lanKiem, ketQuaQC, maNhanVienQC, ngayKiemTra, ghiChu)
                    VALUES (:qc, 'XUAT', :px, 1, 'DAT', :nv, NOW(), 'Tự động thông qua theo phân bổ FEFO')")
                    ->execute(['qc' => $qcCode, 'px' => $maPhieuXuat, 'nv' => $employeeId]);
                $stQcCt = $this->db->prepare("INSERT INTO qc_chi_tiet_kiem_tra
                    (maPhieuQC, maSKU, maLo, soLuongKiemTra, soLuongDat, soLuongKhongDat, ketQua)
                    VALUES (:qc, :sku, :lo, :qty, :qty2, 0, 'DAT')");
                foreach ($resolvedItems as $item) {
                    $stQcCt->execute([
                        'qc'   => $qcCode,
                        'sku'  => $item['maSKU'],
                        'lo'   => $item['maLo'],
                        'qty'  => $item['qty'],
                        'qty2' => $item['qty'],
                    ]);
                }
            }

            $this->db->commit();
            return $maPhieuXuat;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function completeOutboundReceipt(string $maPhieuXuat, string $employeeId): void
    {
        if ($employeeId === '') {
            throw new \DomainException('Tài khoản chưa liên kết mã nhân viên.');
        }
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT * FROM phieu_xuat_kho WHERE maPhieuXuat = :id FOR UPDATE");
            $st->execute(['id' => $maPhieuXuat]);
            $px = $st->fetch(PDO::FETCH_ASSOC);
            if (!$px) {
                throw new \DomainException('Không tìm thấy phiếu xuất kho.');
            }
            if ($px['trangThai'] === 'DA_XUAT') {
                throw new \DomainException('Phiếu xuất kho đã hoàn tất trước đó.');
            }
            if ($px['trangThai'] !== 'CHO_XUAT') {
                throw new \DomainException('Phiếu xuất kho không ở trạng thái cho phép xuất.');
            }

            $stQc = $this->db->prepare("SELECT ketQuaQC FROM vw_qc_ket_qua_moi_nhat WHERE loaiNghiepVu = 'XUAT' AND maChungTu = :id LIMIT 1");
            $stQc->execute(['id' => $maPhieuXuat]);
            $qcRes = $stQc->fetchColumn();
            if ($qcRes !== 'DAT') {
                throw new \DomainException('Hàng chưa đạt chuẩn kiểm định QA/QC, không thể hoàn tất xuất kho!');
            }

            $stCt = $this->db->prepare("SELECT * FROM chi_tiet_phieu_xuat_kho WHERE maPhieuXuat = :id ORDER BY id ASC");
            $stCt->execute(['id' => $maPhieuXuat]);
            $lines = $stCt->fetchAll(PDO::FETCH_ASSOC);
            $totalOut = 0.0;

            foreach ($lines as $ct) {
                $qty = round((float) $ct['soLuong'], 3);
                $stTk = $this->db->prepare("SELECT id, soLuongThucTe, soLuongGiuCho FROM ton_kho WHERE maLo = :lo AND maViTri = :vt FOR UPDATE");
                $stTk->execute(['lo' => $ct['maLo'], 'vt' => $ct['maViTri']]);
                $tk = $stTk->fetch(PDO::FETCH_ASSOC);
                if (!$tk || (float) $tk['soLuongThucTe'] + 0.0001 < $qty) {
                    throw new \DomainException("Tồn kho tại vị trí {$ct['maViTri']} không đủ để xuất.");
                }
                $before = (float) $tk['soLuongThucTe'];
                $after = round(max(0.0, $before - $qty), 3);

                $this->db->prepare("UPDATE ton_kho SET soLuongThucTe = GREATEST(0, soLuongThucTe - :q1), soLuongGiuCho = GREATEST(0, soLuongGiuCho - :q2) WHERE id = :id")
                    ->execute(['q1' => $qty, 'q2' => $qty, 'id' => $tk['id']]);
                $this->db->prepare("UPDATE vi_tri_luu_kho SET sucChuaDaSuDung = GREATEST(0, sucChuaDaSuDung - :q) WHERE maViTri = :vt")
                    ->execute(['q' => $qty, 'vt' => $ct['maViTri']]);
                $this->db->prepare("INSERT INTO giao_dich_kho
                    (loaiGiaoDich, maChungTu, loaiChungTu, ngayGiaoDich, maLo, maViTri, maSKU, soLuongThayDoi, tonTruocGiaoDich, tonSauGiaoDich, maNhanVien, ghiChu)
                    VALUES ('XUAT', :ct, 'PHIEU_XUAT', NOW(), :lo, :vt, :sku, :q, :before, :after, :nv, :note)")
                    ->execute([
                        'ct' => $maPhieuXuat, 'lo' => $ct['maLo'], 'vt' => $ct['maViTri'], 'sku' => $ct['maSKU'],
                        'q' => -$qty, 'before' => $before, 'after' => $after, 'nv' => $employeeId,
                        'note' => 'Hoàn tất xuất kho từ phiếu ' . $maPhieuXuat,
                    ]);
                $totalOut += $qty;
            }

            $this->db->prepare("UPDATE kho SET sucChuaDaSuDung = GREATEST(0, sucChuaDaSuDung - :q) WHERE maKho = :k")
                ->execute(['q' => round($totalOut, 3), 'k' => $px['maKho']]);
            $this->db->prepare("UPDATE phieu_xuat_kho SET trangThai = 'DA_XUAT', ngayXuat = NOW(), maNhanVienXuat = :nv WHERE maPhieuXuat = :id")
                ->execute(['nv' => $employeeId, 'id' => $maPhieuXuat]);

            if (($px['loaiXuat'] ?? '') === 'XUAT_CHUYEN_KHO' && !empty($px['maChungTuThamChieu'])) {
                $this->db->prepare("UPDATE phieu_dieu_chuyen_noi_bo SET trangThai = 'DANG_CHUYEN' WHERE maPhieuDieuChuyen = :pdc AND trangThai = 'CHO_CHUYEN'")
                    ->execute(['pdc' => $px['maChungTuThamChieu']]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * B10-B11: Tạo mã phiếu, lưu phiếu xuất kho và cập nhật tồn kho trong 1 transaction.
     *
     * @param array  $order     Kết quả getOrderForExport()
     * @param array  $lines     [['ctId', 'maLo', 'maViTri', 'maSKU', 'soLuongCanXuat', 'soLuongThucXuat', 'donGia'], ...]
     * @return string Mã phiếu xuất vừa tạo
     */
    public function createPhieuXuat(array $order, array $lines, string $maNhanVien, string $ghiChu = ''): string
    {
        $this->db->beginTransaction();
        try {
            // Chặn lập trùng phiếu xuất cho cùng 1 lệnh điều phối (khóa dòng phiếu phân bổ)
            $lock = $this->db->prepare("SELECT maPhieuPhanBo FROM phieu_phan_bo_so_luong WHERE maPhieuPhanBo = :id FOR UPDATE");
            $lock->execute(['id' => $order['maPhieuPhanBo']]);
            $dup = $this->db->prepare("SELECT COUNT(*) FROM phieu_xuat_kho WHERE maChungTuThamChieu = :id AND trangThai <> 'HUY'");
            $dup->execute(['id' => $order['maPhieuPhanBo']]);
            if ((int)$dup->fetchColumn() > 0) {
                throw new \RuntimeException('Lệnh điều phối xuất này đã được lập phiếu xuất kho.');
            }

            $maPhieuXuat = $this->generateMaPhieuXuat();

            $this->db->prepare(
                "INSERT INTO phieu_xuat_kho
                    (maPhieuXuat, loaiXuat, maChungTuThamChieu, maKho, ngayLap, ngayXuat,
                     maNhanVienLap, maNhanVienXuat, trangThai, ghiChu)
                 VALUES (:ma, :loai, :ref, :kho, NOW(), NOW(), :nv, :nv2, 'DA_XUAT', :ghiChu)"
            )->execute([
                'ma'     => $maPhieuXuat,
                'loai'   => $order['loaiXuat'],
                'ref'    => $order['maPhieuPhanBo'],
                'kho'    => $order['maKhoNguon'],
                'nv'     => $maNhanVien,
                'nv2'    => $maNhanVien,
                'ghiChu' => $ghiChu !== '' ? $ghiChu : null,
            ]);

            $lockTk = $this->db->prepare(
                "SELECT soLuongThucTe, soLuongGiuCho FROM ton_kho WHERE maLo = :lo AND maViTri = :vt LIMIT 1 FOR UPDATE"
            );
            $insCt = $this->db->prepare(
                "INSERT INTO chi_tiet_phieu_xuat_kho (maPhieuXuat, maLo, maViTri, maSKU, soLuong, donGia, thanhTien)
                 VALUES (:ma, :lo, :vt, :sku, :sl, :dg, :tt)"
            );
            $updTk = $this->db->prepare(
                "UPDATE ton_kho SET soLuongThucTe = :thucTe, soLuongGiuCho = :giuCho WHERE maLo = :lo AND maViTri = :vt"
            );
            $insGd = $this->db->prepare(
                "INSERT INTO giao_dich_kho
                    (loaiGiaoDich, maChungTu, loaiChungTu, ngayGiaoDich, maLo, maViTri, maSKU,
                     soLuongThayDoi, tonTruocGiaoDich, tonSauGiaoDich, maNhanVien, ghiChu)
                 VALUES ('XUAT', :ma, 'PHIEU_XUAT_KHO', NOW(), :lo, :vt, :sku, :sl, :truoc, :sau, :nv, :ghiChu)"
            );
            $updLo = $this->db->prepare(
                "UPDATE lo_hang SET trangThai = 'DA_XUAT_HET'
                 WHERE maLo = :lo AND NOT EXISTS (SELECT 1 FROM ton_kho t WHERE t.maLo = :lo2 AND t.soLuongThucTe > 0)"
            );

            $soDongXuat = 0;
            foreach ($lines as $ln) {
                $qty = (float)$ln['soLuongThucXuat'];

                $lockTk->execute(['lo' => $ln['maLo'], 'vt' => $ln['maViTri']]);
                $tk = $lockTk->fetch(PDO::FETCH_ASSOC);
                if (!$tk) {
                    throw new \RuntimeException("Không tìm thấy tồn kho của lô {$ln['maLo']} tại vị trí {$ln['maViTri']}.");
                }

                $thucTe = (float)$tk['soLuongThucTe'];
                $giuCho = (float)$tk['soLuongGiuCho'];

                // Kiểm tra lại trong transaction (chống xuất vượt khi có người khác thao tác cùng lúc)
                if ($qty > (float)$ln['soLuongCanXuat'] + 1e-9 || $qty > $thucTe + 1e-9) {
                    throw new \DomainException("Số lượng xuất của lô {$ln['maLo']} vượt quá số lượng cần xuất hoặc tồn kho.");
                }

                // Giải phóng phần giữ chỗ của dòng lệnh điều phối (kể cả khi thực xuất ít hơn)
                $giaiPhong = min($giuCho, (float)$ln['soLuongCanXuat']);
                $thucTeMoi = round($thucTe - $qty, 3);
                $giuChoMoi = round($giuCho - $giaiPhong, 3);
                if ($giuChoMoi > $thucTeMoi) {
                    $giuChoMoi = $thucTeMoi;
                }

                $updTk->execute([
                    'thucTe' => $thucTeMoi,
                    'giuCho' => $giuChoMoi,
                    'lo'     => $ln['maLo'],
                    'vt'     => $ln['maViTri'],
                ]);

                if ($qty <= 0) {
                    continue; // Dòng không xuất: chỉ giải phóng giữ chỗ, không ghi chi tiết
                }

                $donGia = (float)$ln['donGia'];
                $insCt->execute([
                    'ma'  => $maPhieuXuat,
                    'lo'  => $ln['maLo'],
                    'vt'  => $ln['maViTri'],
                    'sku' => $ln['maSKU'],
                    'sl'  => $qty,
                    'dg'  => $donGia,
                    'tt'  => round($qty * $donGia, 2),
                ]);

                $insGd->execute([
                    'ma'     => $maPhieuXuat,
                    'lo'     => $ln['maLo'],
                    'vt'     => $ln['maViTri'],
                    'sku'    => $ln['maSKU'],
                    'sl'     => -$qty,
                    'truoc'  => $thucTe,
                    'sau'    => $thucTeMoi,
                    'nv'     => $maNhanVien,
                    'ghiChu' => "Xuất kho theo lệnh điều phối {$order['maPhieuPhanBo']}",
                ]);

                $updLo->execute(['lo' => $ln['maLo'], 'lo2' => $ln['maLo']]);
                $soDongXuat++;
            }

            if ($soDongXuat === 0) {
                throw new \DomainException('Phiếu xuất phải có ít nhất một dòng có số lượng thực xuất lớn hơn 0.');
            }

            $this->db->commit();
            return $maPhieuXuat;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
