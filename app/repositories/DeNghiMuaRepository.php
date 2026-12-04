<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Lập và quản lý đề nghị mua nguyên vật liệu (Prompt 3 - LKH)
 */
class DeNghiMuaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Danh sách kế hoạch sản xuất đã duyệt (DA_DUYET)
     */
    public function getApprovedPlans(): array
    {
        $sql = "SELECT kh.maKeHoach, kh.maXuong,
                       COALESCE(
                           NULLIF(GROUP_CONCAT(DISTINCT COALESCE(xsx_ct.tenXuong, xsx_mh.tenXuong) ORDER BY COALESCE(xsx_ct.tenXuong, xsx_mh.tenXuong) SEPARATOR ', '), ''),
                           xsx_kh.tenXuong
                       ) AS tenXuong,
                       kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu
                FROM ke_hoach_san_xuat kh
                LEFT JOIN xuong_san_xuat xsx_kh ON kh.maXuong = xsx_kh.maXuong
                LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.maKeHoach = kh.maKeHoach
                LEFT JOIN xuong_san_xuat xsx_ct ON ct.maXuong = xsx_ct.maXuong
                LEFT JOIN xuong_san_xuat xsx_mh ON ct.maSKU = xsx_mh.maSKU
                WHERE kh.trangThai = 'DA_DUYET'
                GROUP BY kh.maKeHoach, kh.maXuong, xsx_kh.tenXuong,
                         kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu
                ORDER BY kh.ngayLap DESC, kh.maKeHoach DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chi tiết một kế hoạch sản xuất
     */
    public function getPlanHeader(string $maKeHoach): ?array
    {
        $sql = "SELECT kh.maKeHoach, kh.maXuong,
                       COALESCE(
                           NULLIF(GROUP_CONCAT(DISTINCT COALESCE(xsx_ct.tenXuong, xsx_mh.tenXuong) ORDER BY COALESCE(xsx_ct.tenXuong, xsx_mh.tenXuong) SEPARATOR ', '), ''),
                           xsx_kh.tenXuong
                       ) AS tenXuong,
                       kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu
                FROM ke_hoach_san_xuat kh
                LEFT JOIN xuong_san_xuat xsx_kh ON kh.maXuong = xsx_kh.maXuong
                LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.maKeHoach = kh.maKeHoach
                LEFT JOIN xuong_san_xuat xsx_ct ON ct.maXuong = xsx_ct.maXuong
                LEFT JOIN xuong_san_xuat xsx_mh ON ct.maSKU = xsx_mh.maSKU
                WHERE kh.maKeHoach = :id
                GROUP BY kh.maKeHoach, kh.maXuong, xsx_kh.tenXuong,
                         kh.ngayLap, kh.ngayBatDau, kh.ngayHoanThanh, kh.trangThai, kh.ghiChu
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $maKeHoach]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Tính toán nhu cầu NVL theo BOM đối chiếu vw_ton_kho_kha_dung và vw_hang_dang_ve
     */
    public function getNVLDemandForPlan(string $maKeHoach): array
    {
        $sql = "SELECT bm.maNVL AS maSKU, mh.tenHang, mh.donViTinh, mh.giaNhap,
                       mh.tonToiThieu,
                       SUM(ct.soLuongSanXuat * bm.soLuongDinhMuc) AS nhuCauSX,
                       COALESCE(tk.tonKhaDung, 0.000) AS tonKhaDung,
                       COALESCE(hdv.hangDangVe, 0.000) AS hangDangVe,
                       GREATEST(0.000, SUM(ct.soLuongSanXuat * bm.soLuongDinhMuc) + mh.tonToiThieu - COALESCE(tk.tonKhaDung, 0.000) - COALESCE(hdv.hangDangVe, 0.000)) AS soLuongDeXuat
                FROM chi_tiet_ke_hoach_san_xuat ct
                JOIN dinh_muc_nvl bm ON ct.maSKU = bm.maThanhPham
                JOIN mat_hang mh ON bm.maNVL = mh.maSKU
                LEFT JOIN vw_ton_kho_kha_dung tk ON bm.maNVL = tk.maSKU
                LEFT JOIN vw_hang_dang_ve hdv ON bm.maNVL = hdv.maSKU
                WHERE ct.maKeHoach = :maKeHoach
                GROUP BY bm.maNVL, mh.tenHang, mh.donViTinh, mh.giaNhap, mh.tonToiThieu, tk.tonKhaDung, hdv.hangDangVe
                ORDER BY bm.maNVL ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maKeHoach' => $maKeHoach]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách tất cả các đề nghị mua NVL
     */
    public function getAllProposals(array $filters = []): array
    {
        $sql = "SELECT dnm.maDeNghi, dnm.maKeHoach, dnm.ngayLap, dnm.ngayCanHang,
                       dnm.trangThai, dnm.tongTienDuKien, dnm.lyDo,
                       nv.hoTen AS tenNhanVienLap,
                       COUNT(ct.id) AS soMatHang,
                       SUM(ct.soLuongMua) AS tongSoLuongMua
                FROM de_nghi_mua_nvl dnm
                LEFT JOIN nhan_vien nv ON dnm.maNhanVienLap = nv.maNhanVien
                LEFT JOIN chi_tiet_de_nghi_mua_nvl ct ON dnm.maDeNghi = ct.maDeNghi
                WHERE 1=1";

        $params = [];
        if (!empty($filters['keyword'])) {
            $kw = '%' . trim($filters['keyword']) . '%';
            $sql .= " AND (dnm.maDeNghi LIKE :kw1 OR dnm.maKeHoach LIKE :kw2 OR nv.hoTen LIKE :kw3 OR dnm.lyDo LIKE :kw4)";
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
        }
        if (!empty($filters['trangThai'])) {
            $sql .= " AND dnm.trangThai = :trangThai";
            $params['trangThai'] = $filters['trangThai'];
        }
        if (!empty($filters['maKeHoach'])) {
            $sql .= " AND dnm.maKeHoach = :maKeHoach";
            $params['maKeHoach'] = $filters['maKeHoach'];
        }

        $sql .= " GROUP BY dnm.maDeNghi, dnm.maKeHoach, dnm.ngayLap, dnm.ngayCanHang,
                           dnm.trangThai, dnm.tongTienDuKien, dnm.lyDo, nv.hoTen
                  ORDER BY dnm.ngayLap DESC, dnm.maDeNghi DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chi tiết đề nghị mua kèm các dòng mặt hàng
     */
    public function getProposalDetail(string $maDeNghi): ?array
    {
        $sql = "SELECT dnm.maDeNghi, dnm.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       dnm.maKeHoach, dnm.ngayLap, dnm.ngayCanHang,
                       dnm.trangThai, dnm.tongTienDuKien, dnm.lyDo,
                       dnm.nguoiDuyet, nvDuyet.hoTen AS tenNguoiDuyet, dnm.ngayDuyet, dnm.lyDoTuChoi
                FROM de_nghi_mua_nvl dnm
                LEFT JOIN nhan_vien nv ON dnm.maNhanVienLap = nv.maNhanVien
                LEFT JOIN nhan_vien nvDuyet ON dnm.nguoiDuyet = nvDuyet.maNhanVien
                WHERE dnm.maDeNghi = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $maDeNghi]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $itemSql = "SELECT ct.id, ct.maSKU, mh.tenHang, mh.donViTinh, mh.giaNhap,
                           ct.nhuCauSX, ct.tonKhaDung, ct.tonToiThieu, ct.hangDangVe,
                           ct.soLuongDeXuat, ct.soLuongMua, ct.ngoaiKeHoach,
                           (ct.soLuongMua * mh.giaNhap) AS thanhTienDuKien
                    FROM chi_tiet_de_nghi_mua_nvl ct
                    JOIN mat_hang mh ON ct.maSKU = mh.maSKU
                    WHERE ct.maDeNghi = :id
                    ORDER BY ct.id ASC";

        $iStmt = $this->db->prepare($itemSql);
        $iStmt->execute(['id' => $maDeNghi]);
        $row['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);

        $tongSL = 0.0;
        foreach ($row['items'] as $it) {
            $tongSL += (float)$it['soLuongMua'];
        }
        $row['tongSoLuongMua'] = $tongSL;

        return $row;
    }

    /**
     * Danh sách tất cả nguyên vật liệu (dùng cho thêm ngoài kế hoạch)
     */
    public function getAllMaterials(): array
    {
        $sql = "SELECT mh.maSKU, mh.tenHang, mh.donViTinh, mh.giaNhap, mh.tonToiThieu,
                       COALESCE(tk.tonKhaDung, 0.000) AS tonKhaDung,
                       COALESCE(hdv.hangDangVe, 0.000) AS hangDangVe
                FROM mat_hang mh
                LEFT JOIN vw_ton_kho_kha_dung tk ON mh.maSKU = tk.maSKU
                LEFT JOIN vw_hang_dang_ve hdv ON mh.maSKU = hdv.maSKU
                WHERE mh.loaiHang = 'NGUYEN_VAT_LIEU' AND mh.trangThai = 'DANG_KINH_DOANH'
                ORDER BY mh.maSKU ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin NVL hoặc bao bì đang kinh doanh.
     * Cho phép bao bì nếu nó thuộc BOM của kế hoạch sản xuất.
     */
    public function getMaterialBySku(string $maSKU): ?array
    {
        $sql = "SELECT mh.maSKU, mh.tenHang, mh.donViTinh,
                   mh.giaNhap, mh.tonToiThieu,
                   mh.loaiHang, mh.trangThai,
                   COALESCE(tk.tonKhaDung, 0.000) AS tonKhaDung,
                   COALESCE(hdv.hangDangVe, 0.000) AS hangDangVe
            FROM mat_hang mh
            LEFT JOIN vw_ton_kho_kha_dung tk ON mh.maSKU = tk.maSKU
            LEFT JOIN vw_hang_dang_ve hdv ON mh.maSKU = hdv.maSKU
            WHERE mh.maSKU = :sku
              AND mh.loaiHang IN ('NGUYEN_VAT_LIEU', 'BAO_BI')
              AND mh.trangThai = 'DANG_KINH_DOANH'
            LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['sku' => $maSKU]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Sinh mã đề nghị: DNM-YYYYMMDD-NNNN
     */
    public function generateMaDeNghi(): string
    {
        $prefix = 'DNM-' . date('Ymd') . '-';
        $sql = "SELECT maDeNghi FROM de_nghi_mua_nvl WHERE maDeNghi LIKE :prefix ORDER BY maDeNghi DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $seq = (int) end($parts);
            $nextSeq = str_pad((string)($seq + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $nextSeq = '0001';
        }

        return $prefix . $nextSeq;
    }

    /**
     * Tạo đề nghị mua NVL.
     * Toàn bộ dữ liệu nhu cầu, tồn kho, hàng đang về và giá nhập
     * đều được truy vấn lại từ database, không tin dữ liệu từ form.
     */

    public function createProposal(
        array $formData,
        string $maNhanVien,
        ?string $maTaiKhoan = null
    ): string {
        $wasInTransaction = $this->db->inTransaction();

        if (!$wasInTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $maKeHoach = trim((string)($formData['maKeHoach'] ?? ''));
            $maKeHoach = $maKeHoach !== '' ? $maKeHoach : null;

            $ngayCanHang = trim((string)($formData['ngayCanHang'] ?? ''));
            $lyDo = trim((string)($formData['lyDo'] ?? ''));
            $items = $formData['items'] ?? [];

            if ($ngayCanHang === '') {
                throw new \RuntimeException('Vui lòng nhập ngày cần hàng.');
            }

            $date = \DateTime::createFromFormat('!Y-m-d', $ngayCanHang);
            if (!$date || $date->format('Y-m-d') !== $ngayCanHang) {
                throw new \RuntimeException('Ngày cần hàng không hợp lệ.');
            }

            if ($ngayCanHang < date('Y-m-d')) {
                throw new \RuntimeException('Ngày cần hàng không được nhỏ hơn ngày hiện tại.');
            }

            if (!is_array($items) || empty($items)) {
                throw new \RuntimeException('Danh sách nguyên vật liệu không được để trống.');
            }

            // Kiểm tra lại kế hoạch ngay tại thời điểm lưu.
            $planDemandMap = [];

            if ($maKeHoach !== null) {
                $plan = $this->getPlanHeader($maKeHoach);

                if (!$plan) {
                    throw new \RuntimeException('Không tìm thấy kế hoạch sản xuất đã chọn.');
                }

                if ($plan['trangThai'] !== 'DA_DUYET') {
                    throw new \RuntimeException('Kế hoạch sản xuất không còn ở trạng thái đã duyệt.');
                }

                foreach ($this->getNVLDemandForPlan($maKeHoach) as $demand) {
                    $planDemandMap[$demand['maSKU']] = $demand;
                }
            }

            $normalizedItems = [];
            $seenSku = [];
            $tongTien = 0.0;
            $validItemCount = 0;
            $lineReasons = [];

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $sku = strtoupper(trim((string)($item['maSKU'] ?? '')));
                $qtyRaw = $item['soLuongMua'] ?? '';


                if ($sku === '') {
                    throw new \RuntimeException('Có dòng nguyên vật liệu chưa có mã SKU.');
                }

                if ($qtyRaw === '' || !is_numeric($qtyRaw)) {
                    throw new \RuntimeException("Số lượng mua của {$sku} không hợp lệ.");
                }

                $qty = (float)$qtyRaw;

                if (!is_finite($qty) || $qty < 0) {
                    throw new \RuntimeException("Số lượng mua của {$sku} không được nhỏ hơn 0.");
                }

                // Không lưu dòng có số lượng mua bằng 0.
                if ($qty == 0.0) {
                    continue;
                }

                // Chỉ kiểm tra trùng đối với mặt hàng thực sự được mua.
                if (isset($seenSku[$sku])) {
                    throw new \RuntimeException("Nguyên vật liệu {$sku} bị trùng trong danh sách.");
                }

                $seenSku[$sku] = true;

                $material = $this->getMaterialBySku($sku);

                if (!$material) {
                    throw new \RuntimeException("Nguyên vật liệu {$sku} không tồn tại hoặc đã ngừng kinh doanh.");
                }
                $isInPlan = isset($planDemandMap[$sku]);

                if (
                    !$isInPlan &&
                    ($material['loaiHang'] ?? '') !== 'NGUYEN_VAT_LIEU'
                ) {
                    throw new \RuntimeException(
                        "Mặt hàng {$sku} không phải nguyên vật liệu hợp lệ để thêm ngoài kế hoạch."
                    );
                }
                // Nếu NVL thuộc BOM của kế hoạch thì lấy nhu cầu tính từ BOM.
                if (isset($planDemandMap[$sku])) {
                    $source = $planDemandMap[$sku];
                    $ngoaiKeHoach = 0;
                } else {
                    // Không thuộc BOM hoặc không có kế hoạch: xem là NVL ngoài kế hoạch.
                    $source = $material;
                    $source['nhuCauSX'] = 0;
                    $ngoaiKeHoach = 1;
                }

                $nhuCauSX = max(0, (float)($source['nhuCauSX'] ?? 0));
                $tonKhaDung = max(0, (float)($material['tonKhaDung'] ?? 0));
                $tonToiThieu = max(0, (float)($material['tonToiThieu'] ?? 0));
                $hangDangVe = max(0, (float)($material['hangDangVe'] ?? 0));
                $giaNhap = max(0, (float)($material['giaNhap'] ?? 0));

                // Tính lại số lượng đề xuất bằng dữ liệu mới nhất trong database.
                $soLuongDeXuat = max(
                    0,
                    $nhuCauSX + $tonToiThieu - $tonKhaDung - $hangDangVe
                );

                $thanhTien = $qty * $giaNhap;
                $tongTien += $thanhTien;

                $validItemCount++;

                $lineReason = trim((string)($item['lyDoRieng'] ?? ''));

                if ($ngoaiKeHoach === 1 && $lineReason !== '') {
                    $lineReasons[] = "{$sku}: {$lineReason}";
                }

                $normalizedItems[] = [
                    'maSKU'         => $sku,
                    'nhuCauSX'      => $nhuCauSX,
                    'tonKhaDung'    => $tonKhaDung,
                    'tonToiThieu'   => $tonToiThieu,
                    'hangDangVe'    => $hangDangVe,
                    'soLuongDeXuat' => $soLuongDeXuat,
                    'soLuongMua'    => $qty,
                    'giaNhap'       => $giaNhap,
                    'thanhTien'     => $thanhTien,
                    'ngoaiKeHoach'  => $ngoaiKeHoach,
                ];
            }

            if ($validItemCount === 0) {
                throw new \RuntimeException('Đề nghị mua phải có ít nhất một nguyên vật liệu với số lượng mua lớn hơn 0.');
            }

            if (!empty($lineReasons)) {
                $lyDo .= ($lyDo !== '' ? "\n" : '')
                    . "Giải trình NVL ngoài kế hoạch:\n"
                    . implode("\n", $lineReasons);
            }

            $maDNM = $this->generateMaDeNghi();

            // 1. Lưu thông tin đề nghị.
            $dnmSql = "INSERT INTO de_nghi_mua_nvl
                   (
                       maDeNghi,
                       maNhanVienLap,
                       maKeHoach,
                       ngayLap,
                       ngayCanHang,
                       trangThai,
                       tongTienDuKien,
                       lyDo
                   )
                   VALUES
                   (
                       :maDNM,
                       :maNV,
                       :maKH,
                       NOW(),
                       :ngayCanHang,
                       'CHO_DUYET',
                       :tongTien,
                       :lyDo
                   )";

            $dnmStmt = $this->db->prepare($dnmSql);
            $dnmStmt->execute([
                'maDNM'       => $maDNM,
                'maNV'        => $maNhanVien,
                'maKH'        => $maKeHoach,
                'ngayCanHang' => $ngayCanHang,
                'tongTien'    => $tongTien,
                'lyDo'        => $lyDo !== '' ? $lyDo : null,
            ]);

            // 2. Lưu chi tiết bằng dữ liệu đã chuẩn hóa từ database.
            $ctSql = "INSERT INTO chi_tiet_de_nghi_mua_nvl
                  (
                      maDeNghi,
                      maSKU,
                      nhuCauSX,
                      tonKhaDung,
                      tonToiThieu,
                      hangDangVe,
                      soLuongDeXuat,
                      soLuongMua,
                      ngoaiKeHoach
                  )
                  VALUES
                  (
                      :maDNM,
                      :sku,
                      :nhuCau,
                      :tonKD,
                      :tonTT,
                      :hangDV,
                      :deXuat,
                      :mua,
                      :ngoaiKH
                  )";

            $ctStmt = $this->db->prepare($ctSql);

            foreach ($normalizedItems as $item) {
                $ctStmt->execute([
                    'maDNM'   => $maDNM,
                    'sku'     => $item['maSKU'],
                    'nhuCau'  => $item['nhuCauSX'],
                    'tonKD'   => $item['tonKhaDung'],
                    'tonTT'   => $item['tonToiThieu'],
                    'hangDV'  => $item['hangDangVe'],
                    'deXuat'  => $item['soLuongDeXuat'],
                    'mua'     => $item['soLuongMua'],
                    'ngoaiKH' => $item['ngoaiKeHoach'],
                ]);
            }

            // 3. Ghi nhật ký.
            $this->logActivity(
                $maTaiKhoan,
                'LAP_DE_NGHI_MUA_NVL',
                "Lập đề nghị mua NVL {$maDNM} với tổng tiền dự kiến " . number_format($tongTien) . ' đ',
                null,
                [
                    'maDeNghi' => $maDNM,
                    'maKeHoach' => $maKeHoach,
                    'soMatHang' => count($normalizedItems),
                    'tongTienDuKien' => $tongTien,
                ]
            );

            if (!$wasInTransaction) {
                $this->db->commit();
            }

            return $maDNM;
        } catch (\Throwable $e) {
            if (!$wasInTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Hủy đề nghị mua khi trạng thái còn CHO_DUYET
     */
    public function cancelProposal(string $maDeNghi, string $maNhanVien, string $lyDoHuy = '', ?string $maTaiKhoan = null): bool
    {
        $sql = "UPDATE de_nghi_mua_nvl 
                SET trangThai = 'DA_HUY',
                    lyDo = CONCAT(COALESCE(lyDo, ''), ' [HỦY: ', :lyDoHuy, ']')
                WHERE maDeNghi = :id 
                  AND trangThai = 'CHO_DUYET'";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'id'       => $maDeNghi,
            'lyDoHuy'  => $lyDoHuy ?: 'Người lập hủy đề nghị',
        ]);

        if ($ok && $stmt->rowCount() > 0) {
            $this->logActivity(
                $maTaiKhoan,
                'HUY_DE_NGHI_MUA',
                "Hủy đề nghị mua NVL {$maDeNghi}: {$lyDoHuy}",
                ['trangThai' => 'CHO_DUYET'],
                ['trangThai' => 'DA_HUY']
            );
            return true;
        }

        return false;
    }

    /**
     * BGD phê duyệt đề nghị mua NVL (CHO_DUYET -> DA_DUYET).
     */
    public function approveProposal(string $maDeNghi, string $nguoiDuyet, ?string $maTaiKhoan = null): void
    {
        $wasInTx = $this->db->inTransaction();
        if (!$wasInTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM de_nghi_mua_nvl WHERE maDeNghi = :id FOR UPDATE");
            $stmt->execute(['id' => $maDeNghi]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new \RuntimeException("Không tìm thấy đề nghị mua {$maDeNghi}.");
            }
            if ($row['trangThai'] !== 'CHO_DUYET') {
                throw new \RuntimeException("Đề nghị mua {$maDeNghi} đang ở trạng thái {$row['trangThai']}, không thể phê duyệt.");
            }

            $upd = $this->db->prepare(
                "UPDATE de_nghi_mua_nvl
                 SET trangThai = 'DA_DUYET',
                     nguoiDuyet = :nguoiDuyet,
                     ngayDuyet = NOW(),
                     lyDoTuChoi = NULL
                 WHERE maDeNghi = :id"
            );
            $upd->execute(['nguoiDuyet' => $nguoiDuyet, 'id' => $maDeNghi]);

            $this->logActivity(
                $maTaiKhoan,
                'PHE_DUYET_DE_NGHI_MUA',
                "Ban Giám Đốc phê duyệt đề nghị mua NVL {$maDeNghi}.",
                ['trangThai' => $row['trangThai']],
                ['trangThai' => 'DA_DUYET', 'nguoiDuyet' => $nguoiDuyet]
            );

            if (!$wasInTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if (!$wasInTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * BGD từ chối đề nghị mua NVL (CHO_DUYET -> TU_CHOI).
     */
    public function rejectProposal(string $maDeNghi, string $nguoiDuyet, string $lyDoTuChoi, ?string $maTaiKhoan = null): void
    {
        $lyDoTuChoi = trim($lyDoTuChoi);
        if ($lyDoTuChoi === '') {
            throw new \RuntimeException('Vui lòng nhập lý do từ chối đề nghị mua.');
        }

        $wasInTx = $this->db->inTransaction();
        if (!$wasInTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM de_nghi_mua_nvl WHERE maDeNghi = :id FOR UPDATE");
            $stmt->execute(['id' => $maDeNghi]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new \RuntimeException("Không tìm thấy đề nghị mua {$maDeNghi}.");
            }
            if ($row['trangThai'] !== 'CHO_DUYET') {
                throw new \RuntimeException("Đề nghị mua {$maDeNghi} đang ở trạng thái {$row['trangThai']}, không thể từ chối.");
            }

            $upd = $this->db->prepare(
                "UPDATE de_nghi_mua_nvl
                 SET trangThai = 'TU_CHOI',
                     nguoiDuyet = :nguoiDuyet,
                     ngayDuyet = NOW(),
                     lyDoTuChoi = :lyDo
                 WHERE maDeNghi = :id"
            );
            $upd->execute(['nguoiDuyet' => $nguoiDuyet, 'lyDo' => $lyDoTuChoi, 'id' => $maDeNghi]);

            $this->logActivity(
                $maTaiKhoan,
                'TU_CHOI_DE_NGHI_MUA',
                "Ban Giám Đốc từ chối đề nghị mua NVL {$maDeNghi}: {$lyDoTuChoi}",
                ['trangThai' => $row['trangThai']],
                ['trangThai' => 'TU_CHOI', 'nguoiDuyet' => $nguoiDuyet, 'lyDoTuChoi' => $lyDoTuChoi]
            );

            if (!$wasInTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if (!$wasInTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ghi nhật ký hệ thống
     */
    private function logActivity(?string $maTaiKhoan, string $hanhDong, string $moTa, ?array $cu = null, ?array $moi = null): void
    {
        try {
            $sql = "INSERT INTO nhat_ky_he_thong 
                    (maTaiKhoan, diaChiIP, thoiGianThucHien, chucNang, hanhDong, noiDungThayDoi, giaTriCu, giaTriMoi)
                    VALUES (:tk, :ip, NOW(), 'de-nghi-mua', :hd, :moTa, :cu, :moi)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'tk'   => $maTaiKhoan,
                'ip'   => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'hd'   => $hanhDong,
                'moTa' => $moTa,
                'cu'   => $cu ? json_encode($cu, JSON_UNESCAPED_UNICODE) : null,
                'moi'  => $moi ? json_encode($moi, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable $e) {
            // Không ngắt transaction nếu lỗi ghi log
        }
    }
}
