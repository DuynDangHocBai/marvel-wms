<?php
/**
 * Kiểm thử tự động: Chuyên môn hóa 1 Xưởng = 1 SKU Thành phẩm & Gom nhóm nhiều KHSX vào 1 LSX
 * (UC 3.2 & UC 1.3)
 *
 * Dùng beginTransaction() + rollBack() trong finally để giữ nguyên CSDL marvel_wms sạch sẽ.
 * Chạy: C:\xampp\php\php.exe tests\test_gom_lenh_1_1.php
 */

declare(strict_types=1);

define('TEST_RUNNER', true);
require_once dirname(__DIR__) . '/public/index.php';

use App\Core\Database;
use App\Repositories\KeHoachSanXuatRepository;
use App\Repositories\LenhSanXuatRepository;
use App\Services\LenhSanXuatService;

$db = Database::getConnection();
$khRepo = new KeHoachSanXuatRepository();
$lsxRepo = new LenhSanXuatRepository();
$lsxService = new LenhSanXuatService($lsxRepo);

$results = [];
function assertTest(array &$results, string $code, string $title, bool $cond, string $detail = ''): void
{
    $results[] = ['code' => $code, 'title' => $title, 'pass' => $cond, 'detail' => $detail];
    echo ($cond ? '[PASS] ' : '[FAIL] ') . "{$code} - {$title}" . ($detail !== '' ? " | {$detail}" : '') . PHP_EOL;
}

echo "=================================================================\n";
echo "KIỂM THỬ TỰ ĐỘNG: 1 XƯỞNG = 1 SKU & GOM NHÓM KHSX -> LSX\n";
echo "=================================================================\n\n";

$db->beginTransaction();

