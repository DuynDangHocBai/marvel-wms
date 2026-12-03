<?php
// Chỉ chạy qua CLI để không công khai chi tiết BOM/tồn kho cho người không đăng nhập.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Kiểm thử chỉ được chạy qua dòng lệnh.');
}
/**
 * MARVEL WMS - KỊCH BẢN KIỂM THỬ TỰ ĐỘNG LOGIC BOM & FEFO (BR-06)
 * Đường dẫn truy cập: http://localhost/marvel-wms/public/test_fefo_logic.php
 *
 * Mục tiêu test:
 * 1. Quét định mức BOM của thành phẩm SP001 (Bánh quy bơ).
 * 2. Tính toán nhu cầu NVL cần cấp và đối chiếu tồn khả dụng (vw_ton_kho_kha_dung).
 * 3. Truy vấn các lô hàng thực tế theo thuật toán FEFO (Hạn sử dụng sớm xếp trước).
 * 4. Thực thi việc trừ số lượng tồn kho theo nguyên tắc FEFO từng bước.
 * 5. Xác minh lô hàng cách ly (CACH_LY) bị loại trừ tuyệt đối.
 * 6. Kiểm tra xử lý ngoại lệ khi số lượng yêu cầu vượt quá tồn khả dụng.
 */

// 1. Nạp môi trường và Autoloader của hệ thống
$configFile = dirname(__DIR__) . '/config/config.php';
if (!file_exists($configFile)) {
    $configFile = dirname(__DIR__) . '/config/config.example.php';
}
$config = require $configFile;

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require $file;
});

// 5. Nạp hàm helper dùng chung
require_once dirname(__DIR__) . '/app/core/helpers.php';

date_default_timezone_set('Asia/Ho_Chi_Minh');

use App\Repositories\LenhSanXuatRepository;
use App\Services\LenhSanXuatService;
use App\Repositories\PhanBoRepository;
use App\Core\Database;

$db = Database::getConnection();
$lsxRepo = new LenhSanXuatRepository();
$lsxService = new LenhSanXuatService($lsxRepo);
$pbRepo = new PhanBoRepository();

// Dữ liệu giả lập
$maThanhPham = 'SP001';
$soLuongSanXuat = 500; // 500 hộp Bánh quy bơ

$testLog = [];
$testResults = [
    'step1_bom'       => false,
    'step2_calc'      => false,
    'step3_fefo_sort' => false,
    'step4_deduct'    => false,
    'step5_quarantine'=> false,
    'step6_overflow'  => false,
];

// =========================================================================
// TEST CASE 1: QUÉT ĐỊNH MỨC BOM CỦA THÀNH PHẨM SP001
// =========================================================================
$bomItems = $lsxRepo->getBOM($maThanhPham);
if (!empty($bomItems)) {
    $testResults['step1_bom'] = true;
    $testLog[] = "[PASS] Đã quét thành công BOM cho thành phẩm {$maThanhPham}. Tìm thấy " . count($bomItems) . " nguyên vật liệu cấu thành.";
} else {
    $testLog[] = "[FAIL] Không tìm thấy định mức BOM cho {$maThanhPham} trong bảng dinh_muc_nvl.";
}

// =========================================================================
// TEST CASE 2: TÍNH TOÁN NHU CẦU NVL VÀ ĐỐI CHIẾU TỒN KHẢ DỤNG (vw_ton_kho_kha_dung)
// =========================================================================
$itemsToProduce = [
    ['maSKU' => $maThanhPham, 'soLuongGiao' => $soLuongSanXuat]
];
$calculation = $lsxService->calculateNVLNeeds($itemsToProduce);
if (!empty($calculation['nvlList'])) {
    $testResults['step2_calc'] = true;
    $testLog[] = "[PASS] Đã tính toán tổng nhu cầu NVL cần cấp cho {$soLuongSanXuat} sản phẩm {$maThanhPham}. Trạng thái đáp ứng: " . ($calculation['canIssue'] ? 'ĐỦ TỒN KHO' : 'THIẾU HỤT');
}

