<?php
/**
 * KIỂM THỬ TỰ ĐỘNG USE CASE 2.2.2: QUẢN LÝ THÔNG TIN SẢN PHẨM
 * Chạy qua CLI: C:\xampp\php\php.exe tests/verify_product_mgmt.php
 */

define('TEST_RUNNER', true);
require_once dirname(__DIR__) . '/public/index.php';

use App\Repositories\MatHangRepository;
use App\Controllers\MatHangController;
use App\Core\Database;

$passed = 0;
$failed = 0;

function assertCheck(bool $condition, string $title, ?string $detail = null): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$title}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$title}" . ($detail ? " -> {$detail}" : "") . "\n";
    }
}

echo "\n===============================================================\n";
echo " KIỂM THỬ TỰ ĐỘNG USE CASE 2.2.2 - QUẢN LÝ THÔNG TIN SẢN PHẨM\n";
echo "===============================================================\n\n";

$repo = new MatHangRepository();
$controller = new MatHangController();
$db = Database::getConnection();

// 1. KIỂM TRA TRA CỨU DANH SÁCH & CHI TIẾT (BASIC FLOW 1-2 & 11-12)
echo "1. Tra cứu danh sách và chi tiết sản phẩm (Basic Flow 1-2 & 11-12):\n";
$allProducts = $repo->getAll();
assertCheck(count($allProducts) >= 30, "Lấy danh sách sản phẩm thành công (tổng: " . count($allProducts) . " sản phẩm)");

$first = $allProducts[0] ?? null;
assertCheck(
    $first !== null && isset($first['maSKU'], $first['tenHang'], $first['giaNhap'], $first['giaBan']),
    "Mỗi sản phẩm có đầy đủ các trường: maSKU, tenHang, giaNhap, giaBan"
);

// Kiểm tra JOIN với nha_cung_cap
$hasSupplier = false;
foreach ($allProducts as $p) {
    if (!empty($p['tenNCC'])) {
        $hasSupplier = true;
        break;
    }
}
assertCheck($hasSupplier, "Danh sách sản phẩm liên kết thành công với tên Nhà cung cấp (JOIN nha_cung_cap)");

// Lấy chi tiết theo mã SKU
$detail = $repo->getById('NVL001');
assertCheck(
    $detail !== null && $detail['maSKU'] === 'NVL001' && !empty($detail['tenNCC']),
    "Tra cứu chi tiết theo maSKU thành công (NVL001 - NCC: " . ($detail['tenNCC'] ?? '') . ")"
);

// Tra cứu mã không tồn tại
$notFound = $repo->getById('SKU_KHONG_TON_TAI_9999');
assertCheck($notFound === null, "Tra cứu mã SKU không tồn tại trả về null chính xác");


// 2. KIỂM TRA VALIDATION DỮ LIỆU ĐẦU VÀO (EXCEPTION 6.1)
echo "\n2. Kiểm tra Validation dữ liệu đầu vào (Exception 6.1):\n";

// Thiếu mã SKU
$invalid1 = [
    'maSKU'     => '',
    'tenHang'   => 'Bánh quy bơ',
    'donViTinh' => 'hộp',
    'giaNhap'   => '20000',
    'giaBan'    => '35000',
];
assertCheck($controller->validateInput($invalid1, false) === false, "Chặn dữ liệu thiếu mã sản phẩm khi thêm mới");

// Thiếu tên sản phẩm
$invalid2 = [
    'maSKU'     => 'TEST01',
    'tenHang'   => '',
    'donViTinh' => 'hộp',
    'giaNhap'   => '20000',
    'giaBan'    => '35000',
];
assertCheck($controller->validateInput($invalid2, false) === false, "Chặn dữ liệu thiếu tên sản phẩm");

// Thiếu đơn vị tính
$invalid3 = [
    'maSKU'     => 'TEST01',
    'tenHang'   => 'Bánh quy bơ',
    'donViTinh' => '',
    'giaNhap'   => '20000',
    'giaBan'    => '35000',
];
assertCheck($controller->validateInput($invalid3, false) === false, "Chặn dữ liệu thiếu đơn vị tính");