try {
    $maNV = (string)$db->query("SELECT maNhanVien FROM nhan_vien LIMIT 1")->fetchColumn();
    $maTK = (string)$db->query("SELECT maTaiKhoan FROM tai_khoan_nguoi_dung LIMIT 1")->fetchColumn();

    // -----------------------------------------------------------------
    // CHUẨN BỊ DỮ LIỆU FIXTURE (SP001 -> XSX001)
    // -----------------------------------------------------------------
    // 1. Tạo 2 đơn hàng đặt cùng SP001 để test UC 3.2 (cộng dồn + khóa xưởng 1-1)
    $stmtKhach = $db->query("SELECT maKhachHang FROM khach_hang LIMIT 1");
    $maKhach = (string)$stmtKhach->fetchColumn();

    $stmtDH = $db->prepare("INSERT INTO don_hang (maDonHang, maKhachHang, ngayDat, ngayGiaoDuKien, trangThai) VALUES (:ma, :kh, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'CHO_SAN_XUAT')");
    $stmtDH->execute(['ma' => 'TEST-DH-01', 'kh' => $maKhach]);
    $stmtDH->execute(['ma' => 'TEST-DH-02', 'kh' => $maKhach]);

    $stmtCTDH = $db->prepare("INSERT INTO chi_tiet_don_hang (maDonHang, maSKU, soLuong, donGia) VALUES (:dh, :sku, :sl, 50000)");
    $stmtCTDH->execute(['dh' => 'TEST-DH-01', 'sku' => 'SP001', 'sl' => 120]);
    $stmtCTDH->execute(['dh' => 'TEST-DH-02', 'sku' => 'SP001', 'sl' => 80]);

    // Test UC 3.2: Lập KHSX từ 2 đơn hàng -> tự động cộng dồn SP001 = 200 và gán XSX001
    $maKHSXTuDon = $khRepo->createFromOrders(
        ['ngayBatDau' => date('Y-m-d'), 'ngayHoanThanh' => date('Y-m-d', strtotime('+7 days')), 'ghiChu' => 'Test UC 3.2'],
        ['TEST-DH-01', 'TEST-DH-02'],
        ['SP001' => 'XSX001'],
        $maNV,
        $maTK
    );
    $planFromOrders = $khRepo->getById($maKHSXTuDon);
    assertTest(
        $results,
        'UC3.2-1',
        'Cộng dồn nhiều đơn hàng cùng SKU và tự động gán xưởng chuyên trách XSX001',
        $planFromOrders !== null
            && count($planFromOrders['items']) === 1
            && (float)$planFromOrders['items'][0]['soLuongSanXuat'] === 200.0
            && $planFromOrders['items'][0]['maXuong'] === 'XSX001',
        "KHSX={$maKHSXTuDon}, SL=" . ($planFromOrders['items'][0]['soLuongSanXuat'] ?? '0') . ", Xuong=" . ($planFromOrders['items'][0]['maXuong'] ?? '')
    );

    // Test UC 3.2 Exception: Cố tình gán sai xưởng (XSX002 cho SP001) phải bị chặn
    $stmtDH->execute(['ma' => 'TEST-DH-03', 'kh' => $maKhach]);
    $stmtCTDH->execute(['dh' => 'TEST-DH-03', 'sku' => 'SP001', 'sl' => 50]);
    $blockedWrongWorkshop = false;
    try {
        $khRepo->createFromOrders(
            ['ngayBatDau' => date('Y-m-d'), 'ngayHoanThanh' => date('Y-m-d', strtotime('+7 days'))],
            ['TEST-DH-03'],
            ['SP001' => 'XSX002'],
            $maNV,
            $maTK
        );
    } catch (\Throwable $e) {
        $blockedWrongWorkshop = str_contains($e->getMessage(), 'chuyên trách');
    }
    assertTest($results, 'UC3.2-2', 'Chặn gán sai xưởng khác với xưởng chuyên trách 1-1', $blockedWrongWorkshop);

    // -----------------------------------------------------------------
    // CHUẨN BỊ 2 KHSX DA_DUYET CHO SP001 VỚI NGÀY HOÀN THÀNH KHÁC NHAU
    // - TEST-KH-SOM: hạn +5 ngày, SL = 100
    // - TEST-KH-MUON: hạn +15 ngày, SL = 200
    // -----------------------------------------------------------------
    $stmtPlan = $db->prepare("
        INSERT INTO ke_hoach_san_xuat (maKeHoach, maNhanVienLap, maXuong, ngayLap, ngayBatDau, ngayHoanThanh, trangThai, ghiChu)
        VALUES (:ma, :nv, NULL, NOW(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL :days DAY), 'DA_DUYET', :gc)
    ");
    $stmtPlanDetail = $db->prepare("
        INSERT INTO chi_tiet_ke_hoach_san_xuat (maKeHoach, maSKU, maXuong, soLuongSanXuat, soLuongDaGiaoLenh)
        VALUES (:ma, 'SP001', 'XSX001', :sl, 0)
    ");

    $stmtPlan->execute(['ma' => 'TEST-KH-SOM', 'nv' => $maNV, 'days' => 5, 'gc' => 'KHSX sớm']);
    $stmtPlanDetail->execute(['ma' => 'TEST-KH-SOM', 'sl' => 100]);

    $stmtPlan->execute(['ma' => 'TEST-KH-MUON', 'nv' => $maNV, 'days' => 15, 'gc' => 'KHSX muộn']);
    $stmtPlanDetail->execute(['ma' => 'TEST-KH-MUON', 'sl' => 200]);

    // -----------------------------------------------------------------
    // KỊCH BẢN (a): Gom 2 KHSX cùng sản phẩm SP001
    // -----------------------------------------------------------------
    $grouped = $lsxRepo->getGroupedPlanItems(['TEST-KH-MUON', 'TEST-KH-SOM']);
    $gItems = $grouped['groupedItems'];
    assertTest(
        $results,
        'KB-A1',
        'Gom nhóm 2 KHSX cùng SP001 thành 1 dòng tổng 300 và ánh xạ XSX001',
        count($gItems) === 1
            && $gItems[0]['maSKU'] === 'SP001'
            && (float)$gItems[0]['tongConLai'] === 300.0
            && $gItems[0]['maXuong'] === 'XSX001',
        'Tổng còn lại = ' . ($gItems[0]['tongConLai'] ?? 0) . ', Xưởng = ' . ($gItems[0]['maXuong'] ?? '')
    );

    // Kiểm tra Exception 6.1: vượt tổng 300 (nhập 301) -> chặn
    $valOver = $lsxService->validateOrderForm([
        'maKeHoachList' => ['TEST-KH-SOM', 'TEST-KH-MUON'],
        'items'         => [['maSKU' => 'SP001', 'soLuongGiao' => 301]],
    ]);
    assertTest($results, 'KB-A2', 'Chặn khi SL giao vượt tổng sản lượng gom nhóm (301 > 300)', $valOver['valid'] === false);

    // -----------------------------------------------------------------
    // KỊCH BẢN (c): Thiếu NVL -> khóa Phát lệnh, cho Lưu bản nháp không giữ chỗ
    // -----------------------------------------------------------------
    // Tạo KHSX lớn (SP001 = 10,000,000 hộp) vượt xa tồn kho
    $stmtPlan->execute(['ma' => 'TEST-KH-LON', 'nv' => $maNV, 'days' => 20, 'gc' => 'KHSX rất lớn thiếu NVL']);
    $stmtPlanDetail->execute(['ma' => 'TEST-KH-LON', 'sl' => 10000000]);

    $bomShort = $lsxService->calculateNVLNeeds([['maSKU' => 'SP001', 'soLuongGiao' => 10000000]]);
    assertTest(
        $results,
        'KB-C1',
        'Thiếu NVL: BOM trả về canIssue=false và danh sách vật tư thiếu',
        $bomShort['canIssue'] === false && $bomShort['hasMissing'] === true && !empty($bomShort['canhBaoThieu']),
        $bomShort['canhBaoThieu']
    );

    $tonKhaDungNvl1BeforeDraft = $lsxRepo->getTonKhaDung('NVL001');
    // Cố tình gọi createOrder('DA_PHAT') khi thiếu NVL -> phải bị chặn (BR-05)
    $blockedIssueOnShortage = false;
    try {
        $lsxRepo->createOrder([
            'maKeHoachList' => ['TEST-KH-LON'],
            'ngayBatDau'    => date('Y-m-d'),
            'ngayHoanThanh' => date('Y-m-d', strtotime('+5 days')),
            'items'         => [['maSKU' => 'SP001', 'soLuongGiao' => 10000000]],
        ], 'DA_PHAT', $maNV, $maTK);
    } catch (\Throwable $e) {
        $blockedIssueOnShortage = true;
    }
    assertTest($results, 'KB-C2', 'Repository chặn phát lệnh chính thức khi thiếu NVL (BR-05)', $blockedIssueOnShortage);

    // Lưu bản nháp ('CHO_PHAT') -> cho phép và KHÔNG giữ chỗ tồn kho
    $draftCode = $lsxRepo->createOrder([
        'maKeHoachList' => ['TEST-KH-LON'],
        'ngayBatDau'    => date('Y-m-d'),
        'ngayHoanThanh' => date('Y-m-d', strtotime('+5 days')),
        'ghiChu'        => 'Bản nháp thiếu NVL',
        'items'         => [['maSKU' => 'SP001', 'soLuongGiao' => 10000000]],
    ], 'CHO_PHAT', $maNV, $maTK);
    $tonKhaDungNvl1AfterDraft = $lsxRepo->getTonKhaDung('NVL001');
    $lonDaGiaoAfterDraft = (float)$db->query("SELECT soLuongDaGiaoLenh FROM chi_tiet_ke_hoach_san_xuat WHERE maKeHoach='TEST-KH-LON'")->fetchColumn();

    assertTest(
        $results,
        'KB-C3',
        'Lưu bản nháp thành công, không giữ chỗ NVL và không trừ sản lượng KHSX',
        str_starts_with($draftCode, 'LSX-')
            && abs($tonKhaDungNvl1BeforeDraft - $tonKhaDungNvl1AfterDraft) < 0.001
            && $lonDaGiaoAfterDraft === 0.0,
        "Draft={$draftCode}, TonKD trước={$tonKhaDungNvl1BeforeDraft}, sau={$tonKhaDungNvl1AfterDraft}"
    );

    // -----------------------------------------------------------------
    // KỊCH BẢN (d) & (b): Đủ NVL -> Phát lệnh, giữ chỗ BR-06 & Trừ lùi 2 KHSX theo đợt
    // -----------------------------------------------------------------
    // Đợt 1: Phát lệnh gom 2 KHSX với SL = 150 (TEST-KH-SOM hết 100, TEST-KH-MUON trừ 50)
    $tonThucTeBefore = (float)$db->query("SELECT SUM(soLuongThucTe) FROM ton_kho tk JOIN lo_hang lh ON tk.maLo = lh.maLo WHERE lh.maSKU = 'NVL001'")->fetchColumn();
    $tonKhaDungBefore = $lsxRepo->getTonKhaDung('NVL001');

    $bomOk = $lsxService->calculateNVLNeeds([['maSKU' => 'SP001', 'soLuongGiao' => 150]]);
    assertTest($results, 'KB-D1', 'Đủ NVL cho 150 SP001 -> canIssue=true', $bomOk['canIssue'] === true);

    $lsxDot1 = $lsxRepo->createOrder([
        'maKeHoachList' => ['TEST-KH-MUON', 'TEST-KH-SOM'],
        'ngayBatDau'    => date('Y-m-d'),
        'ngayHoanThanh' => date('Y-m-d', strtotime('+4 days')),
        'ghiChu'        => 'Đợt 1 gom 2 KHSX (150 hộp)',
        'items'         => [['maSKU' => 'SP001', 'soLuongGiao' => 150]],
    ], 'DA_PHAT', $maNV, $maTK);

    $tonThucTeAfter = (float)$db->query("SELECT SUM(soLuongThucTe) FROM ton_kho tk JOIN lo_hang lh ON tk.maLo = lh.maLo WHERE lh.maSKU = 'NVL001'")->fetchColumn();
    $tonKhaDungAfter = $lsxRepo->getTonKhaDung('NVL001');
    // Định mức NVL001 cho SP001 là 0.250 kg -> 150 * 0.25 = 37.5 kg
    $expectedReserved = 150 * 0.25;

    assertTest(
        $results,
        'KB-D2',
        'BR-06: Tồn thực tế NVL001 giữ nguyên, tồn khả dụng giảm đúng 37.5 kg',
        abs($tonThucTeBefore - $tonThucTeAfter) < 0.001
            && abs(($tonKhaDungBefore - $tonKhaDungAfter) - $expectedReserved) < 0.001,
        "Thực tế={$tonThucTeBefore}->{$tonThucTeAfter}, Khả dụng={$tonKhaDungBefore}->{$tonKhaDungAfter}"
    );

    $somDaGiao1 = (float)$db->query("SELECT soLuongDaGiaoLenh FROM chi_tiet_ke_hoach_san_xuat WHERE maKeHoach='TEST-KH-SOM'")->fetchColumn();
    $muonDaGiao1 = (float)$db->query("SELECT soLuongDaGiaoLenh FROM chi_tiet_ke_hoach_san_xuat WHERE maKeHoach='TEST-KH-MUON'")->fetchColumn();

    assertTest(
        $results,
        'KB-B1',
        'Đợt 1 (150): Trừ lùi hết TEST-KH-SOM (100) trước, còn lại trừ TEST-KH-MUON (50)',
        $somDaGiao1 === 100.0 && $muonDaGiao1 === 50.0,
        "TEST-KH-SOM đã giao={$somDaGiao1}/100, TEST-KH-MUON đã giao={$muonDaGiao1}/200"
    );

    // Đợt 2: Phát lệnh tiếp phần còn lại 150 của TEST-KH-MUON
    $lsxDot2 = $lsxRepo->createOrder([
        'maKeHoachList' => ['TEST-KH-SOM', 'TEST-KH-MUON'],
        'ngayBatDau'    => date('Y-m-d'),
        'ngayHoanThanh' => date('Y-m-d', strtotime('+10 days')),
        'ghiChu'        => 'Đợt 2 phần còn lại (150 hộp)',
        'items'         => [['maSKU' => 'SP001', 'soLuongGiao' => 150]],
    ], 'DA_PHAT', $maNV, $maTK);

    $muonDaGiao2 = (float)$db->query("SELECT soLuongDaGiaoLenh FROM chi_tiet_ke_hoach_san_xuat WHERE maKeHoach='TEST-KH-MUON'")->fetchColumn();
    $groupedAfterDot2 = $lsxRepo->getGroupedPlanItems(['TEST-KH-SOM', 'TEST-KH-MUON']);
    $remainAfterDot2 = (float)($groupedAfterDot2['groupedItems'][0]['tongConLai'] ?? -1);

    assertTest(
        $results,
        'KB-B2',
        'Đợt 2 (150): TEST-KH-MUON tăng lên 200/200, tổng còn lại về 0',
        $muonDaGiao2 === 200.0 && $remainAfterDot2 === 0.0,
        "LSX đợt 2={$lsxDot2}, TEST-KH-MUON đã giao={$muonDaGiao2}/200, còn lại={$remainAfterDot2}"
    );
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
        echo "\n[CLEANUP] Đã ROLLBACK toàn bộ transaction — Database marvel_wms giữ nguyên trạng thái sạch.\n";
    }
}

$pass = count(array_filter($results, static fn($r) => $r['pass']));
$total = count($results);
echo "\n=================================================================\n";
echo "TỔNG KẾT: {$pass}/{$total} PASS\n";
echo "=================================================================\n";
exit($pass === $total ? 0 : 1);
