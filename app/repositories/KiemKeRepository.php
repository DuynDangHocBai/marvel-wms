<?php

namespace App\Repositories;

use App\Core\Database;
use App\Services\NhatKyService;
use PDO;
use Exception;

/**
 * Repository quản lý dữ liệu Biên bản kiểm kê & Chi tiết kiểm kê.
 * Sử dụng PDO 100% prepared statements, tuân thủ transaction an toàn.
 */
class KiemKeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lấy danh sách biên bản kiểm kê kèm bộ lọc tìm kiếm.
     */

    public function getAll(array $filters = []): array
    {
        $sql = "
        SELECT
            b.maBienBan,
            b.ngayKiemKe,
            b.maKho,
            k.tenKho,
            b.maNhanVienLap,
            nv.hoTen AS tenNhanVienLap,
            b.trangThai,
            b.ngayCapNhat,
            b.tongGiaTriThua,
            b.tongGiaTriThieu,
            b.tongGiaTriChenhLech,
            b.giaTriChenhLechRong,
            COUNT(DISTINCT c.maSKU) AS soMatHang

        FROM bien_ban_kiem_ke b

        LEFT JOIN kho k
            ON b.maKho = k.maKho

        LEFT JOIN nhan_vien nv
            ON b.maNhanVienLap = nv.maNhanVien

        LEFT JOIN chi_tiet_kiem_ke c
            ON b.maBienBan = c.maBienBan

        WHERE 1 = 1
    ";

        $params = [];

        // Tìm theo mã biên bản, mã kho hoặc tên kho
        $keyword = trim((string) ($filters['keyword'] ?? ''));

        if ($keyword !== '') {
            $sql .= "
            AND (
                b.maBienBan LIKE :keyword1
                OR b.maKho LIKE :keyword2
                OR k.tenKho LIKE :keyword3
            )
        ";

            $search = '%' . $keyword . '%';

            $params['keyword1'] = $search;
            $params['keyword2'] = $search;
            $params['keyword3'] = $search;
        }

        // Lọc theo kho
        $maKho = trim((string) ($filters['maKho'] ?? ''));

        if ($maKho !== '') {
            $sql .= " AND b.maKho = :maKho";
            $params['maKho'] = $maKho;
        }

        // Lọc theo trạng thái
        $trangThai = trim((string) ($filters['trangThai'] ?? ''));

        if ($trangThai !== '') {
            $sql .= " AND b.trangThai = :trangThai";
            $params['trangThai'] = $trangThai;
        }

        // Lọc từ ngày
        $tuNgay = trim((string) ($filters['tuNgay'] ?? ''));

        if ($tuNgay !== '') {
            $sql .= " AND b.ngayKiemKe >= :tuNgay";
            $params['tuNgay'] = $tuNgay;
        }

        // Lọc đến ngày
        $denNgay = trim((string) ($filters['denNgay'] ?? ''));

        if ($denNgay !== '') {
            $sql .= " AND b.ngayKiemKe <= :denNgay";
            $params['denNgay'] = $denNgay;
        }

        $sql .= "
        GROUP BY
            b.maBienBan,
            b.ngayKiemKe,
            b.maKho,
            k.tenKho,
            b.maNhanVienLap,
            nv.hoTen,
            b.trangThai,
            b.ngayCapNhat,
            b.tongGiaTriThua,
            b.tongGiaTriThieu,
            b.tongGiaTriChenhLech,
            b.giaTriChenhLechRong

        ORDER BY
            b.ngayKiemKe DESC,
            b.maBienBan DESC
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Tìm biên bản theo mã kèm chi tiết mặt hàng kiểm kê.
     */
    public function findByMa(string $maBienBan): ?array
    {
        $sql = "SELECT b.maBienBan, b.ngayKiemKe, b.maKho, k.tenKho, b.maNhanVienLap,
                       nvLap.hoTen AS tenNhanVienLap, b.trangThai, b.ngayCapNhat,
                       b.maNhanVienCapNhat, nvCapNhat.hoTen AS tenNhanVienCapNhat,
                       b.tongGiaTriThua, b.tongGiaTriThieu, b.tongGiaTriChenhLech,
                       b.giaTriChenhLechRong, b.lyDoChenhLech, b.yKienPheDuyet,
                       b.nguoiDuyet, nvDuyet.hoTen AS tenNguoiDuyet, b.ngayDuyet, b.lyDoTuChoi
                FROM bien_ban_kiem_ke b
                LEFT JOIN kho k ON b.maKho = k.maKho
                LEFT JOIN nhan_vien nvLap ON b.maNhanVienLap = nvLap.maNhanVien
                LEFT JOIN nhan_vien nvCapNhat ON b.maNhanVienCapNhat = nvCapNhat.maNhanVien
                LEFT JOIN nhan_vien nvDuyet ON b.nguoiDuyet = nvDuyet.maNhanVien
                WHERE b.maBienBan = :maBienBan
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maBienBan' => $maBienBan]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return null;
        }

        $detailSql = "SELECT c.id, c.maBienBan, c.maSKU, m.tenHang, m.loaiHang, m.donViTinh,
                             c.maLo, l.soLo, l.ngayHetHan, c.maViTri,
                             c.soLuongSoSach, c.soLuongThucTe, c.donGia,
                             c.soLuongChenhLech, c.phanLoai, c.giaTriChenhLech
                      FROM chi_tiet_kiem_ke c
                      JOIN mat_hang m ON c.maSKU = m.maSKU
                      LEFT JOIN lo_hang l ON c.maLo = l.maLo
                      WHERE c.maBienBan = :maBienBan
                      ORDER BY c.id ASC";

        $dStmt = $this->db->prepare($detailSql);
        $dStmt->execute(['maBienBan' => $maBienBan]);
        $record['chiTiet'] = $dStmt->fetchAll(PDO::FETCH_ASSOC);

        return $record;
    }

    /**
     * Lưu kết quả tính chênh lệch kiểm kê (UC 2.6.3).
     * RÀNG BUỘC NGHIỆP VỤ:
     * - Chỉ cập nhật khi biên bản ở trạng thái DANG_KIEM_KE.
     * - Cập nhật chi tiết và tổng hợp giá trị chênh lệch.
     * - Chuyển trạng thái: <= 10.000.000 đ sang CHO_QLK_DUYET, > 10.000.000 đ sang CHO_BGD_DUYET (BR-01, BR-08).
     * - Tuyệt đối KHÔNG cập nhật tồn kho (BR-01, BR-08).
     * - Ghi nhận lịch sử vào nhat_ky_he_thong (giaTriCu và giaTriMoi).
     */
    public function saveCalculated(string $maBienBan, array $calculatedResult, string $maNhanVien, ?string $maTaiKhoan = null): bool
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            // 1. Khóa bản ghi biên bản FOR UPDATE
            $lockStmt = $this->db->prepare("SELECT * FROM bien_ban_kiem_ke WHERE maBienBan = :maBienBan FOR UPDATE");
            $lockStmt->execute(['maBienBan' => $maBienBan]);
            $currentBB = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if (!$currentBB) {
                throw new Exception("Không tìm thấy biên bản kiểm kê {$maBienBan}.");
            }

            if (!in_array($currentBB['trangThai'], ['DANG_KIEM_KE', 'CHO_BGD_DUYET'], true)) {
                throw new Exception("Biên bản kiểm kê {$maBienBan} đã ở trạng thái {$currentBB['trangThai']}, chỉ được xem và không thể cập nhật chênh lệch.");
            }

            // 2. Chụp snapshot giá trị cũ (giaTriCu)
            $oldDetailsStmt = $this->db->prepare("SELECT * FROM chi_tiet_kiem_ke WHERE maBienBan = :maBienBan ORDER BY id ASC");
            $oldDetailsStmt->execute(['maBienBan' => $maBienBan]);
            $giaTriCu = [
                'bienBan' => $currentBB,
                'chiTiet' => $oldDetailsStmt->fetchAll(PDO::FETCH_ASSOC)
            ];

            // 3. Cập nhật từng dòng chi tiết kiểm kê
            $updateDetailSql = "UPDATE chi_tiet_kiem_ke
                                SET soLuongThucTe = :actual,
                                    soLuongChenhLech = :diff,
                                    phanLoai = :kind,
                                    giaTriChenhLech = :val
                                WHERE id = :id AND maBienBan = :maBienBan";
            $updateDetailStmt = $this->db->prepare($updateDetailSql);

            foreach ($calculatedResult['chiTiet'] as $line) {
                $updateDetailStmt->execute([
                    'actual'      => $line['soLuongThucTe'],
                    'diff'        => $line['soLuongChenhLech'],
                    'kind'        => $line['phanLoai'],
                    'val'         => $line['giaTriChenhLech'],
                    'id'          => $line['id'],
                    'maBienBan'   => $maBienBan,
                ]);
            }

            // 4. Phân định thẩm quyền phê duyệt theo ngưỡng 10 triệu VND (BR-01, BR-08)
            $tongChenhLech = (float) $calculatedResult['tongChenhLech'];
            // Mọi biên bản kiểm kê sau khi lập đều chuyển thẳng cho Ban Giám Đốc (BGD) phê duyệt
            $newStatus = 'CHO_BGD_DUYET';

            // 5. Cập nhật biên bản kiểm kê
            $updateBBSql = "UPDATE bien_ban_kiem_ke
                            SET trangThai = :trangThai,
                                ngayCapNhat = NOW(),
                                maNhanVienCapNhat = :maNhanVien,
                                tongGiaTriThua = :tongThua,
                                tongGiaTriThieu = :tongThieu,
                                tongGiaTriChenhLech = :tongChenhLech,
                                giaTriChenhLechRong = :giaTriRong
                            WHERE maBienBan = :maBienBan";
            $updateBBStmt = $this->db->prepare($updateBBSql);
            $updateBBStmt->execute([
                'trangThai'          => $newStatus,
                'maNhanVien'         => $maNhanVien,
                'tongThua'           => $calculatedResult['tongThua'],
                'tongThieu'          => $calculatedResult['tongThieu'],
                'tongChenhLech'      => $tongChenhLech,
                'giaTriRong'         => $calculatedResult['giaTriRong'],
                'maBienBan'          => $maBienBan,
            ]);

            // 6. Chụp snapshot giá trị mới (giaTriMoi)
            $giaTriMoi = [
                'trangThai'          => $newStatus,
                'maNhanVienCapNhat'  => $maNhanVien,
                'tongGiaTriThua'     => $calculatedResult['tongThua'],
                'tongGiaTriThieu'    => $calculatedResult['tongThieu'],
                'tongGiaTriChenhLech' => $tongChenhLech,
                'giaTriChenhLechRong' => $calculatedResult['giaTriRong'],
                'chiTiet'            => $calculatedResult['chiTiet']
            ];

            // 7. Ghi nhật ký hệ thống
            NhatKyService::ghi(
                $maTaiKhoan,
                'kiem-ke',
                'CAP_NHAT_CHENH_LECH',
                "Cập nhật kết quả chênh lệch cho biên bản {$maBienBan}. Trạng thái chuyển thành {$newStatus}.",
                $giaTriCu,
                $giaTriMoi
            );

            if (!$hasOuterTx) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * BGD phê duyệt điều chỉnh tồn kho theo biên bản kiểm kê (BR-01, BR-08, BR-05).
     */
    public function approveBienBan(string $maBienBan, string $nguoiDuyet, ?string $yKien = null, ?string $maTaiKhoan = null): void
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lockStmt = $this->db->prepare("SELECT * FROM bien_ban_kiem_ke WHERE maBienBan = :id FOR UPDATE");
            $lockStmt->execute(['id' => $maBienBan]);
            $bb = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if (!$bb) {
                throw new Exception("Không tìm thấy biên bản kiểm kê {$maBienBan}.");
            }
            if (!in_array($bb['trangThai'], ['CHO_BGD_DUYET', 'CHO_QLK_DUYET'], true)) {
                throw new Exception("Biên bản {$maBienBan} đang ở trạng thái {$bb['trangThai']}, không thể phê duyệt điều chỉnh.");
            }

            $ctStmt = $this->db->prepare("SELECT * FROM chi_tiet_kiem_ke WHERE maBienBan = :id ORDER BY id ASC");
            $ctStmt->execute(['id' => $maBienBan]);
            $details = $ctStmt->fetchAll(PDO::FETCH_ASSOC);

            $stmtFindExact = $this->db->prepare(
                "SELECT tk.* FROM ton_kho tk
                 WHERE tk.maSKU = :sku AND tk.maLo = :lo AND tk.maViTri = :vt
                 LIMIT 1 FOR UPDATE"
            );
            $stmtFindInKho = $this->db->prepare(
                "SELECT tk.* FROM ton_kho tk
                 JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
                 WHERE tk.maSKU = :sku AND vt.maKho = :kho
                 ORDER BY tk.soLuongThucTe DESC
                 LIMIT 1 FOR UPDATE"
            );
            $stmtUpdStock = $this->db->prepare("UPDATE ton_kho SET soLuongThucTe = :qty WHERE id = :id");
            $stmtGD = $this->db->prepare(
                "INSERT INTO giao_dich_kho
                    (loaiGiaoDich, maChungTu, loaiChungTu, ngayGiaoDich, maLo, maViTri, maSKU, soLuongThayDoi, tonTruocGiaoDich, tonSauGiaoDich, maNhanVien, ghiChu)
                 VALUES
                    ('DIEU_CHINH_KIEM_KE', :maChungTu, 'KIEM_KE', NOW(), :maLo, :maViTri, :maSKU, :delta, :truoc, :sau, :maNV, :ghiChu)"
            );

            foreach ($details as $line) {
                if ($line['soLuongThucTe'] === null) {
                    continue;
                }
                $targetQty = (float)$line['soLuongThucTe'];
                if ($targetQty < 0) {
                    throw new Exception("Số lượng thực tế của {$line['maSKU']} không được âm.");
                }

                $tk = null;
                if (!empty($line['maLo']) && !empty($line['maViTri'])) {
                    $stmtFindExact->execute([
                        'sku' => $line['maSKU'],
                        'lo'  => $line['maLo'],
                        'vt'  => $line['maViTri'],
                    ]);
                    $tk = $stmtFindExact->fetch(PDO::FETCH_ASSOC) ?: null;
                }
                if (!$tk) {
                    $stmtFindInKho->execute([
                        'sku' => $line['maSKU'],
                        'kho' => $bb['maKho'],
                    ]);
                    $tk = $stmtFindInKho->fetch(PDO::FETCH_ASSOC) ?: null;
                }

                if ($tk) {
                    if ($targetQty < (float)$tk['soLuongGiuCho']) {
                        throw new Exception("Không thể điều chỉnh tồn {$line['maSKU']} xuống {$targetQty} vì đang giữ chỗ {$tk['soLuongGiuCho']} (BR-05).");
                    }
                    $truoc = (float)$tk['soLuongThucTe'];
                    $diff = round($targetQty - $truoc, 3);
                    $stmtUpdStock->execute(['qty' => $targetQty, 'id' => $tk['id']]);

                    if (abs($diff) > 0.0001) {
                        $stmtGD->execute([
                            'maChungTu' => $maBienBan,
                            'maLo'      => $tk['maLo'],
                            'maViTri'   => $tk['maViTri'],
                            'maSKU'     => $tk['maSKU'],
                            'delta'     => $diff,
                            'truoc'     => $truoc,
                            'sau'       => $targetQty,
                            'maNV'      => $nguoiDuyet,
                            'ghiChu'    => "BGD phê duyệt điều chỉnh tồn kho theo biên bản kiểm kê {$maBienBan}",
                        ]);
                    }
                }
            }

            $updBB = $this->db->prepare(
                "UPDATE bien_ban_kiem_ke
                 SET trangThai = 'DA_DUYET',
                     nguoiDuyet = :nguoiDuyet,
                     ngayDuyet = NOW(),
                     yKienPheDuyet = :yKien,
                     lyDoTuChoi = NULL
                 WHERE maBienBan = :id"
            );
            $updBB->execute([
                'nguoiDuyet' => $nguoiDuyet,
                'yKien'      => $yKien ?: 'Ban Giám Đốc phê duyệt điều chỉnh tồn kho.',
                'id'         => $maBienBan,
            ]);

            NhatKyService::ghi(
                $maTaiKhoan,
                'kiem-ke',
                'PHE_DUYET_DIEU_CHINH',
                "Ban Giám Đốc phê duyệt điều chỉnh tồn kho cho biên bản kiểm kê {$maBienBan}.",
                ['trangThai' => $bb['trangThai']],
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
     * BGD từ chối / yêu cầu kiểm đếm lại biên bản kiểm kê.
     */
    public function rejectBienBan(string $maBienBan, string $nguoiDuyet, string $lyDoTuChoi, ?string $maTaiKhoan = null): void
    {
        $lyDoTuChoi = trim($lyDoTuChoi);
        if ($lyDoTuChoi === '') {
            throw new Exception('Vui lòng nhập lý do từ chối / yêu cầu kiểm đếm lại.');
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }

        try {
            $lockStmt = $this->db->prepare("SELECT * FROM bien_ban_kiem_ke WHERE maBienBan = :id FOR UPDATE");
            $lockStmt->execute(['id' => $maBienBan]);
            $bb = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if (!$bb) {
                throw new Exception("Không tìm thấy biên bản kiểm kê {$maBienBan}.");
            }
            if (!in_array($bb['trangThai'], ['CHO_BGD_DUYET', 'CHO_QLK_DUYET'], true)) {
                throw new Exception("Biên bản {$maBienBan} đang ở trạng thái {$bb['trangThai']}, không thể từ chối.");
            }

            $updBB = $this->db->prepare(
                "UPDATE bien_ban_kiem_ke
                 SET trangThai = 'TU_CHOI',
                     nguoiDuyet = :nguoiDuyet,
                     ngayDuyet = NOW(),
                     yKienPheDuyet = :yKien,
                     lyDoTuChoi = :lyDo
                 WHERE maBienBan = :id"
            );
            $updBB->execute([
                'nguoiDuyet' => $nguoiDuyet,
                'yKien'      => $lyDoTuChoi,
                'lyDo'       => $lyDoTuChoi,
                'id'         => $maBienBan,
            ]);

            NhatKyService::ghi(
                $maTaiKhoan,
                'kiem-ke',
                'TU_CHOI',
                "Ban Giám Đốc từ chối biên bản kiểm kê {$maBienBan}: {$lyDoTuChoi}",
                ['trangThai' => $bb['trangThai']],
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
    public function getStockItemsByWarehouse(string $maKho): array
    {
        $sql = "
        SELECT
            t.maSKU,
            m.tenHang,
            m.loaiHang,
            m.donViTinh,
            t.maLo,
            l.soLo,
            l.ngayHetHan,
            t.maViTri,
            t.soLuongThucTe AS soLuongSoSach,
            CASE WHEN m.giaNhap > 0 THEN m.giaNhap ELSE m.giaBan END AS donGia
        FROM ton_kho t
        INNER JOIN vi_tri_luu_kho v
            ON t.maViTri = v.maViTri
        INNER JOIN lo_hang l
            ON t.maLo = l.maLo
            AND t.maSKU = l.maSKU
        INNER JOIN mat_hang m
            ON t.maSKU = m.maSKU
        WHERE v.maKho = :maKho
        ORDER BY t.maSKU, t.maLo, t.maViTri
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maKho' => $maKho]);


        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sinh mã biên bản kiểm kê chuẩn BBKK-YYMM-XXX (VD: BBKK-2612-012).
     */
    public function generateMaBienBan(): string
    {
        $prefix = 'BBKK-' . date('ym') . '-';
        $stmt = $this->db->prepare(
            "SELECT maBienBan FROM bien_ban_kiem_ke WHERE maBienBan LIKE :p ORDER BY maBienBan DESC LIMIT 1 FOR UPDATE"
        );
        $stmt->execute(['p' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = $last ? ((int) substr((string) $last, -3)) + 1 : 1;
        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Lấy thông tin kho để hiển thị kèm danh sách kiểm đếm.
     */
    public function getWarehouseInfo(string $maKho): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT maKho, tenKho, loaiKho, trangThai, sucChuaToiDa, sucChuaDaSuDung
             FROM kho WHERE maKho = :maKho LIMIT 1"
        );
        $stmt->execute(['maKho' => $maKho]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Tạo biên bản kiểm kê mới và lưu chi tiết kiểm kê (UC 2.6.2).
     */
    public function createStocktake(
        string $ngayKiemKe,
        string $maKho,
        string $maNhanVien,
        array $items,
        array $inputActual,
        ?string $maTaiKhoan = null,
        string $ghiChu = '',
        array $inputReason = []
    ): string {
        try {
            $this->db->beginTransaction();

            // Khóa kho để tránh tạo kiểm kê đồng thời không nhất quán.
            $lockWarehouse = $this->db->prepare(
                "SELECT maKho FROM kho
             WHERE maKho = :maKho AND trangThai = 'HOAT_DONG'
             FOR UPDATE"
            );
            $lockWarehouse->execute(['maKho' => $maKho]);

            if (!$lockWarehouse->fetch(PDO::FETCH_ASSOC)) {
                throw new \DomainException('Kho không tồn tại hoặc đã ngừng hoạt động.');
            }

            // Lấy lại tồn kho mới nhất của kho.
            $sqlItems = "
            SELECT
                t.maSKU,
                m.tenHang,
                m.loaiHang,
                m.donViTinh,
                t.maLo,
                l.soLo,
                l.ngayHetHan,
                t.maViTri,
                t.soLuongThucTe AS soLuongSoSach,
                CASE WHEN m.giaNhap > 0 THEN m.giaNhap ELSE m.giaBan END AS donGia
            FROM ton_kho t
            INNER JOIN vi_tri_luu_kho v
                ON t.maViTri = v.maViTri
            INNER JOIN lo_hang l
                ON t.maLo = l.maLo
                AND t.maSKU = l.maSKU
            INNER JOIN mat_hang m
                ON t.maSKU = m.maSKU
            WHERE v.maKho = :maKho
            ORDER BY t.maSKU, t.maLo, t.maViTri
            FOR UPDATE
        ";

            $stmtItems = $this->db->prepare($sqlItems);
            $stmtItems->execute(['maKho' => $maKho]);
            $stockItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            if (empty($stockItems)) {
                throw new \DomainException('Kho không có mặt hàng tồn kho để kiểm kê.');
            }

            // AF 5.1 & EX 6.1: Kiểm tra tất cả các dòng đều phải được nhập số lượng thực tế hợp lệ (>= 0)
            $missingLabels = [];
            foreach ($stockItems as $item) {
                $key = $item['maLo'] . '|' . $item['maViTri'];
                $raw = $inputActual[$key] ?? null;
                if ($raw === null || trim((string) $raw) === '') {
                    $missingLabels[] = $item['maSKU'] . ' - ' . $item['tenHang'];
                    continue;
                }
                if (!is_numeric($raw) || (float) $raw < 0) {
                    throw new \InvalidArgumentException(
                        'Thông tin kiểm kê không hợp lệ. Vui lòng kiểm tra lại số lượng thực tế (không được âm hoặc để trống).'
                    );
                }
            }
            if (!empty($missingLabels)) {
                $uniqueMissing = array_values(array_unique($missingLabels));
                throw new \DomainException(
                    'Vui lòng nhập số lượng thực tế cho các mặt hàng chưa kiểm đếm: ' . implode(', ', $uniqueMissing) . '.'
                );
            }

            // Sinh mã biên bản chuẩn BBKK-YYMM-XXX
            $maBienBan = $this->generateMaBienBan();

            $tongThua = 0.0;
            $tongThieu = 0.0;
            $tongChenhLech = 0.0;
            $giaTriRong = 0.0;
            $rowReasons = [];
            $detailRows = [];

            foreach ($stockItems as $item) {
                $key = $item['maLo'] . '|' . $item['maViTri'];
                $soSach = (float) $item['soLuongSoSach'];
                $thucTe = round((float) $inputActual[$key], 3);
                $donGia = (float) $item['donGia'];
                $diff = round($thucTe - $soSach, 3);
                $phanLoai = $diff > 0.0001 ? 'THUA' : ($diff < -0.0001 ? 'THIEU' : 'KHOP');
                $val = round($diff * $donGia, 2);

                if ($val > 0) {
                    $tongThua += $val;
                } elseif ($val < 0) {
                    $tongThieu += abs($val);
                }
                $tongChenhLech += abs($val);
                $giaTriRong += $val;

                $rText = trim((string) ($inputReason[$key] ?? ''));
                if ($rText !== '') {
                    $rowReasons[] = $item['maSKU'] . ': ' . $rText;
                }

                $detailRows[] = [
                    'maBienBan'        => $maBienBan,
                    'maSKU'            => $item['maSKU'],
                    'maLo'             => $item['maLo'],
                    'maViTri'          => $item['maViTri'],
                    'soLuongSoSach'    => $soSach,
                    'soLuongThucTe'    => $thucTe,
                    'donGia'           => $donGia,
                    'soLuongChenhLech' => $diff,
                    'phanLoai'         => $phanLoai,
                    'giaTriChenhLech'  => $val,
                ];
            }

            $fullReason = trim($ghiChu);
            if (!empty($rowReasons)) {
                $fullReason = ($fullReason !== '' ? $fullReason . ' | ' : '') . implode('; ', $rowReasons);
            }

            // Tạo biên bản ở trạng thái chưa chốt (CHO_BGD_DUYET - Chờ Ban Giám Đốc phê duyệt)
            $sqlHeader = "
            INSERT INTO bien_ban_kiem_ke (
                maBienBan,
                ngayKiemKe,
                maKho,
                maNhanVienLap,
                trangThai,
                tongGiaTriThua,
                tongGiaTriThieu,
                tongGiaTriChenhLech,
                giaTriChenhLechRong,
                lyDoChenhLech
            ) VALUES (
                :maBienBan,
                :ngayKiemKe,
                :maKho,
                :maNhanVien,
                'CHO_BGD_DUYET',
                :tongThua,
                :tongThieu,
                :tongChenhLech,
                :giaTriRong,
                :lyDo
            )
        ";

            $stmtHeader = $this->db->prepare($sqlHeader);
            $stmtHeader->execute([
                'maBienBan'     => $maBienBan,
                'ngayKiemKe'    => $ngayKiemKe,
                'maKho'         => $maKho,
                'maNhanVien'    => $maNhanVien,
                'tongThua'      => round($tongThua, 2),
                'tongThieu'     => round($tongThieu, 2),
                'tongChenhLech' => round($tongChenhLech, 2),
                'giaTriRong'    => round($giaTriRong, 2),
                'lyDo'          => $fullReason !== '' ? $fullReason : null,
            ]);

            // Tạo chi tiết kiểm kê.
            $sqlDetail = "
            INSERT INTO chi_tiet_kiem_ke (
                maBienBan,
                maSKU,
                maLo,
                maViTri,
                soLuongSoSach,
                soLuongThucTe,
                donGia,
                soLuongChenhLech,
                phanLoai,
                giaTriChenhLech
            ) VALUES (
                :maBienBan,
                :maSKU,
                :maLo,
                :maViTri,
                :soLuongSoSach,
                :soLuongThucTe,
                :donGia,
                :soLuongChenhLech,
                :phanLoai,
                :giaTriChenhLech
            )
        ";

            $stmtDetail = $this->db->prepare($sqlDetail);
            foreach ($detailRows as $dr) {
                $stmtDetail->execute($dr);
            }

            // Ghi nhật ký.
            NhatKyService::ghi(
                $maTaiKhoan,
                'kiem-ke',
                'TAO_BIEN_BAN',
                "Tạo biên bản kiểm kê {$maBienBan} tại kho {$maKho}."
            );

            $this->db->commit();

            return $maBienBan;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('[KiemKeRepository::createStocktake] ' . $e->getMessage());

            throw $e;
        }
    }

    /**
     * Cập nhật trực tiếp số lượng thực tế & tự động tính lại chênh lệch trên trang chi tiết.
     */
    public function updateDetailsAndRecalculate(
        string $maBienBan,
        array $actualById,
        string $maNhanVien,
        ?string $maTaiKhoan = null,
        ?string $lyDoChenhLech = null
    ): void {
        try {
            $this->db->beginTransaction();

            $lockStmt = $this->db->prepare("SELECT * FROM bien_ban_kiem_ke WHERE maBienBan = :ma FOR UPDATE");
            $lockStmt->execute(['ma' => $maBienBan]);
            $bb = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if (!$bb) {
                throw new \DomainException("Không tìm thấy biên bản kiểm kê {$maBienBan}.");
            }
            if (in_array($bb['trangThai'], ['DA_DUYET', 'DA_CAN_BANG', 'TU_CHOI'], true)) {
                throw new \DomainException('Biên bản đã chốt, không thể chỉnh sửa.');
            }

            $ctStmt = $this->db->prepare(
                "SELECT c.*, CASE WHEN c.donGia IS NOT NULL AND c.donGia > 0 THEN c.donGia
                                  WHEN m.giaNhap > 0 THEN m.giaNhap ELSE m.giaBan END AS effDonGia
                 FROM chi_tiet_kiem_ke c
                 JOIN mat_hang m ON m.maSKU = c.maSKU
                 WHERE c.maBienBan = :ma
                 ORDER BY c.id ASC FOR UPDATE"
            );
            $ctStmt->execute(['ma' => $maBienBan]);
            $rows = $ctStmt->fetchAll(PDO::FETCH_ASSOC);

            $tongThua = 0.0;
            $tongThieu = 0.0;
            $tongChenhLech = 0.0;
            $giaTriRong = 0.0;

            $updCt = $this->db->prepare(
                "UPDATE chi_tiet_kiem_ke
                 SET soLuongThucTe = :thucTe,
                     soLuongChenhLech = :diff,
                     phanLoai = :phanLoai,
                     giaTriChenhLech = :val,
                     donGia = :donGia
                 WHERE id = :id"
            );

            foreach ($rows as $row) {
                $id = (int)$row['id'];
                if (!array_key_exists($id, $actualById) && !array_key_exists((string)$id, $actualById)) {
                    throw new \InvalidArgumentException('Vui lòng nhập đầy đủ số lượng thực tế cho tất cả các mặt hàng.');
                }
                $raw = $actualById[$id] ?? $actualById[(string)$id];
                if ($raw === '' || !is_numeric($raw) || (float)$raw < 0) {
                    throw new \InvalidArgumentException('Số lượng thực tế không hợp lệ (không được để trống hoặc âm).');
                }

                $soSach = (float)$row['soLuongSoSach'];
                $thucTe = round((float)$raw, 3);
                $donGia = (float)$row['effDonGia'];
                $diff   = round($thucTe - $soSach, 3);
                $phanLoai = $diff > 0.0001 ? 'THUA' : ($diff < -0.0001 ? 'THIEU' : 'KHOP');
                $val    = round($diff * $donGia, 2);

                if ($val > 0) $tongThua += $val;
                elseif ($val < 0) $tongThieu += abs($val);
                $tongChenhLech += abs($val);
                $giaTriRong += $val;

                $updCt->execute([
                    'thucTe'   => $thucTe,
                    'diff'     => $diff,
                    'phanLoai' => $phanLoai,
                    'val'      => $val,
                    'donGia'   => $donGia,
                    'id'       => $id,
                ]);
            }

            $updBb = $this->db->prepare(
                "UPDATE bien_ban_kiem_ke
                 SET tongGiaTriThua = :thua,
                     tongGiaTriThieu = :thieu,
                     tongGiaTriChenhLech = :tong,
                     giaTriChenhLechRong = :rong,
                     lyDoChenhLech = COALESCE(:lyDo, lyDoChenhLech),
                     ngayCapNhat = NOW(),
                     maNhanVienCapNhat = :nv
                 WHERE maBienBan = :ma"
            );
            $updBb->execute([
                'thua' => round($tongThua, 2),
                'thieu' => round($tongThieu, 2),
                'tong' => round($tongChenhLech, 2),
                'rong' => round($giaTriRong, 2),
                'lyDo' => ($lyDoChenhLech !== null && trim($lyDoChenhLech) !== '') ? trim($lyDoChenhLech) : null,
                'nv'   => $maNhanVien,
                'ma'   => $maBienBan,
            ]);

            NhatKyService::ghi(
                $maTaiKhoan,
                'kiem-ke',
                'CAP_NHAT_BIEN_BAN',
                "Cập nhật số lượng thực tế & chênh lệch biên bản kiểm kê {$maBienBan}."
            );

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Xóa biên bản kiểm kê chưa chốt (EX 7.1). Chặn xóa biên bản đã chốt (EX 7.2).
     */
    public function deleteDraft(string $maBienBan, ?string $maTaiKhoan = null): void
    {
        if (trim($maBienBan) === '') {
            throw new \InvalidArgumentException('Mã biên bản kiểm kê không hợp lệ.');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT maBienBan, trangThai FROM bien_ban_kiem_ke WHERE maBienBan = :ma FOR UPDATE"
            );
            $stmt->execute(['ma' => $maBienBan]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new \DomainException("Không tìm thấy biên bản kiểm kê {$maBienBan}.");
            }

            if (in_array($row['trangThai'], ['DA_DUYET', 'DA_CAN_BANG'], true)) {
                throw new \DomainException('Không thể hủy biên bản đã chốt');
            }

            $this->db->prepare("DELETE FROM chi_tiet_kiem_ke WHERE maBienBan = :ma")
                ->execute(['ma' => $maBienBan]);
            $this->db->prepare("DELETE FROM bien_ban_kiem_ke WHERE maBienBan = :ma")
                ->execute(['ma' => $maBienBan]);

            NhatKyService::ghi(
                $maTaiKhoan,
                'kiem-ke',
                'XOA_BIEN_BAN',
                "Xóa biên bản kiểm kê chưa chốt {$maBienBan}."
            );

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Kiểm tra kho có tồn tại và đang hoạt động hay không.
     */
    public function isActiveWarehouse(string $maKho): bool
    {
        $sql = "
        SELECT COUNT(*)
        FROM kho
        WHERE maKho = :maKho
          AND trangThai = 'HOAT_DONG'
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':maKho' => $maKho
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