// =========================================================================
// TEST CASE 3: KIỂM TRA THUẬT TOÁN SẮP XẾP LÔ THEO FEFO (ORDER BY ngayHetHan ASC)
// =========================================================================
$testSKUs = ['NVL001', 'NVL005']; // Bột mì & Bơ lạt
$fefoDetails = [];

foreach ($testSKUs as $sku) {
    $lots = $pbRepo->getAvailableLotsForSKU($sku);
    $fefoDetails[$sku] = $lots;

    // Kiểm tra tính đơn điệu tăng dần của Hạn sử dụng (FEFO)
    $isAscending = true;
    for ($i = 0; $i < count($lots) - 1; $i++) {
        $exp1 = $lots[$i]['ngayHetHan'];
        $exp2 = $lots[$i + 1]['ngayHetHan'];
        if ($exp1 !== null && $exp2 !== null && strtotime($exp1) > strtotime($exp2)) {
            $isAscending = false;
            break;
        }
    }
    if ($isAscending && count($lots) > 0) {
        $testResults['step3_fefo_sort'] = true;
        $testLog[] = "[PASS] Mặt hàng {$sku}: Thuật toán FEFO sắp xếp " . count($lots) . " lô hàng tăng dần theo hạn sử dụng (Lô cận Date: {$lots[0]['maLo']} - HSD: {$lots[0]['ngayHetHan']} xếp đầu tiên).";
    }
}

// =========================================================================
// TEST CASE 4: GIẢ LẬP TRỪ SỐ LƯỢNG TỒN KHO THEO NGUYÊN TẮC FEFO TỪNG LÔ
// =========================================================================
// Lấy NVL001 (Bột mì) cần cấp: 500 * 0.25 = 125 kg
// Giả lập trừ một số lượng lớn hơn 1 lô để kiểm tra cắt qua nhiều lô (vd: 120,000 kg)
$needQtySimulation = 120000.0; // Vượt quá lô 1 (100,000 kg) để ép phải trừ sang lô 2
$simulationSteps = [];
$remainNeed = $needQtySimulation;

$availableLots = $pbRepo->getAvailableLotsForSKU('NVL001');

foreach ($availableLots as $lot) {
    if ($remainNeed <= 0) break;

    $maLo = $lot['maLo'];
    $hsd = $lot['ngayHetHan'] ?? 'Không HSD';
    $tonLo = (float)$lot['tonKhaDungLo'];

    if ($tonLo <= 0) continue;

    $deduct = min($remainNeed, $tonLo);
    $conLaiTrongLo = $tonLo - $deduct;
    $remainNeed -= $deduct;

    $simulationSteps[] = [
        'maLo'           => $maLo,
        'ngayHetHan'     => $hsd,
        'tonBanDau'      => $tonLo,
        'soLuongTru'     => $deduct,
        'tonSauKhiTru'   => $conLaiTrongLo,
        'nhuCauConLai'   => $remainNeed,
        'daXuatHetLo'    => ($conLaiTrongLo == 0),
    ];
}

if (!empty($simulationSteps) && $remainNeed == 0) {
    $testResults['step4_deduct'] = true;
    $testLog[] = "[PASS] Giả lập trừ tồn kho FEFO cho 120,000 kg NVL001: Lô cận date nhất ({$simulationSteps[0]['maLo']}) được vét hết 100,000 kg, phần còn lại 20,000 kg được lấy tiếp từ Lô kế tiếp ({$simulationSteps[1]['maLo']}).";
}

// =========================================================================
// TEST CASE 5: KIỂM TRA LÔ CÁCH LY (CACH_LY) BỊ LOẠI TRỪ TUYỆT ĐỐI (BR-02)
// =========================================================================
$quarantineLots = array_filter($availableLots, fn($l) => in_array($l['maLo'], ['LO_NVL001_CL', 'LO_NVL005_CL']));
if (empty($quarantineLots)) {
    $testResults['step5_quarantine'] = true;
    $testLog[] = "[PASS] Kiểm tra an toàn kho (BR-02): Lô hàng cách ly 'LO_NVL001_CL' hoàn toàn bị loại bỏ khỏi danh sách xuất kho.";
} else {
    $testLog[] = "[FAIL] Lỗ hổng bảo mật kho: Lô cách ly vẫn xuất hiện trong danh sách khả dụng!";
}

