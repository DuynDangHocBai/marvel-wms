<?php

namespace App\Repositories;

use App\Core\Database;
use App\Services\NhatKyService;
use PDO;
use Exception;

/**
 * Repository quản lý hàng lỗi hỏng và đề xuất xử lý hàng lỗi hỏng (UC 2.4.3).
 * Sử dụng PDO 100% prepared statements, tuân thủ transaction an toàn.
 */
class HangLoiRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lấy danh sách hàng lỗi hỏng kèm số lượng còn lại được tính động.
     * Số lượng còn lại = soLuongLoiHong - SUM(soLuongXuLy) của các đề xuất chưa bị từ chối/hủy.
     */
    public function getDanhSachLoi(array $filters = [], bool $onlyAvailable = false): array
    {
        $sql = "SELECT h.maHangLoi, h.maSKU, h.maLo, h.maKho, h.nguonGoc, h.maChungTuNguon,
                       h.ngayGhiNhan, h.nguyenNhan, h.soLuongLoiHong, h.donGia, h.trangThai,
                       m.tenHang, m.loaiHang, m.donViTinh,
                       l.soLo, l.ngayHetHan,
                       k.tenKho,
                       (h.soLuongLoiHong - COALESCE(
                           (SELECT SUM(ct.soLuongXuLy)
                            FROM chi_tiet_de_xuat_xu_ly ct
                            JOIN de_xuat_xu_ly_hang_loi dx ON ct.deXuatId = dx.id
                            WHERE ct.maHangLoi = h.maHangLoi AND dx.trangThai NOT IN ('TU_CHOI', 'DA_HUY')), 0
                       )) AS soLuongConLai
                FROM hang_loi_hong h
                JOIN mat_hang m ON h.maSKU = m.maSKU
                LEFT JOIN lo_hang l ON h.maLo = l.maLo
                LEFT JOIN kho k ON h.maKho = k.maKho
                WHERE h.trangThai = 'CHO_XU_LY'";

        $params = [];

        if (!empty($filters['keyword'])) {
            $sql .= " AND (m.tenHang LIKE :kw OR h.maSKU LIKE :kw2 OR l.soLo LIKE :kw3 OR h.maHangLoi LIKE :kw4)";
            $kw = '%' . trim($filters['keyword']) . '%';
            $params['kw'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
        }

        if (!empty($filters['maKho'])) {
            $sql .= " AND h.maKho = :maKho";
            $params['maKho'] = $filters['maKho'];
        }

        if ($onlyAvailable) {
            $sql .= " HAVING soLuongConLai > 0";
        }

        $sql .= " ORDER BY h.maHangLoi ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm hàng lỗi theo mã.
     */
    public function findLoiById(string $maHangLoi): ?array
    {
        $sql = "SELECT h.maHangLoi, h.maSKU, h.maLo, h.maKho, h.nguonGoc, h.maChungTuNguon,
                       h.ngayGhiNhan, h.nguyenNhan, h.soLuongLoiHong, h.donGia, h.trangThai,
                       m.tenHang, m.loaiHang, m.donViTinh,
                       l.soLo, l.ngayHetHan,
                       k.tenKho,
                       (h.soLuongLoiHong - COALESCE(
                           (SELECT SUM(ct.soLuongXuLy)
                            FROM chi_tiet_de_xuat_xu_ly ct
                            JOIN de_xuat_xu_ly_hang_loi dx ON ct.deXuatId = dx.id
                            WHERE ct.maHangLoi = h.maHangLoi AND dx.trangThai NOT IN ('TU_CHOI', 'DA_HUY')), 0
                       )) AS soLuongConLai
                FROM hang_loi_hong h
                JOIN mat_hang m ON h.maSKU = m.maSKU
                LEFT JOIN lo_hang l ON h.maLo = l.maLo
                LEFT JOIN kho k ON h.maKho = k.maKho
                WHERE h.maHangLoi = :maHangLoi
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maHangLoi' => $maHangLoi]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Lấy danh sách các đề xuất xử lý hàng lỗi hỏng kèm bộ lọc.
     */
    public function getAllDeXuat(array $filters = []): array
    {
        $sql = "SELECT dx.id, dx.maDeXuat, dx.ngayLap, dx.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       dx.phuongAn, dx.lyDo, dx.trangThai, dx.tongGiaTri,
                       COUNT(ct.id) AS soMatHang
                FROM de_xuat_xu_ly_hang_loi dx
                LEFT JOIN nhan_vien nv ON dx.maNhanVienLap = nv.maNhanVien
                LEFT JOIN chi_tiet_de_xuat_xu_ly ct ON dx.id = ct.deXuatId
                WHERE 1=1";

        $params = [];

        if (!empty($filters['keyword'])) {
            $sql .= " AND (dx.maDeXuat LIKE :kw OR dx.lyDo LIKE :kw2)";
            $kw = '%' . trim($filters['keyword']) . '%';
            $params['kw'] = $kw;
            $params['kw2'] = $kw;
        }

        if (!empty($filters['phuongAn'])) {
            $sql .= " AND dx.phuongAn = :phuongAn";
            $params['phuongAn'] = $filters['phuongAn'];
        }

        if (!empty($filters['trangThai'])) {
            $sql .= " AND dx.trangThai = :trangThai";
            $params['trangThai'] = $filters['trangThai'];
        }

        if (!empty($filters['tuNgay'])) {
            $sql .= " AND DATE(dx.ngayLap) >= :tuNgay";
            $params['tuNgay'] = $filters['tuNgay'];
        }

        if (!empty($filters['denNgay'])) {
            $sql .= " AND DATE(dx.ngayLap) <= :denNgay";
            $params['denNgay'] = $filters['denNgay'];
        }

        $sql .= " GROUP BY dx.id, dx.maDeXuat, dx.ngayLap, dx.maNhanVienLap, nv.hoTen,
                           dx.phuongAn, dx.lyDo, dx.trangThai, dx.tongGiaTri
                  ORDER BY dx.ngayLap DESC, dx.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm thông tin đề xuất xử lý theo mã kèm danh sách mặt hàng chi tiết.
     */
    public function findDeXuatByMa(string $maDeXuat): ?array
    {
        $sql = "SELECT dx.id, dx.maDeXuat, dx.ngayLap, dx.maNhanVienLap, nv.hoTen AS tenNhanVienLap,
                       dx.phuongAn, dx.lyDo, dx.trangThai, dx.tongGiaTri,
                       dx.nguoiDuyet, nvDuyet.hoTen AS tenNguoiDuyet, dx.ngayDuyet, dx.lyDoTuChoi
                FROM de_xuat_xu_ly_hang_loi dx
                LEFT JOIN nhan_vien nv ON dx.maNhanVienLap = nv.maNhanVien
                LEFT JOIN nhan_vien nvDuyet ON dx.nguoiDuyet = nvDuyet.maNhanVien
                WHERE dx.maDeXuat = :maDeXuat
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maDeXuat' => $maDeXuat]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return null;
        }

        $detailSql = "SELECT ct.id, ct.deXuatId, ct.maHangLoi, ct.maSKU, m.tenHang, m.donViTinh,
                             ct.soLo, ct.ngayHetHan, ct.soLuongXuLy, ct.donGia, ct.thanhTien,
                             h.maChungTuNguon, h.nguyenNhan
                      FROM chi_tiet_de_xuat_xu_ly ct
                      JOIN mat_hang m ON ct.maSKU = m.maSKU
                      LEFT JOIN hang_loi_hong h ON ct.maHangLoi = h.maHangLoi
                      WHERE ct.deXuatId = :deXuatId
                      ORDER BY ct.id ASC";

        $dStmt = $this->db->prepare($detailSql);
        $dStmt->execute(['deXuatId' => $record['id']]);
        $record['chiTiet'] = $dStmt->fetchAll(PDO::FETCH_ASSOC);

        return $record;
    }

    /**
     * Sinh mã đề xuất tự động theo quy tắc: DXLH-YYYYMMDD-NNNN
     */
    public function generateMaDeXuat(): string
    {
        $prefix = 'DXLH-' . date('ym') . '-';
        $sql = "SELECT maDeXuat FROM de_xuat_xu_ly_hang_loi WHERE maDeXuat LIKE :prefix ORDER BY maDeXuat DESC LIMIT 1 FOR UPDATE";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $seq = (int) end($parts);
            $nextSeq = $seq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Lưu đề xuất xử lý hàng lỗi hỏng mới (UC 2.4.3).
     * RÀNG BUỘC:
     * - Khóa các dòng hàng lỗi FOR UPDATE để tránh race condition khi cùng đề xuất 1 lô.
     * - Kiểm tra số lượng xử lý <= số lỗi còn lại.
     * - Snapshot mã SKU, số lô, hạn sử dụng, đơn giá vào chi_tiet_de_xuat_xu_ly.
     * - Không sửa cột soLuongConLai trong schema, số lượng tự động trừ theo các đề xuất.
     * - Ghi nhận nhat_ky_he_thong.
     */
    public function saveDeXuat(array $validatedData, string $maNhanVien, ?string $maTaiKhoan = null): string
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $details = $validatedData['chiTiet'];
            if (empty($details)) {
                throw new Exception("Đề xuất phải có ít nhất một mặt hàng xử lý.");
            }

            // 1. Khóa các mặt hàng lỗi được chọn FOR UPDATE và kiểm tra số lượng còn lại
            $maLoiList = array_column($details, 'maHangLoi');
            $placeholders = implode(',', array_fill(0, count($maLoiList), '?'));

            $lockSql = "SELECT h.maHangLoi, h.soLuongLoiHong, m.tenHang,
                               (h.soLuongLoiHong - COALESCE(
                                   (SELECT SUM(ct.soLuongXuLy)
                                    FROM chi_tiet_de_xuat_xu_ly ct
                                    JOIN de_xuat_xu_ly_hang_loi dx ON ct.deXuatId = dx.id
                                    WHERE ct.maHangLoi = h.maHangLoi AND dx.trangThai NOT IN ('TU_CHOI', 'DA_HUY')), 0
                               )) AS soLuongConLai
                        FROM hang_loi_hong h
                        JOIN mat_hang m ON h.maSKU = m.maSKU
                        WHERE h.maHangLoi IN ({$placeholders})
                        FOR UPDATE";

            $lockStmt = $this->db->prepare($lockSql);
            $lockStmt->execute($maLoiList);
            $lockedRows = $lockStmt->fetchAll(PDO::FETCH_ASSOC);

            $availableMap = [];
            foreach ($lockedRows as $row) {
                $availableMap[$row['maHangLoi']] = (float)$row['soLuongConLai'];
            }

            foreach ($details as $d) {
                $id = $d['maHangLoi'];
                $qty = (float)$d['soLuongXuLy'];
                $avail = $availableMap[$id] ?? 0.0;

                if ($qty > $avail) {
                    $ten = $d['tenHang'] ?? $id;
                    throw new Exception("Mặt hàng {$ten}: Số lượng xử lý ({$qty}) vượt quá số lượng lỗi còn lại ({$avail}).");
                }
            }

            // 2. Sinh mã đề xuất
            $maDeXuat = $this->generateMaDeXuat();

            // 3. Thêm bản ghi vào de_xuat_xu_ly_hang_loi
            $insertHeaderSql = "INSERT INTO de_xuat_xu_ly_hang_loi
                                (maDeXuat, ngayLap, maNhanVienLap, phuongAn, lyDo, trangThai, tongGiaTri)
                                VALUES
                                (:maDeXuat, NOW(), :maNhanVienLap, :phuongAn, :lyDo, 'CHO_XU_LY', :tongGiaTri)";

            $stmtHeader = $this->db->prepare($insertHeaderSql);
            $stmtHeader->execute([
                'maDeXuat'       => $maDeXuat,
                'maNhanVienLap'  => $maNhanVien,
                'phuongAn'       => $validatedData['phuongAn'],
                'lyDo'           => $validatedData['lyDo'],
                'tongGiaTri'     => $validatedData['tongGiaTri'],
            ]);

            $deXuatId = (int)$this->db->lastInsertId();

            // 4. Thêm từng dòng chi tiết kèm snapshot lô và HSD
            $insertDetailSql = "INSERT INTO chi_tiet_de_xuat_xu_ly
                                (deXuatId, maHangLoi, maSKU, soLo, ngayHetHan, soLuongXuLy, donGia, thanhTien)
                                VALUES
                                (:deXuatId, :maHangLoi, :maSKU, :soLo, :ngayHetHan, :soLuongXuLy, :donGia, :thanhTien)";
            $stmtDetail = $this->db->prepare($insertDetailSql);

            foreach ($details as $line) {
                $stmtDetail->execute([
                    'deXuatId'    => $deXuatId,
                    'maHangLoi'   => $line['maHangLoi'],
                    'maSKU'       => $line['maSKU'],
                    'soLo'        => $line['soLo'],
                    'ngayHetHan'  => $line['ngayHetHan'],
                    'soLuongXuLy' => $line['soLuongXuLy'],
                    'donGia'      => $line['donGia'],
                    'thanhTien'   => $line['thanhTien'],
                ]);
            }

            // 5. Ghi nhật ký hệ thống
            $giaTriMoi = [
                'id'         => $deXuatId,
                'maDeXuat'   => $maDeXuat,
                'phuongAn'   => $validatedData['phuongAn'],
                'lyDo'       => $validatedData['lyDo'],
                'tongGiaTri' => $validatedData['tongGiaTri'],
                'chiTiet'    => $details,
            ];

            NhatKyService::ghi(
                $maTaiKhoan,
                'hang-loi',
                'TAO_DE_XUAT',
                "Lập đề xuất xử lý hàng lỗi hỏng {$maDeXuat} với tổng giá trị " . number_format($validatedData['tongGiaTri'], 0, ',', '.') . " đ.",
                null,
                $giaTriMoi
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return $maDeXuat;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * BGD phê duyệt đề xuất xử lý hàng lỗi hỏng: cập nhật DA_DUYET & trừ tồn kho khu vực/kho hàng lỗi (BR-05).
     */
    public function approveDeXuat(string $maDeXuat, string $nguoiDuyet, ?string $maTaiKhoan = null): void
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM de_xuat_xu_ly_hang_loi WHERE maDeXuat = :id FOR UPDATE");
            $stmt->execute(['id' => $maDeXuat]);
            $dx = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$dx) {
                throw new Exception("Không tìm thấy đề xuất xử lý hàng lỗi {$maDeXuat}.");
            }
            if (!in_array($dx['trangThai'], ['CHO_XU_LY', 'CHO_BGD_DUYET'], true)) {
                throw new Exception("Đề xuất {$maDeXuat} đang ở trạng thái {$dx['trangThai']}, không thể phê duyệt.");
            }

            $ctStmt = $this->db->prepare(
                "SELECT ct.id, ct.maHangLoi, ct.maSKU, ct.soLuongXuLy,
                        h.maLo, h.maKho, h.soLuongLoiHong
                 FROM chi_tiet_de_xuat_xu_ly ct
                 JOIN hang_loi_hong h ON ct.maHangLoi = h.maHangLoi
                 WHERE ct.deXuatId = :deXuatId"
            );
            $ctStmt->execute(['deXuatId' => $dx['id']]);
            $lines = $ctStmt->fetchAll(PDO::FETCH_ASSOC);

            $stmtFindStock = $this->db->prepare(
                "SELECT tk.id, tk.maLo, tk.maViTri, tk.maSKU, tk.soLuongThucTe, tk.soLuongGiuCho
                 FROM ton_kho tk
                 JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
                 WHERE tk.maLo = :maLo AND tk.maSKU = :maSKU AND vt.maKho = :maKho
                 ORDER BY tk.soLuongThucTe DESC
                 FOR UPDATE"
            );
            $stmtUpdStock = $this->db->prepare(
                "UPDATE ton_kho SET soLuongThucTe = soLuongThucTe - :qty WHERE id = :id"
            );
            $stmtGD = $this->db->prepare(
                "INSERT INTO giao_dich_kho
                    (loaiGiaoDich, maChungTu, loaiChungTu, ngayGiaoDich, maLo, maViTri, maSKU, soLuongThayDoi, tonTruocGiaoDich, tonSauGiaoDich, maNhanVien, ghiChu)
                 VALUES
                    ('XUAT', :maChungTu, 'DE_XUAT_HANG_LOI', NOW(), :maLo, :maViTri, :maSKU, :delta, :truoc, :sau, :maNV, :ghiChu)"
            );
            $stmtUpdHL = $this->db->prepare(
                "UPDATE hang_loi_hong
                 SET trangThai = CASE
                     WHEN soLuongLoiHong <= COALESCE((
                         SELECT SUM(ct2.soLuongXuLy)
                         FROM chi_tiet_de_xuat_xu_ly ct2
                         JOIN de_xuat_xu_ly_hang_loi dx2 ON ct2.deXuatId = dx2.id
                         WHERE ct2.maHangLoi = hang_loi_hong.maHangLoi
                           AND dx2.trangThai IN ('DA_DUYET', 'DA_XU_LY')
                     ), 0) THEN 'DA_XU_LY'
                     ELSE 'DANG_XU_LY'
                 END
                 WHERE maHangLoi = :maHangLoi"
            );

            foreach ($lines as $line) {
                $qtyNeed = (float)$line['soLuongXuLy'];
                if ($qtyNeed <= 0) {
                    continue;
                }

                $stmtFindStock->execute([
                    'maLo'  => $line['maLo'],
                    'maSKU' => $line['maSKU'],
                    'maKho' => $line['maKho'],
                ]);
                $stockRows = $stmtFindStock->fetchAll(PDO::FETCH_ASSOC);

                $totalAvail = 0.0;
                foreach ($stockRows as $sr) {
                    $totalAvail += max(0.0, (float)$sr['soLuongThucTe'] - (float)$sr['soLuongGiuCho']);
                }

                if ($qtyNeed > $totalAvail + 0.0001) {
                    throw new Exception("Tồn kho hàng lỗi tại {$line['maKho']} (Lô {$line['maLo']}) không đủ để xuất xử lý (Cần: {$qtyNeed}, Khả dụng: {$totalAvail}).");
                }

                $remain = $qtyNeed;
                foreach ($stockRows as $sr) {
                    if ($remain <= 0.0001) {
                        break;
                    }
                    $truoc = (float)$sr['soLuongThucTe'];
                    $avail = max(0.0, $truoc - (float)$sr['soLuongGiuCho']);
                    if ($avail <= 0) {
                        continue;
                    }
                    $take = min($remain, $avail);
                    $sau = round($truoc - $take, 3);

                    $stmtUpdStock->execute(['qty' => $take, 'id' => $sr['id']]);
                    $stmtGD->execute([
                        'maChungTu' => $maDeXuat,
                        'maLo'      => $sr['maLo'],
                        'maViTri'   => $sr['maViTri'],
                        'maSKU'     => $sr['maSKU'],
                        'delta'     => -$take,
                        'truoc'     => $truoc,
                        'sau'       => $sau,
                        'maNV'      => $nguoiDuyet,
                        'ghiChu'    => "BGD duyệt xuất xử lý hàng lỗi ({$dx['phuongAn']}) theo {$maDeXuat}",
                    ]);
                    $remain = round($remain - $take, 3);
                }
            }

            // Cập nhật trạng thái đề xuất -> DA_DUYET
            $updDx = $this->db->prepare(
                "UPDATE de_xuat_xu_ly_hang_loi
                 SET trangThai = 'DA_DUYET',
                     nguoiDuyet = :nguoiDuyet,
                     ngayDuyet = NOW(),
                     lyDoTuChoi = NULL
                 WHERE id = :id"
            );
            $updDx->execute(['nguoiDuyet' => $nguoiDuyet, 'id' => $dx['id']]);

            foreach ($lines as $line) {
                $stmtUpdHL->execute(['maHangLoi' => $line['maHangLoi']]);
            }

            NhatKyService::ghi(
                $maTaiKhoan,
                'hang-loi',
                'PHE_DUYET',
                "Ban Giám Đốc phê duyệt đề xuất xử lý hàng lỗi {$maDeXuat} và trừ tồn kho tương ứng.",
                ['trangThai' => $dx['trangThai']],
                ['trangThai' => 'DA_DUYET', 'nguoiDuyet' => $nguoiDuyet]
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * BGD từ chối đề xuất xử lý hàng lỗi hỏng.
     */
    public function rejectDeXuat(string $maDeXuat, string $nguoiDuyet, string $lyDoTuChoi, ?string $maTaiKhoan = null): void
    {
        $lyDoTuChoi = trim($lyDoTuChoi);
        if ($lyDoTuChoi === '') {
            throw new Exception('Vui lòng nhập lý do từ chối đề xuất xử lý.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM de_xuat_xu_ly_hang_loi WHERE maDeXuat = :id FOR UPDATE");
            $stmt->execute(['id' => $maDeXuat]);
            $dx = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$dx) {
                throw new Exception("Không tìm thấy đề xuất {$maDeXuat}.");
            }
            if (!in_array($dx['trangThai'], ['CHO_XU_LY', 'CHO_BGD_DUYET'], true)) {
                throw new Exception("Đề xuất {$maDeXuat} đang ở trạng thái {$dx['trangThai']}, không thể từ chối.");
            }

            $upd = $this->db->prepare(
                "UPDATE de_xuat_xu_ly_hang_loi
                 SET trangThai = 'TU_CHOI',
                     nguoiDuyet = :nguoiDuyet,
                     ngayDuyet = NOW(),
                     lyDoTuChoi = :lyDo
                 WHERE id = :id"
            );
            $upd->execute(['nguoiDuyet' => $nguoiDuyet, 'lyDo' => $lyDoTuChoi, 'id' => $dx['id']]);

            NhatKyService::ghi(
                $maTaiKhoan,
                'hang-loi',
                'TU_CHOI',
                "Ban Giám Đốc từ chối đề xuất xử lý hàng lỗi {$maDeXuat}: {$lyDoTuChoi}",
                ['trangThai' => $dx['trangThai']],
                ['trangThai' => 'TU_CHOI', 'nguoiDuyet' => $nguoiDuyet, 'lyDoTuChoi' => $lyDoTuChoi]
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

