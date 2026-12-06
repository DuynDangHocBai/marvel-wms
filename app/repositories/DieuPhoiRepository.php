<?php



namespace App\Repositories;



use App\Core\Database;

use PDO;



/**

 * Repository: Điều phối nhập kho & Quản lý lệnh điều phối (Prompt 6 - QLK, NVK)

 */

class DieuPhoiRepository
{

    private PDO $db;



    public function __construct()
    {

        $this->db = Database::getConnection();

    }



    /**

     * Lấy danh sách phiếu nhập kho đang chờ điều phối (CHO_DIEU_PHOI)

     */

    public function getPendingInboundRequests(?string $keyword = null, ?string $maKho = null, bool $onlyQcPassed = false): array
    {

        $sql = "SELECT pn.maPhieuNhap, pn.maKho, k.tenKho, k.trangThai AS trangThaiKho,

                       pn.maDonMua, pn.maNCC, ncc.tenNCC,

                       pn.ngayLap, pn.ngayHenGiao, pn.tongSoLuong, pn.tongTheTich,

                       pn.trangThai, pn.ghiChu,

                       COUNT(ct.id) AS soDongHang

                FROM phieu_nhap_kho pn

                JOIN kho k ON pn.maKho = k.maKho

                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC

                LEFT JOIN chi_tiet_phieu_nhap_kho ct ON pn.maPhieuNhap = ct.maPhieuNhap

                WHERE pn.trangThai = 'CHO_DIEU_PHOI'";

        if ($onlyQcPassed) {
            $sql .= " AND EXISTS (
                SELECT 1 FROM vw_qc_ket_qua_moi_nhat q
                WHERE q.loaiNghiepVu = 'NHAP' AND q.maChungTu = pn.maPhieuNhap AND q.ketQuaQC = 'DAT'
            )";
        }



        $params = [];

        if (!empty($keyword)) {

            $sql .= " AND (pn.maPhieuNhap LIKE :kw OR pn.maDonMua LIKE :kw OR k.tenKho LIKE :kw OR ncc.tenNCC LIKE :kw)";

            $params['kw'] = '%' . trim($keyword) . '%';

        }

        if (!empty($maKho)) {

            $sql .= " AND pn.maKho = :maKho";

            $params['maKho'] = $maKho;

        }



        $sql .= " GROUP BY pn.maPhieuNhap, pn.maKho, k.tenKho, k.trangThai,

                           pn.maDonMua, pn.maNCC, ncc.tenNCC,

                           pn.ngayLap, pn.ngayHenGiao, pn.tongSoLuong, pn.tongTheTich,

                           pn.trangThai, pn.ghiChu

