<?php
 
namespace App\Repositories;
 
use App\Core\Database;
use PDO;
use Exception;
use Throwable;
 
/**
 * Repository: Quản lý thông tin sản phẩm (Use Case 2.2.2).
 * Phụ trách truy vấn và cập nhật dữ liệu bảng mat_hang và nha_cung_cap.
 */
class MatHangRepository
{
    private PDO $db;
 
    public function __construct()
    {
        $this->db = Database::getConnection();
    }
 
    /**
     * Tra cứu danh sách sản phẩm kèm tên nhà cung cấp (Basic Flow 1-2).
     *
     * @param string|null $search Từ khóa tìm kiếm (theo mã SKU hoặc tên hàng)
     * @param string|null $loaiHang Phân loại mặt hàng (NGUYEN_VAT_LIEU, THANH_PHAM, BAO_BI)
     * @param string|null $trangThai Trạng thái kinh doanh
     * @return array Danh sách sản phẩm
     */
    public function getAll(?string $search = null, ?string $loaiHang = null, ?string $trangThai = null, ?string $nhomHang = null): array
    {
        $sql = "SELECT m.maSKU, m.tenHang, m.loaiHang, m.nhomHang, m.donViTinh,
                       m.quyCachDongGoi, m.giaNhap, m.giaBan, m.tonToiThieu, m.tonToiDa,
                       m.coHanSuDung, m.soNgayCanhBaoHetHan, m.moTa, m.trangThai,
                       m.maNCC, ncc.tenNCC, ncc.soDienThoai AS sdtNCC,
                       COALESCE((SELECT SUM(tk.soLuongThucTe) FROM ton_kho tk WHERE tk.maSKU = m.maSKU), 0) AS tonKho
                FROM mat_hang m
                LEFT JOIN nha_cung_cap ncc ON m.maNCC = ncc.maNCC
                WHERE 1=1";
 
        $params = [];
 
        if (!empty($search)) {
            $sql .= " AND (m.maSKU LIKE :search OR m.tenHang LIKE :search2)";
            $kw = '%' . trim($search) . '%';
            $params['search'] = $kw;
            $params['search2'] = $kw;
        }
 
        if (!empty($loaiHang)) {
            $sql .= " AND m.loaiHang = :loaiHang";
            $params['loaiHang'] = $loaiHang;
        }
 
        if (!empty($nhomHang)) {
            $sql .= " AND m.nhomHang = :nhomHang";
            $params['nhomHang'] = $nhomHang;
        }
 
        if (!empty($trangThai)) {
            if ($trangThai === 'DANG_KINH_DOANH' || $trangThai === 'DangKinhDoanh') {
                $sql .= " AND (m.trangThai = 'DANG_KINH_DOANH' OR m.trangThai = 'DangKinhDoanh')";
            } elseif ($trangThai === 'NGUNG_KINH_DOANH' || $trangThai === 'NgungKinhDoanh') {
                $sql .= " AND (m.trangThai = 'NGUNG_KINH_DOANH' OR m.trangThai = 'NgungKinhDoanh')";
            } else {
                $sql .= " AND m.trangThai = :trangThai";
                $params['trangThai'] = $trangThai;
            }
        }
 
        $sql .= " ORDER BY m.maSKU ASC";
 
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
 
    /**
     * Phiên bản phân trang của getAll() (COUNT(*) + LIMIT/OFFSET).
     */
    public function getAllPaginated(?string $search = null, ?string $loaiHang = null, ?string $trangThai = null, ?string $nhomHang = null, int $perPage = 10): array
    {
        $sql = "SELECT m.maSKU, m.tenHang, m.loaiHang, m.nhomHang, m.donViTinh,
                       m.quyCachDongGoi, m.giaNhap, m.giaBan, m.tonToiThieu, m.tonToiDa,
                       m.coHanSuDung, m.soNgayCanhBaoHetHan, m.trangThai,
                       COALESCE(SUM(t.soLuongThucTe), 0) AS tonKho
                FROM mat_hang m
                LEFT JOIN ton_kho t ON m.maSKU = t.maSKU
                WHERE 1=1";
        $params = [];
 
        if (!empty($search)) {
            $sql .= " AND (m.maSKU LIKE :search OR m.tenHang LIKE :searchTen)";
            $params[':search'] = '%' . $search . '%';
            $params[':searchTen'] = '%' . $search . '%';
        }
        if (!empty($loaiHang)) {
            $sql .= " AND m.loaiHang = :loaiHang";
            $params[':loaiHang'] = $loaiHang;
        }
        if (!empty($trangThai)) {
            $sql .= " AND m.trangThai = :trangThai";
            $params[':trangThai'] = $trangThai;
        }
        if (!empty($nhomHang)) {
            $sql .= " AND m.nhomHang = :nhomHang";
            $params[':nhomHang'] = $nhomHang;
        }
 
        $sql .= " GROUP BY m.maSKU, m.tenHang, m.loaiHang, m.nhomHang, m.donViTinh,
                           m.quyCachDongGoi, m.giaNhap, m.giaBan, m.tonToiThieu, m.tonToiDa,
                           m.coHanSuDung, m.soNgayCanhBaoHetHan, m.trangThai";
        $sql .= " ORDER BY m.maSKU ASC";
 
        return \App\Helpers\PaginationHelper::paginateSql($this->db, $sql, $params, $perPage);
    }
 
    /**
     * Lấy danh sách duy nhất các nhóm hàng từ CSDL (SELECT DISTINCT).
     *
     * @return array Danh sách tên nhóm hàng
     */
    public function getDistinctNhomHang(): array
    {
        $sql = "SELECT DISTINCT nhomHang FROM mat_hang WHERE nhomHang IS NOT NULL AND nhomHang != '' ORDER BY nhomHang ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
 
    /**
     * Danh mục nhóm hàng chuẩn theo phân loại (kết hợp CSDL + 24 nhóm hàng chuẩn).
     */
    public function getNhomHangCatalog(): array
    {
        $defaults = [
            'NGUYEN_VAT_LIEU' => [
                'Bơ & Chất béo', 'Bột các loại', 'Chất béo', 'Chất tạo ngọt',
                'Gia vị', 'Hạt dinh dưỡng', 'Hương & Vị', 'Hương liệu',
                'Phụ gia', 'Phụ gia kẹo', 'Sữa & Béo', 'Trứng tươi',
            ],
            'THANH_PHAM' => [
                'Bánh bông lan', 'Bánh quy', 'Hộp quà tặng',
                'Kẹo dẻo', 'Kẹo dừa', 'Kẹo sô-cô-la',
            ],
            'BAO_BI' => [
                'Bao bì kim loại', 'Bao bì mềm', 'Hộp giấy',
                'Khay nhựa', 'Màng co', 'Thùng carton',
            ],
        ];
 
        $rows = $this->db->query(
            "SELECT DISTINCT loaiHang, nhomHang
             FROM mat_hang
             WHERE nhomHang IS NOT NULL AND nhomHang != ''
             ORDER BY nhomHang ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
 
        foreach ($rows as $r) {
            $loai = (string)($r['loaiHang'] ?? '');
            $nhom = trim((string)($r['nhomHang'] ?? ''));
            if ($nhom === '') continue;
            if (!isset($defaults[$loai])) {
                $defaults[$loai] = [];
            }
            if (!in_array($nhom, $defaults[$loai], true)) {
                $defaults[$loai][] = $nhom;
            }
        }
 
        $all = [];
        foreach ($defaults as $loai => $list) {
            sort($list, SORT_LOCALE_STRING);
            $defaults[$loai] = array_values(array_unique($list));
            $all = array_merge($all, $defaults[$loai]);
        }
        $all = array_values(array_unique($all));
        sort($all, SORT_LOCALE_STRING);
        $defaults['ALL'] = $all;
 
        return $defaults;
    }
 
    /**
     * Lấy danh sách các nhóm hàng kèm số lượng sản phẩm.
     */
    public function getNhomHangCounts(): array
    {
        $sql = "SELECT nhomHang, COUNT(*) as soLuong FROM mat_hang WHERE nhomHang IS NOT NULL AND nhomHang != '' GROUP BY nhomHang ORDER BY nhomHang ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
 
    /**
     * Lấy thông tin chi tiết một sản phẩm theo mã SKU (Basic Flow 11-12).
     *
     * @param string $maSKU Mã sản phẩm
     * @return array|null Thông tin sản phẩm hoặc null nếu không tìm thấy
     */
    public function getById(string $maSKU): ?array
    {
        $sql = "SELECT m.maSKU, m.tenHang, m.loaiHang, m.nhomHang, m.donViTinh,
                       m.quyCachDongGoi, m.giaNhap, m.giaBan, m.tonToiThieu, m.tonToiDa,
                       m.coHanSuDung, m.soNgayCanhBaoHetHan, m.moTa, m.trangThai,
                       m.maNCC, ncc.tenNCC, ncc.soDienThoai AS sdtNCC, ncc.diaChi AS diaChiNCC,
                       COALESCE((SELECT SUM(tk.soLuongThucTe) FROM ton_kho tk WHERE tk.maSKU = m.maSKU), 0) AS tonKho
                FROM mat_hang m
                LEFT JOIN nha_cung_cap ncc ON m.maNCC = ncc.maNCC
                WHERE m.maSKU = :maSKU
                LIMIT 1";
 
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maSKU' => $maSKU]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
 
    /**
     * Kiểm tra mã sản phẩm đã tồn tại hay chưa (Exception 6.2).
     *
     * @param string $maSKU Mã sản phẩm cần kiểm tra
     * @return bool True nếu mã đã tồn tại
     */
    public function exists(string $maSKU): bool
    {
        $sql = "SELECT 1 FROM mat_hang WHERE maSKU = :maSKU LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['maSKU' => $maSKU]);
        return (bool)$stmt->fetchColumn();
    }
 
    /**
     * Thêm mới một sản phẩm vào CSDL (Basic Flow 8-9).
     * Bắt lỗi DB và ném Exception theo đặc tả Exception 9.1.
     *
     * @param array $data Dữ liệu sản phẩm mới
     * @return bool True nếu thêm thành công
     * @throws Exception "Không thể lưu thông tin sản phẩm."
     */
    public function create(array $data): bool
    {
        try {
            $sql = "INSERT INTO mat_hang (
                        maSKU, tenHang, loaiHang, nhomHang, donViTinh,
                        quyCachDongGoi, giaNhap, giaBan, tonToiThieu, tonToiDa,
                        coHanSuDung, soNgayCanhBaoHetHan, moTa, maNCC, trangThai
                    ) VALUES (
                        :maSKU, :tenHang, :loaiHang, :nhomHang, :donViTinh,
                        :quyCachDongGoi, :giaNhap, :giaBan, :tonToiThieu, :tonToiDa,
                        :coHanSuDung, :soNgayCanhBaoHetHan, :moTa, :maNCC, :trangThai
                    )";
 
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'maSKU'               => trim($data['maSKU']),
                'tenHang'             => trim($data['tenHang']),
                'loaiHang'            => $data['loaiHang'] ?? 'NGUYEN_VAT_LIEU',
                'nhomHang'            => !empty($data['nhomHang']) ? trim($data['nhomHang']) : null,
                'donViTinh'           => trim($data['donViTinh']),
                'quyCachDongGoi'      => !empty($data['quyCachDongGoi']) ? trim($data['quyCachDongGoi']) : null,
                'giaNhap'             => (float)($data['giaNhap'] ?? 0),
                'giaBan'              => (float)($data['giaBan'] ?? 0),
                'tonToiThieu'         => (float)($data['tonToiThieu'] ?? 0),
                'tonToiDa'            => (float)($data['tonToiDa'] ?? 0),
                'coHanSuDung'         => isset($data['coHanSuDung']) ? (int)$data['coHanSuDung'] : 1,
                'soNgayCanhBaoHetHan' => isset($data['soNgayCanhBaoHetHan']) ? (int)$data['soNgayCanhBaoHetHan'] : 30,
                'moTa'                => !empty($data['moTa']) ? trim($data['moTa']) : null,
                'maNCC'               => !empty($data['maNCC']) ? $data['maNCC'] : null,
                'trangThai'           => $data['trangThai'] ?? 'DANG_KINH_DOANH',
            ]);
        } catch (Throwable $e) {
            // Ghi log chi tiết lỗi cho hệ thống và ném Exception 9.1 theo đặc tả
            error_log("MatHangRepository::create Error: " . $e->getMessage());
            throw new Exception("Không thể lưu thông tin sản phẩm.", (int)$e->getCode(), $e);
        }
    }
 
    /**
     * Cập nhật thông tin sản phẩm (Alt Flow 3.1).
     * Bắt lỗi DB và ném Exception theo đặc tả Exception 9.1.
     *
     * @param string $maSKU Mã sản phẩm
     * @param array $data Dữ liệu cập nhật
     * @return bool True nếu cập nhật thành công
     * @throws Exception "Không thể lưu thông tin sản phẩm."
     */
    public function update(string $maSKU, array $data): bool
    {
        try {
            $sql = "UPDATE mat_hang SET
                        tenHang             = :tenHang,
                        loaiHang            = :loaiHang,
                        nhomHang            = :nhomHang,
                        donViTinh           = :donViTinh,
                        quyCachDongGoi      = :quyCachDongGoi,
                        giaNhap             = :giaNhap,
                        giaBan              = :giaBan,
                        tonToiThieu         = :tonToiThieu,
                        tonToiDa            = :tonToiDa,
                        coHanSuDung         = :coHanSuDung,
                        soNgayCanhBaoHetHan = :soNgayCanhBaoHetHan,
                        moTa                = :moTa,
                        maNCC               = :maNCC,
                        trangThai           = :trangThai
                    WHERE maSKU = :maSKU";
 
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'maSKU'               => $maSKU,
                'tenHang'             => trim($data['tenHang']),
                'loaiHang'            => $data['loaiHang'] ?? 'NGUYEN_VAT_LIEU',
                'nhomHang'            => !empty($data['nhomHang']) ? trim($data['nhomHang']) : null,
                'donViTinh'           => trim($data['donViTinh']),
                'quyCachDongGoi'      => !empty($data['quyCachDongGoi']) ? trim($data['quyCachDongGoi']) : null,
                'giaNhap'             => (float)($data['giaNhap'] ?? 0),
                'giaBan'              => (float)($data['giaBan'] ?? 0),
                'tonToiThieu'         => (float)($data['tonToiThieu'] ?? 0),
                'tonToiDa'            => (float)($data['tonToiDa'] ?? 0),
                'coHanSuDung'         => isset($data['coHanSuDung']) ? (int)$data['coHanSuDung'] : 1,
                'soNgayCanhBaoHetHan' => isset($data['soNgayCanhBaoHetHan']) ? (int)$data['soNgayCanhBaoHetHan'] : 30,
                'moTa'                => !empty($data['moTa']) ? trim($data['moTa']) : null,
                'maNCC'               => !empty($data['maNCC']) ? $data['maNCC'] : null,
                'trangThai'           => $data['trangThai'] ?? 'DANG_KINH_DOANH',
            ]);
        } catch (Throwable $e) {
            error_log("MatHangRepository::update Error: " . $e->getMessage());
            throw new Exception("Không thể lưu thông tin sản phẩm.", (int)$e->getCode(), $e);
        }
    }
 
    /**
     * Ngừng kinh doanh sản phẩm (Alt Flow 3.2).
     * Thực hiện lệnh: UPDATE MAT_HANG SET trangThai = 'NgungKinhDoanh' WHERE maSKU = ?
     *
     * @param string $maSKU Mã sản phẩm
     * @return bool True nếu cập nhật thành công
     * @throws Exception "Không thể lưu thông tin sản phẩm."
     */
    public function deactivate(string $maSKU): bool
    {
        try {
            $sql = "UPDATE mat_hang SET trangThai = 'NgungKinhDoanh' WHERE maSKU = :maSKU";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(['maSKU' => $maSKU]);
        } catch (Throwable $e) {
            error_log("MatHangRepository::deactivate Error: " . $e->getMessage());
            throw new Exception("Không thể lưu thông tin sản phẩm.", (int)$e->getCode(), $e);
        }
    }
 
    /**
     * Lấy toàn bộ danh sách nhà cung cấp phục vụ dropdown trong biểu mẫu.
     *
     * @return array Danh sách nhà cung cấp
     */
    public function getAllNhaCungCap(): array
    {
        $sql = "SELECT maNCC, tenNCC, soDienThoai, diaChi FROM nha_cung_cap ORDER BY tenNCC ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
 
 