// Giá nhập <= 0
$invalid4 = [
    'maSKU'     => 'TEST01',
    'tenHang'   => 'Bánh quy bơ',
    'donViTinh' => 'hộp',
    'giaNhap'   => '0',
    'giaBan'    => '35000',
];
assertCheck($controller->validateInput($invalid4, false) === false, "Chặn dữ liệu có giá nhập <= 0");

$invalid4b = [
    'maSKU'     => 'TEST01',
    'tenHang'   => 'Bánh quy bơ',
    'donViTinh' => 'hộp',
    'giaNhap'   => '-5000',
    'giaBan'    => '35000',
];
assertCheck($controller->validateInput($invalid4b, false) === false, "Chặn dữ liệu có giá nhập âm");

// Giá bán <= 0
$invalid5 = [
    'maSKU'     => 'TEST01',
    'tenHang'   => 'Bánh quy bơ',
    'donViTinh' => 'hộp',
    'giaNhap'   => '20000',
    'giaBan'    => '0',
];
assertCheck($controller->validateInput($invalid5, false) === false, "Chặn dữ liệu có giá bán <= 0");

// Dữ liệu hợp lệ: giá nhập > 0 và giá bán > 0
$validData = [
    'maSKU'     => 'TEST01',
    'tenHang'   => 'Bánh quy bơ cao cấp',
    'donViTinh' => 'hộp',
    'giaNhap'   => '25000',
    'giaBan'    => '45000',
];
assertCheck($controller->validateInput($validData, false) === true, "Chấp nhận dữ liệu hợp lệ đầy đủ trường và giá > 0");


// 3. KIỂM TRA TRÙNG MÃ SKU (EXCEPTION 6.2)
echo "\n3. Kiểm tra kiểm tra trùng mã SKU (Exception 6.2):\n";
assertCheck($repo->exists('NVL001') === true, "Phát hiện mã sản phẩm NVL001 đã tồn tại trong CSDL");
assertCheck($repo->exists('TEST_SKU_CHUA_CO_123') === false, "Xác nhận mã sản phẩm chưa có không bị báo trùng");


// 4. KIỂM TRA THÊM MỚI SẢN PHẨM (BASIC FLOW 8-10)
echo "\n4. Kiểm tra thêm mới sản phẩm vào CSDL (Basic Flow 8-10):\n";
// Dọn dẹp trước nếu có
$db->exec("DELETE FROM mat_hang WHERE maSKU = 'TEST_SP_01'");

$newProduct = [
    'maSKU'               => 'TEST_SP_01',
    'tenHang'             => 'Bột Matcha trà xanh Uji cao cấp',
    'loaiHang'            => 'NGUYEN_VAT_LIEU',
    'nhomHang'            => 'Hương liệu & Bột trà',
    'donViTinh'           => 'kg',
    'quyCachDongGoi'      => 'Gói nhôm 1kg',
    'giaNhap'             => 450000.00,
    'giaBan'              => 580000.00,
    'tonToiThieu'         => 10.000,
    'tonToiDa'            => 100.000,
    'coHanSuDung'         => 1,
    'soNgayCanhBaoHetHan' => 45,
    'moTa'                => 'Bột matcha thượng hạng nhập khẩu Nhật Bản',
    'maNCC'               => 'NCC0004',
    'trangThai'           => 'DANG_KINH_DOANH',
];

$createResult = $repo->create($newProduct);
assertCheck($createResult === true, "Thêm mới sản phẩm [TEST_SP_01] thành công vào CSDL");

$savedProduct = $repo->getById('TEST_SP_01');
assertCheck(
    $savedProduct !== null && $savedProduct['tenHang'] === 'Bột Matcha trà xanh Uji cao cấp',
    "Dữ liệu sản phẩm mới đã được lưu chính xác trong CSDL"
);
assertCheck(
    (float)$savedProduct['giaNhap'] === 450000.00 && (float)$savedProduct['giaBan'] === 580000.00,
    "Giá nhập (450.000 đ) và giá bán (580.000 đ) lưu đúng định dạng số"
);