                  ORDER BY pn.ngayLap DESC, pn.maPhieuNhap DESC";



        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }



    /**

     * Lấy tất cả phiếu nhập kho (cho tab Lịch sử / Tra cứu)

     */

    public function getAllInboundRequests(array $filters = []): array
    {

        $sql = "SELECT pn.maPhieuNhap, pn.maKho, k.tenKho,

                       pn.maDonMua, pn.maNCC, ncc.tenNCC,

                       pn.ngayLap, pn.ngayHenGiao, pn.ngayNhap,

                       pn.tongSoLuong, pn.tongTheTich, pn.trangThai, pn.ghiChu,

                       ldp.maLenhDieuPhoi, ldp.trangThai AS trangThaiLDP

                FROM phieu_nhap_kho pn

                JOIN kho k ON pn.maKho = k.maKho

                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC

                LEFT JOIN lenh_dieu_phoi_kho ldp ON pn.maPhieuNhap = ldp.maPhieuNhap

                WHERE 1=1";



        $params = [];

        if (!empty($filters['keyword'])) {

            $sql .= " AND (pn.maPhieuNhap LIKE :kw OR pn.maDonMua LIKE :kw OR k.tenKho LIKE :kw OR ncc.tenNCC LIKE :kw)";

            $params['kw'] = '%' . trim($filters['keyword']) . '%';

        }

        if (!empty($filters['maKho'])) {

            $sql .= " AND pn.maKho = :maKho";

            $params['maKho'] = $filters['maKho'];

        }

        if (!empty($filters['trangThai'])) {

            $sql .= " AND pn.trangThai = :trangThai";

            $params['trangThai'] = $filters['trangThai'];

        }



        $sql .= " ORDER BY CASE pn.trangThai
                    WHEN 'CHO_DIEU_PHOI' THEN 1
                    WHEN 'DA_DIEU_PHOI' THEN 2
                    WHEN 'DA_NHAP' THEN 3
                    ELSE 4
                  END, pn.ngayLap DESC, pn.maPhieuNhap DESC";



        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }



    /**

     * Chi tiết phiếu nhập kho kèm mặt hàng và thông tin lô / kiểm định QC

     */

    public function getInboundRequest(string $maPhieuNhap): ?array
    {

        $sql = "SELECT pn.maPhieuNhap, pn.maKho, k.tenKho, k.trangThai AS trangThaiKho,

                       k.sucChuaToiDa, k.sucChuaDaSuDung, k.sucChuaDaHenNhap,

                       (k.sucChuaToiDa - k.sucChuaDaSuDung - k.sucChuaDaHenNhap) AS sucChuaKhaDungKho,

                       pn.maDonMua, pn.maNCC, ncc.tenNCC,

                       pn.ngayLap, pn.ngayHenGiao, pn.ngayNhap, pn.maNhanVienLap,

                       nv.hoTen AS tenNhanVienLap,

                       pn.tongSoLuong, pn.tongTheTich, pn.trangThai, pn.ghiChu

                FROM phieu_nhap_kho pn

                JOIN kho k ON pn.maKho = k.maKho

                LEFT JOIN nha_cung_cap ncc ON pn.maNCC = ncc.maNCC

                LEFT JOIN nhan_vien nv ON pn.maNhanVienLap = nv.maNhanVien

                WHERE pn.maPhieuNhap = :id

                LIMIT 1";



        $stmt = $this->db->prepare($sql);

        $stmt->execute(['id' => $maPhieuNhap]);

        $req = $stmt->fetch(PDO::FETCH_ASSOC);



        if (!$req) {

            return null;

        }



        $itemSql = "SELECT ct.id, ct.maLo, ct.maSKU, mh.tenHang, mh.loaiHang, mh.nhomHang, mh.donViTinh,

                           ct.soLuong, ct.theTichDonVi, ct.tongTheTich,

                           lh.ngaySanXuat, lh.ngayHetHan, lh.trangThaiChatLuong, lh.trangThai AS trangThaiLo,

                           DATEDIFF(lh.ngayHetHan, CURDATE()) AS soNgayConLai

                    FROM chi_tiet_phieu_nhap_kho ct

                    JOIN mat_hang mh ON ct.maSKU = mh.maSKU

                    LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo

                    WHERE ct.maPhieuNhap = :id

                    ORDER BY ct.id ASC";



        $iStmt = $this->db->prepare($itemSql);

        $iStmt->execute(['id' => $maPhieuNhap]);

        $req['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);
        // Đồng bộ số thể tích/đơn vị theo tổng thể tích của chứng từ để tránh lệch do làm tròn trong seed.
        foreach ($req['items'] as &$entry) {
            $quantity = (float) ($entry['soLuong'] ?? 0);
            $volume = (float) ($entry['tongTheTich'] ?? 0);
            if ($quantity > 0 && $volume > 0)
                $entry['theTichDonVi'] = $volume / $quantity;
        }
        unset($entry);
        $latest = $this->db->prepare("SELECT maLenhDieuPhoi FROM lenh_dieu_phoi_kho
            WHERE maPhieuNhap=:pn AND trangThai<>'HUY' ORDER BY ngayPhatLenh DESC LIMIT 1");
        $latest->execute(['pn' => $maPhieuNhap]);
        $req['maLenhDieuPhoi'] = $latest->fetchColumn() ?: null;




        return $req;

    }



    /**
     * Truy xuất TOÀN BỘ lệnh và dòng phân bổ của một phiếu nhập.
     * Số lượng lấy từ chi_tiet_lenh_dieu_phoi, không suy ra từ số lượng nhập.
     * Dùng các cột của schema gốc; nhãn quy hoạch kệ/ô là tùy chọn.
     *
     * @return array{orders:array,lines:array,shelves:array,totalAllocated:float,totalDone:float}
     */
    public function getInboundDispatchBreakdown(string $maPhieuNhap): array
    {
        $ordersSql = "SELECT ldp.maLenhDieuPhoi, ldp.maPhieuNhap, ldp.ngayPhatLenh,
                             ldp.trangThai, ldp.maNhanVienThucHien,
                             nv.hoTen AS tenNhanVienThucHien
                      FROM lenh_dieu_phoi_kho ldp
                      LEFT JOIN nhan_vien nv ON nv.maNhanVien = ldp.maNhanVienThucHien
                      WHERE ldp.maPhieuNhap = :maPhieuNhap
                      ORDER BY ldp.ngayPhatLenh DESC, ldp.maLenhDieuPhoi DESC";
        $ordersStmt = $this->db->prepare($ordersSql);
        $ordersStmt->execute(['maPhieuNhap' => $maPhieuNhap]);
        $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [
            'orders' => $orders,
            'lines' => [],
            'shelves' => [],
            'totalAllocated' => 0.0,
            'totalDone' => 0.0,
            'totalsByUnit' => [],
        ];
        if (!$orders) {
            return $result;
        }

        // Chạy được trên schema gốc; nếu đã áp dụng migration thì lấy thêm
        // tên/công dụng kệ và vùng FEFO để hiển thị rõ hơn.
        $hasShelfPlan = (int) $this->db->query(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'quy_hoach_ke'"
        )->fetchColumn() > 0;
        $hasSlotZone = (int) $this->db->query(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'vi_tri_luu_kho'
               AND column_name = 'khuVucFEFO'"
        )->fetchColumn() > 0;

        $shelfFields = $hasShelfPlan
            ? 'q.tenKe, q.vaiTroKe, q.moTa AS moTaKe'
            : 'NULL AS tenKe, NULL AS vaiTroKe, NULL AS moTaKe';
        $shelfJoin = $hasShelfPlan
            ? 'LEFT JOIN quy_hoach_ke q ON q.maKho = vt.maKho AND q.maKe = vt.maKe'
            : '';
        $slotFields = $hasSlotZone
            ? 'vt.khuVucFEFO, vt.ghiChuViTri'
            : 'NULL AS khuVucFEFO, NULL AS ghiChuViTri';

        $sql = "SELECT ct.id, ct.maLenhDieuPhoi,
                       ldp.trangThai AS trangThaiLenh,
                       ct.maSKU, mh.tenHang, mh.donViTinh,
                       ct.maLo, lh.ngayHetHan,
                       ct.maViTri, vt.maKho, vt.maKe, vt.tang, vt.oChua,
                       {$shelfFields}, {$slotFields},
                       ct.soLuongDieuPhoi, ct.soLuongThucHien,
                       ct.trangThai AS trangThaiDong
                FROM lenh_dieu_phoi_kho ldp
                JOIN chi_tiet_lenh_dieu_phoi ct
                  ON ct.maLenhDieuPhoi = ldp.maLenhDieuPhoi
                JOIN vi_tri_luu_kho vt ON vt.maViTri = ct.maViTri
                LEFT JOIN mat_hang mh ON mh.maSKU = ct.maSKU
                LEFT JOIN lo_hang lh ON lh.maLo = ct.maLo
                {$shelfJoin}
                WHERE ldp.maPhieuNhap = :maPhieuNhap
                ORDER BY ldp.ngayPhatLenh DESC, ldp.maLenhDieuPhoi DESC,
                         vt.maKe ASC, vt.tang ASC, vt.oChua ASC, ct.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maPhieuNhap' => $maPhieuNhap]);
        $result['lines'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $shelves = [];
        foreach ($result['lines'] as &$line) {
            $line['soLuongDieuPhoi'] = (float) $line['soLuongDieuPhoi'];
            $line['soLuongThucHien'] = (float) $line['soLuongThucHien'];
            // Lệnh hủy vẫn hiển thị lịch sử, nhưng không tính như hàng cần xếp.
            $line['laLenhHieuLuc'] = $line['trangThaiLenh'] !== 'HUY';
            $line['soLuongConXep'] = $line['laLenhHieuLuc']
                ? max(0.0, $line['soLuongDieuPhoi'] - $line['soLuongThucHien'])
                : 0.0;
            if (!$line['laLenhHieuLuc']) {
                continue;
            }
            $result['totalAllocated'] += $line['soLuongDieuPhoi'];
            $result['totalDone'] += $line['soLuongThucHien'];
            // Nhóm theo kho + kệ; nếu cùng kệ có nhiều lô, tổng vẫn chính xác.
            $unit = (string) ($line['donViTinh'] ?? '');
            if (!isset($result['totalsByUnit'][$unit])) {
                $result['totalsByUnit'][$unit] = ['allocated' => 0.0, 'done' => 0.0];
            }
            $result['totalsByUnit'][$unit]['allocated'] += $line['soLuongDieuPhoi'];
            $result['totalsByUnit'][$unit]['done'] += $line['soLuongThucHien'];
            $key = (string) $line['maKho'] . '|' . (string) $line['maKe'] . '|' . $unit;
            if (!isset($shelves[$key])) {
                $shelves[$key] = [
                    'maKho' => $line['maKho'],
                    'maKe' => $line['maKe'],
                    'tenKe' => $line['tenKe'],
                    'vaiTroKe' => $line['vaiTroKe'],
                    'soViTri' => [],
                    'soLuongDieuPhoi' => 0.0,
                    'soLuongThucHien' => 0.0,
                    'donViTinh' => $unit,
                ];
            }
            $shelves[$key]['soViTri'][$line['maViTri']] = true;
            $shelves[$key]['soLuongDieuPhoi'] += $line['soLuongDieuPhoi'];
            $shelves[$key]['soLuongThucHien'] += $line['soLuongThucHien'];
        }
        unset($line);
        foreach ($shelves as &$shelf) {
            $shelf['soViTri'] = count($shelf['soViTri']);
            $shelf['soLuongConXep'] = max(0.0, $shelf['soLuongDieuPhoi'] - $shelf['soLuongThucHien']);
        }
        unset($shelf);
        $result['shelves'] = array_values($shelves);
        return $result;
    }

    /**

     * Lấy thông tin kho

     */

    public function getWarehouse(string $maKho): ?array
    {

        $sql = "SELECT maKho, tenKho, diaDiem, loaiKho, sucChuaToiDa, sucChuaDaSuDung, sucChuaDaHenNhap,

                       (sucChuaToiDa - sucChuaDaSuDung - sucChuaDaHenNhap) AS sucChuaKhaDung,

                       trangThai

                FROM kho

                WHERE maKho = :maKho

                LIMIT 1";



        $stmt = $this->db->prepare($sql);

        $stmt->execute(['maKho' => $maKho]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;

    }



    /**

     * Danh sách tất cả các kho

     */

    public function getWarehouses(): array
    {

        $sql = "SELECT maKho, tenKho, diaDiem, loaiKho, sucChuaToiDa, sucChuaDaSuDung, sucChuaDaHenNhap,

                       (sucChuaToiDa - sucChuaDaSuDung - sucChuaDaHenNhap) AS sucChuaKhaDung,

                       trangThai

                FROM kho

                ORDER BY CASE WHEN loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END, maKho ASC";



        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }



    /**

     * Lấy danh sách vị trí lưu kho khả dụng trong kho (trạng thái HOAT_DONG, còn sức chứa)

     */

    public function getAvailablePositionsForWarehouse(string $maKho, ?string $loaiHang = null): array
    {
        $sql = "SELECT vt.maViTri, vt.maKho, vt.maKe, vt.tang, vt.oChua,
                       vt.loaiHangLuuTru, vt.maSKUUuTien, vt.khuVucFEFO, vt.ghiChuViTri,
                       q.tenKe, q.maSKUUuTien AS maSKUKe, q.nhomHangUuTien AS nhomHangKe,
                       q.vaiTroKe, q.moTa AS moTaKe, q.trangThai AS trangThaiKe,
                       vt.sucChuaToiDa, vt.sucChuaDaSuDung, vt.trangThai,
                        (SELECT COALESCE(SUM(tk.soLuongThucTe * COALESCE(
                            (SELECT MAX(c.tongTheTich/NULLIF(c.soLuong,0)) FROM chi_tiet_phieu_nhap_kho c
                             WHERE c.maLo=tk.maLo AND c.tongTheTich > 0), 0)), 0)
                         FROM ton_kho tk WHERE tk.maViTri = vt.maViTri) AS soLuongTonTheoLo,
                        (SELECT COALESCE(SUM(GREATEST(dp.soLuongDieuPhoi-dp.soLuongThucHien, 0) * COALESCE(
                            (SELECT MAX(c.tongTheTich/NULLIF(c.soLuong,0)) FROM chi_tiet_phieu_nhap_kho c
                             WHERE c.maLo=dp.maLo AND c.maSKU=dp.maSKU AND c.tongTheTich > 0), 0)), 0)
                         FROM chi_tiet_lenh_dieu_phoi dp
                         JOIN lenh_dieu_phoi_kho ldp ON ldp.maLenhDieuPhoi = dp.maLenhDieuPhoi
                         WHERE dp.maViTri = vt.maViTri AND dp.trangThai = 'CHO_NHAP'
                           AND ldp.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')) AS sucChuaDaHenNhapViTri,
                       (SELECT GROUP_CONCAT(DISTINCT lh.maSKU ORDER BY lh.maSKU SEPARATOR ',')
                        FROM ton_kho tk JOIN lo_hang lh ON lh.maLo = tk.maLo
                        WHERE tk.maViTri = vt.maViTri AND tk.soLuongThucTe > 0) AS skusTon,
                       (SELECT GROUP_CONCAT(DISTINCT tk.maLo ORDER BY tk.maLo SEPARATOR ',')
                        FROM ton_kho tk WHERE tk.maViTri = vt.maViTri AND tk.soLuongThucTe > 0) AS losTon,
                       (SELECT GROUP_CONCAT(DISTINCT dp.maSKU ORDER BY dp.maSKU SEPARATOR ',')
                        FROM chi_tiet_lenh_dieu_phoi dp
                        JOIN lenh_dieu_phoi_kho ldp ON ldp.maLenhDieuPhoi = dp.maLenhDieuPhoi
                        WHERE dp.maViTri = vt.maViTri AND dp.trangThai = 'CHO_NHAP'
                          AND ldp.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')) AS skusChoNhap,
                       (SELECT GROUP_CONCAT(DISTINCT dp.maLo ORDER BY dp.maLo SEPARATOR ',')
                        FROM chi_tiet_lenh_dieu_phoi dp
                        JOIN lenh_dieu_phoi_kho ldp ON ldp.maLenhDieuPhoi = dp.maLenhDieuPhoi
                        WHERE dp.maViTri = vt.maViTri AND dp.trangThai = 'CHO_NHAP'
                          AND ldp.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')) AS losChoNhap
                FROM vi_tri_luu_kho vt
                LEFT JOIN quy_hoach_ke q ON q.maKho = vt.maKho AND q.maKe = vt.maKe
                WHERE vt.maKho = :maKho AND vt.trangThai = 'HOAT_DONG'
                  AND (q.trangThai = 'HOAT_DONG' OR q.trangThai IS NULL)";
        $params = ['maKho' => $maKho];
        if (!empty($loaiHang)) {
            if (in_array($loaiHang, ['THANH_PHAM', 'TP'], true)) {
                $sql .= " AND (vt.loaiHangLuuTru IN ('TP','THANH_PHAM','CHUNG') OR vt.loaiHangLuuTru IS NULL)";
            } else {
                $sql .= " AND (vt.loaiHangLuuTru IN ('NVL','NGUYEN_VAT_LIEU','CHUNG') OR vt.loaiHangLuuTru IS NULL)";
            }
        }
        $sql .= " ORDER BY vt.maKe, vt.tang, vt.oChua, vt.maViTri";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($positions as &$pos) {
            // Trong dữ liệu mẫu, sucChuaDaSuDung đôi khi không đồng bộ ton_kho.
            // Lấy số lớn hơn để tránh gợi ý quá sức chứa thực tế.
            $used = max((float) $pos['sucChuaDaSuDung'], (float) $pos['soLuongTonTheoLo']);
            $pos['sucChuaDaSuDung'] = $used;
            $pos['sucChuaKhaDung'] = max(
                0.0,
                (float) $pos['sucChuaToiDa'] - $used - (float) $pos['sucChuaDaHenNhapViTri']
            );
        }
        unset($pos);
        return array_values(array_filter($positions, static fn($p) => $p['sucChuaKhaDung'] > 0.000001));
    }

    /** HSD gần nhất của hàng cùng SKU thực sự còn nằm trong kho, chưa hết hạn. */
    public function getOldestStockExpiry(string $maKho, string $maSKU): ?string
    {
        $sql = "SELECT MIN(lh.ngayHetHan)
                FROM ton_kho tk
                JOIN vi_tri_luu_kho vt ON vt.maViTri = tk.maViTri
                JOIN lo_hang lh ON lh.maLo = tk.maLo
                WHERE vt.maKho = :maKho AND lh.maSKU = :maSKU
                  AND tk.soLuongThucTe > 0 AND lh.trangThaiChatLuong = 'DAT'
                  AND lh.trangThai = 'HOAT_DONG'
                  AND lh.ngayHetHan >= CURDATE()";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maKho' => $maKho, 'maSKU' => $maSKU]);
        $expiry = $stmt->fetchColumn();
        return $expiry ?: null;
    }

    /** Sơ đồ quy hoạch kệ và vai trò từng ô, kể cả ô đầy/khóa/bảo trì. */
    public function getWarehouseSlotMap(string $maKho): array
    {
        $sql = "SELECT vt.maViTri, vt.maKho, vt.maKe, vt.tang, vt.oChua,
                       vt.maSKUUuTien, vt.khuVucFEFO, vt.ghiChuViTri,
                       vt.sucChuaToiDa, vt.sucChuaDaSuDung, vt.trangThai,
                       q.tenKe, q.maSKUUuTien AS maSKUKe,
                       q.nhomHangUuTien AS nhomHangKe, q.vaiTroKe, q.moTa AS moTaKe,
                       q.trangThai AS trangThaiKe,
                       (SELECT GROUP_CONCAT(DISTINCT tk.maLo ORDER BY tk.maLo SEPARATOR ',')
                          FROM ton_kho tk WHERE tk.maViTri=vt.maViTri AND tk.soLuongThucTe > 0) AS losTon,
                       (SELECT GROUP_CONCAT(DISTINCT lh.maSKU ORDER BY lh.maSKU SEPARATOR ',')
                          FROM ton_kho tk JOIN lo_hang lh ON lh.maLo=tk.maLo
                          WHERE tk.maViTri=vt.maViTri AND tk.soLuongThucTe > 0) AS skusTon
                FROM vi_tri_luu_kho vt
                LEFT JOIN quy_hoach_ke q ON q.maKho=vt.maKho AND q.maKe=vt.maKe
                WHERE vt.maKho=:maKho ORDER BY vt.maKe, vt.tang, vt.oChua";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maKho' => $maKho]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Kệ là thực thể có chức năng riêng, không suy luận từ mã kệ. */
    public function getShelfPlans(string $maKho): array
    {
        $stmt = $this->db->prepare("SELECT q.*, COUNT(vt.maViTri) AS soO,
              SUM(CASE WHEN vt.trangThai='HOAT_DONG' THEN 1 ELSE 0 END) AS soOHoatDong
              FROM quy_hoach_ke q LEFT JOIN vi_tri_luu_kho vt ON vt.maKho=q.maKho AND vt.maKe=q.maKe
              WHERE q.maKho=:maKho
              GROUP BY q.maKho,q.maKe,q.tenKe,q.maSKUUuTien,q.nhomHangUuTien,q.vaiTroKe,q.moTa,q.trangThai
              ORDER BY q.maKe");
        $stmt->execute(['maKho' => $maKho]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateShelfPlan(
        string $maKho,
        string $maKe,
        string $tenKe,
        ?string $sku,
        ?string $group,
        string $role,
        string $notes,
        string $status
    ): bool {
        $stmt = $this->db->prepare("UPDATE quy_hoach_ke SET tenKe=:ten, maSKUUuTien=:sku,
                       nhomHangUuTien=:nhom, vaiTroKe=:role, moTa=:note, trangThai=:status
                       WHERE maKho=:kho AND maKe=:ke");
        $stmt->execute([
            'ten' => $tenKe,
            'sku' => $sku,
            'nhom' => $group,
            'role' => $role,
            'note' => $notes,
            'status' => $status,
            'kho' => $maKho,
            'ke' => $maKe
        ]);
        return $stmt->rowCount() > 0;
    }

    public function updateBinPlan(string $maKho, string $maViTri, string $zone, ?string $sku, string $note): bool
    {
        $stmt = $this->db->prepare("UPDATE vi_tri_luu_kho SET khuVucFEFO=:zone,
                     maSKUUuTien=:sku, ghiChuViTri=:note WHERE maKho=:kho AND maViTri=:vt");
        $stmt->execute(['zone' => $zone, 'sku' => $sku, 'note' => $note, 'kho' => $maKho, 'vt' => $maViTri]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Lấy danh sách vị trí lưu kho kèm tồn kho thực tế và bộ lọc quản lý vị trí.
     */
    public function getLocationsForManagement(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['maKho'])) {
            $where[] = 'vt.maKho = :maKho';
            $params['maKho'] = $filters['maKho'];
        }
        if (!empty($filters['tang'])) {
            $where[] = 'vt.tang = :tang';
            $params['tang'] = (int) $filters['tang'];
        }
        if (!empty($filters['khuVuc'])) {
            $where[] = '(vt.ghiChuViTri LIKE :khuVuc1 OR vt.maViTri LIKE :khuVuc2)';
            $params['khuVuc1'] = '%' . $filters['khuVuc'] . '%';
            $params['khuVuc2'] = '%' . $filters['khuVuc'] . '%';
        }
        if (!empty($filters['keyword'])) {
            $where[] = '(vt.maViTri LIKE :kw1 OR vt.maKe LIKE :kw2 OR vt.oChua LIKE :kw3 OR vt.ghiChuViTri LIKE :kw4)';
            $kw = '%' . $filters['keyword'] . '%';
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
        }

        $sql = "SELECT vt.*, k.tenKho, k.loaiKho,
                       COALESCE(tk.tonHienTai, 0) AS tonHienTai,
                       COALESCE(tk.loHangs, '') AS loHangs
                FROM vi_tri_luu_kho vt
                JOIN kho k ON k.maKho = vt.maKho
                LEFT JOIN (
                    SELECT tk.maViTri,
                           SUM(tk.soLuongThucTe) AS tonHienTai,
                           GROUP_CONCAT(
                               DISTINCT CASE WHEN tk.soLuongThucTe > 0 THEN CONCAT(tk.maLo, ' (', lh.maSKU, ')') ELSE NULL END
                               ORDER BY tk.maLo SEPARATOR ', '
                           ) AS loHangs
                    FROM ton_kho tk
                    LEFT JOIN lo_hang lh ON lh.maLo = tk.maLo
                    GROUP BY tk.maViTri
                ) tk ON tk.maViTri = vt.maViTri
                WHERE " . implode(' AND ', $where) . "
                ORDER BY CASE WHEN k.loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN k.loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END,
                         vt.maKho, vt.maKe, vt.tang, vt.oChua, vt.maViTri";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $statusFilter = $filters['trangThai'] ?? '';
        $result = [];
        foreach ($rows as $row) {
            $ton = (float) ($row['tonHienTai'] ?? 0);
            $used = (float) ($row['sucChuaDaSuDung'] ?? 0);
            $max = (float) ($row['sucChuaToiDa'] ?? 0);
            $dbStatus = (string) ($row['trangThai'] ?? 'HOAT_DONG');

            if (in_array($dbStatus, ['BAO_TRI', 'KHOA'], true)) {
                $displayStatus = 'BAO_TRI';
            } elseif ($dbStatus === 'DAY' || ($max > 0 && $used >= $max)) {
                $displayStatus = 'DAY';
            } elseif ($ton > 0 || $used > 0) {
                $displayStatus = 'DANG_SU_DUNG';
            } else {
                $displayStatus = 'CON_TRONG';
            }

            $row['trangThaiHienThi'] = $displayStatus;
            $row['khuVucDay'] = $this->extractDayFromNote($row['ghiChuViTri'] ?? '', $row['maKe'] ?? '');
            $row['donViTinh'] = !empty($row['donViTinh']) ? $row['donViTinh'] : match ($row['loaiHangLuuTru'] ?? '') {
                'BAO_BI' => 'cuộn',
                'THANH_PHAM' => 'hộp',
                default => 'kg',
            };

            if ($statusFilter !== '' && $displayStatus !== $statusFilter) {
                continue;
            }
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Phân trang danh sách vị trí lưu kho ở phía server.
     */
    public function getLocationsForManagementPaginated(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $all = $this->getLocationsForManagement($filters);
        $total = count($all);
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;
        $items = array_slice($all, $offset, $perPage);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => $total > 0 ? min($offset + count($items), $total) : 0,
        ];
    }

    /**
     * Trả về dữ liệu danh mục phục vụ select động (Kho -> Dãy -> Kệ -> Tầng/Ô) và loại hàng quy định.
     */
    public function getLocationFormMetadata(): array
    {
        $rows = $this->db->query(
            "SELECT maKho, maKe, tang, ghiChuViTri
             FROM vi_tri_luu_kho
             ORDER BY maKho, maKe, tang"
        )->fetchAll(PDO::FETCH_ASSOC);

        $daysByKho = [];
        $shelvesByKhoDay = [];
        $maxTang = 5;

        foreach ($rows as $r) {
            $kho = (string) ($r['maKho'] ?? '');
            $ke = (string) ($r['maKe'] ?? '');
            $tang = (int) ($r['tang'] ?? 0);
            $day = $this->extractDayFromNote($r['ghiChuViTri'] ?? '', $ke);
            if ($day === '—') {
                $day = $ke;
            }
            if ($tang > $maxTang) {
                $maxTang = $tang;
            }
            if ($kho !== '' && $day !== '') {
                $daysByKho[$kho][$day] = $day;
                if ($ke !== '') {
                    $shelvesByKhoDay["{$kho}|{$day}"][$ke] = $ke;
                }
            }
        }

        foreach ($daysByKho as $k => $vals) {
            $daysByKho[$k] = array_values($vals);
        }
        foreach ($shelvesByKhoDay as $k => $vals) {
            $shelvesByKhoDay[$k] = array_values($vals);
        }

        $loaiHangOptions = [
            'NGUYEN_VAT_LIEU' => 'Nguyên vật liệu khô',
            'NGUYEN_VAT_LIEU_LANH' => 'Nguyên vật liệu lạnh',
            'HUONG_LIEU_PHU_GIA' => 'Hương liệu & Phụ gia',
            'BAO_BI' => 'Bao bì & Đóng gói',
            'THANH_PHAM' => 'Thành phẩm bánh kẹo',
            'CHO_KIEM_DINH' => 'Hàng chờ kiểm định QC',
            'CACH_LY' => 'Hàng cách ly / Lỗi',
        ];

        $donViTinhOptions = ['kg', 'hộp', 'gói', 'thùng', 'chai', 'cuộn', 'kiện'];
        $defaultUnitByLoai = [
            'NGUYEN_VAT_LIEU' => 'kg',
            'NGUYEN_VAT_LIEU_LANH' => 'kg',
            'HUONG_LIEU_PHU_GIA' => 'kg',
            'BAO_BI' => 'cuộn',
            'THANH_PHAM' => 'hộp',
            'CHO_KIEM_DINH' => 'kg',
            'CACH_LY' => 'kg',
        ];

        return [
            'daysByKho' => $daysByKho,
            'shelvesByKhoDay' => $shelvesByKhoDay,
            'maxTang' => $maxTang,
            'loaiHangOptions' => $loaiHangOptions,
            'donViTinhOptions' => $donViTinhOptions,
            'defaultUnitByLoai' => $defaultUnitByLoai,
        ];
    }

    /**
     * Tổng hợp sơ đồ cây 3 tầng (Kho -> Dãy -> Kệ (SL ô)) cho toàn bộ 11 kho.
     */
    public function getSystemWarehouseOverview(): array
    {
        $warehouses = $this->db->query(
            "SELECT maKho, tenKho, loaiKho
             FROM kho
             WHERE trangThai = 'HOAT_DONG'
             ORDER BY CASE WHEN loaiKho IN ('KHO_NVL', 'KHO_BAO_BI') THEN 1 WHEN loaiKho = 'KHO_THANH_PHAM' THEN 2 ELSE 3 END,
                      maKho ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $bins = $this->db->query(
            "SELECT vt.maKho, vt.maViTri, vt.maKe, vt.tang, vt.trangThai, vt.sucChuaToiDa, vt.sucChuaDaSuDung, vt.ghiChuViTri,
                    COALESCE(tk.tonHienTai, 0) AS tonHienTai
             FROM vi_tri_luu_kho vt
             LEFT JOIN (
                 SELECT maViTri, SUM(soLuongThucTe) AS tonHienTai
                 FROM ton_kho
                 GROUP BY maViTri
             ) tk ON tk.maViTri = vt.maViTri
             ORDER BY vt.maKho, vt.maKe, vt.tang, vt.oChua, vt.maViTri"
        )->fetchAll(PDO::FETCH_ASSOC);

        $tree = [];
        foreach ($warehouses as $wh) {
            $maKho = $wh['maKho'];
            $loai = $wh['loaiKho'];
            $group = in_array($loai, ['KHO_NVL', 'KHO_BAO_BI'], true)
                ? 'NVL'
                : ($loai === 'KHO_THANH_PHAM' ? 'TP' : 'LOI');

            $tree[$maKho] = [
                'maKho' => $maKho,
                'tenKho' => $wh['tenKho'],
                'loaiKho' => $loai,
                'group' => $group,
                'totalDays' => 0,
                'totalShelves' => 0,
                'totalFloors' => 0,
                'totalBins' => 0,
                'emptyBins' => 0,
                'usedBins' => 0,
                'fullBins' => 0,
                'maintBins' => 0,
                'days' => [],
            ];
        }

        foreach ($bins as $bin) {
            $maKho = (string) ($bin['maKho'] ?? '');
            if (!isset($tree[$maKho])) {
                continue;
            }
            $maKe = (string) ($bin['maKe'] ?? '—');
            $tang = (int) ($bin['tang'] ?? 0);
            $maDay = $this->extractDayFromNote($bin['ghiChuViTri'] ?? '', $maKe);
            $ton = (float) ($bin['tonHienTai'] ?? 0);
            $used = (float) ($bin['sucChuaDaSuDung'] ?? 0);
            $max = (float) ($bin['sucChuaToiDa'] ?? 0);
            $dbStatus = (string) ($bin['trangThai'] ?? 'HOAT_DONG');

            if (in_array($dbStatus, ['BAO_TRI', 'KHOA'], true)) {
                $st = 'maintBins';
            } elseif ($dbStatus === 'DAY' || ($max > 0 && $used >= $max)) {
                $st = 'fullBins';
            } elseif ($ton > 0 || $used > 0) {
                $st = 'usedBins';
            } else {
                $st = 'emptyBins';
            }

            if (!isset($tree[$maKho]['days'][$maDay])) {
                $tree[$maKho]['days'][$maDay] = [
                    'maDay' => $maDay,
                    'totalShelves' => 0,
                    'totalFloors' => 0,
                    'totalBins' => 0,
                    'shelves' => [],
                ];
            }
            if (!isset($tree[$maKho]['days'][$maDay]['shelves'][$maKe])) {
                $tree[$maKho]['days'][$maDay]['shelves'][$maKe] = [
                    'maKe' => $maKe,
                    'totalFloors' => 0,
                    'totalBins' => 0,
                    'emptyBins' => 0,
                    'usedBins' => 0,
                    'fullBins' => 0,
                    'maintBins' => 0,
                    'floors' => [],
                ];
            }
            if (!isset($tree[$maKho]['days'][$maDay]['shelves'][$maKe]['floors'][$tang])) {
                $tree[$maKho]['days'][$maDay]['shelves'][$maKe]['floors'][$tang] = [
                    'tang' => $tang,
                    'totalBins' => 0,
                    'emptyBins' => 0,
                    'usedBins' => 0,
                    'fullBins' => 0,
                    'maintBins' => 0,
                ];
            }

            $tree[$maKho]['totalBins']++;
            $tree[$maKho][$st]++;
            $tree[$maKho]['days'][$maDay]['totalBins']++;
            $tree[$maKho]['days'][$maDay]['shelves'][$maKe]['totalBins']++;
            $tree[$maKho]['days'][$maDay]['shelves'][$maKe][$st]++;
            $tree[$maKho]['days'][$maDay]['shelves'][$maKe]['floors'][$tang]['totalBins']++;
            $tree[$maKho]['days'][$maDay]['shelves'][$maKe]['floors'][$tang][$st]++;
        }

        foreach ($tree as $maKho => &$whNode) {
            $whNode['totalDays'] = count($whNode['days']);
            $shelfCount = 0;
            $whFloorCount = 0;
            foreach ($whNode['days'] as &$dayNode) {
                $dayNode['totalShelves'] = count($dayNode['shelves']);
                $shelfCount += $dayNode['totalShelves'];
                $dayFloorCount = 0;
                foreach ($dayNode['shelves'] as &$shNode) {
                    ksort($shNode['floors']);
                    $shNode['totalFloors'] = count($shNode['floors']);
                    $dayFloorCount += $shNode['totalFloors'];
                }
                unset($shNode);
                $dayNode['totalFloors'] = $dayFloorCount;
                $whFloorCount += $dayFloorCount;
            }
            unset($dayNode);
            $whNode['totalShelves'] = $shelfCount;
            $whNode['totalFloors'] = $whFloorCount;
        }
        unset($whNode);

        return array_values($tree);
    }

    private function extractDayFromNote(?string $note, string $fallbackKe = ''): string
    {
        if ($note !== null && preg_match('/Dãy:\s*([^|;]+)/u', $note, $m)) {
            return trim($m[1]);
        }
        return $fallbackKe !== '' ? $fallbackKe : '—';
    }

    public function generateLocationCode(string $maKho, string $maDay, string $maKe, int $tang, string $oChua, ?string $excludeMaViTri = null): string
    {
        $clean = static fn(string $s): string => preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($s)));
        $khoShort = preg_replace('/^K_/', '', strtoupper(trim($maKho)));
        $khoShort = $clean((string) $khoShort);
        $ke = $clean($maKe);
        $day = $clean($maDay);
        if ($day === '') {
            $day = $ke;
        }
        $oRaw = strtoupper(trim($oChua));
        $oShort = preg_replace('/^O[-_]?/', '', $oRaw);
        $oShort = $clean((string) $oShort);
        if ($oShort === '') {
            $oShort = $clean($oRaw);
        }

        $base = "VT_{$khoShort}_{$day}_{$ke}_T{$tang}_O{$oShort}";

        if (strlen($base) > 50) {
            $base = substr($base, 0, 50);
        }

        $candidate = $base;
        $seq = 1;
        $chk = $this->db->prepare(
            $excludeMaViTri !== null
                ? 'SELECT COUNT(*) FROM vi_tri_luu_kho WHERE maViTri = :vt AND maViTri <> :ex'
                : 'SELECT COUNT(*) FROM vi_tri_luu_kho WHERE maViTri = :vt'
        );
        while (true) {
            $params = ['vt' => $candidate];
            if ($excludeMaViTri !== null) {
                $params['ex'] = $excludeMaViTri;
            }
            $chk->execute($params);
            if ((int) $chk->fetchColumn() === 0) {
                return $candidate;
            }
            $suffix = (string) $seq++;
            $candidate = substr($base, 0, 50 - strlen($suffix)) . $suffix;
        }
    }

    private function resolveLocationUnit(?string $donViTinh, string $loaiHang): string
    {
        $unit = trim((string) $donViTinh);
        $allowed = ['kg', 'hộp', 'gói', 'thùng', 'chai', 'cuộn', 'kiện'];
        if (in_array($unit, $allowed, true)) {
            return $unit;
        }
        return match ($loaiHang) {
            'BAO_BI' => 'cuộn',
            'THANH_PHAM' => 'hộp',
            default => 'kg',
        };
    }

    public function createLocation(array $data): string
    {
        $maKho = trim((string) ($data['maKho'] ?? ''));
        $maDay = trim((string) ($data['maDay'] ?? ''));
        $maKe = trim((string) ($data['maKe'] ?? ''));
        $tang = (int) ($data['tang'] ?? 0);
        $oChua = trim((string) ($data['oChua'] ?? ''));
        $loaiHang = trim((string) ($data['loaiHangLuuTru'] ?? ''));
        $donViTinh = $this->resolveLocationUnit($data['donViTinh'] ?? null, $loaiHang);
        $rawCap = $data['sucChuaToiDa'] ?? '';

        if (!is_numeric($rawCap) || (float) $rawCap <= 0) {
            throw new \InvalidArgumentException('Sức chứa tối đa phải là giá trị số lớn hơn 0');
        }
        $sucChua = (float) $rawCap;

        if ($maKho === '' || $maKe === '' || $tang <= 0 || $oChua === '' || $loaiHang === '') {
            throw new \InvalidArgumentException('Vui lòng nhập đầy đủ thông tin vị trí lưu kho.');
        }

        $dup = $this->db->prepare(
            'SELECT COUNT(*) FROM vi_tri_luu_kho WHERE maKho = :kho AND maKe = :ke AND tang = :tang AND oChua = :o'
        );
        $dup->execute(['kho' => $maKho, 'ke' => $maKe, 'tang' => $tang, 'o' => $oChua]);
        if ((int) $dup->fetchColumn() > 0) {
            throw new \InvalidArgumentException("Vị trí ({$maKho} - {$maKe} - Tầng {$tang} - Ô {$oChua}) đã tồn tại.");
        }

        $maViTri = $this->generateLocationCode($maKho, $maDay, $maKe, $tang, $oChua);
        $ghiChu = $maDay !== '' ? ('Dãy: ' . $maDay) : null;

        $stmt = $this->db->prepare(
            "INSERT INTO vi_tri_luu_kho
                (maViTri, maKho, maKe, tang, oChua, loaiHangLuuTru, donViTinh, sucChuaToiDa, sucChuaDaSuDung, trangThai, khuVucFEFO, ghiChuViTri)
             VALUES
                (:maViTri, :maKho, :maKe, :tang, :oChua, :loaiHang, :donViTinh, :sucChua, 0, 'HOAT_DONG', 'LINH_HOAT', :ghiChu)"
        );
        $stmt->execute([
            'maViTri' => $maViTri,
            'maKho' => $maKho,
            'maKe' => $maKe,
            'tang' => $tang,
            'oChua' => $oChua,
            'loaiHang' => $loaiHang,
            'donViTinh' => $donViTinh,
            'sucChua' => $sucChua,
            'ghiChu' => $ghiChu,
        ]);

        return $maViTri;
    }

    public function updateLocation(string $maViTri, array $data): void
    {
        $maKho = trim((string) ($data['maKho'] ?? ''));
        $maDay = trim((string) ($data['maDay'] ?? ''));
        $maKe = trim((string) ($data['maKe'] ?? ''));
        $tang = (int) ($data['tang'] ?? 0);
        $oChua = trim((string) ($data['oChua'] ?? ''));
        $loaiHang = trim((string) ($data['loaiHangLuuTru'] ?? ''));
        $donViTinh = $this->resolveLocationUnit($data['donViTinh'] ?? null, $loaiHang);
        $rawCap = $data['sucChuaToiDa'] ?? '';

        if (!is_numeric($rawCap) || (float) $rawCap <= 0) {
            throw new \InvalidArgumentException('Sức chứa tối đa phải là giá trị số lớn hơn 0');
        }
        $sucChua = (float) $rawCap;

        if ($maViTri === '' || $maKho === '' || $maKe === '' || $tang <= 0 || $oChua === '' || $loaiHang === '') {
            throw new \InvalidArgumentException('Vui lòng nhập đầy đủ thông tin vị trí lưu kho.');
        }

        $curStmt = $this->db->prepare('SELECT sucChuaDaSuDung FROM vi_tri_luu_kho WHERE maViTri = :vt LIMIT 1');
        $curStmt->execute(['vt' => $maViTri]);
        $cur = $curStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cur) {
            throw new \InvalidArgumentException("Không tìm thấy vị trí {$maViTri}.");
        }
        $usedOrStock = max((float) ($cur['sucChuaDaSuDung'] ?? 0), $this->getLocationStockTotal($maViTri));
        if ($sucChua < $usedOrStock) {
            throw new \InvalidArgumentException('Sức chứa tối đa không được nhỏ hơn lượng hàng đang lưu trữ tại vị trí.');
        }

        $dup = $this->db->prepare(
            'SELECT COUNT(*) FROM vi_tri_luu_kho WHERE maKho = :kho AND maKe = :ke AND tang = :tang AND oChua = :o AND maViTri <> :vt'
        );
        $dup->execute(['kho' => $maKho, 'ke' => $maKe, 'tang' => $tang, 'o' => $oChua, 'vt' => $maViTri]);
        if ((int) $dup->fetchColumn() > 0) {
            throw new \InvalidArgumentException("Vị trí ({$maKho} - {$maKe} - Tầng {$tang} - Ô {$oChua}) đã tồn tại.");
        }

        $ghiChu = $maDay !== '' ? ('Dãy: ' . $maDay) : null;
        $newMaViTri = $this->generateLocationCode($maKho, $maDay, $maKe, $tang, $oChua, $maViTri);

        $stmt = $this->db->prepare(
            'UPDATE vi_tri_luu_kho
             SET maViTri = :newMaViTri, maKho = :maKho, maKe = :maKe, tang = :tang, oChua = :oChua,
                 loaiHangLuuTru = :loaiHang, donViTinh = :donViTinh, sucChuaToiDa = :sucChua, ghiChuViTri = :ghiChu
             WHERE maViTri = :maViTri'
        );
        $stmt->execute([
            'newMaViTri' => $newMaViTri,
            'maKho' => $maKho,
            'maKe' => $maKe,
            'tang' => $tang,
            'oChua' => $oChua,
            'loaiHang' => $loaiHang,
            'donViTinh' => $donViTinh,
            'sucChua' => $sucChua,
            'ghiChu' => $ghiChu,
            'maViTri' => $maViTri,
        ]);

        if ($newMaViTri !== $maViTri) {
            $qcUpd = $this->db->prepare('UPDATE qc_chi_tiet_kiem_tra SET maViTri = :newVt WHERE maViTri = :oldVt');
            $qcUpd->execute(['newVt' => $newMaViTri, 'oldVt' => $maViTri]);
        }
    }

    public function getLocationStockTotal(string $maViTri): float
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(soLuongThucTe), 0) FROM ton_kho WHERE maViTri = :vt');
        $stmt->execute(['vt' => $maViTri]);
        return (float) $stmt->fetchColumn();
    }

    public function lockLocationForMaintenance(string $maViTri): void
    {
        $stock = $this->getLocationStockTotal($maViTri);
        $usedStmt = $this->db->prepare('SELECT sucChuaDaSuDung FROM vi_tri_luu_kho WHERE maViTri = :vt LIMIT 1');
        $usedStmt->execute(['vt' => $maViTri]);
        $row = $usedStmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new \InvalidArgumentException("Không tìm thấy vị trí {$maViTri}.");
        }
        if ($stock > 0 || (float) ($row['sucChuaDaSuDung'] ?? 0) > 0) {
            throw new \InvalidArgumentException('Không thể khóa vị trí do vẫn còn hàng tồn');
        }

        $stmt = $this->db->prepare("UPDATE vi_tri_luu_kho SET trangThai = 'BAO_TRI' WHERE maViTri = :vt");
        $stmt->execute(['vt' => $maViTri]);
    }

    public function unlockLocation(string $maViTri): void
    {
        $stmt = $this->db->prepare("UPDATE vi_tri_luu_kho SET trangThai = 'HOAT_DONG' WHERE maViTri = :vt");
        $stmt->execute(['vt' => $maViTri]);
    }

    public function skuExists(string $sku): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM mat_hang WHERE maSKU=:sku');
        $stmt->execute(['sku' => $sku]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Không cho chỉnh nhãn kệ/ô mâu thuẫn với hàng đang có trên kệ. */
    public function getCurrentSkusForLocation(string $maKho, ?string $maKe, ?string $maViTri): array
    {
        $filters = 'vt.maKho=:kho';
        $params = ['kho' => $maKho];
        if ($maKe !== null) {
            $filters .= ' AND vt.maKe=:ke';
            $params['ke'] = $maKe;
        }
        if ($maViTri !== null) {
            $filters .= ' AND vt.maViTri=:vt';
            $params['vt'] = $maViTri;
        }

        $sql = "SELECT DISTINCT lh.maSKU FROM ton_kho tk
                JOIN lo_hang lh ON lh.maLo=tk.maLo
                JOIN vi_tri_luu_kho vt ON vt.maViTri=tk.maViTri
                WHERE {$filters} AND tk.soLuongThucTe > 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
        // Lệnh đã phát nhưng chưa thực hiện cũng giữ chỗ; không thể đổi công dụng kệ
        // làm cho các lệnh đang mở trở thành sai SKU.
        $sqlPending = "SELECT DISTINCT dp.maSKU FROM chi_tiet_lenh_dieu_phoi dp
                       JOIN lenh_dieu_phoi_kho ldp ON ldp.maLenhDieuPhoi=dp.maLenhDieuPhoi
                       JOIN vi_tri_luu_kho vt ON vt.maViTri=dp.maViTri
                       WHERE {$filters} AND dp.trangThai='CHO_NHAP'
                         AND ldp.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')";
        $stmt = $this->db->prepare($sqlPending);
        $stmt->execute($params);
        return array_values(array_unique(array_merge($existing, $stmt->fetchAll(PDO::FETCH_COLUMN))));
    }

    /**

     * Danh sách nhân viên kho để phân công thực hiện lệnh điều phối

     */

    public function getWorkersList(): array
    {

        $sql = "SELECT nv.maNhanVien, nv.hoTen, nv.chucDanh, tk.vaiTro

                FROM nhan_vien nv

                JOIN tai_khoan_nguoi_dung tk ON nv.maNhanVien = tk.maNhanVien

                WHERE tk.vaiTro = 'NVK' AND tk.trangThai = 'HOAT_DONG'

                ORDER BY nv.maNhanVien ASC";



        $stmt = $this->db->query($sql);

        $workers = $stmt->fetchAll(PDO::FETCH_ASSOC);



        // Không mạo danh nhân viên khác thành NVK khi chưa có tài khoản hợp lệ.

        return $workers;

    }



    /**

     * Sinh mã lệnh điều phối: LDP-YYMMDD-NNNN

     */

    public function generateMaLenhDieuPhoi(): string
    {

        $prefix = 'LDP-' . date('ym') . '-';

        $sql = "SELECT maLenhDieuPhoi FROM lenh_dieu_phoi_kho WHERE maLenhDieuPhoi LIKE :prefix ORDER BY maLenhDieuPhoi DESC LIMIT 1 FOR UPDATE";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['prefix' => $prefix . '%']);

        $lastCode = $stmt->fetchColumn();



        if ($lastCode) {

            $parts = explode('-', $lastCode);

            $seq = (int) end($parts);

            $nextSeq = str_pad((string) ($seq + 1), 4, '0', STR_PAD_LEFT);

        } else {

            $nextSeq = '0001';

        }



        return $prefix . $nextSeq;

    }



    /**
     * QA/QC cua CHUNG TU NHAP: khac voi chat luong cua lo hang.
     * Doc du lieu, khong tu ket luan DAT va khong thay doi ton kho.
     * Dung chung tren man hinh va truoc khi tao lenh; SQL trigger van la chot chan cuoi.
     */
    public function getInboundQcStatus(string $maPhieuNhap): array
    {
        $result = [
            'ready' => false,
            'status' => 'CHUA_CO',
            'code' => null,
            'message' => 'Phiếu nhập chưa có hồ sơ kiểm định QA/QC riêng. Cần tài khoản QC kiểm định chứng từ này.'
        ];
        if ($maPhieuNhap === '') {
            $result['message'] = 'Chưa chọn phiếu nhập kho.';
            return $result;
        }
        try {
            $query = $this->db->prepare('SELECT maPhieuQC, ketQuaQC, maNhanVienQC, ngayKiemTra, lanKiem
                FROM qc_phieu_kiem_tra
                WHERE loaiNghiepVu = :loai AND maChungTu = :id
                ORDER BY lanKiem DESC LIMIT 1');
            $query->execute(['loai' => 'NHAP', 'id' => $maPhieuNhap]);
            $qc = $query->fetch(PDO::FETCH_ASSOC);
            if (!$qc) return $result;

            $result['code'] = (string)$qc['maPhieuQC'];
            $result['status'] = (string)$qc['ketQuaQC'];
            if ($qc['ketQuaQC'] === 'CHO_KIEM') {
                $result['message'] = 'Phiếu QC ' . $qc['maPhieuQC'] . ' đang CHỜ KIỂM. QC cần ghi kết luận cho chính phiếu nhập này.';
                return $result;
            }
            if ($qc['ketQuaQC'] !== 'DAT') {
                $result['message'] = 'Phiếu QC ' . $qc['maPhieuQC'] . ' không đạt. Không được phát lệnh vào kho khả dụng.';
                return $result;
            }
            if (empty($qc['maNhanVienQC']) || empty($qc['ngayKiemTra'])) {
                $result['message'] = 'QC ghi ĐẠT nhưng chưa có nhân viên hoặc thời điểm kiểm định.';
                return $result;
            }
            $stmt = $this->db->prepare('SELECT ct.maSKU, ct.maLo, SUM(ct.soLuong) AS requiredQty
                FROM chi_tiet_phieu_nhap_kho ct WHERE ct.maPhieuNhap = :id
                GROUP BY ct.maSKU, ct.maLo');
            $stmt->execute(['id' => $maPhieuNhap]);
            $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$lines) {
                $result['message'] = 'Phiếu nhập chưa có chi tiết SKU/lô để QC đối chiếu.';
                return $result;
            }
            $stmt = $this->db->prepare('SELECT d.maSKU, d.maLo,
                 SUM(d.soLuongDat) AS passedQty,
                 SUM(d.soLuongKhongDat) AS rejectedQty,
                 SUM(d.soLuongKiemTra) AS checkedQty
                 FROM qc_chi_tiet_kiem_tra d WHERE d.maPhieuQC = :qc
                 GROUP BY d.maSKU, d.maLo');
            $stmt->execute(['qc' => $qc['maPhieuQC']]);
            $checked = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $checked[$row['maSKU'] . '::' . $row['maLo']] = $row;
                if ((float)$row['rejectedQty'] > 0.0001) {
                    $result['message'] = 'Phiếu QC có hàng không đạt. Phải tách/xử lý phần lỗi trước khi phát lệnh.';
                    return $result;
                }
            }
            if (!$checked) {
                $result['message'] = 'Phiếu QC chưa có dòng kiểm tra SKU/lô.';
                return $result;
            }
            foreach ($lines as $line) {
                $key = $line['maSKU'] . '::' . $line['maLo'];
                if (!isset($checked[$key]) || (float)$checked[$key]['passedQty'] + 0.0001 < (float)$line['requiredQty']) {
                    $result['message'] = 'QC chưa xác nhận đủ số lượng cho ' . $line['maSKU'] . ' / ' . $line['maLo'] . '.';
                    return $result;
                }
            }
            $result['ready'] = true;
            $result['message'] = 'QC phiếu nhập đã đạt và kiểm đủ các SKU/lô theo chứng từ.';
            return $result;
        } catch (\PDOException $e) {
            error_log('Kiểm tra QC phiếu nhập ' . $maPhieuNhap . ': ' . $e->getMessage());
            $result['status'] = 'LOI_DU_LIEU';
            $result['message'] = 'Không đọc được cơ sở dữ liệu QC. Cần kiểm tra bảng qc_phieu_kiem_tra, qc_chi_tiet_kiem_tra và SQL migration.';
            return $result;
        }
    }

    /**

     * Tạo lệnh điều phối nhập kho

     */

    public function createDispatch(
        string $maPhieuNhap,
        string $maKho,
        array $allocLines,
        string $maNhanVienPhatLenh,
        string $maNhanVienThucHien,
        string $ghiChu = '',
        ?string $maTaiKhoan = null
    ): string {
        if ($this->db->inTransaction()) {
            throw new \LogicException('Không hỗ trợ phát lệnh trong transaction chưa kết thúc.');
        }
        $dispatchDiagStep = 'BEGIN_TRANSACTION';
        $this->db->beginTransaction();
        try {
            // Khoá phiếu để hai QLK không thể tạo hai lệnh đồng thời.
            $st = $this->db->prepare('SELECT maKho, trangThai FROM phieu_nhap_kho WHERE maPhieuNhap=:id FOR UPDATE');
            $st->execute(['id' => $maPhieuNhap]);
            $pn = $st->fetch(PDO::FETCH_ASSOC);
            if (!$pn || $pn['trangThai'] !== 'CHO_DIEU_PHOI' || $pn['maKho'] !== $maKho) {
                throw new \DomainException('Phiếu nhập không còn ở trạng thái chờ hoặc kho đã chọn sai.');
            }
            $dupes = $this->db->prepare("SELECT COUNT(*) FROM lenh_dieu_phoi_kho WHERE maPhieuNhap=:id AND trangThai <> 'HUY'");
            $dupes->execute(['id' => $maPhieuNhap]);
            if ((int) $dupes->fetchColumn() > 0)
                throw new \DomainException('Phiếu đã có lệnh điều phối đang hiệu lực.');
            $st = $this->db->prepare("SELECT COUNT(*) FROM tai_khoan_nguoi_dung WHERE maNhanVien=:id AND vaiTro='NVK' AND trangThai='HOAT_DONG'");
            $st->execute(['id' => $maNhanVienThucHien]);
            if ((int) $st->fetchColumn() === 0)
                throw new \DomainException('Nhân viên được chọn không có tài khoản NVK đang hoạt động.');
            // Khoá kho và các ô trước khi kiểm tra lại dung lượng. Tránh đặt chỗ đồng thời.
            $st = $this->db->prepare("SELECT maKho FROM kho WHERE maKho=:id AND trangThai='HOAT_DONG' FOR UPDATE");
            $st->execute(['id' => $maKho]);
            if (!$st->fetchColumn())
                throw new \DomainException('Kho không hoạt động.');
            $st = $this->db->prepare('SELECT maViTri FROM vi_tri_luu_kho WHERE maKho=:id ORDER BY maViTri FOR UPDATE');
            $st->execute(['id' => $maKho]);
            $st->fetchAll(PDO::FETCH_COLUMN);
            $service = new \App\Services\DieuPhoiService($this);
            $check = $service->validateDispatchPlan($maPhieuNhap, $maKho, $allocLines, $maNhanVienThucHien);
            if (!$check['valid'])
                throw new \DomainException(implode('; ', $check['errors']));
            $st = $this->db->prepare("SELECT maLo, maSKU, SUM(soLuong) AS soLuong,
                        SUM(tongTheTich) AS tongTheTich FROM chi_tiet_phieu_nhap_kho
                        WHERE maPhieuNhap=:id GROUP BY maLo,maSKU");
            $st->execute(['id' => $maPhieuNhap]);
            $rates = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $rate = (float) $item['soLuong'] > 0 ? (float) $item['tongTheTich'] / (float) $item['soLuong'] : 0;
                if ($rate <= 0)
                    throw new \DomainException('Phiếu thiếu thể tích hàng hóa; không thể giữ chỗ an toàn.');
                $rates[$item['maLo'] . '::' . $item['maSKU']] = $rate;
            }
            // Kiem tra truoc INSERT de bao loi nghiep vu ro rang; trigger SQL van bao ve.
            $qcCheck = $this->getInboundQcStatus($maPhieuNhap);
            if (!$qcCheck['ready']) {
                throw new \DomainException('Chưa đủ điều kiện QA/QC: ' . $qcCheck['message']);
            }
            $maLDP = $this->generateMaLenhDieuPhoi();
            $dispatchDiagStep = 'TAO_LENH_QC_TRIGGER';
            $st = $this->db->prepare("INSERT INTO lenh_dieu_phoi_kho
              (maLenhDieuPhoi,maPhieuNhap,maKho,ngayPhatLenh,maNhanVienPhatLenh,maNhanVienThucHien,trangThai,ghiChu)
              VALUES (:ma,:pn,:k,NOW(),:phat,:thuc,'CHO_THUC_HIEN',:note)");
            $st->execute(['ma' => $maLDP, 'pn' => $maPhieuNhap, 'k' => $maKho, 'phat' => $maNhanVienPhatLenh, 'thuc' => $maNhanVienThucHien, 'note' => $ghiChu]);
            $dispatchDiagStep = 'GHI_CHI_TIET_KE_O';
            $st = $this->db->prepare("INSERT INTO chi_tiet_lenh_dieu_phoi
              (maLenhDieuPhoi,maLo,maSKU,maViTri,soLuongDieuPhoi,soLuongThucHien,trangThai)
              VALUES (:ma,:lo,:sku,:vt,:qty,0,'CHO_NHAP')");
            $volume = 0.0;
            foreach ($allocLines as $line) {
                $qty = (float) $line['soLuongDieuPhoi'];
                $rate = $rates[$line['maLo'] . '::' . $line['maSKU']];
                $volume += $qty * $rate;
                $st->execute(['ma' => $maLDP, 'lo' => $line['maLo'], 'sku' => $line['maSKU'], 'vt' => $line['maViTri'], 'qty' => round($qty, 3)]);
            }
            $dispatchDiagStep = 'GIU_CHO_SUC_CHUA';
            $st = $this->db->prepare('UPDATE kho SET sucChuaDaHenNhap=sucChuaDaHenNhap+:vol WHERE maKho=:k');
            $st->execute(['vol' => round($volume, 3), 'k' => $maKho]);
            $dispatchDiagStep = 'CAP_NHAT_TRANG_THAI_PHIEU';
            $st = $this->db->prepare("UPDATE phieu_nhap_kho SET trangThai='DA_DIEU_PHOI' WHERE maPhieuNhap=:id AND trangThai='CHO_DIEU_PHOI'");
            $st->execute(['id' => $maPhieuNhap]);
            if ($st->rowCount() !== 1)
                throw new \RuntimeException('Không thể cập nhật trạng thái phiếu nhập.');
            $stDndp = $this->db->prepare("UPDATE de_nghi_dieu_phoi_nhap SET trangThai='DA_DUYET', maNhanVienQLK=:qlk, ngayDuyet=NOW() WHERE maPhieuNhap=:pn AND trangThai='CHO_QLK'");
            $stDndp->execute(['qlk' => $maNhanVienPhatLenh, 'pn' => $maPhieuNhap]);
            $this->logActivity($maTaiKhoan, 'DIEU_PHOI_NHAP_KHO', "Phát lệnh {$maLDP}", null, ['maLenhDieuPhoi' => $maLDP, 'tongTheTichHen' => round($volume, 3)]);
            $this->db->commit();
            return $maLDP;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $sqlState = $e instanceof \PDOException ? (string)$e->getCode() : 'NO_SQLSTATE';
            $mysqlCode = $e instanceof \PDOException ? (int)($e->errorInfo[1] ?? 0) : 0;
            error_log('[DP_DIAG] step=' . $dispatchDiagStep
                . ' sqlstate=' . $sqlState . ' mysql=' . $mysqlCode
                . ' detail=' . $e->getMessage());
            if ($e instanceof \PDOException) {
                throw new \RuntimeException('DP_DIAG|' . $dispatchDiagStep . '|' . $sqlState . '|' . $mysqlCode, 0, $e);
            }
            throw $e;
        }
    }

    /**

     * Lấy header lệnh điều phối

     */

    public function getDispatchHeader(string $maLenhDieuPhoi): ?array
    {

        $sql = "SELECT ldp.maLenhDieuPhoi, ldp.maPhieuNhap, ldp.maKho, k.tenKho,

                       ldp.ngayPhatLenh, ldp.ngayHoanThanh,

                       ldp.maNhanVienPhatLenh, nvP.hoTen AS tenNhanVienPhatLenh,

                       ldp.maNhanVienThucHien, nvT.hoTen AS tenNhanVienThucHien,

                       ldp.trangThai, ldp.ghiChu

                FROM lenh_dieu_phoi_kho ldp

                JOIN kho k ON ldp.maKho = k.maKho

                LEFT JOIN nhan_vien nvP ON ldp.maNhanVienPhatLenh = nvP.maNhanVien

                LEFT JOIN nhan_vien nvT ON ldp.maNhanVienThucHien = nvT.maNhanVien

                WHERE ldp.maLenhDieuPhoi = :id

                LIMIT 1";



        $stmt = $this->db->prepare($sql);

        $stmt->execute(['id' => $maLenhDieuPhoi]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;

    }



    /**

     * Chi tiết lệnh điều phối kèm danh sách vị trí phân bổ

     */

    public function getDispatchDetail(string $maLenhDieuPhoi): ?array
    {

        $ldp = $this->getDispatchHeader($maLenhDieuPhoi);

        if (!$ldp)
            return null;



        $sql = "SELECT ct.id, ct.maLo, ct.maSKU, mh.tenHang, mh.donViTinh,

                       ct.maViTri, vt.maKe, vt.tang, vt.oChua,

                       CONCAT(ct.maViTri, ' (Kệ ', COALESCE(vt.maKe, '-'), ')') AS tenViTri,

                       ct.soLuongDieuPhoi, ct.soLuongThucHien, ct.trangThai,

                       lh.ngayHetHan

                FROM chi_tiet_lenh_dieu_phoi ct

                JOIN mat_hang mh ON ct.maSKU = mh.maSKU

                JOIN vi_tri_luu_kho vt ON ct.maViTri = vt.maViTri

                LEFT JOIN lo_hang lh ON ct.maLo = lh.maLo

                WHERE ct.maLenhDieuPhoi = :id

                ORDER BY ct.id ASC";



        $stmt = $this->db->prepare($sql);

        $stmt->execute(['id' => $maLenhDieuPhoi]);

        $ldp['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);



        $tongSL = 0.0;

        foreach ($ldp['items'] as $it) {

            $tongSL += (float) $it['soLuongDieuPhoi'];

        }

        $ldp['tongSoLuongDieuPhoi'] = $tongSL;

        $ldp['soViTri'] = count($ldp['items']);



        return $ldp;

    }



    /**

     * Danh sách lệnh điều phối được giao cho nhân viên kho (NVK)

     */

    public function getAssignedOrdersForWorker(?string $maNhanVien = null, array $filters = []): array
    {

        $sql = "SELECT ldp.maLenhDieuPhoi, ldp.maPhieuNhap, ldp.maKho, k.tenKho,

                       ldp.ngayPhatLenh, ldp.ngayHoanThanh,

                       ldp.maNhanVienThucHien, nvT.hoTen AS tenNhanVienThucHien,

                       ldp.trangThai, ldp.ghiChu,

                       COUNT(ct.id) AS soViTri,

                       SUM(ct.soLuongDieuPhoi) AS tongSoLuong

                FROM lenh_dieu_phoi_kho ldp

                JOIN kho k ON ldp.maKho = k.maKho

                LEFT JOIN nhan_vien nvT ON ldp.maNhanVienThucHien = nvT.maNhanVien

                LEFT JOIN chi_tiet_lenh_dieu_phoi ct ON ldp.maLenhDieuPhoi = ct.maLenhDieuPhoi

                WHERE 1=1";



        $params = [];

        if (!empty($maNhanVien)) {

            $sql .= " AND ldp.maNhanVienThucHien = :maNV";

            $params['maNV'] = $maNhanVien;

        }



        if (!empty($filters['trangThai'])) {

            $sql .= " AND ldp.trangThai = :trangThai";

            $params['trangThai'] = $filters['trangThai'];

        }



        $sql .= " GROUP BY ldp.maLenhDieuPhoi, ldp.maPhieuNhap, ldp.maKho, k.tenKho,

                           ldp.ngayPhatLenh, ldp.ngayHoanThanh,

                           ldp.maNhanVienThucHien, nvT.hoTen,

                           ldp.trangThai, ldp.ghiChu

                  ORDER BY ldp.ngayPhatLenh DESC, ldp.maLenhDieuPhoi DESC";



        $stmt = $this->db->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }



    /**

     * NVK xác nhận "Đã nhận lệnh"

     */

    public function confirmReceiptByWorker(string $maLenhDieuPhoi, string $maNhanVien, ?string $maTaiKhoan = null): bool
    {

        $sql = "UPDATE lenh_dieu_phoi_kho 

                SET trangThai = 'DANG_THUC_HIEN' 

                WHERE maLenhDieuPhoi = :id 

                  AND trangThai = 'CHO_THUC_HIEN'
                  AND maNhanVienThucHien = :nv";



        $stmt = $this->db->prepare($sql);

        $ok = $stmt->execute(['id' => $maLenhDieuPhoi, 'nv' => $maNhanVien]);



        if ($ok && $stmt->rowCount() > 0) {

            $this->logActivity(

                $maTaiKhoan,

                'XAC_NHAN_LENH_DIEU_PHOI',

                "Nhân viên {$maNhanVien} đã xác nhận nhận lệnh điều phối {$maLenhDieuPhoi}",

                ['trangThai' => 'CHO_THUC_HIEN'],

                ['trangThai' => 'DANG_THUC_HIEN']

            );

            return true;

        }



        return false;

    }



    /**

     * Ghi nhật ký hệ thống

     */

    /** Hủy lệnh CHƯA PHÁT SINH NHẬP THỰC TẾ, giải phóng dung lượng giữ chỗ. */
    public function cancelDispatch(string $maLenh, string $reason, string $managerId, ?string $accountId = null): bool
    {
        if (trim($reason) === '')
            throw new \InvalidArgumentException('Cần ghi lý do hủy lệnh.');
        if ($this->db->inTransaction())
            throw new \LogicException('Không xử lý hủy bên trong transaction khác.');
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM lenh_dieu_phoi_kho WHERE maLenhDieuPhoi=:id FOR UPDATE');
            $st->execute(['id' => $maLenh]);
            $order = $st->fetch(PDO::FETCH_ASSOC);
            if (!$order || !in_array($order['trangThai'], ['CHO_THUC_HIEN', 'DANG_THUC_HIEN'], true)) {
                throw new \DomainException('Lệnh đã hoàn tất/hủy hoặc không tồn tại.');
            }
            $st = $this->db->prepare('SELECT id,maLo,maSKU,soLuongDieuPhoi,soLuongThucHien FROM chi_tiet_lenh_dieu_phoi
                  WHERE maLenhDieuPhoi=:id FOR UPDATE');
            $st->execute(['id' => $maLenh]);
            $lines = $st->fetchAll(PDO::FETCH_ASSOC);
            if (!$lines)
                throw new \DomainException('Không có chi tiết lệnh để hủy.');
            foreach ($lines as $line) {
                if ((float) $line['soLuongThucHien'] > 0) {
                    throw new \DomainException('Lệnh đã có nhập thực tế; phải lập chứng từ điều chỉnh/đối soát thay vì hủy.');
                }
            }
            $st = $this->db->prepare('SELECT maKho,sucChuaDaHenNhap FROM kho WHERE maKho=:id FOR UPDATE');
            $st->execute(['id' => $order['maKho']]);
            $warehouse = $st->fetch(PDO::FETCH_ASSOC);
            if (!$warehouse)
                throw new \DomainException('Không tìm thấy kho cần giải phóng dung lượng.');
            $volume = 0;
            $lookup = $this->db->prepare('SELECT SUM(tongTheTich)/NULLIF(SUM(soLuong),0)
                 FROM chi_tiet_phieu_nhap_kho WHERE maPhieuNhap=:pn AND maLo=:lo AND maSKU=:sku');
            foreach ($lines as $line) {
                $lookup->execute(['pn' => $order['maPhieuNhap'], 'lo' => $line['maLo'], 'sku' => $line['maSKU']]);
                $rate = (float) $lookup->fetchColumn();
                if ($rate <= 0)
                    throw new \DomainException('Thiếu dữ liệu thể tích để giải phóng giữ chỗ chính xác.');
                $volume += (float) $line['soLuongDieuPhoi'] * $rate;
            }
            $volume = round($volume, 3);
            if ($volume > (float) $warehouse['sucChuaDaHenNhap'] + 0.000001) {
                throw new \DomainException('Dung lượng đã giữ không khớp số liệu; cần đối soát trước khi hủy.');
            }
            $st = $this->db->prepare('UPDATE kho SET sucChuaDaHenNhap=sucChuaDaHenNhap-:vol WHERE maKho=:k');
            $st->execute(['vol' => $volume, 'k' => $order['maKho']]);
            $st = $this->db->prepare("UPDATE lenh_dieu_phoi_kho SET trangThai='HUY',ghiChu=CONCAT(COALESCE(ghiChu,''),' | Hủy: ',:reason)
                 WHERE maLenhDieuPhoi=:id");
            $st->execute(['reason' => $reason, 'id' => $maLenh]);
            $st = $this->db->prepare("UPDATE phieu_nhap_kho SET trangThai='CHO_DIEU_PHOI'
                  WHERE maPhieuNhap=:pn AND trangThai='DA_DIEU_PHOI'");
            $st->execute(['pn' => $order['maPhieuNhap']]);
            if ($st->rowCount() !== 1)
                throw new \DomainException('Không thể hoàn nguyên trạng thái phiếu nguồn.');
            $this->logActivity(
                $accountId,
                'HUY_DIEU_PHOI',
                "QLK {$managerId} hủy {$maLenh}",
                null,
                ['lyDo' => $reason, 'theTichGiaiPhong' => $volume]
            );
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction())
                $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Ghi nhận số lượng NHẬP THỰC TẾ theo từng dòng lệnh. Không coi "Đã nhận lệnh"
     * là đã nhập kho; không nhận hàng quá lượng phân bổ; có mã xác nhận chống POST lặp.
     * Mọi cập nhật tồn, thể tích và nhật ký giao dịch trong CÙNG transaction.
     */
    public function receiveDispatchItem(
        string $maLenhDieuPhoi,
        int $detailId,
        float $qty,
        string $workerId,
        string $token,
        ?string $accountId = null
    ): array {
        if ($detailId <= 0 || !is_finite($qty) || $qty <= 0 || abs($qty - round($qty, 3)) > 0.0000001) {
            throw new \InvalidArgumentException('Số lượng nhập thực tế phải lớn hơn 0 và tối đa 3 chữ số thập phân.');
        }
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            throw new \InvalidArgumentException('Mã xác nhận không hợp lệ.');
        }
        if ($workerId === '')
            throw new \DomainException('Tài khoản chưa gắn mã nhân viên kho.');
        if ($this->db->inTransaction())
            throw new \LogicException('Không ghi nhận bên trong transaction khác.');
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT maXacNhan FROM lich_su_thuc_nhap_dieu_phoi WHERE maXacNhan=:t FOR UPDATE');
            $st->execute(['t' => $token]);
            if ($st->fetchColumn())
                throw new \DomainException('Lần xác nhận này đã được ghi trước đó; không cộng tồn lần hai.');
            $st = $this->db->prepare('SELECT * FROM lenh_dieu_phoi_kho WHERE maLenhDieuPhoi=:id FOR UPDATE');
            $st->execute(['id' => $maLenhDieuPhoi]);
            $order = $st->fetch(PDO::FETCH_ASSOC);
            if (!$order || $order['trangThai'] !== 'DANG_THUC_HIEN') {
                throw new \DomainException('Lệnh không ở trạng thái Đang thực hiện.');
            }
            if ($order['maNhanVienThucHien'] !== $workerId) {
                throw new \DomainException('Lệnh không được phân công cho nhân viên hiện tại.');
            }
            $st = $this->db->prepare('SELECT * FROM chi_tiet_lenh_dieu_phoi WHERE id=:id AND maLenhDieuPhoi=:ldp FOR UPDATE');
            $st->execute(['id' => $detailId, 'ldp' => $maLenhDieuPhoi]);
            $line = $st->fetch(PDO::FETCH_ASSOC);
            if (!$line || $line['trangThai'] !== 'CHO_NHAP') {
                throw new \DomainException('Dòng điều phối không hợp lệ hoặc đã nhập đủ.');
            }
            $remaining = round((float) $line['soLuongDieuPhoi'] - (float) $line['soLuongThucHien'], 3);
            if ($qty > $remaining + 0.0000001) {
                throw new \DomainException('Số lượng thực nhập vượt phần còn phải nhập tại ô này.');
            }
            // Đơn vị thể tích dựa trên CHÍNH phiếu nguồn/lô/SKU; không sử dụng giá trị mặc định 1 m3.
            $st = $this->db->prepare('SELECT SUM(tongTheTich) / NULLIF(SUM(soLuong),0) FROM chi_tiet_phieu_nhap_kho
                WHERE maPhieuNhap=:pn AND maLo=:lo AND maSKU=:sku AND soLuong>0');
            $st->execute(['pn' => $order['maPhieuNhap'], 'lo' => $line['maLo'], 'sku' => $line['maSKU']]);
            $rate = (float) $st->fetchColumn();
            if ($rate <= 0)
                throw new \DomainException('Thiếu thể tích đơn vị ở chứng từ nguồn, không thể nhập an toàn.');
            $volume = round($qty * $rate, 3);
            if ($volume <= 0)
                throw new \DomainException('Lượng nhập quá nhỏ so với độ chính xác thể tích hệ thống.');
            $st = $this->db->prepare('SELECT * FROM vi_tri_luu_kho WHERE maViTri=:id FOR UPDATE');
            $st->execute(['id' => $line['maViTri']]);
            $bin = $st->fetch(PDO::FETCH_ASSOC);
            if (!$bin || $bin['maKho'] !== $order['maKho'] || $bin['trangThai'] !== 'HOAT_DONG') {
                throw new \DomainException('Ô chỉ định đã bị khóa/bảo trì hoặc không thuộc kho của lệnh.');
            }
            // Không trộn các mã lô khác nhau trong cùng một ô khi nhập, kể cả hàng đã tồn trước đó.
            $st = $this->db->prepare('SELECT COUNT(*) FROM ton_kho WHERE maViTri=:vt AND maLo<>:lo AND soLuongThucTe>0');
            $st->execute(['vt' => $line['maViTri'], 'lo' => $line['maLo']]);
            if ((int) $st->fetchColumn() > 0)
                throw new \DomainException('Ô đã chứa lô hàng khác.');
            // Không nhập vào ô/kệ bị chuyển mục đích, cách ly hoặc dành riêng cho SKU khác.
            $st = $this->db->prepare('SELECT vt.khuVucFEFO,vt.maSKUUuTien AS skuO,
                q.maSKUUuTien AS skuKe,q.vaiTroKe,q.trangThai AS trangThaiKe
                FROM vi_tri_luu_kho vt LEFT JOIN quy_hoach_ke q ON q.maKho=vt.maKho AND q.maKe=vt.maKe
                WHERE vt.maViTri=:vt');
            $st->execute(['vt' => $line['maViTri']]);
            $policy = $st->fetch(PDO::FETCH_ASSOC);
            if (
                !$policy || $policy['khuVucFEFO'] === 'CACH_LY' || $policy['vaiTroKe'] === 'CACH_LY'
                || ($policy['trangThaiKe'] !== null && $policy['trangThaiKe'] !== 'HOAT_DONG')
                || (!empty($policy['skuO']) && $policy['skuO'] !== $line['maSKU'])
                || (!empty($policy['skuKe']) && $policy['skuKe'] !== $line['maSKU'])
            ) {
                throw new \DomainException('Vị trí đã bị khóa theo quy hoạch hoặc không còn phù hợp SKU.');
            }
            // Tránh tranh chấp giữa các lệnh cũ cùng ô nhưng khác mã lô.
            $st = $this->db->prepare("SELECT COUNT(*) FROM chi_tiet_lenh_dieu_phoi dp
                JOIN lenh_dieu_phoi_kho l ON l.maLenhDieuPhoi=dp.maLenhDieuPhoi
                WHERE dp.maViTri=:vt AND dp.maLo<>:lo AND dp.soLuongDieuPhoi>dp.soLuongThucHien
                  AND dp.trangThai='CHO_NHAP' AND l.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')");
            $st->execute(['vt' => $line['maViTri'], 'lo' => $line['maLo']]);
            if ((int) $st->fetchColumn() > 0)
                throw new \DomainException('Ô vẫn đang giữ chỗ cho lô khác.');
            if ((float) $bin['sucChuaDaSuDung'] + $volume > (float) $bin['sucChuaToiDa'] + 0.000001) {
                throw new \DomainException('Ô không đủ sức chứa cho lượng thực nhập.');
            }
            $st = $this->db->prepare('SELECT * FROM kho WHERE maKho=:id FOR UPDATE');
            $st->execute(['id' => $order['maKho']]);
            $warehouse = $st->fetch(PDO::FETCH_ASSOC);
            if (!$warehouse || $warehouse['trangThai'] !== 'HOAT_DONG')
                throw new \DomainException('Kho không hoạt động.');
            if ((float) $warehouse['sucChuaDaSuDung'] + $volume > (float) $warehouse['sucChuaToiDa'] + 0.000001) {
                throw new \DomainException('Kho không đủ sức chứa thực tế.');
            }
            if ((float) $warehouse['sucChuaDaHenNhap'] + 0.000001 < $volume) {
                throw new \DomainException('Sức chứa đã hẹn thấp hơn số thực nhập, cần đối soát dữ liệu trước.');
            }
            $st = $this->db->prepare('SELECT trangThaiChatLuong,trangThai,maSKU,ngayHetHan FROM lo_hang WHERE maLo=:lo FOR UPDATE');
            $st->execute(['lo' => $line['maLo']]);
            $lot = $st->fetch(PDO::FETCH_ASSOC);
            if (
                !$lot || $lot['maSKU'] !== $line['maSKU'] || $lot['trangThaiChatLuong'] !== 'DAT' || $lot['trangThai'] !== 'HOAT_DONG'
                || ($lot['ngayHetHan'] !== null && $lot['ngayHetHan'] < date('Y-m-d'))
            ) {
                throw new \DomainException('Lô chưa đạt QA/QC hoặc không còn đủ điều kiện nhập vào tồn khả dụng.');
            }
            $st = $this->db->prepare('SELECT id,soLuongThucTe FROM ton_kho WHERE maLo=:lo AND maViTri=:vt FOR UPDATE');
            $st->execute(['lo' => $line['maLo'], 'vt' => $line['maViTri']]);
            $stock = $st->fetch(PDO::FETCH_ASSOC);
            $before = (float) ($stock['soLuongThucTe'] ?? 0);
            $after = round($before + $qty, 3);
            $st = $this->db->prepare('INSERT INTO lich_su_thuc_nhap_dieu_phoi (maXacNhan,maCTDieuPhoi,maLenhDieuPhoi,soLuong,maNhanVien)
                    VALUES (:t,:ct,:ldp,:q,:nv)');
            $st->execute(['t' => $token, 'ct' => $detailId, 'ldp' => $maLenhDieuPhoi, 'q' => $qty, 'nv' => $workerId]);
            if ($stock) {
                $st = $this->db->prepare('UPDATE ton_kho SET soLuongThucTe=soLuongThucTe+:q WHERE id=:id');
                $st->execute(['q' => $qty, 'id' => $stock['id']]);
            } else {
                // Hai bản schema trong TAR khác nhau: init_marvel_wms.sql có ton_kho.maSKU,
                // schema.sql không có cột này. Tương thích cả hai, không tự sửa schema gốc.
                $column = $this->db->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ton_kho' AND COLUMN_NAME='maSKU'")->fetchColumn();
                if ((int) $column > 0) {
                    $st = $this->db->prepare('INSERT INTO ton_kho (maLo,maViTri,maSKU,soLuongThucTe,soLuongGiuCho)
                        VALUES (:lo,:vt,:sku,:q,0)');
                    $st->execute(['lo' => $line['maLo'], 'vt' => $line['maViTri'], 'sku' => $line['maSKU'], 'q' => $qty]);
                } else {
                    $st = $this->db->prepare('INSERT INTO ton_kho (maLo,maViTri,soLuongThucTe,soLuongGiuCho)
                        VALUES (:lo,:vt,:q,0)');
                    $st->execute(['lo' => $line['maLo'], 'vt' => $line['maViTri'], 'q' => $qty]);
                }
            }
            // Tách hai UPDATE: MySQL xử lý SET từ trái qua phải; không cộng qty hai lần khi xét trạng thái.
            $st = $this->db->prepare('UPDATE chi_tiet_lenh_dieu_phoi SET soLuongThucHien=soLuongThucHien+:q WHERE id=:id');
            $st->execute(['q' => $qty, 'id' => $detailId]);
            $st = $this->db->prepare("UPDATE chi_tiet_lenh_dieu_phoi
                  SET trangThai=IF(soLuongThucHien>=soLuongDieuPhoi-0.000001,'DA_NHAP','CHO_NHAP') WHERE id=:id");
            $st->execute(['id' => $detailId]);
            $st = $this->db->prepare('UPDATE vi_tri_luu_kho SET sucChuaDaSuDung=sucChuaDaSuDung+:v WHERE maViTri=:vt');
            $st->execute(['v' => $volume, 'vt' => $line['maViTri']]);
            $st = $this->db->prepare('UPDATE kho SET sucChuaDaSuDung=sucChuaDaSuDung+:v1,
                     sucChuaDaHenNhap=sucChuaDaHenNhap-:v2 WHERE maKho=:k');
            $st->execute(['v1' => $volume, 'v2' => $volume, 'k' => $order['maKho']]);
            $st = $this->db->prepare("INSERT INTO giao_dich_kho
                (loaiGiaoDich,maChungTu,loaiChungTu,ngayGiaoDich,maLo,maViTri,maSKU,soLuongThayDoi,
                tonTruocGiaoDich,tonSauGiaoDich,maNhanVien,ghiChu)
                VALUES ('NHAP',:ct,'XAC_NHAN_DIEU_PHOI',NOW(),:lo,:vt,:sku,:q,:before,:after,:nv,:note)");
            $st->execute([
                'ct' => $maLenhDieuPhoi,
                'lo' => $line['maLo'],
                'vt' => $line['maViTri'],
                'sku' => $line['maSKU'],
                'q' => $qty,
                'before' => $before,
                'after' => $after,
                'nv' => $workerId,
                'note' => 'Xác nhận: ' . $token
            ]);
            $gdk = (int) $this->db->lastInsertId();
            $st = $this->db->prepare('UPDATE lich_su_thuc_nhap_dieu_phoi SET maGiaoDich=:gd WHERE maXacNhan=:t');
            $st->execute(['gd' => $gdk, 't' => $token]);
            $st = $this->db->prepare("SELECT COUNT(*) FROM chi_tiet_lenh_dieu_phoi
                 WHERE maLenhDieuPhoi=:ldp AND (trangThai<>'DA_NHAP' OR soLuongThucHien < soLuongDieuPhoi-0.000001)");
            $st->execute(['ldp' => $maLenhDieuPhoi]);
            $finished = (int) $st->fetchColumn() === 0;
            if ($finished) {
                $st = $this->db->prepare("UPDATE lenh_dieu_phoi_kho SET trangThai='HOAN_THANH',ngayHoanThanh=NOW()
                      WHERE maLenhDieuPhoi=:id AND trangThai='DANG_THUC_HIEN'");
                $st->execute(['id' => $maLenhDieuPhoi]);
                $st = $this->db->prepare("UPDATE phieu_nhap_kho SET trangThai='DA_NHAP',ngayNhap=NOW()
                      WHERE maPhieuNhap=:id AND trangThai='DA_DIEU_PHOI'");
                $st->execute(['id' => $order['maPhieuNhap']]);
                $stPnNote = $this->db->prepare('SELECT ghiChu FROM phieu_nhap_kho WHERE maPhieuNhap=:id LIMIT 1');
                $stPnNote->execute(['id' => $order['maPhieuNhap']]);
                $pnNote = (string) $stPnNote->fetchColumn();
                if (preg_match('/^\[DIEU_CHUYEN\s*·\s*(PDC-[A-Z0-9-]+)\]/u', $pnNote, $mPdc)) {
                    $this->db->prepare("UPDATE phieu_dieu_chuyen_noi_bo SET trangThai='HOAN_THANH' WHERE maPhieuDieuChuyen=:pdc AND trangThai='DANG_CHUYEN'")
                        ->execute(['pdc' => $mPdc[1]]);
                }
                // Hoàn tất biên bản trả khi toàn bộ hàng đã được nhập thực tế.
                // Cho phép bản cài đặt cũ chưa có migration tiếp tục hoạt động.
                $hasProposalTable = $this->db->query("SELECT COUNT(*) FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='de_nghi_dieu_phoi_nhap'")->fetchColumn();
                if ((int)$hasProposalTable > 0) {
                    $st = $this->db->prepare("UPDATE bien_ban_tra_hang b
                        JOIN de_nghi_dieu_phoi_nhap d ON d.maBienBanTra=b.maBienBanTra
                        SET b.trangThai='DA_XU_LY'
                        WHERE d.maPhieuNhap=:pn AND d.loaiNguon='TRA_VE_LOI' AND d.ketQuaQC='DAT'");
                    $st->execute(['pn'=>$order['maPhieuNhap']]);
                }
            }
            $this->logActivity(
                $accountId,
                'NHAP_THUC_TE_DIEU_PHOI',
                'Xác nhận nhập thực tế ' . $maLenhDieuPhoi,
                null,
                ['ct' => $detailId, 'soLuong' => $qty, 'maViTri' => $line['maViTri'], 'maGiaoDich' => $gdk]
            );
            $this->db->commit();
            return ['soLuong' => $qty, 'maGiaoDich' => $gdk, 'hoanThanh' => $finished];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction())
                $this->db->rollBack();
            throw $e;
        }
    }

    private function logActivity(?string $maTaiKhoan, string $hanhDong, string $moTa, ?array $cu = null, ?array $moi = null): void
    {

        try {

            $sql = "INSERT INTO nhat_ky_he_thong 

                    (maTaiKhoan, diaChiIP, thoiGian, chucNang, hanhDong, giaTriCu, giaTriMoi)

                    VALUES (:tk, :ip, NOW(), 'dieu-phoi', :hd, :cu, :moi)";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([

                'tk' => $maTaiKhoan,

                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',

                'hd' => $hanhDong,

                'cu' => $cu ? json_encode($cu, JSON_UNESCAPED_UNICODE) : null,

                'moi' => $moi ? json_encode($moi, JSON_UNESCAPED_UNICODE) : null,

            ]);

        } catch (\Throwable $e) {

            // Không ngắt transaction nếu lỗi ghi log

        }

    }

}
