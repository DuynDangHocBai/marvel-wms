<?php
/**
 * Kiểm thử tự động Phân bổ số lượng (UC 2.3 - FEFO & Đa kho)
 * Bao gồm:
 * - Phần 1: Unit tests logic PhanBoService
 * - Phần 2: Integration tests với MySQL (bọc beginTransaction + rollBack trong finally)
 *
 * Chạy: C:\xampp\php\php.exe tests\test_phan_bo_fefo.php
 */

declare(strict_types=1);

define('TEST_RUNNER', true);
require_once dirname(__DIR__) . '/public/index.php';

use App\Config\Messages;
use App\Core\Database;
use App\Repositories\PhanBoRepository;
use App\Services\PhanBoService;

class FakePhanBoRepo extends PhanBoRepository
{
    public array $stock = [];
    public array $needs = [];
    public array $lots = [];
    public array $order = ['trangThai' => 'DA_PHAT'];
    public function __construct() {}
    public function getOrderHeader(string $maLenhSX, bool $forUpdate = false): ?array { return $this->order; }
    public function getNVLNeedsForOrder(string $maLenhSX): array { return $this->needs; }
    public function getTonKhoRow(string $maLo, string $maViTri, bool $forUpdate = false): ?array { return $this->stock[$maLo . '|' . $maViTri] ?? null; }
    public function getAvailableLotsForSKU(string $maSKU, ?string $maKho = null): array
    {
        return array_values(array_filter($this->lots[$maSKU] ?? [], static fn ($it) => !$maKho || $it['maKho'] === $maKho));
    }
}

$passed = 0;
$tests = 0;
function check(bool $ok, string $name, string $detail = ''): void
{
    global $passed, $tests;
    $tests++;
    if ($ok) {
        $passed++;
    }
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . ($detail !== '' ? " | {$detail}" : '') . PHP_EOL;
}

echo "=== PHẦN 1: UNIT TEST PHANBOSERVICE (FEFO & VALIDATION) ===\n";
$fakeRepo = new FakePhanBoRepo();
$fakeRepo->needs = [['maSKU' => 'NVL002', 'tenHang' => 'Bột mì', 'donViTinh' => 'kg', 'soLuongConLai' => 10]];
$base = [
    'maSKU' => 'NVL002', 'maKho' => 'K_NVL01', 'trangThaiChatLuong' => 'DAT',
    'trangThaiLo' => 'HOAT_DONG', 'trangThaiViTri' => 'HOAT_DONG',
    'trangThaiKho' => 'HOAT_DONG', 'ngayHetHan' => '2028-12-31',
    'tonKhaDungLo' => 5,
];
$fakeRepo->stock['L1|VT1'] = $base;
$fakeService = new PhanBoService($fakeRepo);
$line = ['maLo' => 'L1', 'maViTri' => 'VT1', 'maSKU' => 'NVL002', 'soLuongPhanBo' => 4];

check($fakeService->validateAllocation('LSX', 'K_NVL01', [$line])['valid'], 'Phân bổ đúng kho và đủ tồn');
check(!$fakeService->validateAllocation('LSX', 'K_NVL02', [$line])['valid'], 'Chặn phân bổ sai kho nguồn');
check(!$fakeService->validateAllocation('LSX', 'K_NVL01', [array_merge($line, ['maSKU' => 'NVL003'])])['valid'], 'Chặn sai SKU lô');

$resOver = $fakeService->validateAllocation('LSX', 'K_NVL01', [array_merge($line, ['soLuongPhanBo' => 6])]);
check(!$resOver['valid'] && in_array(Messages::PB_EXC_8_1_OVER_AVAILABLE, $resOver['errors'], true), 'Chặn phân bổ vượt tồn với đúng thông báo Exception 8.1');

check(!$fakeService->validateAllocation('LSX', 'K_NVL01', [$line, $line])['valid'], 'Chặn tổng trùng lô vượt tồn');
$fakeRepo->stock['L1|VT1']['trangThaiChatLuong'] = 'CACH_LY';
check(!$fakeService->validateAllocation('LSX', 'K_NVL01', [$line])['valid'], 'Chặn lô cách ly QC');
$fakeRepo->stock['L1|VT1'] = $base;
$fakeRepo->stock['L1|VT1']['ngayHetHan'] = '2020-01-01';
check(!$fakeService->validateAllocation('LSX', 'K_NVL01', [$line])['valid'], 'Chặn lô hết hạn sử dụng');
$fakeRepo->stock['L1|VT1'] = $base;
$fakeRepo->stock['L1|VT1']['trangThaiViTri'] = 'KHOA';
check(!$fakeService->validateAllocation('LSX', 'K_NVL01', [$line])['valid'], 'Chặn vị trí khóa');
$fakeRepo->stock['L1|VT1'] = $base;
check(!$fakeService->validateAllocation('LSX', 'K_NVL01', [])['valid'], 'Chặn phiếu không có dòng phân bổ');

