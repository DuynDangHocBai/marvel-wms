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
                       COUNT(ct.id) AS soDong,
                       COALESCE(SUM(ct.soLuong), 0) AS tongSoLuong,
                       COALESCE(SUM(ct.thanhTien), 0) AS tongGiaTri
                FROM phieu_xuat_kho px
                JOIN kho k ON px.maKho = k.maKho
                LEFT JOIN nhan_vien nv ON px.maNhanVienLap = nv.maNhanVien
                LEFT JOIN chi_tiet_phieu_xuat_kho ct ON px.maPhieuXuat = ct.maPhieuXuat
                WHERE 1=1";
        $params = [];
        if (!empty($filters['keyword'])) {
            // PDO (emulate prepares = false) không cho dùng lại 1 tên tham số nhiều lần
            $sql .= " AND (px.maPhieuXuat LIKE :kw1 OR px.maChungTuThamChieu LIKE :kw2 OR nv.hoTen LIKE :kw3)";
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
        if (!empty($filters['tuNgay'])) {
            $sql .= " AND DATE(px.ngayLap) >= :tuNgay";
            $params['tuNgay'] = $filters['tuNgay'];
        }
        if (!empty($filters['denNgay'])) {
            $sql .= " AND DATE(px.ngayLap) <= :denNgay";
            $params['denNgay'] = $filters['denNgay'];
        }
        $sql .= " GROUP BY px.maPhieuXuat, px.loaiXuat, px.maChungTuThamChieu, px.maKho, k.tenKho,
                           px.ngayLap, px.ngayXuat, px.maNhanVienLap, nv.hoTen, px.trangThai, px.ghiChu
                  ORDER BY px.ngayLap DESC, px.maPhieuXuat DESC";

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
                       nvl.hoTen AS tenNhanVienLap, nvx.hoTen AS tenNhanVienXuat
                FROM phieu_xuat_kho px
                JOIN kho k ON px.maKho = k.maKho
                LEFT JOIN nhan_vien nvl ON px.maNhanVienLap = nvl.maNhanVien
                LEFT JOIN nhan_vien nvx ON px.maNhanVienXuat = nvx.maNhanVien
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
        $stmt = $this->db->query("SELECT maKho, tenKho FROM kho WHERE trangThai = 'HOAT_DONG' ORDER BY maKho ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sinh mã phiếu xuất: PX-YYMMDD-NNNN
     */
    public function generateMaPhieuXuat(): string
    {
        $prefix = 'PX-' . date('ymd') . '-';
        $stmt = $this->db->prepare("SELECT maPhieuXuat FROM phieu_xuat_kho WHERE maPhieuXuat LIKE :p ORDER BY maPhieuXuat DESC LIMIT 1");
        $stmt->execute(['p' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = $last ? ((int)substr((string)$last, -4)) + 1 : 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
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
