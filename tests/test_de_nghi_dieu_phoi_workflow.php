<?php
// Chỉ chạy CLI. Test quyền/luồng tĩnh KHÔNG sửa MySQL.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once dirname(__DIR__).'/app/core/Auth.php';
require_once dirname(__DIR__).'/app/core/Controller.php';
require_once dirname(__DIR__).'/app/services/SlottingPolicy.php';
require_once dirname(__DIR__).'/app/repositories/DeNghiDieuPhoiRepository.php';
require_once dirname(__DIR__).'/app/controllers/DeNghiDieuPhoiController.php';
use App\Core\Auth;
use App\Services\SlottingPolicy;
$ok=0;$fail=0;
function checkTest(bool $good,string $label):void { global $ok,$fail; if ($good){$ok++; echo "[PASS] $label\n";}else{$fail++;echo "[FAIL] $label\n";} }
$perms=Auth::getPermissions();
checkTest(isset($perms['modules']['de-nghi-dieu-phoi']), 'Đã đăng ký phân hệ đề nghị');
foreach (['LKH','QC','QLK','BGD','NVK'] as $role) {
    $_SESSION['auth_user']=['vaiTro'=>$role,'maNhanVien'=>'NV_TEST'];
    checkTest(Auth::can('de-nghi-dieu-phoi','index')===($role!=='NVK'), "$role: quyền xem");
    checkTest(Auth::can('de-nghi-dieu-phoi','create')===($role==='LKH'), "$role: quyền lập đề nghị");
    checkTest(Auth::can('dieu-phoi','create')===($role==='QLK'), "$role: quyền phát lệnh QLK");
}
checkTest(SlottingPolicy::warehouseMatches(['loaiKho'=>'KHO_NVL','trangThai'=>'HOAT_DONG'],['loaiHang'=>'NGUYEN_VAT_LIEU','maSKU'=>'NVL001']), 'Nguyên liệu đúng kho');
checkTest(!SlottingPolicy::warehouseMatches(['loaiKho'=>'KHO_TP','trangThai'=>'HOAT_DONG'],['loaiHang'=>'NGUYEN_VAT_LIEU','maSKU'=>'NVL001']), 'Chặn NVL vào kho TP');
checkTest(!SlottingPolicy::warehouseMatches(['loaiKho'=>'KHO_NVL','trangThai'=>'HOAT_DONG'],['loaiHang'=>'THANH_PHAM','maSKU'=>'SP001']), 'Chặn TP vào kho NVL');
checkTest(method_exists(App\Controllers\DeNghiDieuPhoiController::class,'qc') && method_exists(App\Controllers\DeNghiDieuPhoiController::class,'approve'), 'Có API QC / QLK');
checkTest(method_exists(App\Repositories\DeNghiDieuPhoiRepository::class,'create') && method_exists(App\Repositories\DeNghiDieuPhoiRepository::class,'reviewReturn'), 'Có nghiệp vụ đề nghị / QC');
checkTest(is_file(dirname(__DIR__).'/database/migrations/20261123_de_nghi_dieu_phoi_qlk_qc.sql'), 'Có migration');
echo "KẾT QUẢ: $ok đạt / ".($ok+$fail)."; $fail lỗi\n";
exit($fail===0?0:1);