$fakeRepo->lots['NVL002'] = [
    ['maLo' => 'L1', 'maViTri' => 'VT1', 'maKho' => 'K_NVL01', 'ngayHetHan' => '2027-12-01', 'tonKhaDungLo' => 3],
    ['maLo' => 'L2', 'maViTri' => 'VT2', 'maKho' => 'K_NVL02', 'ngayHetHan' => '2028-12-01', 'tonKhaDungLo' => 7],
];
$onlyK1 = $fakeService->suggestFEFO('LSX', 'K_NVL01');
check(count($onlyK1) === 1 && $onlyK1[0]['soLuongPhanBo'] === 3.0, 'Gợi ý chỉ lô trong kho đã chọn');
$all = $fakeService->suggestFEFO('LSX');
check(count($all) === 2 && $all[0]['soLuongPhanBo'] === 3.0 && $all[1]['soLuongPhanBo'] === 7.0, 'Gợi ý đa kho khi 1 kho không đủ');

echo "\n=== PHẦN 2: INTEGRATION TEST VỚI MYSQL (TRANSACTION + ROLLBACK) ===\n";
$db = Database::getConnection();
$realRepo = new PhanBoRepository();
$realService = new PhanBoService($realRepo);

$db->beginTransaction();
try {
    $maNV = (string)$db->query("SELECT maNhanVien FROM nhan_vien LIMIT 1")->fetchColumn();
    $maTK = (string)$db->query("SELECT maTaiKhoan FROM tai_khoan_nguoi_dung LIMIT 1")->fetchColumn();

    // Lấy 1 vị trí ở K_NVL01 và 1 vị trí ở K_NVL05 (hai kho NVL khác nhau)
    $vtK1 = (string)$db->query("SELECT maViTri FROM vi_tri_luu_kho WHERE maKho = 'K_NVL01' AND trangThai = 'HOAT_DONG' LIMIT 1")->fetchColumn();
    $vtK5 = (string)$db->query("SELECT maViTri FROM vi_tri_luu_kho WHERE maKho = 'K_NVL05' AND trangThai = 'HOAT_DONG' LIMIT 1")->fetchColumn();

    // Tạo 4 lô test cho NVL001:
    // - Lô hết hạn (2020-01-01) -> bị loại
    // - Lô cách ly QC (CACH_LY) -> bị loại
    // - Lô K_NVL01 hạn gần nhất (2026-12-10, 40 kg) -> ưu tiên #1
    // - Lô K_NVL05 hạn xa hơn (2027-06-10, 60 kg) -> ưu tiên #2
    $stmtLo = $db->prepare("INSERT INTO lo_hang (maLo, soLo, maSKU, ngaySanXuat, ngayHetHan, trangThaiChatLuong, trangThai) VALUES (:maLo, :soLo, 'NVL001', '2026-01-01', :hsd, :qc, 'HOAT_DONG')");
    $stmtTk = $db->prepare("INSERT INTO ton_kho (maLo, maViTri, maSKU, soLuongThucTe, soLuongGiuCho) VALUES (:maLo, :vt, 'NVL001', :sl, 0)");

    $stmtLo->execute(['maLo' => 'TEST_LO_EXP', 'soLo' => 'EXP01', 'hsd' => '2020-01-01', 'qc' => 'DAT']);
    $stmtTk->execute(['maLo' => 'TEST_LO_EXP', 'vt' => $vtK1, 'sl' => 100]);

    $stmtLo->execute(['maLo' => 'TEST_LO_QC', 'soLo' => 'QC01', 'hsd' => '2026-12-06', 'qc' => 'CACH_LY']);
    $stmtTk->execute(['maLo' => 'TEST_LO_QC', 'vt' => $vtK1, 'sl' => 100]);

    $stmtLo->execute(['maLo' => 'TEST_LO_NEAR', 'soLo' => 'NEAR01', 'hsd' => '2026-12-10', 'qc' => 'DAT']);
    $stmtTk->execute(['maLo' => 'TEST_LO_NEAR', 'vt' => $vtK1, 'sl' => 40]);

    $stmtLo->execute(['maLo' => 'TEST_LO_FAR', 'soLo' => 'FAR01', 'hsd' => '2027-06-10', 'qc' => 'DAT']);
    $stmtTk->execute(['maLo' => 'TEST_LO_FAR', 'vt' => $vtK5, 'sl' => 60]);

    // (a) & (b): Kiểm tra getAvailableLotsForSKU() loại trừ hết hạn/QC và sắp xếp FEFO
    $lots = $realRepo->getAvailableLotsForSKU('NVL001');
    $lotIds = array_column($lots, 'maLo');
    $idxNear = array_search('TEST_LO_NEAR', $lotIds, true);
    $idxFar = array_search('TEST_LO_FAR', $lotIds, true);
    check(
        !in_array('TEST_LO_EXP', $lotIds, true)
        && !in_array('TEST_LO_QC', $lotIds, true)
        && $idxNear !== false
        && $idxFar !== false
        && $idxNear < $idxFar,
        'SQL FEFO loại trừ lô hết hạn & cách ly QC, xếp lô gần hạn trước',
        "idxNear={$idxNear}, idxFar={$idxFar}"
    );

    // Tạo KHSX + LSX mẫu cần 70 kg NVL001 (K_NVL01 chỉ có 40 kg ở TEST_LO_NEAR -> phải lấy thêm ở K_NVL05)
    $db->prepare("INSERT INTO ke_hoach_san_xuat (maKeHoach, maNhanVienLap, maXuong, ngayLap, ngayBatDau, ngayHoanThanh, trangThai) VALUES ('TEST-KH-PB', :nv, 'XSX001', NOW(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'DA_DUYET')")->execute(['nv' => $maNV]);
    $db->prepare("INSERT INTO lenh_san_xuat (maLenhSX, maKeHoach, maXuong, maNhanVienLap, ngayLap, ngayBatDau, ngayHoanThanh, trangThai) VALUES ('TEST-LSX-PB', 'TEST-KH-PB', 'XSX001', :nv, NOW(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'DA_PHAT')")->execute(['nv' => $maNV]);
    $db->prepare("INSERT INTO nvl_can_cap_lenh_sx (maLenhSX, maSKU, soLuongCanCap, soLuongDaPhanBo, trangThai) VALUES ('TEST-LSX-PB', 'NVL001', 70.000, 0.000, 'CHO_PHAN_BO')")->execute();

    // (c) Phân bổ đa kho (40 ở K_NVL01 + 30 ở K_NVL05) -> sinh 2 phiếu phân bổ tách biệt theo kho nguồn
    $allocPayload = [
        ['maLo' => 'TEST_LO_NEAR', 'maViTri' => $vtK1, 'maSKU' => 'NVL001', 'soLuongPhanBo' => 40],
        ['maLo' => 'TEST_LO_FAR',  'maViTri' => $vtK5, 'maSKU' => 'NVL001', 'soLuongPhanBo' => 30],
    ];
    $valMulti = $realService->validateAllocation('TEST-LSX-PB', 'AUTO', $allocPayload);
    check($valMulti['valid'] === true, 'Validate phân bổ đa kho hợp lệ');

    $codes = $realRepo->createAllocationsMultiWarehouse('TEST-LSX-PB', $allocPayload, $maNV, 'Test đa kho FEFO', $maTK);
    $giuChoNear = (float)$db->query("SELECT soLuongGiuCho FROM ton_kho WHERE maLo = 'TEST_LO_NEAR' AND maViTri = '{$vtK1}'")->fetchColumn();
    $thucTeNear = (float)$db->query("SELECT soLuongThucTe FROM ton_kho WHERE maLo = 'TEST_LO_NEAR' AND maViTri = '{$vtK1}'")->fetchColumn();
    $giuChoFar  = (float)$db->query("SELECT soLuongGiuCho FROM ton_kho WHERE maLo = 'TEST_LO_FAR' AND maViTri = '{$vtK5}'")->fetchColumn();
    $nvlStatus  = (string)$db->query("SELECT trangThai FROM nvl_can_cap_lenh_sx WHERE maLenhSX = 'TEST-LSX-PB' AND maSKU = 'NVL001'")->fetchColumn();
    $pendingIds = array_column($realRepo->getPendingOrders(), 'maLenhSX');

    check(
        count($codes) === 2
        && $giuChoNear === 40.0
        && $thucTeNear === 40.0
        && $giuChoFar === 30.0
        && $nvlStatus === 'DA_PHAN_BO_DU'
        && !in_array('TEST-LSX-PB', $pendingIds, true),
        'Tạo 2 phiếu phân bổ đa kho, khóa giữ chỗ đúng lô/vị trí, giữ nguyên tồn thực tế & giảm danh sách chờ',
        "Codes=" . implode(',', $codes) . ", NvlStatus={$nvlStatus}"
    );

    // (d) Chặn vượt tồn khả dụng ở DB thật
    $valExceed = $realService->validateAllocation('TEST-LSX-PB', 'K_NVL05', [
        ['maLo' => 'TEST_LO_FAR', 'maViTri' => $vtK5, 'maSKU' => 'NVL001', 'soLuongPhanBo' => 35],
    ]);
    check(!$valExceed['valid'], 'Chặn phân bổ vượt tồn khả dụng còn lại (35 > 30)');
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
        echo "\n[CLEANUP] Đã ROLLBACK (thao tác hủy không làm thay đổi dữ liệu CSDL).\n";
    }
}

// (e) Xác nhận dữ liệu test đã hoàn nguyên sạch 100%
$leftover = (int)$db->query("SELECT COUNT(*) FROM lo_hang WHERE maLo IN ('TEST_LO_EXP','TEST_LO_QC','TEST_LO_NEAR','TEST_LO_FAR')")->fetchColumn();
check($leftover === 0, 'Xác nhận sau rollback/hủy dữ liệu CSDL nguyên vẹn 100%');

echo "\nKET QUA: {$passed}/{$tests} PASS\n";
exit($passed === $tests ? 0 : 1);