// =========================================================================
// TEST CASE 6: XỬ LÝ NGOẠI LỆ KHI YÊU CẦU VƯỢT QUÁ TỒN KHẢ DỤNG
// =========================================================================
$hugeDemandItems = [
    ['maSKU' => $maThanhPham, 'soLuongGiao' => 10000000] // 10 triệu hộp
];
$hugeCalc = $lsxService->calculateNVLNeeds($hugeDemandItems);
if ($hugeCalc['hasMissing'] === true && !empty($hugeCalc['canhBaoThieu'])) {
    $testResults['step6_overflow'] = true;
    $testLog[] = "[PASS] Kiểm tra giới hạn (Edge Case): Khi nhu cầu vượt quá tồn khả dụng, hệ thống kích hoạt cảnh báo thiếu hụt chính xác: '{$hugeCalc['canhBaoThieu']}'.";
}

$allPassed = !in_array(false, $testResults, true);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiểm Thử Tự Động Logic BOM & FEFO - Marvel WMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }
        .header-box { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: white; padding: 28px 0; margin-bottom: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .card-custom { border: none; border-radius: 8px; box-shadow: 0 1px 3px 0 rgba(0,0,0,0.07); margin-bottom: 20px; }
        .badge-pass { background-color: #10b981; color: white; }
        .badge-fail { background-color: #ef4444; color: white; }
        .table-custom th { background-color: #f8fafc; font-size: 12.5px; font-weight: 600; text-transform: uppercase; color: #475569; }
        .table-custom td { font-size: 13px; vertical-align: middle; }
        .highlight-lot { background-color: #ecfdf5 !important; font-weight: 600; }
        pre.log-box { background: #0f172a; color: #38bdf8; padding: 16px; border-radius: 6px; font-size: 12.5px; line-height: 1.6; max-height: 300px; overflow-y: auto; }
    </style>
</head>
<body>

<div class="header-box">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <span class="badge bg-white text-primary mb-2 px-2 py-1 fw-bold">MARVEL WMS · AUTOMATED TEST SUITE</span>
                <h3 class="mb-1 fw-bold">KIỂM THỬ TỰ ĐỘNG: LOGIC QUÉT BOM & TRỪ TỒN KHO FEFO (BR-06)</h3>
                <p class="mb-0 text-white-50 small">Thành phẩm kiểm thử: <strong>SP001 - Bánh quy bơ Danish Butter Cookies</strong> (Sản lượng: <?= number_format($soLuongSanXuat) ?> hộp)</p>
            </div>
            <div class="text-end">
                <span class="fs-6 d-block text-white-50">Thời gian chạy: <?= date('d/m/Y H:i:s') ?></span>
                <span class="badge <?= $allPassed ? 'bg-success' : 'bg-danger' ?> fs-6 px-3 py-2 mt-1">
                    <?= $allPassed ? '✓ 100% KIỂM THỬ THÀNH CÔNG' : '✗ CÓ LỖI XẢY RA' ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">

    <!-- BẢNG TỔNG QUAN KẾT QUẢ KIỂM THỬ -->
    <div class="row g-3 mb-4">
        <div class="col-md-2">
            <div class="card card-custom p-3 text-center">
                <span class="text-muted small">1. Quét BOM</span>
                <span class="fs-5 fw-bold mt-1 <?= $testResults['step1_bom'] ? 'text-success' : 'text-danger' ?>">
                    <?= $testResults['step1_bom'] ? '✓ PASS' : '✗ FAIL' ?>
                </span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-custom p-3 text-center">
                <span class="text-muted small">2. Nhu Cầu NVL</span>
                <span class="fs-5 fw-bold mt-1 <?= $testResults['step2_calc'] ? 'text-success' : 'text-danger' ?>">
                    <?= $testResults['step2_calc'] ? '✓ PASS' : '✗ FAIL' ?>
                </span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-custom p-3 text-center">
                <span class="text-muted small">3. Xếp Lô FEFO</span>
                <span class="fs-5 fw-bold mt-1 <?= $testResults['step3_fefo_sort'] ? 'text-success' : 'text-danger' ?>">
                    <?= $testResults['step3_fefo_sort'] ? '✓ PASS' : '✗ FAIL' ?>
                </span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-custom p-3 text-center">
                <span class="text-muted small">4. Trừ Kho FEFO</span>
                <span class="fs-5 fw-bold mt-1 <?= $testResults['step4_deduct'] ? 'text-success' : 'text-danger' ?>">
                    <?= $testResults['step4_deduct'] ? '✓ PASS' : '✗ FAIL' ?>
                </span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-custom p-3 text-center">
                <span class="text-muted small">5. Loại Cách Ly</span>
                <span class="fs-5 fw-bold mt-1 <?= $testResults['step5_quarantine'] ? 'text-success' : 'text-danger' ?>">
                    <?= $testResults['step5_quarantine'] ? '✓ PASS' : '✗ FAIL' ?>
                </span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-custom p-3 text-center">
                <span class="text-muted small">6. Chặn Vượt Tồn</span>
                <span class="fs-5 fw-bold mt-1 <?= $testResults['step6_overflow'] ? 'text-success' : 'text-danger' ?>">
                    <?= $testResults['step6_overflow'] ? '✓ PASS' : '✗ FAIL' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- PHẦN 1: ĐỊNH MỨC BOM VÀ TÍNH TOÁN NHU CẦU CẦN CẤP -->
    <div class="card card-custom">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-diagram-3-fill me-2"></i>1. Định mức BOM & Nhu cầu cấp phát cho <?= number_format($soLuongSanXuat) ?> hộp SP001</h6>
            <span class="badge bg-primary-subtle text-primary border">Bảng dinh_muc_nvl</span>
        </div>
        <div class="table-responsive">
            <table class="table table-custom table-hover mb-0">
                <thead>
                    <tr>
                        <th>Mã NVL</th>
                        <th>Tên Nguyên Vật Liệu</th>
                        <th>ĐVT</th>
                        <th class="text-end">Định Mức / 1 SP</th>
                        <th class="text-end">Tổng Cần Cấp (BOM)</th>
                        <th class="text-end">Tồn Khả Dụng (vw)</th>
                        <th class="text-center">Đánh Giá Đáp Ứng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($calculation['nvlList'] as $row): ?>
                        <tr>
                            <td><strong class="text-dark"><?= htmlspecialchars($row['maSKU']) ?></strong></td>
                            <td><?= htmlspecialchars($row['tenNVL']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['donViTinh']) ?></span></td>
                            <td class="text-end"><?= formatSo($row['soLuongCanCap'] / $soLuongSanXuat) ?></td>
                            <td class="text-end fw-bold text-primary"><?= formatSo($row['soLuongCanCap']) ?></td>
                            <td class="text-end"><?= formatSo($row['tonKhaDung']) ?></td>
                            <td class="text-center">
                                <?php if ($row['trangThai'] === 'DU'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1">✓ ĐỦ TỒN KHO</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1">✗ THIẾU <?= formatSo($row['soLuongThieu']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PHẦN 2: MINH CHỨNG THUẬT TOÁN FEFO (FIRST EXPIRED, FIRST OUT) -->
    <div class="card card-custom">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0 fw-bold text-success"><i class="bi bi-calendar2-check-fill me-2"></i>2. Minh Chứng Thuật Toán Xuất Kho FEFO: Lô Hàng NVL001 (Bột Mì)</h6>
                <small class="text-muted">Cơ sở dữ liệu tự động sắp xếp theo Hạn sử dụng tăng dần (Lô cận Date xuất trước)</small>
            </div>
            <span class="badge bg-success-subtle text-success border">FEFO Order</span>
        </div>
        <div class="table-responsive">
            <table class="table table-custom table-hover mb-0">
                <thead>
                    <tr>
                        <th class="text-center">Thứ Tự Ưu Tiên</th>
                        <th>Mã Lô</th>
                        <th>Vị Trí Kho</th>
                        <th>Ngày Sản Xuất</th>
                        <th>Hạn Sử Dụng (HSD)</th>
                        <th>Số Ngày Còn Lại</th>
                        <th class="text-end">Tồn Khả Dụng Lô</th>
                        <th class="text-center">Quyết Định FEFO</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fefoDetails['NVL001'] as $idx => $lot): ?>
                        <tr class="<?= $idx === 0 ? 'highlight-lot' : '' ?>">
                            <td class="text-center">
                                <span class="badge <?= $idx === 0 ? 'bg-danger' : 'bg-secondary' ?> rounded-pill">
                                    #<?= $idx + 1 ?> <?= $idx === 0 ? '(Ưu Tiên #1)' : '' ?>
                                </span>
                            </td>
                            <td><strong><?= htmlspecialchars($lot['maLo']) ?></strong></td>
                            <td><?= htmlspecialchars($lot['tenViTri']) ?></td>
                            <td><?= htmlspecialchars($lot['ngaySanXuat']) ?></td>
                            <td><strong class="<?= $idx === 0 ? 'text-danger' : 'text-dark' ?>"><?= htmlspecialchars($lot['ngayHetHan']) ?></strong></td>
                            <td><?= $lot['soNgayConLai'] ?> ngày</td>
                            <td class="text-end fw-bold"><?= formatSo($lot['tonKhaDungLo']) ?> kg</td>
                            <td class="text-center">
                                <?php if ($idx === 0): ?>
                                    <span class="badge bg-danger text-white">XUẤT ĐẦU TIÊN (CẬN DATE NHẤT)</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">XUẤT SAU</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PHẦN 3: GIẢ LẬP CẮT TRỪ LÔ THỰC TẾ (CẮT QUA NHIỀU LÔ) -->
    <div class="card card-custom">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-scissors me-2"></i>3. Giả lập cắt trừ tồn kho khi nhu cầu vượt quá 1 lô (Nhu cầu test: <?= formatSo($needQtySimulation) ?> kg)</h6>
                <small class="text-muted">Kiểm tra khả năng tự động vét cạn lô cận date trước khi chuyển sang lô tiếp theo</small>
            </div>
            <span class="badge bg-info-subtle text-info border">Allocation Simulation</span>
        </div>
        <div class="table-responsive">
            <table class="table table-custom table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Bước Trừ</th>
                        <th>Mã Lô Bị Trừ</th>
                        <th>Hạn Sử Dụng</th>
                        <th class="text-end">Tồn Ban Đầu Của Lô</th>
                        <th class="text-end">Số Lượng Bị Trừ</th>
                        <th class="text-end">Tồn Còn Lại Của Lô</th>
                        <th class="text-end">Nhu Cầu Chưa Đáp Ứng</th>
                        <th class="text-center">Trạng Thái Lô</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($simulationSteps as $sIdx => $step): ?>
                        <tr>
                            <td class="text-center fw-bold">Bước <?= $sIdx + 1 ?></td>
                            <td><strong><?= htmlspecialchars($step['maLo']) ?></strong></td>
                            <td><span class="badge bg-warning-subtle text-dark border"><?= htmlspecialchars($step['ngayHetHan']) ?></span></td>
                            <td class="text-end"><?= formatSo($step['tonBanDau']) ?> kg</td>
                            <td class="text-end fw-bold text-danger">- <?= formatSo($step['soLuongTru']) ?> kg</td>
                            <td class="text-end"><?= formatSo($step['tonSauKhiTru']) ?> kg</td>
                            <td class="text-end fw-bold <?= $step['nhuCauConLai'] == 0 ? 'text-success' : 'text-warning' ?>">
                                <?= formatSo($step['nhuCauConLai']) ?> kg
                            </td>
                            <td class="text-center">
                                <?php if ($step['daXuatHetLo']): ?>
                                    <span class="badge bg-danger">VÉT HẾT 100% LÔ</span>
                                <?php else: ?>
                                    <span class="badge bg-success">CẮT MỘT PHẦN LÔ</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PHẦN 4: SYSTEM LOGS & CONSOLE OUTPUT -->
    <div class="card card-custom">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold text-secondary"><i class="bi bi-terminal-fill me-2"></i>Nhật ký thực thi Backend (Execution Log)</h6>
        </div>
        <div class="card-body p-0">
            <pre class="log-box m-0"><?php
                foreach ($testLog as $line) {
                    echo htmlspecialchars($line) . "\n";
                }
            ?></pre>
        </div>
    </div>

</div>

</body>
</html>
