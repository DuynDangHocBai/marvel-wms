<?php
// Chạy qua CLI. Không kết nối và không sửa cơ sở dữ liệu.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/app/services/WorkflowNotificationService.php';

use App\Services\WorkflowNotificationService;
$ref = new ReflectionClass(WorkflowNotificationService::class);
$method = $ref->getMethod('rulesForRole');
$ok = 0; $fail = 0;
function verify(bool $pass, string $description): void {
    global $ok, $fail;
    if ($pass) { $ok++; echo "[PASS] $description\n"; }
    else { $fail++; echo "[FAIL] $description\n"; }
}
foreach (['QLK', 'LKH', 'QC', 'BGD'] as $role) {
    $rules = $method->invoke(null, $role, 'NV_TEST');
    verify(isset($rules['de-nghi-dieu-phoi']), "$role đếm đề nghị chưa hoàn tất");
    verify(str_contains($rules['de-nghi-dieu-phoi']['condition'], 'DA_DUYET') &&
        str_contains($rules['de-nghi-dieu-phoi']['condition'], 'DA_NHAP'), "$role theo dõi đến khi nhập hoàn tất");
}
$qlk = $method->invoke(null, 'QLK', 'NV_TEST');
verify(isset($qlk['kiem-dinh-qc']), 'QLK vẫn thấy chứng từ QC chưa kết luận');
verify(str_contains($qlk['dieu-phoi']['condition'], 'DA_DIEU_PHOI'), 'Đã phát lệnh nhưng chưa nhập xong vẫn còn thông báo');
verify(str_contains($qlk['kiem-ke']['condition'], 'CHO_BGD_DUYET'), 'Kiểm kê chuyển BGD nhưng chưa duyệt vẫn còn thông báo');
verify(str_contains($qlk['hang-loi']['condition'], 'DANG_XU_LY'), 'Hàng lỗi đang xử lý vẫn còn thông báo');
verify(isset($qlk['phan-bo']) && !isset($qlk['phan-bo']['table']), 'Phân bổ lấy danh sách gốc getPendingOrders');
$nvk = $method->invoke(null, 'NVK', 'NV_TEST');
verify(str_contains($nvk['lenh-dieu-phoi']['condition'], 'maNhanVienThucHien = :employee'), 'NVK chỉ theo dõi lệnh được giao');
echo "KẾT QUẢ: $ok đạt / " . ($ok+$fail) . "; $fail lỗi\n";
exit($fail === 0 ? 0 : 1);
