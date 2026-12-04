<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Repository: Nhật ký hệ thống & Lịch sử phê duyệt (Read-only).
 */
class NhatKyRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Danh sách tài khoản người dùng cho bộ lọc Người thực hiện.
     */
    public function getUsers(): array
    {
        return $this->db->query(
            "SELECT tk.maTaiKhoan, tk.tenDangNhap, tk.vaiTro, nv.hoTen
             FROM tai_khoan_nguoi_dung tk
             LEFT JOIN nhan_vien nv ON nv.maNhanVien = tk.maNhanVien
             ORDER BY nv.hoTen ASC, tk.tenDangNhap ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm kiếm nhật ký hệ thống & lịch sử phê duyệt.
     */
    public function search(array $filters = []): array
    {
        $sql = "SELECT
                    nk.maNhatKy,
                    nk.maTaiKhoan,
                    tk.tenDangNhap,
                    tk.vaiTro,
                    nv.hoTen,
                    nk.chucNang,
                    nk.hanhDong,
                    nk.noiDungThayDoi,
                    nk.giaTriCu,
                    nk.giaTriMoi,
                    nk.thoiGianThucHien,
                    nk.diaChiIP
                FROM nhat_ky_he_thong nk
                LEFT JOIN tai_khoan_nguoi_dung tk ON tk.maTaiKhoan = nk.maTaiKhoan
                LEFT JOIN nhan_vien nv ON nv.maNhanVien = tk.maNhanVien
                WHERE 1=1";

        $params = [];

        $keyword = trim((string)($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $kw = '%' . $keyword . '%';
            $sql .= " AND (
                nk.noiDungThayDoi LIKE :kw1
                OR nk.diaChiIP LIKE :kw2
                OR nk.chucNang LIKE :kw3
                OR nk.hanhDong LIKE :kw4
                OR CAST(nk.maNhatKy AS CHAR) LIKE :kw5
            )";
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
            $params['kw5'] = $kw;
        }

        $maTaiKhoan = trim((string)($filters['maTaiKhoan'] ?? ''));
        if ($maTaiKhoan !== '') {
            $sql .= " AND nk.maTaiKhoan = :maTaiKhoan";
            $params['maTaiKhoan'] = $maTaiKhoan;
        }

        $phanHe = trim((string)($filters['phanHe'] ?? ''));
        if ($phanHe !== '') {
            $groupMap = [
                'KIEM_KE'  => ['kiem-ke', 'Kiểm kê'],
                'HANG_LOI' => ['hang-loi', 'Đề xuất xử lý hàng lỗi'],
                'KE_HOACH' => ['ke-hoach-san-xuat', 'lenh-san-xuat', 'de-nghi-mua'],
                'KHO_VAN'  => ['phieu-xuat', 'yeu-cau-nhap', 'phieu-nhap', 'dieu-phoi', 'lenh-dieu-phoi', 'phan-bo', 'giao-dich-kho'],
                'SAN_PHAM' => ['products', 'Quản lý sản phẩm'],
                'XAC_THUC' => ['Xác thực', 'auth', 'tai-khoan'],
            ];
            if (isset($groupMap[$phanHe])) {
                $placeholders = [];
                foreach ($groupMap[$phanHe] as $i => $val) {
                    $ph = ":ph_{$i}";
                    $placeholders[] = $ph;
                    $params["ph_{$i}"] = $val;
                }
                $sql .= " AND nk.chucNang IN (" . implode(', ', $placeholders) . ")";
            }
        }

        $tuNgay = trim((string)($filters['tuNgay'] ?? ''));
        if ($tuNgay !== '') {
            $sql .= " AND DATE(nk.thoiGianThucHien) >= :tuNgay";
            $params['tuNgay'] = $tuNgay;
        }

        $denNgay = trim((string)($filters['denNgay'] ?? ''));
        if ($denNgay !== '') {
            $sql .= " AND DATE(nk.thoiGianThucHien) <= :denNgay";
            $params['denNgay'] = $denNgay;
        }

        $sql .= " ORDER BY nk.thoiGianThucHien DESC, nk.maNhatKy DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $maNhatKy): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT nk.*, tk.tenDangNhap, tk.vaiTro, nv.hoTen
             FROM nhat_ky_he_thong nk
             LEFT JOIN tai_khoan_nguoi_dung tk ON tk.maTaiKhoan = nk.maTaiKhoan
             LEFT JOIN nhan_vien nv ON nv.maNhanVien = tk.maNhanVien
             WHERE nk.maNhatKy = :id LIMIT 1"
        );
        $stmt->execute(['id' => $maNhatKy]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Chuẩn hóa nhãn phân hệ, badge hành động và tách mã chứng từ.
     */
    public static function describeLog(array $row): array
    {
        $chucNangMap = [
            'kiem-ke'           => 'Kiểm kê kho',
            'hang-loi'          => 'Xử lý hàng lỗi',
            'ke-hoach-san-xuat' => 'Kế hoạch sản xuất',
            'lenh-san-xuat'     => 'Lệnh sản xuất',
            'de-nghi-mua'       => 'Đề nghị mua NVL',
            'phieu-xuat'        => 'Phiếu xuất kho',
            'yeu-cau-nhap'      => 'Phiếu nhập kho',
            'phieu-nhap'        => 'Phiếu nhập kho',
            'dieu-phoi'         => 'Điều phối nhập kho',
            'lenh-dieu-phoi'    => 'Lệnh điều phối',
            'phan-bo'           => 'Phân bổ số lượng',
            'products'          => 'Quản lý sản phẩm',
            'Quản lý sản phẩm'  => 'Quản lý sản phẩm',
            'Xác thực'          => 'Đăng nhập & Bảo mật',
        ];

        $actionMap = [
            'PHE_DUYET'            => ['label' => 'Phê duyệt', 'badge' => 'bg-success'],
            'PHE_DUYET_DIEU_CHINH' => ['label' => 'Phê duyệt', 'badge' => 'bg-success'],
            'HOAN_THANH'           => ['label' => 'Hoàn thành', 'badge' => 'bg-success'],
            'TU_CHOI'              => ['label' => 'Từ chối', 'badge' => 'bg-danger'],
            'XOA_BIEN_BAN'         => ['label' => 'Hủy phiếu', 'badge' => 'bg-danger'],
            'HUY'                  => ['label' => 'Hủy phiếu', 'badge' => 'bg-danger'],
            'DANG_NHAP_THAT_BAI'   => ['label' => 'Đăng nhập lỗi', 'badge' => 'bg-danger'],
            'NGUNG_KINH_DOANH'     => ['label' => 'Ngừng KD', 'badge' => 'bg-danger'],
            'TAO_MOI'              => ['label' => 'Tạo mới', 'badge' => 'bg-primary'],
            'TAO_BIEN_BAN'         => ['label' => 'Tạo mới', 'badge' => 'bg-primary'],
            'THEM_SAN_PHAM'        => ['label' => 'Tạo mới', 'badge' => 'bg-primary'],
            'LAP_DE_NGHI_MUA_NVL'  => ['label' => 'Tạo mới', 'badge' => 'bg-primary'],
            'PHAT_LENH'            => ['label' => 'Phát lệnh', 'badge' => 'bg-primary'],
            'CAP_NHAT'             => ['label' => 'Cập nhật', 'badge' => 'bg-primary'],
            'CAP_NHAT_BIEN_BAN'    => ['label' => 'Cập nhật', 'badge' => 'bg-primary'],
            'CAP_NHAT_SAN_PHAM'    => ['label' => 'Cập nhật', 'badge' => 'bg-primary'],
            'DANG_NHAP_THANH_CONG' => ['label' => 'Đăng nhập', 'badge' => 'bg-secondary'],
            'DANG_XUAT'            => ['label' => 'Đăng xuất', 'badge' => 'bg-secondary'],
            'HET_PHIEN'            => ['label' => 'Hết phiên', 'badge' => 'bg-secondary'],
        ];

        $cn = (string)($row['chucNang'] ?? '');
        $hd = (string)($row['hanhDong'] ?? '');
        $content = (string)($row['noiDungThayDoi'] ?? '');

        $docCode = '—';
        if (preg_match('/\b((?:BBKK|KHSX|LSX|PNK|PXK|PB|DXLH|LDP|DNM|DNDP)-[A-Z0-9-]+|KK\d+[A-Z0-9]+)\b/i', $content, $m)) {
            $docCode = $m[1];
        } elseif (preg_match('/\[([A-Z0-9_-]+)\]/i', $content, $m)) {
            $docCode = $m[1];
        }

        $isFailed = ($hd === 'DANG_NHAP_THAT_BAI');

        return [
            'phanHe'    => $chucNangMap[$cn] ?? $cn,
            'action'    => $actionMap[$hd] ?? ['label' => $hd, 'badge' => 'bg-secondary'],
            'docCode'   => $docCode,
            'statusOk'  => !$isFailed,
        ];
    }
}
