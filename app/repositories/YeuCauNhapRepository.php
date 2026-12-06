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
                       qc.maPhieuQC, qc.ketQuaQC,
                       (SELECT COUNT(*) FROM chi_tiet_phieu_nhap_kho ct WHERE ct.maPhieuNhap = pn.maPhieuNhap) AS soDongHang
                FROM phieu_nhap_kho pn
                JOIN kho k ON pn.maKho = k.maKho
                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC
                LEFT JOIN nhan_vien nv ON pn.maNhanVienLap = nv.maNhanVien
                LEFT JOIN vw_qc_ket_qua_moi_nhat qc ON qc.loaiNghiepVu = 'NHAP' AND qc.maChungTu = pn.maPhieuNhap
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
            $stFilter = $filters['trangThai'];
            if ($stFilter === 'CHO_QC') {
                $sql .= " AND pn.trangThai = 'CHO_DIEU_PHOI' AND (qc.ketQuaQC IS NULL OR qc.ketQuaQC = 'CHO_KIEM')";
            } elseif ($stFilter === 'CHO_DIEU_PHOI') {
                $sql .= " AND pn.trangThai = 'CHO_DIEU_PHOI' AND qc.ketQuaQC = 'DAT'";
            } elseif ($stFilter === 'KHONG_DAT') {
                $sql .= " AND qc.ketQuaQC = 'KHONG_DAT'";
            } else {
                $sql .= " AND pn.trangThai = :trangThai";
                $params['trangThai'] = $stFilter;
            }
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
                       pn.tongSoLuong, pn.tongTheTich, pn.trangThai, pn.ghiChu,
                       qc.maPhieuQC, qc.ketQuaQC, qc.ngayKiemTra AS ngayQC, qc.ghiChu AS ghiChuQC,
                       nvqc.hoTen AS tenNhanVienQC,
                       (SELECT ldp.maLenhDieuPhoi FROM lenh_dieu_phoi_kho ldp WHERE ldp.maPhieuNhap = pn.maPhieuNhap ORDER BY ldp.ngayPhatLenh DESC LIMIT 1) AS maLenhDieuPhoi,
                       (SELECT ldp.trangThai FROM lenh_dieu_phoi_kho ldp WHERE ldp.maPhieuNhap = pn.maPhieuNhap ORDER BY ldp.ngayPhatLenh DESC LIMIT 1) AS trangThaiLDP
                FROM phieu_nhap_kho pn
                JOIN kho k ON pn.maKho = k.maKho
                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC
                LEFT JOIN nhan_vien nv ON pn.maNhanVienLap = nv.maNhanVien
                LEFT JOIN vw_qc_ket_qua_moi_nhat qc ON qc.loaiNghiepVu = 'NHAP' AND qc.maChungTu = pn.maPhieuNhap
                LEFT JOIN nhan_vien nvqc ON qc.maNhanVienQC = nvqc.maNhanVien
                WHERE pn.maPhieuNhap = :ma
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ma' => $maPhieuNhap]);
        $don = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$don) {
            return null;
        }

        $itemSql = "SELECT ct.id, ct.maLo, lh.soLo, lh.ngaySanXuat, lh.ngayHetHan, lh.trangThaiChatLuong,
                           ct.maSKU, mh.tenHang, mh.donViTinh, mh.loaiHang, ct.maViTriDuKien,
                           vt.maKe, vt.tang, vt.oChua,
                           ct.soLuong, ct.donGia, ct.thanhTien, ct.theTichDonVi, ct.tongTheTich
                    FROM chi_tiet_phieu_nhap_kho ct
                    JOIN mat_hang mh ON ct.maSKU = mh.maSKU
                    LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo
                    LEFT JOIN vi_tri_luu_kho vt ON ct.maViTriDuKien = vt.maViTri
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
        $stmt = $this->db->query("SELECT maKho, tenKho FROM kho WHERE trangThai = 'HOAT_DONG' ORDER BY CASE WHEN loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END, maKho ASC");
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

    public function getActiveBins(): array
    {
        $sql = "SELECT vt.maViTri, vt.maKho, vt.maKe, vt.tang, vt.oChua,
                       vt.sucChuaToiDa, vt.sucChuaDaSuDung,
                       GREATEST(0, vt.sucChuaToiDa - vt.sucChuaDaSuDung) AS sucChuaKhaDung,
                       COALESCE(SUM(tk.soLuongThucTe), 0) AS tonHienTai
                FROM vi_tri_luu_kho vt
                LEFT JOIN ton_kho tk ON tk.maViTri = vt.maViTri AND tk.soLuongThucTe > 0
                WHERE vt.trangThai = 'HOAT_DONG' AND vt.khuVucFEFO <> 'CACH_LY'
                GROUP BY vt.maViTri, vt.maKho, vt.maKe, vt.tang, vt.oChua, vt.sucChuaToiDa, vt.sucChuaDaSuDung
                ORDER BY vt.maKho ASC, vt.maKe ASC, vt.tang ASC, vt.oChua ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function generateSequentialCode(string $table, string $column, string $prefix): string
    {
        $monthPrefix = $prefix . date('ym') . '-';
        $stmt = $this->db->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE :prefix ORDER BY {$column} DESC LIMIT 1 FOR UPDATE");
        $stmt->execute(['prefix' => $monthPrefix . '%']);
        $last = $stmt->fetchColumn();
        $next = $last ? ((int) substr((string) $last, -4)) + 1 : 1;
        return $monthPrefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function getActiveTransfersForInbound(): array
    {
        $sql = "SELECT pdc.maPhieuDieuChuyen, pdc.maKhoXuat, kx.tenKho AS tenKhoXuat,
                       pdc.maKhoNhap, kn.tenKho AS tenKhoNhap, pdc.ngayDieuChuyen,
                       px.maPhieuXuat
                FROM phieu_dieu_chuyen_noi_bo pdc
                JOIN kho kx ON pdc.maKhoXuat = kx.maKho
                JOIN kho kn ON pdc.maKhoNhap = kn.maKho
                JOIN phieu_xuat_kho px ON px.maChungTuThamChieu = pdc.maPhieuDieuChuyen
                     AND px.loaiXuat = 'XUAT_CHUYEN_KHO' AND px.trangThai = 'DA_XUAT'
                WHERE pdc.trangThai = 'DANG_CHUYEN'
                ORDER BY pdc.ngayDieuChuyen DESC, pdc.maPhieuDieuChuyen DESC";
        $transfers = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $stLines = $this->db->prepare("SELECT ct.maSKU, mh.tenHang, mh.donViTinh, ct.maLo, lh.ngayHetHan, SUM(ct.soLuong) AS soLuong
            FROM chi_tiet_phieu_xuat_kho ct
            JOIN mat_hang mh ON ct.maSKU = mh.maSKU
            LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo
            WHERE ct.maPhieuXuat = :px
            GROUP BY ct.maSKU, mh.tenHang, mh.donViTinh, ct.maLo, lh.ngayHetHan
            ORDER BY MIN(ct.id) ASC");
        foreach ($transfers as &$tr) {
            $stLines->execute(['px' => $tr['maPhieuXuat']]);
            $tr['items'] = $stLines->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($tr);
        return $transfers;
    }

    public function createInboundReceipt(array $input, string $employeeId): string
    {
        $kind = trim((string) ($input['loaiNguon'] ?? 'MUA_NVL'));
        $source = trim((string) ($input['maChungTuNguon'] ?? ''));
        $warehouseId = trim((string) ($input['maKho'] ?? ''));
        $note = trim((string) ($input['ghiChu'] ?? ''));

        $rawItems = $input['items'] ?? null;
        if (!is_array($rawItems)) {
            if (isset($input['maSKU']) || isset($input['maLo']) || isset($input['soLuong'])) {
                $rawItems = [[
                    'maSKU'      => $input['maSKU'] ?? '',
                    'maLo'       => $input['maLo'] ?? '',
                    'ngayHetHan' => $input['ngayHetHan'] ?? '',
                    'soLuong'    => $input['soLuong'] ?? '',
                ]];
            } else {
                $rawItems = [];
            }
        }
        $items = array_values($rawItems);

        if (!in_array($kind, ['MUA_NVL', 'SAN_XUAT', 'TRA_VE_LOI', 'DIEU_CHUYEN'], true)) {
            throw new \DomainException('Nguồn nhập không hợp lệ.');
        }
        if ($employeeId === '') {
            throw new \DomainException('Tài khoản chưa liên kết mã nhân viên.');
        }
        if ($kind === 'TRA_VE_LOI' && $source === '') {
            throw new \DomainException('Hàng lỗi trả về phải nhập số biên bản hoặc chứng từ nguồn.');
        }
        if ($kind === 'DIEU_CHUYEN' && $source === '') {
            throw new \DomainException('Vui lòng chọn phiếu điều chuyển nội bộ.');
        }

        $this->db->beginTransaction();
        try {
            if ($kind === 'DIEU_CHUYEN') {
                $stPdc = $this->db->prepare("SELECT * FROM phieu_dieu_chuyen_noi_bo WHERE maPhieuDieuChuyen = :pdc FOR UPDATE");
                $stPdc->execute(['pdc' => $source]);
                $pdc = $stPdc->fetch(PDO::FETCH_ASSOC);
                if (!$pdc || $pdc['trangThai'] !== 'DANG_CHUYEN') {
                    throw new \DomainException("Phiếu điều chuyển {$source} không tồn tại hoặc không ở trạng thái Đang chuyển.");
                }
                $chkDupPdc = $this->db->prepare("SELECT COUNT(*) FROM phieu_nhap_kho WHERE trangThai <> 'HUY' AND ghiChu LIKE :pat");
                $chkDupPdc->execute(['pat' => '[DIEU_CHUYEN · ' . $source . ']%']);
                if ((int) $chkDupPdc->fetchColumn() > 0) {
                    throw new \DomainException("Phiếu điều chuyển {$source} đã được lập phiếu nhập kho trước đó.");
                }
                $warehouseId = $pdc['maKhoNhap'];

                $stPxItems = $this->db->prepare("SELECT ct.maSKU, ct.maLo, lh.ngayHetHan, SUM(ct.soLuong) AS soLuong
                    FROM phieu_xuat_kho px
                    JOIN chi_tiet_phieu_xuat_kho ct ON ct.maPhieuXuat = px.maPhieuXuat
                    LEFT JOIN lo_hang lh ON lh.maLo = ct.maLo
                    WHERE px.maChungTuThamChieu = :pdc AND px.loaiXuat = 'XUAT_CHUYEN_KHO' AND px.trangThai = 'DA_XUAT'
                    GROUP BY ct.maSKU, ct.maLo, lh.ngayHetHan
                    ORDER BY MIN(ct.id) ASC");
                $stPxItems->execute(['pdc' => $source]);
                $items = $stPxItems->fetchAll(PDO::FETCH_ASSOC);
            }

            if (empty($items)) {
                throw new \DomainException('Phiếu nhập kho phải có ít nhất 1 mặt hàng.');
            }

            $stWh = $this->db->prepare('SELECT * FROM kho WHERE maKho = :k FOR UPDATE');
            $stWh->execute(['k' => $warehouseId]);
            $wh = $stWh->fetch(PDO::FETCH_ASSOC);
            if (!$wh || ($wh['trangThai'] ?? '') !== 'HOAT_DONG') {
                throw new \DomainException('Kho tiếp nhận không tồn tại hoặc không hoạt động.');
            }

            $stProd = $this->db->prepare('SELECT * FROM mat_hang WHERE maSKU = :sku FOR UPDATE');
            $stLot = $this->db->prepare('SELECT * FROM lo_hang WHERE maLo = :id FOR UPDATE');
            $stInsLot = $this->db->prepare("INSERT INTO lo_hang (maLo, soLo, maSKU, ngayNhap, ngayHetHan, trangThaiChatLuong, trangThai)
                VALUES (:id, :batch, :sku, CURDATE(), :expiry, 'CHO_KIEM', 'HOAT_DONG')");

            $seenPairs = [];
            $resolvedItems = [];
            $totalQty = 0.0;

            foreach ($items as $idx => $row) {
                $rowNum = $idx + 1;
                $sku = trim((string) ($row['maSKU'] ?? ''));
                $lotId = trim((string) ($row['maLo'] ?? ''));
                $expiry = trim((string) ($row['ngayHetHan'] ?? ''));
                $qtyInput = trim((string) ($row['soLuong'] ?? ''));

                if ($sku === '') {
                    throw new \DomainException("Dòng {$rowNum}: Vui lòng chọn Mặt hàng / SKU.");
                }
                if (!preg_match('/^[A-Za-z0-9_-]{2,30}$/', $lotId)) {
                    throw new \DomainException("Dòng {$rowNum}: Mã lô phải có 2–30 ký tự chữ, số, gạch ngang hoặc gạch dưới.");
                }
                if (!preg_match('/^\d{1,12}(?:\.\d{1,3})?$/', $qtyInput) || (float) $qtyInput <= 0) {
                    throw new \DomainException("Dòng {$rowNum}: Số lượng nhập phải lớn hơn 0 và tối đa 3 chữ số thập phân.");
                }
                $qty = round((float) $qtyInput, 3);

                $pairKey = $sku . '|' . $lotId;
                if (isset($seenPairs[$pairKey])) {
                    throw new \DomainException("Dòng {$rowNum}: Trùng mặt hàng {$sku} và mã lô {$lotId} trong cùng một phiếu.");
                }
                $seenPairs[$pairKey] = true;

                $stProd->execute(['sku' => $sku]);
                $product = $stProd->fetch(PDO::FETCH_ASSOC);
                if (!$product || $product['trangThai'] !== 'DANG_KINH_DOANH') {
                    throw new \DomainException("Dòng {$rowNum}: Mặt hàng / SKU {$sku} không tồn tại hoặc đã ngừng kinh doanh.");
                }
                if (!\App\Services\SlottingPolicy::warehouseMatches($wh, $product)) {
                    throw new \DomainException("Dòng {$rowNum}: Kho tiếp nhận {$warehouseId} không phù hợp loại hàng {$sku}.");
                }
                if ($kind === 'SAN_XUAT' && $product['loaiHang'] !== 'THANH_PHAM') {
                    throw new \DomainException("Dòng {$rowNum}: Nhập từ sản xuất chỉ áp dụng cho thành phẩm.");
                }
                if ($kind === 'MUA_NVL' && $product['loaiHang'] === 'THANH_PHAM') {
                    throw new \DomainException("Dòng {$rowNum}: Mua nguyên vật liệu / bao bì không áp dụng cho thành phẩm.");
                }

                $stLot->execute(['id' => $lotId]);
                $lot = $stLot->fetch(PDO::FETCH_ASSOC);
                if ($kind === 'TRA_VE_LOI' && $lot) {
                    throw new \DomainException("Dòng {$rowNum}: Hàng lỗi trả về phải tạo mã lô mới.");
                }
                if ($kind === 'DIEU_CHUYEN') {
                    if (!$lot || $lot['maSKU'] !== $sku || $lot['trangThai'] !== 'HOAT_DONG') {
                        throw new \DomainException("Dòng {$rowNum}: Lô điều chuyển {$lotId} không hợp lệ hoặc không hoạt động.");
                    }
                } elseif (!$lot) {
                    if ((int) $product['coHanSuDung'] === 1 && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry) || $expiry < date('Y-m-d'))) {
                        throw new \DomainException("Dòng {$rowNum}: Mặt hàng có hạn sử dụng phải nhập hạn dùng hợp lệ và chưa hết hạn.");
                    }
                    if ($expiry !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry) || !checkdate((int) substr($expiry, 5, 2), (int) substr($expiry, 8, 2), (int) substr($expiry, 0, 4)))) {
                        throw new \DomainException("Dòng {$rowNum}: Ngày hết hạn không hợp lệ.");
                    }
                    $stInsLot->execute(['id' => $lotId, 'batch' => $lotId, 'sku' => $sku, 'expiry' => $expiry !== '' ? $expiry : null]);
                } elseif ($lot['maSKU'] !== $sku || $lot['trangThaiChatLuong'] === 'CACH_LY' || $lot['trangThai'] !== 'HOAT_DONG'
                    || ($lot['ngayHetHan'] !== null && $lot['ngayHetHan'] < date('Y-m-d'))) {
                    throw new \DomainException("Dòng {$rowNum}: Lô hiện có {$lotId} phải đúng SKU, không bị cách ly, còn hạn và đang hoạt động.");
                }

                $resolvedItems[] = [
                    'maSKU'   => $sku,
                    'maLo'    => $lotId,
                    'soLuong' => $qty,
                ];
                $totalQty = round($totalQty + $qty, 3);
            }

            $pnCode = $this->generateSequentialCode('phieu_nhap_kho', 'maPhieuNhap', 'PNK-');
            $fullNote = trim('[' . $kind . ($source !== '' ? ' · ' . $source : '') . '] ' . $note);
            $validDonMua = null;
            if ($source !== '' && $kind === 'MUA_NVL') {
                $chkDm = $this->db->prepare('SELECT maDonMua FROM don_mua_hang WHERE maDonMua = :id LIMIT 1');
                $chkDm->execute(['id' => $source]);
                if ($chkDm->fetchColumn()) {
                    $validDonMua = $source;
                }
            }

            $st = $this->db->prepare("INSERT INTO phieu_nhap_kho
                (maPhieuNhap, maDonMua, maKho, maNCC, ngayLap, maNhanVienLap, tongSoLuong, tongTheTich, trangThai, ghiChu)
                VALUES (:id, :src, :wh, NULL, NOW(), :nv, :qty, :vol, 'CHO_DIEU_PHOI', :note)");
            $st->execute([
                'id'   => $pnCode,
                'src'  => $validDonMua,
                'wh'   => $warehouseId,
                'nv'   => $employeeId,
                'qty'  => $totalQty,
                'vol'  => $totalQty,
                'note' => $fullNote,
            ]);

            $stCt = $this->db->prepare("INSERT INTO chi_tiet_phieu_nhap_kho
                (maPhieuNhap, maLo, maSKU, maViTriDuKien, soLuong, donGia, thanhTien, theTichDonVi, tongTheTich)
                VALUES (:pn, :lot, :sku, NULL, :qty, 0, 0, 1.000, :vol)");
            foreach ($resolvedItems as $ri) {
                $stCt->execute([
                    'pn'  => $pnCode,
                    'lot' => $ri['maLo'],
                    'sku' => $ri['maSKU'],
                    'qty' => $ri['soLuong'],
                    'vol' => $ri['soLuong'],
                ]);
            }

            $this->db->commit();
            return $pnCode;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function completeInboundReceipt(string $maPhieuNhap, string $employeeId, array $binOverrides = []): void
    {
        if ($employeeId === '') {
            throw new \DomainException('Tài khoản chưa liên kết mã nhân viên.');
        }
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM phieu_nhap_kho WHERE maPhieuNhap = :id FOR UPDATE');
            $st->execute(['id' => $maPhieuNhap]);
            $pn = $st->fetch(PDO::FETCH_ASSOC);
            if (!$pn) {
                throw new \DomainException('Không tìm thấy phiếu nhập kho.');
            }
            if ($pn['trangThai'] === 'DA_NHAP') {
                throw new \DomainException('Phiếu nhập kho đã được hoàn tất trước đó.');
            }
            if ($pn['trangThai'] === 'CHO_DIEU_PHOI') {
                throw new \DomainException('Phiếu nhập kho chưa được QLK điều phối vị trí ô kệ.');
            }
            if ($pn['trangThai'] !== 'DA_DIEU_PHOI') {
                throw new \DomainException('Phiếu nhập kho không ở trạng thái cho phép hoàn tất nhập.');
            }

            $stQc = $this->db->prepare("SELECT ketQuaQC FROM vw_qc_ket_qua_moi_nhat WHERE loaiNghiepVu = 'NHAP' AND maChungTu = :id LIMIT 1");
            $stQc->execute(['id' => $maPhieuNhap]);
            $qcRes = $stQc->fetchColumn();
            if ($qcRes !== 'DAT') {
                throw new \DomainException('Hàng chưa đạt chuẩn kiểm định QA/QC, không thể hoàn tất nhập kho!');
            }

            $stWh = $this->db->prepare('SELECT * FROM kho WHERE maKho = :k FOR UPDATE');
            $stWh->execute(['k' => $pn['maKho']]);
            $wh = $stWh->fetch(PDO::FETCH_ASSOC);
            if (!$wh || $wh['trangThai'] !== 'HOAT_DONG') {
                throw new \DomainException('Kho tiếp nhận không hoạt động.');
            }

            $stItems = $this->db->prepare('SELECT * FROM chi_tiet_phieu_nhap_kho WHERE maPhieuNhap = :id ORDER BY id ASC');
            $stItems->execute(['id' => $maPhieuNhap]);
            $items = $stItems->fetchAll(PDO::FETCH_ASSOC);
            if (empty($items)) {
                throw new \DomainException('Phiếu nhập kho chưa có chi tiết hàng hóa.');
            }

            $hasSkuCol = (int) $this->db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ton_kho' AND COLUMN_NAME='maSKU'")->fetchColumn() > 0;
            $totalAdded = 0.0;

            foreach ($items as $ct) {
                $qty = round((float) $ct['soLuong'], 3);
                $vt = trim((string) ($binOverrides[$ct['id']] ?? $ct['maViTriDuKien'] ?? ''));
                if ($vt === '') {
                    throw new \DomainException('Vui lòng chọn vị trí ô lưu trữ cho mặt hàng ' . $ct['maSKU'] . '.');
                }
                $stBin = $this->db->prepare('SELECT * FROM vi_tri_luu_kho WHERE maViTri = :vt FOR UPDATE');
                $stBin->execute(['vt' => $vt]);
                $bin = $stBin->fetch(PDO::FETCH_ASSOC);
                if (!$bin || $bin['maKho'] !== $pn['maKho'] || $bin['trangThai'] !== 'HOAT_DONG' || $bin['khuVucFEFO'] === 'CACH_LY') {
                    throw new \DomainException("Vị trí {$vt} không hợp lệ hoặc đang bảo trì.");
                }
                $stOther = $this->db->prepare('SELECT COUNT(*) FROM ton_kho WHERE maViTri = :vt AND maLo <> :lo AND soLuongThucTe > 0');
                $stOther->execute(['vt' => $vt, 'lo' => $ct['maLo']]);
                if ((int) $stOther->fetchColumn() > 0) {
                    throw new \DomainException("Vị trí {$vt} đang chứa lô hàng khác.");
                }
                if ((float) $bin['sucChuaDaSuDung'] + $qty > (float) $bin['sucChuaToiDa'] + 0.0001) {
                    throw new \DomainException("Vị trí {$vt} không đủ sức chứa còn lại.");
                }

                $stTk = $this->db->prepare('SELECT id, soLuongThucTe FROM ton_kho WHERE maLo = :lo AND maViTri = :vt FOR UPDATE');
                $stTk->execute(['lo' => $ct['maLo'], 'vt' => $vt]);
                $stock = $stTk->fetch(PDO::FETCH_ASSOC);
                $before = (float) ($stock['soLuongThucTe'] ?? 0);
                $after = round($before + $qty, 3);

                if ($stock) {
                    $this->db->prepare('UPDATE ton_kho SET soLuongThucTe = soLuongThucTe + :q WHERE id = :id')
                        ->execute(['q' => $qty, 'id' => $stock['id']]);
                } elseif ($hasSkuCol) {
                    $this->db->prepare('INSERT INTO ton_kho (maLo, maViTri, maSKU, soLuongThucTe, soLuongGiuCho) VALUES (:lo, :vt, :sku, :q, 0)')
                        ->execute(['lo' => $ct['maLo'], 'vt' => $vt, 'sku' => $ct['maSKU'], 'q' => $qty]);
                } else {
                    $this->db->prepare('INSERT INTO ton_kho (maLo, maViTri, soLuongThucTe, soLuongGiuCho) VALUES (:lo, :vt, :q, 0)')
                        ->execute(['lo' => $ct['maLo'], 'vt' => $vt, 'q' => $qty]);
                }

                $this->db->prepare('UPDATE vi_tri_luu_kho SET sucChuaDaSuDung = sucChuaDaSuDung + :q WHERE maViTri = :vt')
                    ->execute(['q' => $qty, 'vt' => $vt]);
                $this->db->prepare("INSERT INTO giao_dich_kho
                    (loaiGiaoDich, maChungTu, loaiChungTu, ngayGiaoDich, maLo, maViTri, maSKU, soLuongThayDoi, tonTruocGiaoDich, tonSauGiaoDich, maNhanVien, ghiChu)
                    VALUES ('NHAP', :ct, 'PHIEU_NHAP', NOW(), :lo, :vt, :sku, :q, :before, :after, :nv, :note)")
                    ->execute([
                        'ct' => $maPhieuNhap, 'lo' => $ct['maLo'], 'vt' => $vt, 'sku' => $ct['maSKU'],
                        'q' => $qty, 'before' => $before, 'after' => $after, 'nv' => $employeeId,
                        'note' => 'Hoàn tất nhập kho từ phiếu ' . $maPhieuNhap,
                    ]);
                $totalAdded += $qty;
            }

            $this->db->prepare('UPDATE kho SET sucChuaDaSuDung = sucChuaDaSuDung + :q WHERE maKho = :k')
                ->execute(['q' => round($totalAdded, 3), 'k' => $pn['maKho']]);
            $this->db->prepare("UPDATE phieu_nhap_kho SET trangThai = 'DA_NHAP', ngayNhap = NOW() WHERE maPhieuNhap = :id")
                ->execute(['id' => $maPhieuNhap]);

            if (preg_match('/^\[DIEU_CHUYEN\s*·\s*(PDC-[A-Z0-9-]+)\]/u', (string) ($pn['ghiChu'] ?? ''), $mPdc)) {
                $this->db->prepare("UPDATE phieu_dieu_chuyen_noi_bo SET trangThai = 'HOAN_THANH' WHERE maPhieuDieuChuyen = :pdc AND trangThai = 'DANG_CHUYEN'")
                    ->execute(['pdc' => $mPdc[1]]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
