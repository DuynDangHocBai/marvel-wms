<?php

declare(strict_types=1);

define('TEST_RUNNER', true);

require_once dirname(__DIR__) . '/public/index.php';

use App\Core\Database;
use App\Controllers\MatHangController;
use App\Repositories\GiaoDichKhoRepository;

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$message}\n";
    } else {
        $failed++;
        echo "[FAIL] {$message}\n";
    }
}

echo "=== BẮT ĐẦU CHẠY TEST MARVEL WMS ===\n\n";

// 1. Kiểm tra kết nối CSDL marvel_wms
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT DATABASE() AS db_name");
    $dbName = $stmt->fetchColumn();
    assertTrue($dbName === 'marvel_wms', "Kết nối CSDL thành công (DB: {$dbName})");
} catch (\Throwable $e) {
    assertTrue(false, "Lỗi kết nối CSDL: " . $e->getMessage());
    exit(1);
}

// 2. Test validateInput của UC 2.2.2 (MatHangController)
$matHangCtrl = new MatHangController();
assertTrue(
    $matHangCtrl->validateInput([
        'maSKU' => 'TEST001',
        'tenHang' => 'Kẹo mẫu test',
        'donViTinh' => 'kg',
        'giaNhap' => 15000,
        'giaBan' => 25000,
    ], false) === true,
    "UC 2.2.2 - Dữ liệu thêm sản phẩm hợp lệ trả về true"
);

assertTrue(
    $matHangCtrl->validateInput([
        'maSKU' => 'TEST002',
        'tenHang' => '',
        'donViTinh' => 'kg',
        'giaNhap' => 0,
        'giaBan' => 25000,
    ], false) === false,
    "UC 2.2.2 - Thiếu tên hàng hoặc giá nhập <= 0 trả về false"
);

// 3. Test tìm kiếm giao dịch xuất nhập kho của UC 2.2.1 (nếu đã tạo GiaoDichKhoRepository)
if (class_exists(GiaoDichKhoRepository::class)) {
    $gdRepo = new GiaoDichKhoRepository();
    $allTx = $gdRepo->search([]);
    assertTrue(is_array($allTx), "UC 2.2.1 - GiaoDichKhoRepository::search() trả về mảng dữ liệu");
} else {
    echo "[SKIP] UC 2.2.1 - Chưa tạo file app/Repositories/GiaoDichKhoRepository.php\n";
}

echo "\n=== KẾT QUẢ: {$passed} PASS, {$failed} FAIL ===\n";
exit($failed > 0 ? 1 : 0);