// 5. KIỂM TRA CẬP NHẬT THÔNG TIN SẢN PHẨM (ALT FLOW 3.1)
echo "\n5. Kiểm tra cập nhật thông tin sản phẩm (Alt Flow 3.1):\n";
$updatePayload = [
    'tenHang'             => 'Bột Matcha trà xanh Uji cao cấp (Đã đổi tên)',
    'loaiHang'            => 'NGUYEN_VAT_LIEU',
    'nhomHang'            => 'Hương liệu & Bột trà',
    'donViTinh'           => 'kg',
    'quyCachDongGoi'      => 'Gói nhôm 500g',
    'giaNhap'             => 480000.00,
    'giaBan'              => 620000.00,
    'tonToiThieu'         => 15.000,
    'tonToiDa'            => 120.000,
    'coHanSuDung'         => 1,
    'soNgayCanhBaoHetHan' => 60,
    'moTa'                => 'Cập nhật bao bì mới 500g',
    'maNCC'               => 'NCC0004',
    'trangThai'           => 'DANG_KINH_DOANH',
];

$updateResult = $repo->update('TEST_SP_01', $updatePayload);
assertCheck($updateResult === true, "Cập nhật thông tin sản phẩm [TEST_SP_01] thành công");

$afterUpdate = $repo->getById('TEST_SP_01');
assertCheck(
    $afterUpdate !== null && $afterUpdate['tenHang'] === 'Bột Matcha trà xanh Uji cao cấp (Đã đổi tên)',
    "Tên sản phẩm sau khi cập nhật đã thay đổi chính xác"
);
assertCheck(
    (float)$afterUpdate['giaBan'] === 620000.00,
    "Giá bán sau khi cập nhật đã thay đổi thành 620.000 đ"
);


// 6. KIỂM TRA NGỪNG KINH DOANH SẢN PHẨM (ALT FLOW 3.2)
echo "\n6. Kiểm tra ngừng kinh doanh sản phẩm (Alt Flow 3.2):\n";
$deactivateResult = $repo->deactivate('TEST_SP_01');
assertCheck($deactivateResult === true, "Thực thi lệnh ngừng kinh doanh sản phẩm [TEST_SP_01] thành công");

$afterDeactivate = $repo->getById('TEST_SP_01');
assertCheck(
    $afterDeactivate !== null && in_array($afterDeactivate['trangThai'], ['NgungKinhDoanh', 'NGUNG_KINH_DOANH'], true),
    "Trạng thái sản phẩm sau khi ngừng kinh doanh là 'NgungKinhDoanh' (hiện tại: " . ($afterDeactivate['trangThai'] ?? '') . ")"
);


// 7. KIỂM TRA BẮT LỖI CƠ SỞ DỮ LIỆU & NÉM EXCEPTION 9.1
echo "\n7. Kiểm tra ngoại lệ Exception 9.1 ('Không thể lưu thông tin sản phẩm.'):\n";
$threwExpected = false;
try {
    // Cố tình truyền maNCC không tồn tại để vi phạm khóa ngoại fk_mathang_ncc
    $badData = [
        'maSKU'     => 'BAD_FK_SKU',
        'tenHang'   => 'Sản phẩm lỗi khóa ngoại',
        'donViTinh' => 'kg',
        'giaNhap'   => 1000,
        'giaBan'    => 2000,
        'maNCC'     => 'NCC_KHONG_TON_TAI_9999',
    ];
    $repo->create($badData);
} catch (Exception $e) {
    if ($e->getMessage() === "Không thể lưu thông tin sản phẩm.") {
        $threwExpected = true;
    }
}
assertCheck($threwExpected, "Repository bắt lỗi CSDL và ném chính xác Exception: 'Không thể lưu thông tin sản phẩm.'");


// 8. DỌN DẸP DỮ LIỆU TEST
$db->exec("DELETE FROM mat_hang WHERE maSKU = 'TEST_SP_01'");
assertCheck(!$repo->exists('TEST_SP_01'), "Dọn dẹp sản phẩm mẫu thử nghiệm [TEST_SP_01] thành công");


// TỔNG KẾT
echo "\n===============================================================\n";
echo " KẾT QUẢ KIỂM THỬ: {$passed} PASSED, {$failed} FAILED\n";
echo "===============================================================\n";

if ($failed > 0) {
    exit(1);
}
